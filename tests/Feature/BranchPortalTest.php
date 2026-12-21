<?php

namespace Tests\Feature;

use App\Models\BranchUser;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BranchPortalTest extends TestCase
{
    public function test_login_page_is_accessible(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Sign In');
        $response->assertSee('Forgot Password');
    }

    public function test_management_all_admin_can_access_dashboard_and_all_endpoints(): void
    {
        $admin = BranchUser::where('Usr', 'admin')->first();
        $this->assertNotNull($admin, 'Expected admin user in cld_user');

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('Branch Users');

        $this->actingAs($admin)->getJson('/portal-api/member-levels')->assertStatus(200)->assertJsonPath('can_edit', true);
        $this->actingAs($admin)->getJson('/portal-api/members')->assertStatus(200)->assertJsonStructure(['total', 'members', 'outlets', 'tiers']);
        $this->actingAs($admin)->getJson('/portal-api/outlets')->assertStatus(200)->assertJsonStructure(['brands', 'outlets']);
        $this->actingAs($admin)->getJson('/portal-api/rewards-matrix')->assertStatus(200)->assertJsonStructure(['rewards']);
        $this->actingAs($admin)->getJson('/portal-api/executive-dashboard')
            ->assertStatus(200)
            ->assertJsonStructure(['kpi', 'point_liability' => ['total_points', 'estimated_rp'], 'vip_watchlist', 'charts' => ['daily_sales', 'daily_points'], 'birthdays', 'top_spend', 'top_qty', 'active_members']);
        $this->actingAs($admin)->getJson('/portal-api/audit-logs')
            ->assertStatus(200)
            ->assertJsonStructure(['logs']);
        $this->actingAs($admin)->getJson('/portal-api/error-logs')
            ->assertStatus(200)
            ->assertJsonStructure(['logs']);
        $this->actingAs($admin)->get('/portal-api/members/export-xlsx')->assertStatus(200);
        $this->actingAs($admin)->get('/portal-api/reports/export-xlsx?report_type=member_sales_summary')->assertStatus(200);
        $firstMember = DB::table('cld_member')->where('IsDeleted', 0)->value('Number');
        if ($firstMember) {
            $this->actingAs($admin)->getJson('/portal-api/executive-dashboard/member-history/' . $firstMember)
                ->assertStatus(200)
                ->assertJsonStructure(['member_no', 'points', 'total_trans', 'favorite_items', 'transactions']);
        }
        $this->actingAs($admin)->getJson('/portal-api/reports/member-transactions?report_type=detail')->assertStatus(200)->assertJsonStructure(['summary', 'rows']);
        foreach ([
            'member_sales_summary',
            'member_sales_detail',
            'top_member_spending',
            'top_member_visit',
            'member_trans_point',
            'member_tambahan_point',
            'member_pos_transaksi',
            'member_reward_point',
            'member_point_edit',
        ] as $rptType) {
            $this->actingAs($admin)
                ->getJson('/portal-api/reports/member-transactions?report_type=' . $rptType)
                ->assertStatus(200)
                ->assertJsonPath('report_type', $rptType)
                ->assertJsonStructure(['summary', 'rows']);
        }
        $this->actingAs($admin)->getJson('/portal-api/users')->assertStatus(200)->assertJsonStructure(['users', 'outlets']);
    }

    public function test_outlet_manager_isolation_and_forbidden_admin_routes(): void
    {
        $bobby = BranchUser::where('Usr', 'Bobby')->first();
        if (!$bobby) {
            $bobby = BranchUser::where('role_type', 'outlet_manager')->first();
        }
        $this->assertNotNull($bobby, 'Expected an outlet_manager user in cld_user');

        $allowed = $bobby->allowedOutletIds();
        $this->assertCount(1, $allowed);

        $outletsResp = $this->actingAs($bobby)->getJson('/portal-api/outlets')->assertStatus(200);
        $this->assertCount(1, $outletsResp->json('outlets'));
        $this->assertSame($allowed[0], (int) $outletsResp->json('outlets.0.ID'));

        // Forbidden from user management
        $this->actingAs($bobby)->getJson('/portal-api/users')->assertStatus(403);

        // Forbidden from querying another outlet
        $otherOutlet = DB::table('cld_outlet')->where('ID', '!=', $allowed[0])->value('ID');
        if ($otherOutlet) {
            $this->actingAs($bobby)->getJson('/portal-api/members?outlet_id=' . $otherOutlet)->assertStatus(403);
        }
    }

    public function test_management_all_can_create_soft_delete_and_restore_branch_user(): void
    {
        $admin = BranchUser::where('Usr', 'admin')->first();
        $this->assertNotNull($admin);

        $testUsername = 'tst_' . substr((string) time(), -6);
        $testEmail    = $testUsername . '@example.test';
        $outletId     = (int) DB::table('cld_outlet')->value('ID');

        try {
            $this->actingAs($admin)->postJson('/portal-api/users', [
                'username'          => $testUsername,
                'full_name'         => 'Test Manager',
                'email'             => $testEmail,
                'password'          => 'Secret123!',
                'role_type'         => 'outlet_manager',
                'default_outlet_id' => $outletId,
                'outlet_ids'        => [$outletId],
            ])->assertStatus(201);

            $created = BranchUser::where('Usr', $testUsername)->first();
            $this->assertNotNull($created);
            $this->assertTrue((bool) $created->is_active);

            // Soft delete
            $this->actingAs($admin)->deleteJson('/portal-api/users/' . $created->id)->assertStatus(200);
            $softDeleted = BranchUser::withTrashed()->find($created->id);
            $this->assertFalse((bool) $softDeleted->is_active);
            $this->assertNotNull($softDeleted->deleted_at);

            // Restore
            $this->actingAs($admin)->postJson('/portal-api/users/' . $created->id . '/restore')->assertStatus(200);
            $restored = BranchUser::find($created->id);
            $this->assertNotNull($restored);
            $this->assertTrue((bool) $restored->is_active);
            $this->assertNull($restored->deleted_at);

            // rptf = 0 blocks report endpoint
            $restored->rptf = 0;
            $restored->rptPriv = 0;
            $restored->save();
            $this->actingAs($restored)->getJson('/portal-api/reports/member-transactions')->assertStatus(403);

            // rptf = 1 & rptPriv = 0 allows report but masks revenue
            $restored->rptf = 1;
            $restored->save();
            $this->actingAs($restored)
                ->getJson('/portal-api/reports/member-transactions?report_type=detail')
                ->assertStatus(200)
                ->assertJsonPath('can_view_revenue', false)
                ->assertJsonPath('summary.grand_total', null);

            // Outlet Manager: Member Tier is view-only (GET 200 can_edit=false, POST 403)
            $this->actingAs($restored)->getJson('/portal-api/member-tiers')->assertStatus(200)->assertJsonPath('can_edit', false);
            $this->actingAs($restored)->postJson('/portal-api/member-tiers', [
                'name' => 'BlockedTier', 'tier_level' => 2, 'earn_multiplier' => 1.5, 'point_value' => 10000, 'is_active' => 1,
            ])->assertStatus(403);

            // Management: Member Tier CRUD works
            $tierResp = $this->actingAs($admin)->postJson('/portal-api/member-tiers', [
                'name' => 'TestGold', 'tier_level' => 3, 'earn_multiplier' => 1.5, 'point_value' => 10000, 'r_point_value' => 1, 'is_active' => 1,
            ])->assertStatus(201);
            $tierId = $tierResp->json('id');
            $this->actingAs($admin)->putJson("/portal-api/member-tiers/{$tierId}", [
                'name' => 'TestGoldUpdated', 'tier_level' => 3, 'earn_multiplier' => 2.0, 'point_value' => 10000, 'r_point_value' => 1, 'is_active' => 1,
            ])->assertStatus(200);
            $this->actingAs($admin)->deleteJson("/portal-api/member-tiers/{$tierId}")->assertStatus(200);

            // Member role: Member Tier hidden & API 403
            $restored->role_type = 'member';
            $restored->save();
            $this->actingAs($restored)->get('/dashboard')->assertStatus(200)->assertDontSee('data-tab="tiers"', false);
            $this->actingAs($restored)->getJson('/portal-api/member-tiers')->assertStatus(403);
        } finally {
            DB::table('cld_userxstore')->where('User', $testUsername)->delete();
            DB::table('cld_user')->where('Usr', $testUsername)->delete();
        }
    }
}
