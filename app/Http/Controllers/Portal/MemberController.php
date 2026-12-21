<?php

namespace App\Http\Controllers\Portal;

use App\Services\ExcelExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MemberController extends BasePortalController
{
    private function buildFilteredQuery(Request $request, $user)
    {
        $allowedIds = $user->allowedOutletIds();
        $q          = trim((string) $request->query('q', ''));
        $outletId   = (int) $request->query('outlet_id', 0);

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

        return $query;
    }

    public function listMembers(Request $request)
    {
        $user    = $this->currentUser();
        $perPage = min(max((int) $request->query('per_page', 25), 5), 100);
        $page    = max((int) $request->query('page', 1), 1);

        $query = $this->buildFilteredQuery($request, $user);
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

        $rows = $this->buildFilteredQuery($request, $user)->select([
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

    public function exportMembersXlsx(Request $request)
    {
        $user = $this->currentUser();
        $this->ensureStaff($user);

        $rows = $this->buildFilteredQuery($request, $user)->select([
            'm.Number', 'm.Name', 'm.MobileNo', 'm.Email', 'm.Sex', 'm.Address',
            'm.JoinDate', 'm.Points', 'mt.Name as TierName', 'o.Kode as OutletCode', 'o.Nama as OutletName',
        ])->orderByDesc('m.ID')->limit(10000)->get()->map(fn ($r) => [
            $r->Number, $r->Name, $r->MobileNo, $r->Email, $r->Sex, $r->Address,
            $r->JoinDate, (float) $r->Points, $r->TierName, $r->OutletCode, $r->OutletName,
        ])->all();

        $headers = ['Member No', 'Name', 'Mobile No', 'Email', 'Gender', 'Address', 'Join Date', 'Points', 'Tier', 'Outlet Code', 'Outlet Name'];
        return ExcelExportService::download('members-export-' . now()->format('Ymd-His') . '.xlsx', $headers, $rows);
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
            $this->recordAudit($user, 'UPDATE_MEMBER', 'cld_member', $memberNo, "Updated member {$memberNo}");
            return response()->json(['message' => "Member {$memberNo} updated successfully."]);
        }

        $memberNo = DB::transaction(function () use ($custId, $outletId, $memberNo, $email, $validated) {
            $newId = ((int) DB::table('cld_member')->lockForUpdate()->max('ID')) + 1;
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
            return $memberNo;
        });

        $this->recordAudit($user, 'CREATE_MEMBER', 'cld_member', $memberNo, "Registered new member {$memberNo}");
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
        $this->recordAudit($user, 'DELETE_MEMBER', 'cld_member', $memberNo, "Deactivated member {$memberNo}");
        return response()->json(['message' => "Member {$memberNo} deactivated (soft-deleted)."]);
    }

    public function memberHistory(string $memberNo)
    {
        $user = $this->currentUser();
        if ($user->isMemberRole() && strcasecmp((string) $user->member_no, $memberNo) !== 0) {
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
}
