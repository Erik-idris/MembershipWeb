<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

class BranchUser extends Authenticatable
{
    use Notifiable, SoftDeletes;

    protected $table = 'cld_user';
    protected $primaryKey = 'id';
    public $incrementing = true;
    protected $keyType = 'int';

    const CREATED_AT = 'created_at';
    const UPDATED_AT = 'updated_at';
    const DELETED_AT = 'deleted_at';

    protected $fillable = [
        'Usr',
        'full_name',
        'psw',
        'password_hash',
        'CustID',
        'Email',
        'role_type',
        'default_outlet_id',
        'member_no',
        'is_active',
        'rptPriv',
        'rptf',
        'otp_code_hash',
        'otp_expires_at',
        'otp_attempts',
        'last_login_at',
        'deleted_at',
    ];

    protected $hidden = [
        'psw',
        'password_hash',
        'otp_code_hash',
        'remember_token',
    ];

    protected $casts = [
        'is_active'      => 'boolean',
        'rptPriv'        => 'integer',
        'rptf'           => 'integer',
        'otp_expires_at' => 'datetime',
        'last_login_at'  => 'datetime',
        'deleted_at'     => 'datetime',
    ];

    public function getAuthPassword(): string
    {
        return (string) ($this->password_hash ?? '');
    }

    public function isManagementAll(): bool
    {
        return $this->role_type === 'management_all';
    }

    public function isManagementLimited(): bool
    {
        return $this->role_type === 'management_limited';
    }

    public function isOutletManager(): bool
    {
        return $this->role_type === 'outlet_manager';
    }

    public function isMemberRole(): bool
    {
        return $this->role_type === 'member';
    }

    /**
     * Report visibility restriction via rptf (> 0 allowed, 0 restricted).
     */
    public function canViewReports(): bool
    {
        if ($this->isMemberRole()) {
            return false;
        }
        return $this->isManagementAll() || (int) ($this->rptf ?? 0) > 0;
    }

    /**
     * Revenue visibility restriction via rptPriv (1 allowed, 0 hidden).
     */
    public function canViewRevenue(): bool
    {
        return $this->isManagementAll() || (int) ($this->rptPriv ?? 0) === 1;
    }

    /**
     * Returns allowed cld_outlet.ID array, or null if management_all (unrestricted).
     */
    public function allowedOutletIds(): ?array
    {
        if ($this->isManagementAll()) {
            return null;
        }

        if ($this->isOutletManager()) {
            if ($this->default_outlet_id) {
                return [(int) $this->default_outlet_id];
            }
            $first = DB::table('cld_userxstore')->where('User', $this->Usr)->orderBy('Store')->value('Store');
            return $first ? [(int) $first] : [];
        }

        if ($this->isManagementLimited()) {
            return DB::table('cld_userxstore')
                ->where('User', $this->Usr)
                ->pluck('Store')
                ->map(fn ($v) => (int) $v)
                ->unique()
                ->values()
                ->all();
        }

        if ($this->isMemberRole() && $this->member_no) {
            $oid = DB::table('cld_member')->where('Number', $this->member_no)->value('OutletID');
            return $oid ? [(int) $oid] : [];
        }

        return [];
    }

    /**
     * Returns allowed brandID array derived from allowed outlets (cld_outlet.brandID),
     * or null if management_all.
     */
    public function allowedBrandIds(): ?array
    {
        $outletIds = $this->allowedOutletIds();
        if ($outletIds === null) {
            return null;
        }
        if (empty($outletIds)) {
            return [];
        }

        return DB::table('cld_outlet')
            ->whereIn('ID', $outletIds)
            ->whereNotNull('brandID')
            ->distinct()
            ->pluck('brandID')
            ->map(fn ($v) => (int) $v)
            ->values()
            ->all();
    }

    public function roleLabel(): string
    {
        return match ($this->role_type) {
            'management_all'     => 'Management (All Access)',
            'management_limited' => 'Management (Multi-Outlet)',
            'outlet_manager'     => 'Outlet Manager (Single Outlet)',
            'member'             => 'Member User',
            default              => ucfirst((string) $this->role_type),
        };
    }
}
