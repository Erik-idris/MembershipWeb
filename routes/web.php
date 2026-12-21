<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BranchDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::post('/forgot-password/otp', [AuthController::class, 'requestForgotOtp'])->name('forgot.otp.request');
Route::post('/forgot-password/reset', [AuthController::class, 'resetPasswordWithOtp'])->name('forgot.otp.reset');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [BranchDashboardController::class, 'index'])->name('dashboard');

    Route::prefix('portal-api')->group(function () {
        // Member Level & Point Rules
        Route::get('/member-levels', [BranchDashboardController::class, 'getMemberLevels']);
        Route::post('/point-quick-setup', [BranchDashboardController::class, 'quickSetupPointRule']);
        Route::post('/point-settings', [BranchDashboardController::class, 'savePointSetting']);
        Route::put('/point-rules/{ruleId}', [BranchDashboardController::class, 'updatePointRule']);
        Route::patch('/point-rules/{ruleId}/toggle', [BranchDashboardController::class, 'togglePointRule']);

        // Member Tiers (Management CRUD, Outlet Manager View-Only)
        Route::get('/member-tiers', [BranchDashboardController::class, 'listMemberTiers']);
        Route::post('/member-tiers', [BranchDashboardController::class, 'storeMemberTier']);
        Route::put('/member-tiers/{id}', [BranchDashboardController::class, 'updateMemberTier']);
        Route::delete('/member-tiers/{id}', [BranchDashboardController::class, 'deleteMemberTier']);

        // Members
        Route::get('/members', [BranchDashboardController::class, 'listMembers']);
        Route::get('/members/export', [BranchDashboardController::class, 'exportMembers']);
        Route::get('/members/export-xlsx', [BranchDashboardController::class, 'exportMembersXlsx']);
        Route::post('/members', [BranchDashboardController::class, 'upsertMember']);
        Route::delete('/members/{memberNo}', [BranchDashboardController::class, 'deleteMember']);
        Route::get('/members/{memberNo}/history', [BranchDashboardController::class, 'memberHistory']);

        // Outlets & Brands (View Only)
        Route::get('/outlets', [BranchDashboardController::class, 'listOutlets']);

        // Rewards
        Route::get('/rewards-matrix', [BranchDashboardController::class, 'rewardsMatrix']);

        // Member Transaction Report
        Route::get('/reports/member-transactions', [BranchDashboardController::class, 'memberReport']);
        Route::get('/reports/export-xlsx', [BranchDashboardController::class, 'exportReportXlsx']);

        // Branch Users + Soft Delete (Management All Only)
        Route::get('/users', [BranchDashboardController::class, 'listBranchUsers']);
        Route::post('/users', [BranchDashboardController::class, 'storeBranchUser']);
        Route::put('/users/{id}', [BranchDashboardController::class, 'updateBranchUser']);
        Route::delete('/users/{id}', [BranchDashboardController::class, 'softDeleteBranchUser']);
        Route::post('/users/{id}/restore', [BranchDashboardController::class, 'restoreBranchUser']);

        // Branch Branding / Logo
        Route::post('/branding', [BranchDashboardController::class, 'updateBranding']);
        Route::delete('/branding', [BranchDashboardController::class, 'resetBranding']);

        // Membership Executive Dashboard (MembershipDashboard.aspx)
        Route::get('/executive-dashboard', [BranchDashboardController::class, 'executiveDashboard']);
        Route::get('/executive-dashboard/member-history/{memberNo}', [BranchDashboardController::class, 'executiveMemberHistory']);
        Route::post('/executive-dashboard/send-promo-email', [BranchDashboardController::class, 'sendPromoEmail']);

        // Portal Audit & Error Logs (Management All Only)
        Route::get('/audit-logs', [BranchDashboardController::class, 'listAuditLogs']);
        Route::get('/error-logs', [BranchDashboardController::class, 'listErrorLogs']);
    });
});
