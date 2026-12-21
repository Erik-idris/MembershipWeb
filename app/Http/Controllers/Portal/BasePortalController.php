<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\BranchUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

abstract class BasePortalController extends Controller
{
    protected function currentUser(): BranchUser
    {
        /** @var BranchUser $user */
        $user = Auth::user();
        if (!$user || !$user->is_active || $user->trashed()) {
            abort(403, 'Account is inactive.');
        }
        return $user;
    }

    protected function ensureStaff(BranchUser $user): void
    {
        if ($user->isMemberRole()) {
            abort(403, 'This section is restricted to Branch Management / Outlet Managers.');
        }
    }

    protected function ensureManagementAll(BranchUser $user): void
    {
        if (!$user->isManagementAll()) {
            abort(403, 'Only Management (All Access) can manage branch users.');
        }
    }

    protected function ensureManagement(BranchUser $user): void
    {
        if (!$user->isManagementAll() && !$user->isManagementLimited()) {
            abort(403, 'Only Management users can modify Member Tiers.');
        }
    }

    protected function getAccessibleOutlets(BranchUser $user)
    {
        $allowedIds = $user->allowedOutletIds();
        return DB::table('cld_outlet as o')
            ->leftJoin('cld_brand as b', 'b.ID', '=', 'o.brandID')
            ->when($allowedIds !== null, fn ($q) => $q->whereIn('o.ID', empty($allowedIds) ? [-1] : $allowedIds))
            ->select(['o.ID', 'o.Kode', 'o.Nama', 'o.Alamat', 'o.Telp', 'o.brandID', 'b.Name as BrandName'])
            ->orderBy('o.ID')
            ->get();
    }

    protected function assertOutletAllowed(BranchUser $user, int $outletId): void
    {
        $allowedIds = $user->allowedOutletIds();
        if ($allowedIds !== null && !in_array($outletId, $allowedIds, true)) {
            abort(403, 'You do not have permission to access this outlet.');
        }
    }

    protected function recordAudit(BranchUser $actor, string $action, string $targetType, ?string $targetId, string $summary, array $payload = []): void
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
}
