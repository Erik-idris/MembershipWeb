<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ServerSetupSeeder extends Seeder
{
    /**
     * Idempotent server update seeder:
     * 1. Ensures cld_user and cld_userxstore have all required columns and indexes.
     * 2. Initializes role_type, default_outlet_id, and full_name safely without overwriting existing data.
     */
    public function run(): void
    {
        $dbName = DB::getDatabaseName();

        $columns = collect(DB::select(
            "SELECT COLUMN_NAME, CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'cld_user'",
            [$dbName]
        ))->keyBy('COLUMN_NAME');

        $indexes = collect(DB::select(
            "SELECT DISTINCT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'cld_user'",
            [$dbName]
        ))->pluck('INDEX_NAME')->flip();

        $alters = [];

        if (!$columns->has('id')) {
            $alters[] = "ADD COLUMN `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT FIRST";
        }
        if (!$columns->has('full_name')) {
            $alters[] = "ADD COLUMN `full_name` VARCHAR(100) NULL AFTER `Usr`";
        }
        if (!$columns->has('password_hash')) {
            $alters[] = "ADD COLUMN `password_hash` VARCHAR(255) NULL AFTER `psw`";
        }
        if ($columns->has('Email') && (int) ($columns['Email']->CHARACTER_MAXIMUM_LENGTH ?? 0) < 120) {
            $alters[] = "MODIFY COLUMN `Email` VARCHAR(120) NULL";
        }
        if (!$columns->has('role_type')) {
            $alters[] = "ADD COLUMN `role_type` ENUM('management_all','management_limited','outlet_manager','member') NOT NULL DEFAULT 'management_limited' AFTER `Email`";
        }
        if (!$columns->has('default_outlet_id')) {
            $alters[] = "ADD COLUMN `default_outlet_id` INT(11) NULL AFTER `role_type`";
        }
        if (!$columns->has('member_no')) {
            $alters[] = "ADD COLUMN `member_no` VARCHAR(50) NULL AFTER `default_outlet_id`";
        }
        if (!$columns->has('is_active')) {
            $alters[] = "ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `member_no`";
        }
        if (!$columns->has('otp_code_hash')) {
            $alters[] = "ADD COLUMN `otp_code_hash` VARCHAR(255) NULL AFTER `is_active`";
        }
        if (!$columns->has('otp_expires_at')) {
            $alters[] = "ADD COLUMN `otp_expires_at` DATETIME NULL AFTER `otp_code_hash`";
        }
        if (!$columns->has('otp_attempts')) {
            $alters[] = "ADD COLUMN `otp_attempts` TINYINT(3) UNSIGNED NOT NULL DEFAULT 0 AFTER `otp_expires_at`";
        }
        if (!$columns->has('last_login_at')) {
            $alters[] = "ADD COLUMN `last_login_at` DATETIME NULL AFTER `otp_attempts`";
        }
        if (!$columns->has('remember_token')) {
            $alters[] = "ADD COLUMN `remember_token` VARCHAR(100) NULL AFTER `last_login_at`";
        }
        if (!$columns->has('deleted_at')) {
            $alters[] = "ADD COLUMN `deleted_at` DATETIME NULL AFTER `remember_token`";
        }
        if (!$columns->has('created_at')) {
            $alters[] = "ADD COLUMN `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP AFTER `deleted_at`";
        }
        if (!$columns->has('updated_at')) {
            $alters[] = "ADD COLUMN `updated_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`";
        }
        if (!$columns->has('rptPriv')) {
            $alters[] = "ADD COLUMN `rptPriv` INT(11) NULL DEFAULT 1 COMMENT '1 = view revenue, 0 = hide revenue'";
        }
        if (!$columns->has('rptf')) {
            $alters[] = "ADD COLUMN `rptf` INT(11) NULL DEFAULT 0 COMMENT '0 = restricted, >0 = report access'";
        }

        if (!$indexes->has('uq_cld_user_id')) {
            $alters[] = "ADD UNIQUE KEY `uq_cld_user_id` (`id`)";
        }
        if (!$indexes->has('idx_cld_user_role')) {
            $alters[] = "ADD KEY `idx_cld_user_role` (`role_type`, `is_active`, `deleted_at`)";
        }
        if (!$indexes->has('idx_cld_user_email')) {
            $alters[] = "ADD KEY `idx_cld_user_email` (`Email`)";
        }
        if (!$indexes->has('idx_cld_user_member')) {
            $alters[] = "ADD KEY `idx_cld_user_member` (`member_no`)";
        }

        if (!empty($alters)) {
            DB::statement("ALTER TABLE `cld_user` " . implode(', ', $alters));
            $this->command?->info('Updated cld_user schema (' . count($alters) . ' alterations).');
        }

        // Ensure cld_userxstore index on Store for fast outlet lookups
        $storeIndexes = collect(DB::select(
            "SELECT DISTINCT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'cld_userxstore'",
            [$dbName]
        ))->pluck('INDEX_NAME')->flip();

        if (Schema::hasTable('cld_userxstore') && !$storeIndexes->has('idx_cld_userxstore_store')) {
            DB::statement("ALTER TABLE `cld_userxstore` ADD KEY `idx_cld_userxstore_store` (`Store`)");
            $this->command?->info('Added idx_cld_userxstore_store on cld_userxstore.');
        }

        // Normalize existing user rows safely
        DB::table('cld_user')
            ->whereNull('full_name')
            ->update(['full_name' => DB::raw('`Usr`')]);

        DB::table('cld_user')
            ->whereRaw("LOWER(`Usr`) = 'admin'")
            ->update([
                'role_type' => 'management_all',
                'is_active' => 1,
                'rptPriv'   => 1,
            ]);

        $storeCounts = DB::table('cld_userxstore')
            ->selectRaw('`User`, COUNT(*) as cnt, MIN(`Store`) as first_store')
            ->groupBy('User')
            ->get();

        foreach ($storeCounts as $row) {
            $user = DB::table('cld_user')->where('Usr', $row->User)->first();
            if (!$user || $user->role_type === 'management_all' || $user->role_type === 'member') {
                continue;
            }
            if ((int) $row->cnt === 1 && empty($user->default_outlet_id)) {
                DB::table('cld_user')->where('Usr', $row->User)->update([
                    'role_type'         => 'outlet_manager',
                    'default_outlet_id' => (int) $row->first_store,
                ]);
            } elseif ((int) $row->cnt > 1 && $user->role_type !== 'management_limited') {
                DB::table('cld_user')->where('Usr', $row->User)->update([
                    'role_type'         => 'management_limited',
                    'default_outlet_id' => null,
                ]);
            }
        }

        $this->command?->info('ServerSetupSeeder completed successfully.');
    }
}
