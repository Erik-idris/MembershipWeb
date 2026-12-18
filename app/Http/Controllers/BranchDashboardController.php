<?php

namespace App\Http\Controllers;

use App\Models\BranchUser;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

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

        return view('dashboard', [
            'user'       => $user,
            'branchInfo' => $branchInfo,
            'outlets'    => $this->getAccessibleOutlets($user),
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

        if ($validated['deactivate_other_tier'] ?? true) {
            DB::table('cld_pointrule')
                ->where('CustID', $custId)
                ->where('MemberTypeID', $mtId)
                ->where('TriggerEvent', 'PURCHASE')
                ->update(['IsActive' => 0]);
        }

        if ($validated['preset_type'] === 'nominal') {
            $step = (float) $validated['spend_step'];
            $pts  = (float) $validated['point_per_step'];
            $ruleName = substr("{$tierNm} - Rp " . number_format($step, 0, ',', '.') . " = {$pts} Pt", 0, 60);
            $payload = [
                'CustID' => $custId, 'MemberTypeID' => $mtId, 'RuleName' => $ruleName,
                'TriggerEvent' => 'PURCHASE', 'CalcType' => 'PER_STEP',
                'BaseAmount' => $validated['base_amount'] ?? 'AFTER_DISCOUNT',
                'EarnPercent' => 0, 'SpendStep' => $step, 'PointPerStep' => $pts,
                'FixedPoint' => 0, 'Multiplier' => 1, 'MinTrans' => (float) ($validated['min_trans'] ?? $step),
                'RoundingMode' => 'FLOOR', 'ScopeType' => 'ALL', 'Priority' => 10,
                'StackMode' => 'STACK', 'ApplyTierMultiplier' => 1, 'IsActive' => 1,
            ];
        } else {
            $pct  = (float) $validated['earn_percent'];
            $base = $validated['base_amount'] ?? 'SUBTOTAL';
            $ruleName = substr("{$tierNm} - {$pct}% of {$base}", 0, 60);
            $payload = [
                'CustID' => $custId, 'MemberTypeID' => $mtId, 'RuleName' => $ruleName,
                'TriggerEvent' => 'PURCHASE', 'CalcType' => 'PERCENT',
                'BaseAmount' => $base, 'EarnPercent' => $pct, 'SpendStep' => 0,
                'PointPerStep' => 0, 'FixedPoint' => 0, 'Multiplier' => 1,
                'MinTrans' => (float) ($validated['min_trans'] ?? 0),
                'RoundingMode' => 'FLOOR', 'ScopeType' => 'ALL', 'Priority' => 10,
                'StackMode' => 'STACK', 'ApplyTierMultiplier' => 1, 'IsActive' => 1,
            ];
        }

        $ruleId = DB::table('cld_pointrule')->insertGetId($payload);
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

        return response()->json(['message' => 'Rule status updated.', 'is_active' => $next]);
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
        $memberNo   = trim((string) $request->query('member_no', ''));
        $reportType = (string) $request->query('report_type', 'detail');

        if ($outletId > 0) {
            $this->assertOutletAllowed($user, $outletId);
        }

        $fromTs = Carbon::parse($dateFrom)->startOfDay()->format('Y-m-d H:i:s');
        $toTs   = Carbon::parse($dateTo)->endOfDay()->format('Y-m-d H:i:s');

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

        $user->is_active = false;
        $user->save();
        $user->delete(); // sets deleted_at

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

        return response()->json(['message' => "User '{$user->Usr}' restored & reactivated."]);
    }
}
