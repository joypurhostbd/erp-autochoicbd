<?php

declare(strict_types=1);

use App\Modules\SuperAdmin\Actions\ActivateTenantAction;
use App\Modules\SuperAdmin\Actions\CancelSubscriptionAction;
use App\Modules\SuperAdmin\Actions\CreateSubscriptionAction;
use App\Modules\SuperAdmin\Actions\CreateTenantAction;
use App\Modules\SuperAdmin\Actions\DeleteTenantAction;
use App\Modules\SuperAdmin\Actions\EndImpersonationAction;
use App\Modules\SuperAdmin\Actions\GetSuperAdminDashboardAction;
use App\Modules\SuperAdmin\Actions\GetTenantAction;
use App\Modules\SuperAdmin\Actions\ImpersonateTenantAction;
use App\Modules\SuperAdmin\Actions\ListTenantsAction;
use App\Modules\SuperAdmin\Actions\ManagePlanModulesAction;
use App\Modules\SuperAdmin\Actions\RenewSubscriptionAction;
use App\Modules\SuperAdmin\Actions\SuspendTenantAction;
use App\Modules\SuperAdmin\UI\WEB\Controllers\ModuleController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\PlanController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\SuperAdminPartnerController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\SuperAdminPartnerTierController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\TenantController;
use App\Ship\Middleware\SuperAdminMiddleware;

Route::name('superadmin.')->middleware([SuperAdminMiddleware::class])->group(function () {
    // Dashboard
    Route::get('/super-admin/dashboard', GetSuperAdminDashboardAction::class)
        ->name('dashboard')
        ->middleware('permission:superadmin.view');

    // ── Tenants ────────────────────────────────────────────
    Route::name('tenants.')->group(function () {
        Route::get('/super-admin/tenants', ListTenantsAction::class)
            ->name('index')
            ->middleware('permission:superadmin.tenants');

        Route::get('/super-admin/tenants/create', [TenantController::class, 'create'])
            ->name('create')
            ->middleware('permission:superadmin.tenants');

        Route::post('/super-admin/tenants', CreateTenantAction::class)
            ->name('store')
            ->middleware('permission:superadmin.tenants');

        Route::get('/super-admin/tenants/{tenant}', GetTenantAction::class)
            ->name('show')
            ->where('tenant', '^(?!create$)[a-zA-Z0-9_\-]+$')
            ->middleware('permission:superadmin.tenants');

        Route::post('/super-admin/tenants/{tenant}/suspend', SuspendTenantAction::class)
            ->name('suspend')
            ->middleware('permission:superadmin.tenants');

        Route::post('/super-admin/tenants/{tenant}/activate', ActivateTenantAction::class)
            ->name('activate')
            ->middleware('permission:superadmin.tenants');

        Route::delete('/super-admin/tenants/{tenant}', DeleteTenantAction::class)
            ->name('destroy')
            ->middleware('permission:superadmin.tenants');

        // Impersonation
        Route::post('/super-admin/tenants/{tenant}/impersonate', ImpersonateTenantAction::class)
            ->name('impersonate')
            ->middleware('permission:superadmin.tenants');

        Route::post('/super-admin/impersonation/end', EndImpersonationAction::class)
            ->name('impersonation.end')
            ->middleware('permission:superadmin.tenants');
    });

    // ── Plans ──────────────────────────────────────────────
    Route::name('plans.')->group(function () {
        Route::get('/super-admin/plans', [PlanController::class, 'index'])
            ->name('index')
            ->middleware('permission:superadmin.plans');

        Route::get('/super-admin/plans/create', [PlanController::class, 'create'])
            ->name('create')
            ->middleware('permission:superadmin.plans');

        Route::post('/super-admin/plans', [PlanController::class, 'store'])
            ->name('store')
            ->middleware('permission:superadmin.plans');

        Route::get('/super-admin/plans/{plan}', [PlanController::class, 'show'])
            ->name('show')
            ->middleware('permission:superadmin.plans');

        Route::get('/super-admin/plans/{plan}/edit', [PlanController::class, 'edit'])
            ->name('edit')
            ->middleware('permission:superadmin.plans');

        Route::put('/super-admin/plans/{plan}', [PlanController::class, 'update'])
            ->name('update')
            ->middleware('permission:superadmin.plans');

        Route::delete('/super-admin/plans/{plan}', [PlanController::class, 'destroy'])
            ->name('destroy')
            ->middleware('permission:superadmin.plans');

        Route::post('/super-admin/plans/{plan}/modules', ManagePlanModulesAction::class)
            ->name('modules')
            ->middleware('permission:superadmin.plans');
    });

    // ── Subscriptions ──────────────────────────────────────
    Route::name('subscriptions.')->group(function () {
        Route::post('/super-admin/subscriptions', CreateSubscriptionAction::class)
            ->name('store')
            ->middleware('permission:superadmin.tenants');

        Route::post('/super-admin/subscriptions/{subscription}/renew', RenewSubscriptionAction::class)
            ->name('renew')
            ->middleware('permission:superadmin.tenants');

        Route::post('/super-admin/subscriptions/{subscription}/cancel', CancelSubscriptionAction::class)
            ->name('cancel')
            ->middleware('permission:superadmin.tenants');
    });

    // ── Modules ─────────────────────────────────────────────
    Route::name('modules.')->group(function () {
        Route::get('/super-admin/modules', [ModuleController::class, 'index'])
            ->name('index')
            ->middleware('permission:superadmin.modules');

        Route::get('/super-admin/modules/create', [ModuleController::class, 'create'])
            ->name('create')
            ->middleware('permission:superadmin.modules');

        Route::post('/super-admin/modules', [ModuleController::class, 'store'])
            ->name('store')
            ->middleware('permission:superadmin.modules');

        Route::post('/super-admin/modules/seed', [ModuleController::class, 'seed'])
            ->name('seed')
            ->middleware('permission:superadmin.modules');

        Route::get('/super-admin/modules/{module}', [ModuleController::class, 'show'])
            ->name('show')
            ->where('module', '^[0-9]+$')
            ->middleware('permission:superadmin.modules');

        Route::get('/super-admin/modules/{module}/edit', [ModuleController::class, 'edit'])
            ->name('edit')
            ->where('module', '^[0-9]+$')
            ->middleware('permission:superadmin.modules');

        Route::put('/super-admin/modules/{module}', [ModuleController::class, 'update'])
            ->name('update')
            ->where('module', '^[0-9]+$')
            ->middleware('permission:superadmin.modules');

        Route::delete('/super-admin/modules/{module}', [ModuleController::class, 'destroy'])
            ->name('destroy')
            ->where('module', '^[0-9]+$')
            ->middleware('permission:superadmin.modules');
    });

    // ── Reseller Partners & Governance ──────────────────────
    Route::name('partners.')->group(function () {
        Route::get('/super-admin/partners', [SuperAdminPartnerController::class, 'index'])->name('index');
        Route::get('/super-admin/partners/create', [SuperAdminPartnerController::class, 'create'])->name('create');
        Route::post('/super-admin/partners', [SuperAdminPartnerController::class, 'store'])->name('store');
        Route::get('/super-admin/partners/{partner}', [SuperAdminPartnerController::class, 'show'])->name('show')->where('partner', '^[0-9]+$');
        Route::post('/super-admin/partners/{partner}/status', [SuperAdminPartnerController::class, 'updateStatus'])->name('status');
        Route::put('/super-admin/partners/{partner}/tier', [SuperAdminPartnerController::class, 'updateTier'])->name('tier');
        Route::put('/super-admin/partners/{partner}/contract', [SuperAdminPartnerController::class, 'updateContract'])->name('contract');
        Route::post('/super-admin/partners/{partner}/wallet/adjust', [SuperAdminPartnerController::class, 'adjustWallet'])->name('wallet.adjust');
        Route::post('/super-admin/partners/{partner}/wallet/credit-limit', [SuperAdminPartnerController::class, 'updateCreditLimit'])->name('wallet.credit-limit');
        Route::get('/super-admin/partner-support-sessions', [SuperAdminPartnerController::class, 'supportSessions'])->name('support-sessions');
        Route::post('/super-admin/partner-support-sessions/{session}/revoke', [SuperAdminPartnerController::class, 'revokeSupportSession'])->name('support-sessions.revoke');
    });

    // ── Reseller Commercial Tiers ───────────────────────────
    Route::name('partner-tiers.')->group(function () {
        Route::get('/super-admin/partner-tiers', [SuperAdminPartnerTierController::class, 'index'])->name('index');
        Route::get('/super-admin/partner-tiers/create', [SuperAdminPartnerTierController::class, 'create'])->name('create');
        Route::post('/super-admin/partner-tiers', [SuperAdminPartnerTierController::class, 'store'])->name('store');
        Route::get('/super-admin/partner-tiers/{tier}/edit', [SuperAdminPartnerTierController::class, 'edit'])->name('edit');
        Route::put('/super-admin/partner-tiers/{tier}', [SuperAdminPartnerTierController::class, 'update'])->name('update');
        Route::delete('/super-admin/partner-tiers/{tier}', [SuperAdminPartnerTierController::class, 'destroy'])->name('destroy');
        Route::post('/super-admin/partner-tiers/{tier}/toggle', [SuperAdminPartnerTierController::class, 'toggle'])->name('toggle');
    });
});
