<?php

namespace App\Http\Controllers;

use App\Models\BranchUser;
use App\Support\BranchBranding;
use App\Support\PortalErrorLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

class BranchDashboardController extends Controller
{
    private function currentUser(): BranchUser
    {
        /** @var BranchUser $user */
        $user = Auth::user();
        if (!$user || !$user->is_active || $user->trashed()) {
            abort(403, 'Account is inactive.');
        }
        return $user;
    }

    private function ensureStaff(BranchUser $user): void
    {
        if ($user->isMemberRole()) {
            abort(403, 'This section is restricted to Branch Management / Outlet Managers.');
        }
    }

    private function ensureManagementAll(BranchUser $user): void
    {
        if (!$user->isManagementAll()) {
            abort(403, 'Only Management (All Access) can manage branch users.');
        }
    }

    private function ensureManagement(BranchUser $user): void
    {
        if (!$user->isManagementAll() && !$user->isManagementLimited()) {
            abort(403, 'Only Management users can modify Member Tiers.');
        }
    }

    private function recordAudit(BranchUser $actor, string $action, string $targetType, ?string $targetId, string $summary, array $payload = []): void
    {
        try {
            DB::table('cld_portal_audit')->insert([
                'actor_usr'    => $actor->Usr,
                'actor_role'   => $actor->role_type,
                'action'       => $action,
                'target_type'  => $targetType,
                'target_id'    => $targetId,
                'summary'      => substr($summary, 0, 255),
                'payload_json' => empty($payload) ? null : json_encode($payload),
                'ip_address'   => request()?->ip(),
                'created_at'   => now(),
            ]);
        } catch (\Throwable) {
            // Never block main workflow if audit log write fails
        }
    }

    private function getAccessibleOutlets(BranchUser $user)
    {
        $allowedIds = $user->allowedOutletIds();
        return DB::table('cld_outlet as o')
            ->leftJoin('cld_brand as b', 'b.ID', '=', 'o.brandID')
            ->when($allowedIds !== null, fn ($q) => $q->whereIn('o.ID', empty($allowedIds) ? [-1] : $allowedIds))
            ->select(['o.ID', 'o.Kode', 'o.Nama', 'o.Alamat', 'o.Telp', 'o.brandID', 'b.Name as BrandName'])
            ->orderBy('o.ID')
            ->get();
    }

    private function assertOutletAllowed(BranchUser $user, int $outletId): void
    {
        $allowedIds = $user->allowedOutletIds();
        if ($allowedIds !== null && !in_array($outletId, $allowedIds, true)) {
            abort(403, 'You do not have permission to access this outlet.');
        }
    }

    public function index()
    {
        $user = $this->currentUser();
        $branchInfo = DB::table('cld_cust')->where('ID', $user->CustID)->first()
            ?: DB::table('cld_cust')->first();

        $brands = DB::table('cld_brand')
            ->when($user->allowedBrandIds() !== null, fn ($q) => $q->whereIn('ID', empty($user->allowedBrandIds()) ? [-1] : $user->allowedBrandIds()))
            ->orderBy('ID')
            ->get(['ID', 'Name']);

        return view('dashboard', [
            'user'       => $user,
            'branchInfo' => $branchInfo,
            'outlets'    => $this->getAccessibleOutlets($user),
            'brands'     => $brands,
            'branding'   => BranchBranding::get($branchInfo),
        ]);
    }

    // ==================== 1. MEMBER LEVEL & POINT RULES ====================
    public function getMemberLevels()
    {
        $user = $this->currentUser();
        $this->ensureStaff($user);
        $custId = (int) ($user->CustID ?: 29);

        $memberTypes = DB::table('cld_membertype')
            ->select(['ID', 'Name', 'TierLevel', 'EarnMultiplier'])
            ->orderBy('ID')
            ->get();

        $settings = DB::table('cld_pointsetting as ps')
            ->leftJoin('cld_membertype as mt', 'mt.ID', '=', 'ps.MemberTypeID')
            ->where('ps.CustID', $custId)
            ->select([
                'ps.CustID', 'ps.MemberTypeID', 'mt.Name as TierName', 'mt.EarnMultiplier',
                'ps.PointValue', 'ps.RPointValue', 'ps.MinRedeemPoint', 'ps.RedeemStep',
                'ps.MaxRedeemPercent', 'ps.DefaultExpiryMonths', 'ps.IsActive',
            ])
            ->orderBy('ps.MemberTypeID')
            ->get();

        $rules = DB::table('cld_pointrule as pr')
            ->leftJoin('cld_membertype as mt', 'mt.ID', '=', 'pr.MemberTypeID')
            ->where('pr.CustID', $custId)
            ->select([
                'pr.RuleID', 'pr.CustID', 'pr.MemberTypeID', 'mt.Name as TierName',
                'pr.RuleName', 'pr.TriggerEvent', 'pr.CalcType', 'pr.BaseAmount',
                'pr.EarnPercent', 'pr.SpendStep', 'pr.PointPerStep', 'pr.FixedPoint',
                'pr.Multiplier', 'pr.MinTrans', 'pr.Priority', 'pr.StackMode', 'pr.IsActive',
            ])
            ->orderBy('pr.Priority')
            ->orderBy('pr.RuleID')
            ->get();

        return response()->json([
            'can_edit'       => $user->isManagementAll(),
            'member_types'   => $memberTypes,
            'point_settings' => $settings,
            'point_rules'    => $rules,
        ]);
    }

    public function quickSetupPointRule(Request $request)
    {
        $user = $this->currentUser();
        $this->ensureManagementAll($user);

        $validated = $request->validate([
            'member_type_id'        => 'required|integer|min:1',
            'preset_type'           => 'required|in:nominal,percentage',
            'spend_step'            => 'required_if:preset_type,nominal|nullable|numeric|min:1',
            'point_per_step'        => 'required_if:preset_type,nominal|nullable|numeric|min:0.01',
            'earn_percent'          => 'required_if:preset_type,percentage|nullable|numeric|min:0.01|max:100',
            'base_amount'           => 'nullable|in:SUBTOTAL,AFTER_DISCOUNT,TOTAL_INCL_TAX',
            'min_trans'             => 'nullable|numeric|min:0',
            'deactivate_other_tier' => 'nullable|boolean',
        ]);

        $custId = (int) ($user->CustID ?: 29);
        $mtId   = (int) $validated['member_type_id'];
        $tierNm = DB::table('cld_membertype')->where('ID', $mtId)->value('Name') ?: "Tier #{$mtId}";

        $ruleId = DB::transaction(function () use ($custId, $mtId, $validated, $payload) {
            if ($validated['deactivate_other_tier'] ?? true) {
                DB::table('cld_pointrule')
                    ->where('CustID', $custId)
                    ->where('MemberTypeID', $mtId)
                    ->where('TriggerEvent', 'PURCHASE')
                    ->update(['IsActive' => 0]);
            }
            return DB::table('cld_pointrule')->insertGetId($payload);
        });

        $this->recordAudit($user, 'QUICK_SETUP_RULE', 'cld_pointrule', (string) $ruleId, "Created quick rule '{$payload['RuleName']}'", $payload);
        return response()->json(['message' => "Quick rule #{$ruleId} ({$payload['RuleName']}) activated."], 201);
    }

    public function savePointSetting(Request $request)
    {
        $user = $this->currentUser();
        $this->ensureManagementAll($user);

        $validated = $request->validate([
            'member_type_id'        => 'required|integer|min:1',
            'point_value'           => 'required|numeric|min:0.01',
            'r_point_value'         => 'nullable|numeric|min:0',
            'min_redeem_point'      => 'required|numeric|min:0',
            'max_redeem_percent'    => 'required|numeric|min:0|max:100',
            'default_expiry_months' => 'nullable|integer|min:1|max:120',
            'earn_multiplier'       => 'nullable|numeric|min:0.1|max:50',
        ]);

        $custId = (int) ($user->CustID ?: 29);
        $mtId   = (int) $validated['member_type_id'];

        DB::transaction(function () use ($custId, $mtId, $validated) {
            DB::table('cld_pointsetting')->updateOrInsert(
                ['CustID' => $custId, 'MemberTypeID' => $mtId],
                [
                    'PointValue'          => (float) $validated['point_value'],
                    'RPointValue'         => $validated['r_point_value'] ?? null,
                    'MinRedeemPoint'      => (float) $validated['min_redeem_point'],
                    'RedeemStep'          => 1,
                    'MaxRedeemPercent'    => (float) $validated['max_redeem_percent'],
                    'DefaultExpiryMonths' => $validated['default_expiry_months'] ?? 12,
                    'IsActive'            => 1,
                ]
            );

            if (isset($validated['earn_multiplier'])) {
                DB::table('cld_membertype')->where('ID', $mtId)->update(['EarnMultiplier' => (float) $validated['earn_multiplier']]);
            }
        });

        $this->recordAudit($user, 'SAVE_POINT_SETTING', 'cld_pointsetting', (string) $mtId, "Saved point/redeem settings for tier #{$mtId}", $validated);
        return response()->json(['message' => 'Point settings saved successfully.']);
    }

    public function togglePointRule(int $ruleId)
    {
        $user = $this->currentUser();
        $this->ensureManagementAll($user);

        $rule = DB::table('cld_pointrule')->where('RuleID', $ruleId)->first();
        if (!$rule) {
            return response()->json(['error' => 'Rule not found.'], 404);
        }
        $next = ((int) $rule->IsActive === 1) ? 0 : 1;
        DB::table('cld_pointrule')->where('RuleID', $ruleId)->update(['IsActive' => $next]);
        $this->recordAudit($user, 'TOGGLE_POINT_RULE', 'cld_pointrule', (string) $ruleId, "Toggled rule #{$ruleId} ({$rule->RuleName}) to " . ($next ? 'Active' : 'Inactive'));

        return response()->json(['message' => 'Rule status updated.', 'is_active' => $next]);
    }

    public function updatePointRule(Request $request, int $ruleId)
    {
        $user = $this->currentUser();
        $this->ensureManagementAll($user);

        $rule = DB::table('cld_pointrule')->where('RuleID', $ruleId)->first();
        if (!$rule) {
            return response()->json(['error' => 'Rule not found.'], 404);
        }

        $validated = $request->validate([
            'rule_name'      => 'required|string|max:60',
            'member_type_id' => 'required|integer|min:1',
            'calc_type'      => 'required|in:PER_STEP,PERCENT',
            'base_amount'    => 'required|in:SUBTOTAL,AFTER_DISCOUNT,TOTAL_INCL_TAX',
            'spend_step'     => 'nullable|numeric|min:0',
            'point_per_step' => 'nullable|numeric|min:0',
            'earn_percent'   => 'nullable|numeric|min:0|max:100',
            'min_trans'      => 'nullable|numeric|min:0',
            'is_active'      => 'required|boolean',
        ]);

        DB::table('cld_pointrule')->where('RuleID', $ruleId)->update([
            'MemberTypeID' => (int) $validated['member_type_id'],
            'RuleName'     => $validated['rule_name'],
            'CalcType'     => $validated['calc_type'],
            'BaseAmount'   => $validated['base_amount'],
            'SpendStep'    => $validated['calc_type'] === 'PER_STEP' ? (float) ($validated['spend_step'] ?? 0) : 0,
            'PointPerStep' => $validated['calc_type'] === 'PER_STEP' ? (float) ($validated['point_per_step'] ?? 0) : 0,
            'EarnPercent'  => $validated['calc_type'] === 'PERCENT' ? (float) ($validated['earn_percent'] ?? 0) : 0,
            'MinTrans'     => (float) ($validated['min_trans'] ?? 0),
            'IsActive'     => $validated['is_active'] ? 1 : 0,
        ]);

        return response()->json(['message' => "Point rule #{$ruleId} updated successfully."]);
    }

    // ==================== 2. LIST MEMBER (SCOPED BY ROLE) ====================
    public function listMembers(Request $request)
    {
        $user       = $this->currentUser();
        $allowedIds = $user->allowedOutletIds();
        $q          = trim((string) $request->query('q', ''));
        $outletId   = (int) $request->query('outlet_id', 0);
        $perPage    = min(max((int) $request->query('per_page', 25), 5), 100);
        $page       = max((int) $request->query('page', 1), 1);

        $query = DB::table('cld_member as m')
            ->leftJoin('cld_outlet as o', 'o.ID', '=', 'm.OutletID')
            ->leftJoin('cld_membertype as mt', 'mt.ID', '=', 'm.MemberTypeID')
            ->where('m.IsDeleted', 0);

        if ($user->isMemberRole()) {
            $query->where('m.Number', $user->member_no ?: '__NONE__');
        } else {
            if ($allowedIds !== null) {
                $query->whereIn('m.OutletID', empty($allowedIds) ? [-1] : $allowedIds);
            }
            if ($outletId > 0) {
                $this->assertOutletAllowed($user, $outletId);
                $query->where('m.OutletID', $outletId);
            }
            if ($q !== '') {
                $like = '%' . $q . '%';
                $query->where(function ($sub) use ($like) {
                    $sub->where('m.Number', 'LIKE', $like)
                        ->orWhere('m.Name', 'LIKE', $like)
                        ->orWhere('m.MobileNo', 'LIKE', $like)
                        ->orWhere('m.Email', 'LIKE', $like);
                });
            }
        }

        $total = (clone $query)->count();
        $rows  = $query->select([
                'm.ID', 'm.Number', 'm.Name', 'm.MobileNo', 'm.Email', 'm.Sex', 'm.Address',
                'm.JoinDate', 'm.Points', 'm.Saldo', 'm.is_active',
                'm.MemberTypeID', 'mt.Name as TierName',
                'm.OutletID', 'o.Kode as OutletCode', 'o.Nama as OutletName',
            ])
            ->orderByDesc('m.ID')
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get();

        $tiers = DB::table('cld_membertype')->select(['ID', 'Name'])->orderBy('ID')->get();

        return response()->json([
            'total'    => $total,
            'page'     => $page,
            'per_page' => $perPage,
            'members'  => $rows,
            'outlets'  => $this->getAccessibleOutlets($user),
            'tiers'    => $tiers,
        ]);
    }

    public function exportMembers(Request $request)
    {
        $user = $this->currentUser();
        $this->ensureStaff($user);
        $allowedIds = $user->allowedOutletIds();
        $q          = trim((string) $request->query('q', ''));
        $outletId   = (int) $request->query('outlet_id', 0);

        $query = DB::table('cld_member as m')
            ->leftJoin('cld_outlet as o', 'o.ID', '=', 'm.OutletID')
            ->leftJoin('cld_membertype as mt', 'mt.ID', '=', 'm.MemberTypeID')
            ->where('m.IsDeleted', 0);

        if ($allowedIds !== null) {
            $query->whereIn('m.OutletID', empty($allowedIds) ? [-1] : $allowedIds);
        }
        if ($outletId > 0) {
            $this->assertOutletAllowed($user, $outletId);
            $query->where('m.OutletID', $outletId);
        }
        if ($q !== '') {
            $like = '%' . $q . '%';
            $query->where(function ($sub) use ($like) {
                $sub->where('m.Number', 'LIKE', $like)
                    ->orWhere('m.Name', 'LIKE', $like)
                    ->orWhere('m.MobileNo', 'LIKE', $like)
                    ->orWhere('m.Email', 'LIKE', $like);
            });
        }

        $rows = $query->select([
            'm.Number', 'm.Name', 'm.MobileNo', 'm.Email', 'm.Sex', 'm.Address',
            'm.JoinDate', 'm.Points', 'mt.Name as TierName', 'o.Kode as OutletCode', 'o.Nama as OutletName',
        ])->orderByDesc('m.ID')->limit(10000)->get();

        $filename = 'members-export-' . now()->format('Ymd-His') . '.csv';
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Member No', 'Name', 'Mobile No', 'Email', 'Gender', 'Address', 'Join Date', 'Points', 'Tier', 'Outlet Code', 'Outlet Name']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->Number, $r->Name, $r->MobileNo, $r->Email, $r->Sex, $r->Address,
                    $r->JoinDate, $r->Points, $r->TierName, $r->OutletCode, $r->OutletName,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function upsertMember(Request $request)
    {
        $user = $this->currentUser();
        $this->ensureStaff($user);

        $validated = $request->validate([
            'member_no'      => 'nullable|string|max:50',
            'name'           => 'required|string|max:60',
            'mobile_no'      => 'required|string|max:30',
            'email'          => 'nullable|email|max:120',
            'outlet_id'      => 'required|integer|min:1',
            'member_type_id' => 'required|integer|min:1',
            'sex'            => 'nullable|in:M,F',
            'address'        => 'nullable|string|max:200',
        ]);

        $outletId = (int) $validated['outlet_id'];
        $this->assertOutletAllowed($user, $outletId);

        $custId   = (int) ($user->CustID ?: 29);
        $memberNo = trim((string) ($validated['member_no'] ?? ''));
        $email    = strtolower(trim((string) ($validated['email'] ?? '')));

        $existing = $memberNo !== ''
            ? DB::table('cld_member')->where('Number', $memberNo)->where('IsDeleted', 0)->first()
            : null;

        if ($existing) {
            $this->assertOutletAllowed($user, (int) $existing->OutletID);
            DB::table('cld_member')->where('ID', $existing->ID)->update([
                'Name'         => substr($validated['name'], 0, 30),
                'MobileNo'     => $validated['mobile_no'],
                'Email'        => $email,
                'OutletID'     => $outletId,
                'MemberTypeID' => (int) $validated['member_type_id'],
                'Sex'          => $validated['sex'] ?? ($existing->Sex ?: 'M'),
                'Address'      => $validated['address'] ?? '',
            ]);
            return response()->json(['message' => "Member {$memberNo} updated successfully."]);
        }

        $newId = ((int) DB::table('cld_member')->max('ID')) + 1;
        if ($memberNo === '') {
            $prefix   = str_pad((string) $custId, 3, '0', STR_PAD_LEFT);
            $memberNo = $prefix . str_pad((string) (1000000 + $newId), 7, '0', STR_PAD_LEFT);
        }
        $now = now();
        DB::table('cld_member')->insert([
            'ID' => $newId, 'Number' => $memberNo, 'Name' => substr($validated['name'], 0, 30),
            'MemberTypeID' => (int) $validated['member_type_id'],
            'JoinDate' => $now->format('Y-m-d H:i:s'),
            'ExpireDate' => $now->copy()->addYear()->format('Y-m-d H:i:s'),
            'ParentID' => $newId, 'Sex' => $validated['sex'] ?? 'M', 'Religion' => '-',
            'Address' => $validated['address'] ?? '', 'MobileNo' => $validated['mobile_no'],
            'Email' => $email, 'Status' => 'Active', 'DOB' => '1990-01-01 00:00:00',
            'Dmarrige' => '1900-01-01 00:00:00', 'Saldo' => 0, 'Points' => 0,
            'Notes' => 'REGISTERED VIA BRANCH DASHBOARD', 'CustID' => $custId,
            'OutletID' => $outletId, 'LastTrans' => $now->format('Y-m-d H:i:s'),
            'psw' => 'otpOnly', 'updated' => 0, 'is_active' => 1, 'IsDeleted' => 0,
        ]);

        return response()->json(['message' => "New member {$memberNo} registered successfully."], 201);
    }

    public function deleteMember(string $memberNo)
    {
        $user = $this->currentUser();
        $this->ensureStaff($user);

        $member = DB::table('cld_member')->where('Number', $memberNo)->where('IsDeleted', 0)->first();
        if (!$member) {
            return response()->json(['error' => 'Member not found.'], 404);
        }
        $this->assertOutletAllowed($user, (int) $member->OutletID);

        DB::table('cld_member')->where('ID', $member->ID)->update(['IsDeleted' => 1, 'is_active' => 0]);
        return response()->json(['message' => "Member {$memberNo} deactivated (soft-deleted)."]);
    }

    public function memberHistory(string $memberNo)
    {
        $user = $this->currentUser();
        if ($user->isMemberRole() && $user->member_no !== $memberNo) {
            abort(403, 'You can only view your own transaction history.');
        }

        $member = DB::table('cld_member')->where('Number', $memberNo)->where('IsDeleted', 0)->first();
        if (!$member) {
            return response()->json(['error' => 'Member not found.'], 404);
        }
        if (!$user->isMemberRole()) {
            $this->assertOutletAllowed($user, (int) $member->OutletID);
        }

        $sales = DB::table('cld_salesmaster')
            ->where('MemberNo', $memberNo)
            ->orderByDesc('TransDate')
            ->limit(30)
            ->get(['Number', 'TransDate', 'olName', 'Subtotal', 'Discount', 'Total', 'getPoint', 'PayNm', 'flag', 'VoidRmk']);

        $points = DB::table('cld_memberpoint')
            ->where('memberNo', $memberNo)
            ->orderByDesc('TransDate')
            ->limit(30)
            ->get(['SalesNo', 'TransDate', 'Total', 'PointGet', 'PointBefore', 'OlName', 'TrxType', 'RuleDetail', 'Notes']);

        return response()->json(['member_no' => $memberNo, 'sales' => $sales, 'points' => $points]);
    }

    // ==================== 3. OUTLETS & BRANDS (VIEW ONLY) ====================
    public function listOutlets()
    {
        $user    = $this->currentUser();
        $outlets = $this->getAccessibleOutlets($user);
        $brands  = DB::table('cld_brand')
            ->when($user->allowedBrandIds() !== null, fn ($q) => $q->whereIn('ID', empty($user->allowedBrandIds()) ? [-1] : $user->allowedBrandIds()))
            ->orderBy('ID')
            ->get(['ID', 'Name']);

        return response()->json(['brands' => $brands, 'outlets' => $outlets]);
    }

    // ==================== 4. LIST REWARD (SCOPED BY ALLOWED OUTLETS) ====================
    public function rewardsMatrix()
    {
        $user       = $this->currentUser();
        $allowedIds = $user->allowedOutletIds();
        $custId     = (int) ($user->CustID ?: 29);

        $gifts = DB::table('cld_gift')
            ->where('CustomerID', $custId)
            ->selectRaw('ID, Kode, Nama, Type, Point, ExpireDate, CAST(Active AS UNSIGNED) as ActiveFlag, Notes')
            ->orderBy('ID')
            ->get();

        $stocks = DB::table('cld_giftstock as gs')
            ->leftJoin('cld_outlet as o', 'o.ID', '=', 'gs.OutletID')
            ->where('gs.CustomerID', $custId)
            ->when($allowedIds !== null, fn ($q) => $q->whereIn('gs.OutletID', empty($allowedIds) ? [-1] : $allowedIds))
            ->select(['gs.GiftID', 'gs.OutletID', 'gs.Qty', 'o.Kode as OutletCode', 'o.Nama as OutletName'])
            ->orderBy('o.Nama')
            ->get()
            ->groupBy('GiftID');

        $typeLabels = [1 => 'Gift', 2 => 'Voucher', 3 => 'Item'];
        $rewards = $gifts->map(function ($g) use ($stocks, $typeLabels) {
            $outletList = ($stocks[$g->ID] ?? collect())->map(fn ($s) => [
                'outlet_id'   => (int) $s->OutletID,
                'outlet_code' => $s->OutletCode ?: (string) $s->OutletID,
                'outlet_name' => $s->OutletName ?: ("Outlet #{$s->OutletID}"),
                'qty'         => (int) $s->Qty,
            ])->values()->all();

            return [
                'gift_id'     => (int) $g->ID,
                'gift_code'   => $g->Kode,
                'gift_name'   => $g->Nama,
                'type'        => $typeLabels[(int) $g->Type] ?? (string) $g->Type,
                'point_cost'  => (float) $g->Point,
                'expire_date' => $g->ExpireDate,
                'is_active'   => (int) $g->ActiveFlag === 1,
                'outlets'     => $outletList,
            ];
        })->values();

        return response()->json(['rewards' => $rewards]);
    }

    // ==================== 5. MEMBER TRANSACTION REPORT ====================
    public function memberReport(Request $request)
    {
        $user = $this->currentUser();
        $this->ensureStaff($user);
        if (!$user->canViewReports()) {
            abort(403, 'You do not have permission to view reports (rptf restriction).');
        }
        $canViewRevenue = $user->canViewRevenue();
        $allowedIds = $user->allowedOutletIds();

        $dateFrom   = $request->query('date_from', Carbon::now()->subDays(30)->format('Y-m-d'));
        $dateTo     = $request->query('date_to', Carbon::now()->format('Y-m-d'));
        $outletId   = (int) $request->query('outlet_id', 0);
        $brandId    = (int) $request->query('brand_id', 0);
        $memberNo   = trim((string) $request->query('member_no', ''));
        $reportType = (string) $request->query('report_type', 'member_sales_summary');
        $custId     = (int) ($user->CustID ?: 29);

        if ($outletId > 0) {
            $this->assertOutletAllowed($user, $outletId);
        }

        $fromDate = Carbon::parse($dateFrom)->format('Y-m-d');
        $toDate   = Carbon::parse($dateTo)->format('Y-m-d');
        $fromTs   = Carbon::parse($dateFrom)->startOfDay()->format('Y-m-d H:i:s');
        $toTs     = Carbon::parse($dateTo)->endOfDay()->format('Y-m-d H:i:s');

        $allowedOutletCodes = null;
        if ($allowedIds !== null) {
            $allowedOutletCodes = DB::table('cld_outlet')
                ->whereIn('ID', empty($allowedIds) ? [-1] : $allowedIds)
                ->pluck('Kode')
                ->all();
        }
        $brandOutletIds = null;
        $brandOutletCodes = null;
        if ($brandId > 0) {
            $brandOutlets = DB::table('cld_outlet')->where('brandID', $brandId)->get(['ID', 'Kode']);
            $brandOutletIds = $brandOutlets->pluck('ID')->all();
            $brandOutletCodes = $brandOutlets->pluck('Kode')->all();
        }
        $selectedOutletCode = $outletId > 0
            ? DB::table('cld_outlet')->where('ID', $outletId)->value('Kode')
            : null;

        // ===== DreamPos-WebReport_usesession: 1. Member Sales Summary =====
        if ($reportType === 'member_sales_summary') {
            $q = DB::table('cld_salesmaster as sm')
                ->join('cld_member as m', function ($j) {
                    $j->on('m.Number', '=', 'sm.MemberNo')
                      ->on('m.CustID', '=', 'sm.CustID')
                      ->where('m.IsDeleted', '=', 0);
                })
                ->where('sm.flag', 1)
                ->whereBetween('sm.busiDate', [$fromDate, $toDate])
                ->where('sm.MemberNo', '<>', '')
                ->where(fn ($w) => $w->where('sm.CustID', $custId)->orWhereRaw('? = 0', [$custId]));

            if ($allowedIds !== null) $q->whereIn('sm.olId', empty($allowedIds) ? [-1] : $allowedIds);
            if ($brandOutletIds !== null) $q->whereIn('sm.olId', empty($brandOutletIds) ? [-1] : $brandOutletIds);
            if ($outletId > 0) $q->where('sm.olId', $outletId);
            if ($memberNo !== '') $q->where('m.Number', $memberNo);

            $rows = $q->groupBy('m.Number', 'm.Name')
                ->selectRaw('m.Number, m.Name, COUNT(sm.Number) as TrxCount, SUM(sm.Subtotal - sm.Discount) as Subtotal, SUM(sm.Tax) as Tax, SUM(sm.Service) as Service, SUM(sm.Discount) as Disc, SUM(sm.Total) as Total')
                ->orderByDesc('Total')
                ->limit(500)
                ->get();

            $summary = [
                'total_members' => $rows->count(),
                'total_trx'     => (int) $rows->sum('TrxCount'),
                'grand_total'   => $canViewRevenue ? round((float) $rows->sum('Total'), 2) : null,
                'total_disc'    => $canViewRevenue ? round((float) $rows->sum('Disc'), 2) : null,
            ];
            if (!$canViewRevenue) {
                $rows = $rows->map(fn ($r) => (object) ['Number' => $r->Number, 'Name' => $r->Name, 'TrxCount' => $r->TrxCount, 'Subtotal' => null, 'Tax' => null, 'Service' => null, 'Disc' => null, 'Total' => null]);
            }
            return response()->json(['report_type' => $reportType, 'date_from' => $dateFrom, 'date_to' => $dateTo, 'can_view_revenue' => $canViewRevenue, 'summary' => $summary, 'rows' => $rows]);
        }

        // ===== DreamPos-WebReport_usesession: 2. Member Sales Detail =====
        if ($reportType === 'member_sales_detail') {
            $q = DB::table('cld_salesmaster as sm')
                ->join('cld_salesdetail as sd', function ($j) {
                    $j->on('sd.smNo', '=', 'sm.Number')
                      ->on('sd.OutletID', '=', 'sm.olId')
                      ->on('sd.CustID', '=', 'sm.CustID');
                })
                ->join('cld_member as m', function ($j) {
                    $j->on('m.Number', '=', 'sm.MemberNo')
                      ->on('m.CustID', '=', 'sm.CustID')
                      ->where('m.IsDeleted', '=', 0);
                })
                ->join('cld_outlet as o', function ($j) {
                    $j->on('o.ID', '=', 'sm.olId')
                      ->on('o.CustID', '=', 'sm.CustID');
                })
                ->where('sm.flag', 1)
                ->where('sd.flag', 1)
                ->whereBetween('sm.busiDate', [$fromDate, $toDate])
                ->where(fn ($w) => $w->where('sm.CustID', $custId)->orWhereRaw('? = 0', [$custId]));

            if ($allowedIds !== null) $q->whereIn('o.ID', empty($allowedIds) ? [-1] : $allowedIds);
            if ($brandId > 0) $q->where('o.brandID', $brandId);
            if ($outletId > 0) $q->where('o.ID', $outletId);
            if ($memberNo !== '') $q->where('m.Number', $memberNo);

            $rows = $q->selectRaw('m.Number, m.Name, sm.Number as SalesNo, sm.TransDate, o.Nama as OutletName, sd.ItemName, sd.Qty, sd.Subtotal as ItemTotal')
                ->orderByDesc('sm.TransDate')
                ->limit(500)
                ->get();

            $summary = [
                'total_rows'    => $rows->count(),
                'total_qty'     => round((float) $rows->sum('Qty'), 2),
                'grand_total'   => $canViewRevenue ? round((float) $rows->sum('ItemTotal'), 2) : null,
                'unique_members'=> $rows->pluck('Number')->unique()->count(),
            ];
            if (!$canViewRevenue) {
                $rows = $rows->map(fn ($r) => (object) ['Number' => $r->Number, 'Name' => $r->Name, 'SalesNo' => $r->SalesNo, 'TransDate' => $r->TransDate, 'OutletName' => $r->OutletName, 'ItemName' => $r->ItemName, 'Qty' => $r->Qty, 'ItemTotal' => null]);
            }
            return response()->json(['report_type' => $reportType, 'date_from' => $dateFrom, 'date_to' => $dateTo, 'can_view_revenue' => $canViewRevenue, 'summary' => $summary, 'rows' => $rows]);
        }

        // ===== DreamPos-WebReport_usesession: 3 & 4. Top Member Spending / Visit =====
        if (in_array($reportType, ['top_member_spending', 'top_member_visit'], true)) {
            $q = DB::table('cld_salesmaster as sm')
                ->join('cld_member as m', function ($j) {
                    $j->on('m.Number', '=', 'sm.MemberNo')
                      ->on('m.CustID', '=', 'sm.CustID')
                      ->where('m.IsDeleted', '=', 0);
                })
                ->join('cld_outlet as o', function ($j) {
                    $j->on('o.ID', '=', 'sm.olId')
                      ->on('o.CustID', '=', 'sm.CustID');
                })
                ->where('sm.flag', 1)
                ->whereBetween('sm.busiDate', [$fromDate, $toDate])
                ->where('sm.MemberNo', '<>', '')
                ->where(fn ($w) => $w->where('sm.CustID', $custId)->orWhereRaw('? = 0', [$custId]));

            if ($allowedIds !== null) $q->whereIn('sm.olId', empty($allowedIds) ? [-1] : $allowedIds);
            if ($brandId > 0) $q->where('o.brandID', $brandId);
            if ($outletId > 0) $q->where('sm.olId', $outletId);
            if ($memberNo !== '') $q->where('m.Number', $memberNo);

            $orderCol = $reportType === 'top_member_visit' ? 'VisitQty' : 'TotalSpent';
            $rows = $q->groupBy('m.Number', 'm.Name')
                ->selectRaw('m.Number, m.Name, COUNT(sm.flag) as VisitQty, SUM(sm.Total) as TotalSpent')
                ->orderByDesc($orderCol)
                ->limit(10)
                ->get();

            $summary = [
                'top_count'   => $rows->count(),
                'total_visit' => (int) $rows->sum('VisitQty'),
                'grand_total' => $canViewRevenue ? round((float) $rows->sum('TotalSpent'), 2) : null,
            ];
            if (!$canViewRevenue) {
                $rows = $rows->map(fn ($r) => (object) ['Number' => $r->Number, 'Name' => $r->Name, 'VisitQty' => $r->VisitQty, 'TotalSpent' => null]);
            }
            return response()->json(['report_type' => $reportType, 'date_from' => $dateFrom, 'date_to' => $dateTo, 'can_view_revenue' => $canViewRevenue, 'summary' => $summary, 'rows' => $rows]);
        }

        // ===== DreamPos-WebReport_usesession: 5, 6, 7, 8. Member Point Reports =====
        if (in_array($reportType, ['member_trans_point', 'member_tambahan_point', 'member_pos_transaksi', 'member_reward_point'], true)) {
            $q = DB::table('cld_memberpoint as p')
                ->join('cld_member as m', function ($j) {
                    $j->on('p.memberNo', '=', 'm.Number')
                      ->on('p.CustID', '=', 'm.CustID')
                      ->where('m.IsDeleted', '=', 0);
                })
                ->where('p.Busidate', '>=', $fromDate)
                ->whereRaw('p.Busidate < DATE_ADD(?, INTERVAL 1 DAY)', [$toDate])
                ->where(fn ($w) => $w->where('p.CustID', $custId)->orWhereRaw('? = 0', [$custId]));

            if ($allowedOutletCodes !== null) $q->whereIn('p.OlNumber', empty($allowedOutletCodes) ? ['__NONE__'] : $allowedOutletCodes);
            if ($brandOutletCodes !== null) $q->whereIn('p.OlNumber', empty($brandOutletCodes) ? ['__NONE__'] : $brandOutletCodes);
            if ($selectedOutletCode) $q->where('p.OlNumber', $selectedOutletCode);
            if ($memberNo !== '') $q->where('p.memberNo', $memberNo);

            if ($reportType === 'member_tambahan_point') $q->where('p.flag', 5);
            if ($reportType === 'member_pos_transaksi') $q->whereIn('p.flag', [1, 4]);
            if ($reportType === 'member_reward_point') $q->where('p.flag', 4);

            $rows = $q->selectRaw("m.Number, m.Name, p.OlNumber, p.OlName, p.SalesNo, p.TransDate, p.Total, p.PointGet, p.PointBefore, m.Points as CurrentPoints, p.Usr, p.Notes, CASE p.flag WHEN 1 THEN 'POS Transaction' WHEN 2 THEN 'Redeem Point' WHEN 4 THEN 'Reward Point' WHEN 5 THEN 'Bonus Point' ELSE COALESCE(p.TrxType, CAST(p.flag AS CHAR)) END as FlagLabel")
                ->orderBy('m.Name')
                ->orderBy('p.TransDate')
                ->limit(500)
                ->get();

            $summary = [
                'total_rows'     => $rows->count(),
                'total_earn'     => round((float) $rows->where('PointGet', '>', 0)->sum('PointGet'), 2),
                'total_redeem'   => round((float) abs($rows->where('PointGet', '<', 0)->sum('PointGet')), 2),
                'unique_members' => $rows->pluck('Number')->unique()->count(),
            ];
            if (!$canViewRevenue) {
                $rows = $rows->map(function ($r) { $r->Total = null; return $r; });
            }
            return response()->json(['report_type' => $reportType, 'date_from' => $dateFrom, 'date_to' => $dateTo, 'can_view_revenue' => $canViewRevenue, 'summary' => $summary, 'rows' => $rows]);
        }

        // ===== DreamPos-WebReport_usesession: 9. Member Point Adjustment History (memberpointEdit) =====
        if ($reportType === 'member_point_edit') {
            $q = DB::table('cld_memberpoint as mp')
                ->leftJoin('cld_member as m', function ($j) {
                    $j->on('mp.memberNo', '=', 'm.Number')
                      ->on('mp.CustID', '=', 'm.CustID');
                })
                ->where('m.IsDeleted', 0)
                ->whereBetween('mp.Busidate', [$fromDate, $toDate])
                ->where('mp.flag', 0)
                ->where('mp.Type', 2)
                ->where(fn ($w) => $w->where('mp.CustID', $custId)->orWhereRaw('? = 0', [$custId]));

            if ($allowedIds !== null) $q->whereIn('m.OutletID', empty($allowedIds) ? [-1] : $allowedIds);
            if ($brandOutletIds !== null) $q->whereIn('m.OutletID', empty($brandOutletIds) ? [-1] : $brandOutletIds);
            if ($outletId > 0) $q->where('m.OutletID', $outletId);
            if ($memberNo !== '') $q->where('mp.memberNo', $memberNo);

            $rows = $q->select(['mp.Usr', 'mp.Busidate', 'm.Name', 'mp.memberNo as Number', 'mp.PointGet', 'mp.PointBefore', 'mp.Notes'])
                ->orderByDesc('mp.Busidate')
                ->limit(500)
                ->get();

            return response()->json([
                'report_type' => $reportType, 'date_from' => $dateFrom, 'date_to' => $dateTo,
                'can_view_revenue' => $canViewRevenue,
                'summary' => [
                    'total_rows'     => $rows->count(),
                    'total_adjusted' => round((float) $rows->sum('PointGet'), 2),
                    'unique_members' => $rows->pluck('Number')->unique()->count(),
                ],
                'rows' => $rows,
            ]);
        }

        if ($reportType === 'point_ledger') {
            $q = DB::table('cld_memberpoint as mp')
                ->leftJoin('cld_member as m', 'm.Number', '=', 'mp.memberNo')
                ->whereBetween('mp.TransDate', [$fromTs, $toTs]);

            if ($allowedIds !== null) {
                $q->whereIn('m.OutletID', empty($allowedIds) ? [-1] : $allowedIds);
            }
            if ($outletId > 0) {
                $q->where('m.OutletID', $outletId);
            }
            if ($memberNo !== '') {
                $q->where('mp.memberNo', $memberNo);
            }

            $rows = $q->select([
                'mp.TransDate', 'mp.SalesNo', 'mp.memberNo as MemberNo', 'm.Name as MemberName',
                'mp.OlName as OutletName', 'mp.TrxType', 'mp.PointBefore', 'mp.PointGet', 'mp.RuleDetail', 'mp.Notes',
            ])->orderByDesc('mp.TransDate')->limit(500)->get();

            return response()->json([
                'report_type' => $reportType, 'date_from' => $dateFrom, 'date_to' => $dateTo,
                'can_view_revenue' => $canViewRevenue,
                'summary' => [
                    'total_rows' => $rows->count(),
                    'total_earn' => round($rows->where('PointGet', '>', 0)->sum('PointGet'), 2),
                    'total_redeem' => round(abs($rows->where('PointGet', '<', 0)->sum('PointGet')), 2),
                    'unique_members' => $rows->pluck('MemberNo')->unique()->count(),
                ],
                'rows' => $rows,
            ]);
        }

        $baseQuery = DB::table('cld_salesmaster as sm')
            ->leftJoin('cld_member as m', 'm.Number', '=', 'sm.MemberNo')
            ->where('sm.MemberNo', '>', '')
            ->whereBetween('sm.TransDate', [$fromTs, $toTs]);

        if ($allowedIds !== null) {
            $baseQuery->whereIn('sm.olId', empty($allowedIds) ? [-1] : $allowedIds);
        }
        if ($outletId > 0) {
            $baseQuery->where('sm.olId', $outletId);
        }
        if ($memberNo !== '') {
            $baseQuery->where('sm.MemberNo', $memberNo);
        }

        if ($reportType === 'summary_member') {
            $rows = (clone $baseQuery)
                ->where('sm.flag', '<>', 9)
                ->groupBy('sm.MemberNo', 'm.Name', 'm.MobileNo', 'm.Points')
                ->selectRaw('sm.MemberNo, COALESCE(m.Name, "-") as MemberName, COALESCE(m.MobileNo, "-") as MobileNo, COUNT(*) as TrxCount, SUM(sm.Subtotal) as TotalSubtotal, SUM(sm.Total) as GrandTotal, SUM(sm.getPoint) as TotalPointEarned, COALESCE(m.Points, 0) as CurrentPoints, MAX(sm.TransDate) as LastTransDate')
                ->orderByDesc('GrandTotal')->limit(300)->get();

            if (!$canViewRevenue) {
                $rows = $rows->map(function ($r) {
                    $r->TotalSubtotal = null;
                    $r->GrandTotal = null;
                    return $r;
                });
            }

            return response()->json([
                'report_type' => $reportType, 'date_from' => $dateFrom, 'date_to' => $dateTo,
                'can_view_revenue' => $canViewRevenue,
                'summary' => [
                    'total_trx' => (int) $rows->sum('TrxCount'),
                    'grand_total' => $canViewRevenue ? round((float) $rows->sum('GrandTotal'), 2) : null,
                    'total_points' => round((float) $rows->sum('TotalPointEarned'), 2),
                    'unique_members' => $rows->count(),
                ],
                'rows' => $rows,
            ]);
        }

        $rows = $baseQuery->select([
            'sm.Number as SalesNo', 'sm.TransDate', 'sm.olName as OutletName',
            'sm.MemberNo', 'm.Name as MemberName', 'sm.Subtotal', 'sm.Discount',
            'sm.Total', 'sm.getPoint as PointEarned', 'sm.PayNm as PaymentName', 'sm.flag', 'sm.VoidRmk',
        ])->orderByDesc('sm.TransDate')->limit(500)->get();

        $valid = $rows->filter(fn ($r) => (int) $r->flag !== 9 && empty($r->VoidRmk));
        $grandTotalVal = $canViewRevenue ? round((float) $valid->sum('Total'), 2) : null;

        if (!$canViewRevenue) {
            $rows = $rows->map(function ($r) {
                $r->Subtotal = null;
                $r->Discount = null;
                $r->Total = null;
                return $r;
            });
        }

        return response()->json([
            'report_type' => 'detail', 'date_from' => $dateFrom, 'date_to' => $dateTo,
            'can_view_revenue' => $canViewRevenue,
            'summary' => [
                'total_trx' => $valid->count(),
                'grand_total' => $grandTotalVal,
                'total_points' => round((float) $valid->sum('PointEarned'), 2),
                'unique_members' => $valid->pluck('MemberNo')->unique()->count(),
            ],
            'rows' => $rows,
        ]);
    }

    // ==================== 6. BRANCH USERS MANAGEMENT + SOFT DELETE (management_all ONLY) ====================
    public function listBranchUsers(Request $request)
    {
        $actor = $this->currentUser();
        $this->ensureManagementAll($actor);

        $includeDeleted = $request->boolean('include_inactive', true);
        $query = BranchUser::query()->orderBy('id');
        if ($includeDeleted) {
            $query->withTrashed();
        }

        $users = $query->get()->map(function (BranchUser $u) {
            $outletIds = DB::table('cld_userxstore')->where('User', $u->Usr)->pluck('Store')->map(fn ($v) => (int) $v)->all();
            if ($u->isOutletManager() && $u->default_outlet_id && empty($outletIds)) {
                $outletIds = [(int) $u->default_outlet_id];
            }
            return [
                'id'                => $u->id,
                'username'          => $u->Usr,
                'full_name'         => $u->full_name ?: $u->Usr,
                'email'             => $u->Email,
                'role_type'         => $u->role_type,
                'role_label'        => $u->roleLabel(),
                'default_outlet_id' => $u->default_outlet_id,
                'outlet_ids'        => $outletIds,
                'member_no'         => $u->member_no,
                'rptf'              => (int) ($u->rptf ?? 0),
                'rpt_priv'          => (int) ($u->rptPriv ?? 0),
                'is_active'         => (bool) $u->is_active && !$u->trashed(),
                'deleted_at'        => $u->deleted_at?->format('Y-m-d H:i:s'),
            ];
        });

        return response()->json([
            'users'   => $users,
            'outlets' => DB::table('cld_outlet')->select(['ID', 'Kode', 'Nama'])->orderBy('Nama')->get(),
        ]);
    }

    public function storeBranchUser(Request $request)
    {
        $actor = $this->currentUser();
        $this->ensureManagementAll($actor);

        $validated = $request->validate([
            'username'          => 'required|string|max:20|regex:/^[a-zA-Z0-9._-]+$/|unique:cld_user,Usr',
            'full_name'         => 'required|string|max:100',
            'email'             => 'required|email|max:120|unique:cld_user,Email',
            'password'          => 'required|string|min:6|max:100',
            'role_type'         => 'required|in:management_all,management_limited,outlet_manager,member',
            'outlet_ids'        => 'nullable|array',
            'default_outlet_id' => 'nullable|integer|min:1',
            'member_no'         => 'nullable|string|max:50',
            'rptf'              => 'nullable|integer|min:0|max:99',
            'rpt_priv'          => 'nullable|integer|in:0,1',
        ]);

        $outletIds = array_values(array_unique(array_map('intval', $validated['outlet_ids'] ?? [])));
        if ($validated['role_type'] === 'outlet_manager') {
            $singleId = (int) ($validated['default_outlet_id'] ?: ($outletIds[0] ?? 0));
            if ($singleId <= 0) {
                return response()->json(['error' => 'Outlet Manager must be assigned to 1 outlet.'], 422);
            }
            $outletIds = [$singleId];
        } elseif ($validated['role_type'] === 'management_limited' && empty($outletIds)) {
            return response()->json(['error' => 'Management (Multi-Outlet) must have at least 1 outlet selected.'], 422);
        } elseif ($validated['role_type'] === 'management_all') {
            $outletIds = [];
        }

        $user = DB::transaction(function () use ($validated, $actor, $outletIds) {
            $user = BranchUser::create([
                'Usr'               => $validated['username'],
                'full_name'         => $validated['full_name'],
                'Email'             => strtolower($validated['email']),
                'psw'               => substr($validated['password'], 0, 15),
                'password_hash'     => Hash::make($validated['password']),
                'CustID'            => (int) ($actor->CustID ?: 29),
                'role_type'         => $validated['role_type'],
                'default_outlet_id' => $validated['role_type'] === 'outlet_manager' ? $outletIds[0] : null,
                'member_no'         => $validated['role_type'] === 'member' ? ($validated['member_no'] ?? null) : null,
                'rptf'              => (int) ($validated['rptf'] ?? ($validated['role_type'] === 'member' ? 0 : 1)),
                'rptPriv'           => (int) ($validated['rpt_priv'] ?? ($validated['role_type'] === 'member' ? 0 : 1)),
                'is_active'         => 1,
            ]);

            foreach ($outletIds as $oid) {
                DB::table('cld_userxstore')->updateOrInsert(['User' => $user->Usr, 'Store' => $oid], []);
            }

            return $user;
        });

        $this->recordAudit($actor, 'CREATE_USER', 'cld_user', (string) $user->id, "Created user '{$user->Usr}' ({$user->role_type})", ['outlet_ids' => $outletIds]);
        return response()->json(['message' => "User '{$user->Usr}' created successfully."], 201);
    }

    public function updateBranchUser(Request $request, int $id)
    {
        $actor = $this->currentUser();
        $this->ensureManagementAll($actor);

        $user = BranchUser::withTrashed()->find($id);
        if (!$user) {
            return response()->json(['error' => 'User not found.'], 404);
        }

        $validated = $request->validate([
            'full_name'         => 'required|string|max:100',
            'email'             => "required|email|max:120|unique:cld_user,Email,{$user->id},id",
            'password'          => 'nullable|string|min:6|max:100',
            'role_type'         => 'required|in:management_all,management_limited,outlet_manager,member',
            'outlet_ids'        => 'nullable|array',
            'default_outlet_id' => 'nullable|integer|min:1',
            'member_no'         => 'nullable|string|max:50',
            'rptf'              => 'nullable|integer|min:0|max:99',
            'rpt_priv'          => 'nullable|integer|in:0,1',
            'is_active'         => 'required|boolean',
        ]);

        $outletIds = array_values(array_unique(array_map('intval', $validated['outlet_ids'] ?? [])));
        if ($validated['role_type'] === 'outlet_manager') {
            $singleId = (int) ($validated['default_outlet_id'] ?: ($outletIds[0] ?? 0));
            if ($singleId <= 0) {
                return response()->json(['error' => 'Outlet Manager must be assigned to 1 outlet.'], 422);
            }
            $outletIds = [$singleId];
        } elseif ($validated['role_type'] === 'management_limited' && empty($outletIds)) {
            return response()->json(['error' => 'Management (Multi-Outlet) must have at least 1 outlet selected.'], 422);
        } elseif ($validated['role_type'] === 'management_all') {
            $outletIds = [];
        }

        if ($user->id === $actor->id && !$validated['is_active']) {
            return response()->json(['error' => 'You cannot deactivate your own active account.'], 422);
        }

        DB::transaction(function () use ($user, $validated, $outletIds) {
            $user->full_name         = $validated['full_name'];
            $user->Email             = strtolower($validated['email']);
            $user->role_type         = $validated['role_type'];
            $user->default_outlet_id = $validated['role_type'] === 'outlet_manager' ? $outletIds[0] : null;
            $user->member_no         = $validated['role_type'] === 'member' ? ($validated['member_no'] ?? null) : null;
            if (array_key_exists('rptf', $validated) && $validated['rptf'] !== null) {
                $user->rptf = (int) $validated['rptf'];
            }
            if (array_key_exists('rpt_priv', $validated) && $validated['rpt_priv'] !== null) {
                $user->rptPriv = (int) $validated['rpt_priv'];
            }
            $user->is_active         = $validated['is_active'];
            $user->deleted_at        = $validated['is_active'] ? null : ($user->deleted_at ?: now());
            if (!empty($validated['password'])) {
                $user->psw           = substr($validated['password'], 0, 15);
                $user->password_hash = Hash::make($validated['password']);
            }
            $user->save();

            DB::table('cld_userxstore')->where('User', $user->Usr)->delete();
            foreach ($outletIds as $oid) {
                DB::table('cld_userxstore')->insert(['User' => $user->Usr, 'Store' => $oid]);
            }
        });

        $this->recordAudit($actor, 'UPDATE_USER', 'cld_user', (string) $user->id, "Updated user '{$user->Usr}' ({$user->role_type})", ['outlet_ids' => $outletIds]);
        return response()->json(['message' => "User '{$user->Usr}' updated successfully."]);
    }

    public function softDeleteBranchUser(int $id)
    {
        $actor = $this->currentUser();
        $this->ensureManagementAll($actor);

        $user = BranchUser::find($id);
        if (!$user) {
            return response()->json(['error' => 'Active user not found.'], 404);
        }
        if ($user->id === $actor->id) {
            return response()->json(['error' => 'You cannot deactivate your own account.'], 422);
        }

        DB::transaction(function () use ($user) {
            $user->is_active = false;
            $user->save();
            $user->delete(); // sets deleted_at
        });

        $this->recordAudit($actor, 'SOFT_DELETE_USER', 'cld_user', (string) $user->id, "Deactivated user '{$user->Usr}'");
        return response()->json(['message' => "User '{$user->Usr}' deactivated (soft-deleted)."]);
    }

    public function restoreBranchUser(int $id)
    {
        $actor = $this->currentUser();
        $this->ensureManagementAll($actor);

        $user = BranchUser::withTrashed()->find($id);
        if (!$user) {
            return response()->json(['error' => 'User not found.'], 404);
        }
        $user->restore();
        $user->is_active = true;
        $user->save();
        $this->recordAudit($actor, 'RESTORE_USER', 'cld_user', (string) $user->id, "Restored user '{$user->Usr}'");

        return response()->json(['message' => "User '{$user->Usr}' restored & reactivated."]);
    }

    // ==================== 7. BRANCH BRANDING / LOGO (management_all ONLY) ====================
    public function updateBranding(Request $request)
    {
        $actor = $this->currentUser();
        $this->ensureManagementAll($actor);

        $validated = $request->validate([
            'brand_title' => 'nullable|string|max:80',
            'logo'        => 'nullable|file|mimes:png,jpg,jpeg,svg,webp|max:2048',
        ]);

        $configPath = BranchBranding::configPath();
        $current = is_file($configPath) ? (json_decode((string) file_get_contents($configPath), true) ?: []) : [];

        if (!empty($validated['brand_title'])) {
            $current['brand_title'] = trim($validated['brand_title']);
        }

        if ($request->hasFile('logo')) {
            $dir = public_path('uploads');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            foreach (glob($dir . '/branch-logo.*') ?: [] as $old) {
                @unlink($old);
            }
            $ext = strtolower($request->file('logo')->getClientOriginalExtension() ?: 'png');
            $filename = 'branch-logo.' . $ext;
            $request->file('logo')->move($dir, $filename);
            $current['logo_file'] = $filename;
        }

        $current['updated_at'] = time();
        file_put_contents($configPath, json_encode($current, JSON_PRETTY_PRINT));

        return response()->json([
            'message'  => 'Branch branding updated successfully.',
            'branding' => BranchBranding::get(),
        ]);
    }

    public function resetBranding()
    {
        $actor = $this->currentUser();
        $this->ensureManagementAll($actor);

        foreach (glob(public_path('uploads/branch-logo.*')) ?: [] as $old) {
            @unlink($old);
        }
        if (is_file(BranchBranding::configPath())) {
            @unlink(BranchBranding::configPath());
        }

        return response()->json([
            'message'  => 'Branch branding reset to default.',
            'branding' => BranchBranding::get(),
        ]);
    }

    // ==================== 8. MEMBER TIERS (Management CRUD, Outlet Manager View-Only) ====================
    public function listMemberTiers()
    {
        $user = $this->currentUser();
        $this->ensureStaff($user);
        $custId = (int) ($user->CustID ?: 29);

        $tiers = DB::table('cld_membertype')
            ->where('CustID', $custId)
            ->orderBy('TierLevel')
            ->orderBy('ID')
            ->get([
                'ID', 'Name', 'TierLevel', 'EarnMultiplier', 'PointValue', 'RPointValue',
                'MinTrans', 'UpgradeMinSpend', 'UpgradeMinPoint', 'TierPeriodMonths',
                'MembershipFee', 'ValidMonths', 'IsActive',
            ]);

        return response()->json([
            'can_edit' => $user->isManagementAll() || $user->isManagementLimited(),
            'tiers'    => $tiers,
        ]);
    }

    public function storeMemberTier(Request $request)
    {
        $user = $this->currentUser();
        $this->ensureManagement($user);
        $custId = (int) ($user->CustID ?: 29);

        $v = $request->validate([
            'name'              => 'required|string|max:30',
            'tier_level'        => 'required|integer|min:1|max:99',
            'earn_multiplier'   => 'required|numeric|min:0.1|max:50',
            'point_value'       => 'required|numeric|min:0',
            'r_point_value'     => 'nullable|numeric|min:0',
            'min_trans'         => 'nullable|numeric|min:0',
            'upgrade_min_spend' => 'nullable|numeric|min:0',
            'upgrade_min_point' => 'nullable|numeric|min:0',
            'membership_fee'    => 'nullable|numeric|min:0',
            'valid_months'      => 'nullable|integer|min:1|max:240',
            'is_active'         => 'required|boolean',
        ]);

        $nextId = DB::transaction(function () use ($custId, $v) {
            $maxId = (int) DB::table('cld_membertype')->where('CustID', $custId)->lockForUpdate()->max('ID');
            $nextId = $maxId + 1;

            DB::table('cld_membertype')->insert([
                'ID'               => $nextId,
                'CustID'           => $custId,
                'Name'             => trim($v['name']),
                'TierLevel'        => (int) $v['tier_level'],
                'EarnMultiplier'   => (float) $v['earn_multiplier'],
                'PointValue'       => (float) $v['point_value'],
                'RPointValue'      => isset($v['r_point_value']) ? (float) $v['r_point_value'] : null,
                'MinTrans'         => (float) ($v['min_trans'] ?? 0),
                'UpgradeMinSpend'  => isset($v['upgrade_min_spend']) ? (float) $v['upgrade_min_spend'] : null,
                'UpgradeMinPoint'  => isset($v['upgrade_min_point']) ? (float) $v['upgrade_min_point'] : null,
                'MembershipFee'    => (float) ($v['membership_fee'] ?? 0),
                'ValidMonths'      => isset($v['valid_months']) ? (int) $v['valid_months'] : null,
                'IsActive'         => $v['is_active'] ? 1 : 0,
                'posTypeid'        => 10,
            ]);

            return $nextId;
        });

        $this->recordAudit($user, 'CREATE_TIER', 'cld_membertype', (string) $nextId, "Created tier '{$v['name']}'", $v);
        return response()->json(['message' => "Member Tier '{$v['name']}' (#{$nextId}) created.", 'id' => $nextId], 201);
    }

    public function updateMemberTier(Request $request, int $id)
    {
        $user = $this->currentUser();
        $this->ensureManagement($user);
        $custId = (int) ($user->CustID ?: 29);

        $exists = DB::table('cld_membertype')->where('ID', $id)->where('CustID', $custId)->exists();
        if (!$exists) {
            return response()->json(['error' => 'Member Tier not found.'], 404);
        }

        $v = $request->validate([
            'name'              => 'required|string|max:30',
            'tier_level'        => 'required|integer|min:1|max:99',
            'earn_multiplier'   => 'required|numeric|min:0.1|max:50',
            'point_value'       => 'required|numeric|min:0',
            'r_point_value'     => 'nullable|numeric|min:0',
            'min_trans'         => 'nullable|numeric|min:0',
            'upgrade_min_spend' => 'nullable|numeric|min:0',
            'upgrade_min_point' => 'nullable|numeric|min:0',
            'membership_fee'    => 'nullable|numeric|min:0',
            'valid_months'      => 'nullable|integer|min:1|max:240',
            'is_active'         => 'required|boolean',
        ]);

        DB::table('cld_membertype')->where('ID', $id)->where('CustID', $custId)->update([
            'Name'             => trim($v['name']),
            'TierLevel'        => (int) $v['tier_level'],
            'EarnMultiplier'   => (float) $v['earn_multiplier'],
            'PointValue'       => (float) $v['point_value'],
            'RPointValue'      => isset($v['r_point_value']) ? (float) $v['r_point_value'] : null,
            'MinTrans'         => (float) ($v['min_trans'] ?? 0),
            'UpgradeMinSpend'  => isset($v['upgrade_min_spend']) ? (float) $v['upgrade_min_spend'] : null,
            'UpgradeMinPoint'  => isset($v['upgrade_min_point']) ? (float) $v['upgrade_min_point'] : null,
            'MembershipFee'    => (float) ($v['membership_fee'] ?? 0),
            'ValidMonths'      => isset($v['valid_months']) ? (int) $v['valid_months'] : null,
            'IsActive'         => $v['is_active'] ? 1 : 0,
        ]);

        return response()->json(['message' => "Member Tier '{$v['name']}' updated."]);
    }

    public function deleteMemberTier(int $id)
    {
        $user = $this->currentUser();
        $this->ensureManagement($user);
        $custId = (int) ($user->CustID ?: 29);

        $inUse = DB::table('cld_member')->where('MemberTypeID', $id)->where('IsDeleted', 0)->exists();
        if ($inUse) {
            return response()->json(['error' => 'Cannot delete tier: it is currently assigned to active members.'], 422);
        }

        $deleted = DB::table('cld_membertype')->where('ID', $id)->where('CustID', $custId)->delete();
        if (!$deleted) {
            return response()->json(['error' => 'Member Tier not found.'], 404);
        }

        return response()->json(['message' => "Member Tier #{$id} deleted."]);
    }

    // ==================== 9. MEMBERSHIP EXECUTIVE DASHBOARD (MembershipDashboard.aspx) ====================
    private function computeBirthdayOffsetFromYesterday(string $dobRaw): int
    {
        $dob       = Carbon::parse($dobRaw)->startOfDay();
        $today     = Carbon::today();
        $yesterday = $today->copy()->subDay();

        $makeDate = function (int $year) use ($dob): Carbon {
            $daysInMonth = Carbon::create($year, $dob->month, 1)->daysInMonth;
            return Carbon::create($year, $dob->month, min($dob->day, $daysInMonth))->startOfDay();
        };

        $candidate = $makeDate($yesterday->year);
        if ($candidate->lt($yesterday)) {
            $candidate = $makeDate($yesterday->year + 1);
        }

        return (int) $today->diffInDays($candidate, false);
    }

    public function executiveDashboard(Request $request)
    {
        $user = $this->currentUser();
        $this->ensureStaff($user);

        $custId         = (int) ($user->CustID ?: 29);
        $allowedIds     = $user->allowedOutletIds();
        $canViewRevenue = $user->canViewRevenue();
        $outletId       = (int) $request->query('outlet_id', 0);
        $topLimit       = min(max((int) $request->query('top_limit', 10), 1), 100);

        if ($outletId > 0) {
            $this->assertOutletAllowed($user, $outletId);
        }

        $dFrom = Carbon::parse($request->query('date_from', Carbon::today()->subDays(29)->format('Y-m-d')))->startOfDay();
        $dTo   = Carbon::parse($request->query('date_to', Carbon::today()->format('Y-m-d')))->startOfDay();
        if ($dTo->lt($dFrom)) {
            [$dFrom, $dTo] = [$dTo, $dFrom];
        }
        $fromDate = $dFrom->format('Y-m-d');
        $toDate   = $dTo->format('Y-m-d');

        // 1. Birthdays (H-1 to H+7, fallback up to 100 valid DOB members)
        $mmddKeys = [];
        for ($off = -1; $off <= 7; $off++) {
            $mmddKeys[] = Carbon::today()->addDays($off)->format('m-d');
        }
        $mmddKeys = array_values(array_unique($mmddKeys));

        $bdayRows = DB::table('cld_member as m')
            ->where('m.IsDeleted', 0)
            ->whereNotNull('m.DOB')
            ->where('m.DOB', '>', '1900-01-01')
            ->where(fn ($w) => $w->where('m.CustID', $custId)->orWhereRaw('? = 0', [$custId]))
            ->whereRaw("DATE_FORMAT(m.DOB, '%m-%d') IN (" . implode(',', array_fill(0, count($mmddKeys), '?')) . ")", $mmddKeys)
            ->get(['m.Number', 'm.Name', DB::raw("IFNULL(m.MobileNo, '') as MobileNo"), 'm.DOB']);

        $windowCount = $bdayRows->count();

        if ($bdayRows->count() < 5) {
            $bdayRows = DB::table('cld_member as m')
                ->where('m.IsDeleted', 0)
                ->whereNotNull('m.DOB')
                ->where('m.DOB', '>', '1900-01-01')
                ->where(fn ($w) => $w->where('m.CustID', $custId)->orWhereRaw('? = 0', [$custId]))
                ->get(['m.Number', 'm.Name', DB::raw("IFNULL(m.MobileNo, '') as MobileNo"), 'm.DOB']);
        }

        $todayCount = 0;
        $bdayWithOffset = $bdayRows->map(function ($r) use (&$todayCount) {
            $off = $this->computeBirthdayOffsetFromYesterday((string) $r->DOB);
            if ($off === 0) {
                $todayCount++;
            }
            $r->DayOffset = $off;
            return $r;
        })->sort(function ($a, $b) {
            return $a->DayOffset <=> $b->DayOffset ?: strcmp((string) $a->Name, (string) $b->Name);
        })->take(100)->values();

        $statsMap = [];
        $bdayNumbers = $bdayWithOffset->pluck('Number')->filter()->unique()->values()->all();
        if (!empty($bdayNumbers)) {
            $statsQuery = DB::table('cld_salesmaster as sm')
                ->where('sm.flag', 1)
                ->where(fn ($w) => $w->where('sm.CustID', $custId)->orWhereRaw('? = 0', [$custId]))
                ->whereIn('sm.MemberNo', $bdayNumbers);

            if ($allowedIds !== null) $statsQuery->whereIn('sm.olId', empty($allowedIds) ? [-1] : $allowedIds);
            if ($outletId > 0) $statsQuery->where('sm.olId', $outletId);

            foreach ($statsQuery->groupBy('sm.MemberNo')->selectRaw('sm.MemberNo, COUNT(*) as TransCount, IFNULL(SUM(sm.Total), 0) as TotalSpend')->get() as $s) {
                $statsMap[strtolower(trim((string) $s->MemberNo))] = $s;
            }
        }

        $birthdays = $bdayWithOffset->map(function ($r) use ($statsMap, $canViewRevenue) {
            $key   = strtolower(trim((string) $r->Number));
            $tx    = isset($statsMap[$key]) ? (int) $statsMap[$key]->TransCount : 0;
            $spend = isset($statsMap[$key]) ? (float) $statsMap[$key]->TotalSpend : 0.0;

            $tier = 'Regular';
            if ($spend >= 5000000 || $tx >= 10) $tier = 'VIP';
            elseif ($spend >= 1500000 || $tx >= 4) $tier = 'Potential';

            return [
                'number'      => $r->Number,
                'name'        => $r->Name,
                'mobile_no'   => $r->MobileNo,
                'dob_text'    => Carbon::parse($r->DOB)->format('d M Y'),
                'day_offset'  => $r->DayOffset,
                'trans_count' => $tx,
                'total_spend' => $canViewRevenue ? $spend : null,
                'promo_tier'  => $tier,
            ];
        })->sort(function ($a, $b) {
            return $a['day_offset'] <=> $b['day_offset']
                ?: (($b['total_spend'] ?? 0) <=> ($a['total_spend'] ?? 0))
                ?: ($b['trans_count'] <=> $a['trans_count']);
        })->values();

        // 2. Top Rankings (Selected Period)
        $rankBase = DB::table('cld_salesmaster as sm')
            ->join('cld_member as m', function ($j) {
                $j->on('m.Number', '=', 'sm.MemberNo')
                  ->on('m.CustID', '=', 'sm.CustID')
                  ->where('m.IsDeleted', '=', 0);
            })
            ->where('sm.flag', 1)
            ->where('sm.MemberNo', '<>', '')
            ->where('sm.BusiDate', '>=', $fromDate)
            ->whereRaw('sm.BusiDate < DATE_ADD(?, INTERVAL 1 DAY)', [$toDate])
            ->where(fn ($w) => $w->where('sm.CustID', $custId)->orWhereRaw('? = 0', [$custId]));

        if ($allowedIds !== null) $rankBase->whereIn('sm.olId', empty($allowedIds) ? [-1] : $allowedIds);
        if ($outletId > 0) $rankBase->where('sm.olId', $outletId);

        $topSpend = (clone $rankBase)
            ->groupBy('m.Number', 'm.Name')
            ->selectRaw('m.Number, m.Name, COUNT(*) as TransCount, IFNULL(SUM(sm.Total), 0) as TotalSpend')
            ->orderByDesc('TotalSpend')
            ->orderByDesc('TransCount')
            ->limit($topLimit)
            ->get();

        $topQty = (clone $rankBase)
            ->groupBy('m.Number', 'm.Name')
            ->selectRaw('m.Number, m.Name, COUNT(*) as TransCount, IFNULL(SUM(sm.Total), 0) as TotalSpend')
            ->orderByDesc('TransCount')
            ->orderByDesc('TotalSpend')
            ->limit($topLimit)
            ->get();

        // 3. Active Members (Selected Period)
        $activeRows = (clone $rankBase)
            ->groupBy('m.Number', 'm.Name', 'm.MobileNo', 'm.Email')
            ->selectRaw("m.Number, m.Name, IFNULL(m.MobileNo, '') as MobileNo, IFNULL(m.Email, '') as Email, COUNT(*) as TransCount, IFNULL(SUM(sm.Total), 0) as TotalSpend, MAX(sm.TransDate) as LastTransDate")
            ->orderByDesc('LastTransDate')
            ->get();

        $activeRevenue = (float) $activeRows->sum('TotalSpend');

        if (!$canViewRevenue) {
            $topSpend   = $topSpend->map(fn ($r) => (object) ['Number' => $r->Number, 'Name' => $r->Name, 'TransCount' => $r->TransCount, 'TotalSpend' => null]);
            $topQty     = $topQty->map(fn ($r) => (object) ['Number' => $r->Number, 'Name' => $r->Name, 'TransCount' => $r->TransCount, 'TotalSpend' => null]);
            $activeRows = $activeRows->map(fn ($r) => (object) ['Number' => $r->Number, 'Name' => $r->Name, 'MobileNo' => $r->MobileNo, 'Email' => $r->Email, 'TransCount' => $r->TransCount, 'TotalSpend' => null, 'LastTransDate' => $r->LastTransDate]);
        }

        // 4. P1-1 Trend Charts (Daily Member Revenue & Visits + Daily Points Earned vs Redeemed)
        $dailySales = (clone $rankBase)
            ->groupByRaw('DATE(sm.BusiDate)')
            ->selectRaw('DATE(sm.BusiDate) as dt, COUNT(*) as visits, IFNULL(SUM(sm.Total), 0) as revenue')
            ->orderBy('dt')
            ->get()
            ->map(fn ($r) => [
                'date'    => Carbon::parse($r->dt)->format('d M'),
                'visits'  => (int) $r->visits,
                'revenue' => $canViewRevenue ? (float) $r->revenue : null,
            ])->values();

        $allowedOutletCodes = $allowedIds !== null
            ? DB::table('cld_outlet')->whereIn('ID', empty($allowedIds) ? [-1] : $allowedIds)->pluck('Kode')->all()
            : null;
        $selectedOutletCode = $outletId > 0 ? DB::table('cld_outlet')->where('ID', $outletId)->value('Kode') : null;

        $ptsQ = DB::table('cld_memberpoint as p')
            ->where('p.Busidate', '>=', $fromDate)
            ->whereRaw('p.Busidate < DATE_ADD(?, INTERVAL 1 DAY)', [$toDate])
            ->where(fn ($w) => $w->where('p.CustID', $custId)->orWhereRaw('? = 0', [$custId]));
        if ($allowedOutletCodes !== null) $ptsQ->whereIn('p.OlNumber', empty($allowedOutletCodes) ? ['__NONE__'] : $allowedOutletCodes);
        if ($selectedOutletCode) $ptsQ->where('p.OlNumber', $selectedOutletCode);

        $dailyPoints = $ptsQ->groupByRaw('DATE(p.Busidate)')
            ->selectRaw('DATE(p.Busidate) as dt, SUM(CASE WHEN p.PointGet > 0 THEN p.PointGet ELSE 0 END) as earned, SUM(CASE WHEN p.PointGet < 0 THEN ABS(p.PointGet) ELSE 0 END) as redeemed')
            ->orderBy('dt')
            ->get()
            ->map(fn ($r) => [
                'date'     => Carbon::parse($r->dt)->format('d M'),
                'earned'   => round((float) $r->earned, 2),
                'redeemed' => round((float) $r->redeemed, 2),
            ])->values();

        // 5. P1-2 Point Liability & VIP Retention Watchlist
        $liabQ = DB::table('cld_member as m')
            ->where('m.IsDeleted', 0)
            ->where(fn ($w) => $w->where('m.CustID', $custId)->orWhereRaw('? = 0', [$custId]));
        if ($allowedIds !== null) $liabQ->whereIn('m.OutletID', empty($allowedIds) ? [-1] : $allowedIds);
        if ($outletId > 0) $liabQ->where('m.OutletID', $outletId);
        $totalOutstandingPoints = round((float) $liabQ->sum('m.Points'), 2);

        $defaultRVal = (float) (DB::table('cld_pointsetting')
            ->where('CustID', $custId)
            ->where('IsActive', 1)
            ->value('RPointValue')
            ?? DB::table('cld_membertype')->where('CustID', $custId)->value('RPointValue')
            ?? 1);

        $vipQ = DB::table('cld_salesmaster as sm')
            ->join('cld_member as m', function ($j) {
                $j->on('m.Number', '=', 'sm.MemberNo')
                  ->on('m.CustID', '=', 'sm.CustID')
                  ->where('m.IsDeleted', '=', 0);
            })
            ->where('sm.flag', 1)
            ->where('sm.MemberNo', '<>', '')
            ->where(fn ($w) => $w->where('sm.CustID', $custId)->orWhereRaw('? = 0', [$custId]));
        if ($allowedIds !== null) $vipQ->whereIn('sm.olId', empty($allowedIds) ? [-1] : $allowedIds);
        if ($outletId > 0) $vipQ->where('sm.olId', $outletId);

        $vipWatchlist = $vipQ->groupBy('m.Number', 'm.Name', 'm.MobileNo', 'm.Email')
            ->selectRaw("m.Number, m.Name, IFNULL(m.MobileNo, '') as MobileNo, IFNULL(m.Email, '') as Email, COUNT(*) as TransCount, IFNULL(SUM(sm.Total), 0) as TotalSpend, MAX(sm.TransDate) as LastTransDate, DATEDIFF(CURDATE(), DATE(MAX(sm.TransDate))) as DaysSinceVisit")
            ->havingRaw('(SUM(sm.Total) >= 5000000 OR COUNT(*) >= 10) AND MAX(sm.TransDate) < DATE_SUB(NOW(), INTERVAL 30 DAY)')
            ->orderByDesc('TotalSpend')
            ->limit(20)
            ->get()
            ->map(function ($r) use ($canViewRevenue) {
                return [
                    'Number'         => $r->Number,
                    'Name'           => $r->Name,
                    'MobileNo'       => $r->MobileNo,
                    'Email'          => $r->Email,
                    'TransCount'     => (int) $r->TransCount,
                    'TotalSpend'     => $canViewRevenue ? (float) $r->TotalSpend : null,
                    'LastTransDate'  => $r->LastTransDate ? Carbon::parse($r->LastTransDate)->format('d M Y') : '-',
                    'DaysSinceVisit' => (int) $r->DaysSinceVisit,
                ];
            })->values();

        return response()->json([
            'today_label'      => Carbon::today()->format('d M Y'),
            'date_from'        => $fromDate,
            'date_to'          => $toDate,
            'can_view_revenue' => $canViewRevenue,
            'kpi'              => [
                'bday_window_count' => $windowCount,
                'bday_today_count'  => $todayCount,
                'top_spend_val'     => $canViewRevenue ? (float) ($topSpend->first()->TotalSpend ?? 0) : null,
                'top_spend_name'    => $topSpend->first()->Name ?? '-',
                'top_qty_val'       => (int) ($topQty->first()->TransCount ?? 0),
                'top_qty_name'      => $topQty->first()->Name ?? '-',
                'active_count'      => $activeRows->count(),
                'active_revenue'    => $canViewRevenue ? $activeRevenue : null,
            ],
            'point_liability'  => [
                'total_points'     => $totalOutstandingPoints,
                'redeem_value'     => $canViewRevenue ? $defaultRVal : null,
                'estimated_rp'     => $canViewRevenue ? round($totalOutstandingPoints * $defaultRVal, 2) : null,
            ],
            'vip_watchlist'    => $vipWatchlist,
            'charts'           => [
                'daily_sales'  => $dailySales,
                'daily_points' => $dailyPoints,
            ],
            'birthdays'        => $birthdays,
            'top_spend'        => $topSpend,
            'top_qty'          => $topQty,
            'active_members'   => $activeRows,
        ]);
    }

    public function executiveMemberHistory(string $memberNo)
    {
        $user = $this->currentUser();
        $this->ensureStaff($user);

        $custId         = (int) ($user->CustID ?: 29);
        $allowedIds     = $user->allowedOutletIds();
        $canViewRevenue = $user->canViewRevenue();
        $memberNo       = trim($memberNo);

        $member = DB::table('cld_member as m')
            ->where('m.IsDeleted', 0)
            ->where('m.Number', $memberNo)
            ->where(fn ($w) => $w->where('m.CustID', $custId)->orWhereRaw('? = 0', [$custId]))
            ->first(['m.Number', 'm.Name', 'm.MobileNo', 'm.Email', 'm.DOB', 'm.Points', 'm.OutletID']);

        if (!$member) {
            return response()->json(['error' => 'Member record not found.'], 404);
        }

        $statsQ = DB::table('cld_salesmaster as sm')
            ->where('sm.flag', 1)
            ->where('sm.MemberNo', $memberNo)
            ->where(fn ($w) => $w->where('sm.CustID', $custId)->orWhereRaw('? = 0', [$custId]));

        if ($allowedIds !== null) $statsQ->whereIn('sm.olId', empty($allowedIds) ? [-1] : $allowedIds);

        $stats = (clone $statsQ)->selectRaw('COUNT(*) as TransCount, IFNULL(SUM(sm.Total), 0) as TotalSpend')->first();
        $totalTrans = (int) ($stats->TransCount ?? 0);
        $totalSpend = (float) ($stats->TotalSpend ?? 0);
        $avgSpend   = $totalTrans > 0 ? ($totalSpend / $totalTrans) : 0.0;

        $favQ = DB::table('cld_salesdetail as sd')
            ->join('cld_salesmaster as sm', function ($j) {
                $j->on('sm.Number', '=', 'sd.smNo')
                  ->on('sm.olId', '=', 'sd.Outletid')
                  ->on('sm.CustID', '=', 'sd.CustID');
            })
            ->where('sm.flag', 1)
            ->where('sd.flag', 1)
            ->where('sd.Price', '>=', 0)
            ->where('sd.Subtotal', '>=', 0)
            ->where('sm.MemberNo', $memberNo)
            ->where(fn ($w) => $w->where('sm.CustID', $custId)->orWhereRaw('? = 0', [$custId]));

        if ($allowedIds !== null) $favQ->whereIn('sd.Outletid', empty($allowedIds) ? [-1] : $allowedIds);

        $favoriteItems = $favQ->groupBy('sd.ItemName')
            ->selectRaw('sd.ItemName, IFNULL(SUM(sd.Qty), 0) as TotalQty')
            ->orderByDesc('TotalQty')
            ->limit(5)
            ->get();

        $txQ = (clone $statsQ)
            ->select(['sm.Number as SalesNo', 'sm.TransDate', DB::raw("IFNULL(sm.olName, '') as OutletName"), DB::raw("IFNULL(sm.PayNm, '') as PayNm"), DB::raw("IFNULL(sm.Total, 0) as Total")])
            ->orderByDesc('sm.TransDate')
            ->limit(50)
            ->get()
            ->map(function ($t) use ($canViewRevenue) {
                return [
                    'SalesNo'    => $t->SalesNo,
                    'TransDate'  => $t->TransDate ? Carbon::parse($t->TransDate)->format('d M Y H:i') : '-',
                    'OutletName' => $t->OutletName,
                    'PayNm'      => $t->PayNm,
                    'Total'      => $canViewRevenue ? (float) $t->Total : null,
                ];
            });

        $dobText = '-';
        if (!empty($member->DOB) && Carbon::parse($member->DOB)->year > 1900) {
            $dobText = Carbon::parse($member->DOB)->format('d M Y');
        }

        return response()->json([
            'can_view_revenue' => $canViewRevenue,
            'member_no'        => $member->Number,
            'member_name'      => $member->Name,
            'mobile_no'        => $member->MobileNo ?: '-',
            'email'            => $member->Email ?: '-',
            'dob_text'         => $dobText,
            'points'           => (float) $member->Points,
            'total_trans'      => $totalTrans,
            'total_spend'      => $canViewRevenue ? $totalSpend : null,
            'avg_spend'        => $canViewRevenue ? $avgSpend : null,
            'favorite_items'   => $favoriteItems,
            'transactions'     => $txQ,
        ]);
    }

    public function sendPromoEmail(Request $request)
    {
        $user = $this->currentUser();
        $this->ensureStaff($user);

        $v = $request->validate([
            'to_email'   => 'required|string|max:500',
            'subject'    => 'required|string|max:200',
            'body'       => 'required|string|max:10000',
            'attachment' => 'nullable|file|max:5120',
        ]);

        $emails = array_values(array_filter(array_map('trim', preg_split('/[,;]+/', $v['to_email']) ?: []), fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL)));
        if (empty($emails)) {
            return response()->json(['error' => 'No valid recipient email address provided.'], 422);
        }

        $htmlBody = nl2br(e($v['body']));
        $file     = $request->file('attachment');

        try {
            Mail::html($htmlBody, function ($message) use ($emails, $v, $file) {
                $message->to($emails)->subject($v['subject']);
                if ($file) {
                    $message->attach($file->getRealPath(), [
                        'as'   => $file->getClientOriginalName(),
                        'mime' => $file->getMimeType(),
                    ]);
                }
            });
            $this->recordAudit($user, 'SEND_PROMO_EMAIL', 'promo_email', implode(',', $emails), "Sent promo email '{$v['subject']}'");
            return response()->json(['message' => 'Promo email sent successfully!']);
        } catch (\Throwable $e) {
            $code = PortalErrorLogger::capture($e, 'BranchDashboardController::sendPromoEmail', $request);
            return response()->json([
                'error'      => "Failed to send promo email ({$code}): " . $e->getMessage(),
                'error_code' => $code,
            ], 500);
        }
    }

    // ==================== 10. PORTAL AUDIT & ERROR LOGS (management_all ONLY) ====================
    public function listAuditLogs()
    {
        $actor = $this->currentUser();
        $this->ensureManagementAll($actor);

        $logs = DB::table('cld_portal_audit')
            ->orderByDesc('id')
            ->limit(200)
            ->get(['id', 'actor_usr', 'actor_role', 'action', 'target_type', 'target_id', 'summary', 'ip_address', 'created_at']);

        return response()->json(['logs' => $logs]);
    }

    public function listErrorLogs()
    {
        $actor = $this->currentUser();
        $this->ensureManagementAll($actor);

        $logs = DB::table('cld_portal_error_log')
            ->orderByDesc('id')
            ->limit(150)
            ->get(['id', 'error_code', 'context', 'actor_usr', 'http_method', 'url', 'exception_class', 'message', 'file_line', 'stack_trace', 'ip_address', 'created_at']);

        return response()->json(['logs' => $logs]);
    }

    // ==================== 11. P1-3 NATIVE EXCEL (.XLSX) EXPORTS ====================
    private function streamXlsx(string $filename, array $headers, array $dataRows)
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'xlsx_');
        $writer  = new Writer();
        $writer->openToFile($tmpPath);

        $headerStyle = (new Style())->setFontBold();
        $writer->addRow(Row::fromValues($headers, $headerStyle));

        foreach ($dataRows as $r) {
            $writer->addRow(Row::fromValues(array_values((array) $r)));
        }
        $writer->close();

        return response()->download($tmpPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function exportMembersXlsx(Request $request)
    {
        $user = $this->currentUser();
        $this->ensureStaff($user);
        $allowedIds = $user->allowedOutletIds();
        $q          = trim((string) $request->query('q', ''));
        $outletId   = (int) $request->query('outlet_id', 0);

        $query = DB::table('cld_member as m')
            ->leftJoin('cld_outlet as o', 'o.ID', '=', 'm.OutletID')
            ->leftJoin('cld_membertype as mt', 'mt.ID', '=', 'm.MemberTypeID')
            ->where('m.IsDeleted', 0);

        if ($allowedIds !== null) $query->whereIn('m.OutletID', empty($allowedIds) ? [-1] : $allowedIds);
        if ($outletId > 0) {
            $this->assertOutletAllowed($user, $outletId);
            $query->where('m.OutletID', $outletId);
        }
        if ($q !== '') {
            $like = '%' . $q . '%';
            $query->where(function ($sub) use ($like) {
                $sub->where('m.Number', 'LIKE', $like)
                    ->orWhere('m.Name', 'LIKE', $like)
                    ->orWhere('m.MobileNo', 'LIKE', $like)
                    ->orWhere('m.Email', 'LIKE', $like);
            });
        }

        $rows = $query->select([
            'm.Number', 'm.Name', 'm.MobileNo', 'm.Email', 'm.Sex', 'm.Address',
            'm.JoinDate', 'm.Points', 'mt.Name as TierName', 'o.Kode as OutletCode', 'o.Nama as OutletName',
        ])->orderByDesc('m.ID')->limit(10000)->get()->map(fn ($r) => [
            $r->Number, $r->Name, $r->MobileNo, $r->Email, $r->Sex, $r->Address,
            $r->JoinDate, (float) $r->Points, $r->TierName, $r->OutletCode, $r->OutletName,
        ])->all();

        $headers = ['Member No', 'Name', 'Mobile No', 'Email', 'Gender', 'Address', 'Join Date', 'Points', 'Tier', 'Outlet Code', 'Outlet Name'];
        return $this->streamXlsx('members-export-' . now()->format('Ymd-His') . '.xlsx', $headers, $rows);
    }

    public function exportReportXlsx(Request $request)
    {
        $jsonResp = $this->memberReport($request);
        $data     = $jsonResp->getData(true);
        $rows     = $data['rows'] ?? [];
        $rptType  = $data['report_type'] ?? 'report';

        if (empty($rows)) {
            return $this->streamXlsx("branch-report-{$rptType}.xlsx", ['Notice'], [['No data found in selected range.']]);
        }

        $headers = array_keys($rows[0]);
        $dataRows = array_map(fn ($r) => array_map(fn ($v) => is_numeric($v) ? (float) $v : ($v ?? ''), array_values($r)), $rows);

        return $this->streamXlsx("branch-report-{$rptType}-" . now()->format('Ymd-His') . '.xlsx', $headers, $dataRows);
    }
}
