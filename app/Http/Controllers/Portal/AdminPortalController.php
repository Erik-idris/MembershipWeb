<?php

namespace App\Http\Controllers\Portal;

use App\Models\BranchUser;
use App\Support\BranchBranding;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminPortalController extends BasePortalController
{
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
            $user->delete();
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
        $this->recordAudit($actor, 'UPDATE_BRANDING', 'branch_branding', '1', "Updated branch branding/logo");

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
        $this->recordAudit($actor, 'RESET_BRANDING', 'branch_branding', '1', "Reset branch branding to default");

        return response()->json([
            'message'  => 'Branch branding reset to default.',
            'branding' => BranchBranding::get(),
        ]);
    }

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
}
