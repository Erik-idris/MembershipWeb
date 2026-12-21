<?php

namespace App\Http\Controllers\Portal;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MemberTierController extends BasePortalController
{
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
            $maxId  = (int) DB::table('cld_membertype')->where('CustID', $custId)->lockForUpdate()->max('ID');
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

        $this->recordAudit($user, 'UPDATE_TIER', 'cld_membertype', (string) $id, "Updated tier '{$v['name']}'", $v);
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

        $this->recordAudit($user, 'DELETE_TIER', 'cld_membertype', (string) $id, "Deleted tier #{$id}");
        return response()->json(['message' => "Member Tier #{$id} deleted."]);
    }
}
