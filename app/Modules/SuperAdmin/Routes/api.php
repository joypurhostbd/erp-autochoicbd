<?php

declare(strict_types=1);

use App\Modules\SuperAdmin\Actions\ActivateTenantAction;
use App\Modules\SuperAdmin\Actions\CancelSubscriptionAction;
use App\Modules\SuperAdmin\Actions\CreatePlanAction;
use App\Modules\SuperAdmin\Actions\CreateSubscriptionAction;
use App\Modules\SuperAdmin\Actions\CreateTenantAction;
use App\Modules\SuperAdmin\Actions\DeletePlanAction;
use App\Modules\SuperAdmin\Actions\EndImpersonationAction;
use App\Modules\SuperAdmin\Actions\GetSuperAdminDashboardAction;
use App\Modules\SuperAdmin\Actions\GetTenantAction;
use App\Modules\SuperAdmin\Actions\ImpersonateTenantAction;
use App\Modules\SuperAdmin\Actions\ListPlansAction;
use App\Modules\SuperAdmin\Actions\ListTenantsAction;
use App\Modules\SuperAdmin\Actions\ManagePlanModulesAction;
use App\Modules\SuperAdmin\Actions\RenewSubscriptionAction;
use App\Modules\SuperAdmin\Actions\SuspendTenantAction;
use App\Modules\SuperAdmin\Actions\UpdatePlanAction;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'superadmin', 'superadmin.audit'])->group(function () {
    // Dashboard
    Route::get('/super-admin/dashboard', GetSuperAdminDashboardAction::class);

    // Tenants
    Route::get('/super-admin/tenants', ListTenantsAction::class);
    Route::post('/super-admin/tenants', CreateTenantAction::class);
    Route::get('/super-admin/tenants/{tenant}', GetTenantAction::class);
    Route::post('/super-admin/tenants/{tenant}/suspend', SuspendTenantAction::class);
    Route::post('/super-admin/tenants/{tenant}/activate', ActivateTenantAction::class);

    // Impersonation
    Route::post('/super-admin/tenants/{tenant}/impersonate', ImpersonateTenantAction::class);
    Route::post('/super-admin/impersonation/end', EndImpersonationAction::class);

    // Plans
    Route::get('/super-admin/plans', ListPlansAction::class);
    Route::post('/super-admin/plans', CreatePlanAction::class);
    Route::put('/super-admin/plans/{plan}', UpdatePlanAction::class);
    Route::delete('/super-admin/plans/{plan}', DeletePlanAction::class);
    Route::post('/super-admin/plans/{plan}/modules', ManagePlanModulesAction::class);

    // Subscriptions
    Route::post('/super-admin/subscriptions', CreateSubscriptionAction::class);
    Route::post('/super-admin/subscriptions/{subscription}/renew', RenewSubscriptionAction::class);
    Route::post('/super-admin/subscriptions/{subscription}/cancel', CancelSubscriptionAction::class);
});
