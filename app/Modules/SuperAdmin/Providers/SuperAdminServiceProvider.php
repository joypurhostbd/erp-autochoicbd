<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Providers;

use App\Modules\SuperAdmin\Actions\ActivateTenantAction;
use App\Modules\SuperAdmin\Actions\CancelSubscriptionAction;
use App\Modules\SuperAdmin\Actions\CreateModuleAction;
use App\Modules\SuperAdmin\Actions\CreatePlanAction;
use App\Modules\SuperAdmin\Actions\CreateSubscriptionAction;
use App\Modules\SuperAdmin\Actions\CreateTenantAction;
use App\Modules\SuperAdmin\Actions\DeleteModuleAction;
use App\Modules\SuperAdmin\Actions\DeletePlanAction;
use App\Modules\SuperAdmin\Actions\DeleteTenantAction;
use App\Modules\SuperAdmin\Actions\EndImpersonationAction;
use App\Modules\SuperAdmin\Actions\GetModulesHierarchyAction;
use App\Modules\SuperAdmin\Actions\GetSuperAdminDashboardAction;
use App\Modules\SuperAdmin\Actions\GetTenantAction;
use App\Modules\SuperAdmin\Actions\ImpersonateTenantAction;
use App\Modules\SuperAdmin\Actions\ListPlansAction;
use App\Modules\SuperAdmin\Actions\ListTenantOwnersAction;
use App\Modules\SuperAdmin\Actions\ListTenantsAction;
use App\Modules\SuperAdmin\Actions\ManagePlanModulesAction;
use App\Modules\SuperAdmin\Actions\RenewSubscriptionAction;
use App\Modules\SuperAdmin\Actions\SeedModulesAction;
use App\Modules\SuperAdmin\Actions\SuspendTenantAction;
use App\Modules\SuperAdmin\Actions\TestTenantDbConnectionAction;
use App\Modules\SuperAdmin\Actions\UpdateModuleAction;
use App\Modules\SuperAdmin\Actions\UpdatePlanAction;
use App\Modules\SuperAdmin\Contracts\ModuleRepositoryInterface;
use App\Modules\SuperAdmin\Contracts\SuperAdminRepositoryInterface;
use App\Modules\SuperAdmin\Models\Module;
use App\Modules\SuperAdmin\Models\Plan;
use App\Modules\SuperAdmin\Models\Subscription;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Policies\ModulePolicy;
use App\Modules\SuperAdmin\Policies\PlanPolicy;
use App\Modules\SuperAdmin\Policies\SubscriptionPolicy;
use App\Modules\SuperAdmin\Policies\TenantPolicy;
use App\Modules\SuperAdmin\Repositories\ModuleRepository;
use App\Modules\SuperAdmin\Repositories\SuperAdminRepository;
use App\Ship\Traits\HasModularRoutes;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class SuperAdminServiceProvider extends ServiceProvider
{
    use HasModularRoutes;

    /**
     * Policy mappings for central models.
     */
    protected $policies = [
        Tenant::class => TenantPolicy::class,
        Plan::class => PlanPolicy::class,
        Subscription::class => SubscriptionPolicy::class,
        Module::class => ModulePolicy::class,
    ];

    public function register(): void
    {
        // Repository bindings
        $this->app->bind(SuperAdminRepositoryInterface::class, SuperAdminRepository::class);
        $this->app->bind(ModuleRepositoryInterface::class, ModuleRepository::class);

        // Tenant actions
        $this->app->singleton(GetSuperAdminDashboardAction::class);
        $this->app->singleton(ListTenantsAction::class);
        $this->app->singleton(ListTenantOwnersAction::class);
        $this->app->singleton(CreateTenantAction::class);
        $this->app->singleton(GetTenantAction::class);
        $this->app->singleton(SuspendTenantAction::class);
        $this->app->singleton(ActivateTenantAction::class);
        $this->app->singleton(DeleteTenantAction::class);
        $this->app->singleton(TestTenantDbConnectionAction::class);

        // Plan actions
        $this->app->singleton(ListPlansAction::class);
        $this->app->singleton(CreatePlanAction::class);
        $this->app->singleton(UpdatePlanAction::class);
        $this->app->singleton(DeletePlanAction::class);
        $this->app->singleton(ManagePlanModulesAction::class);

        // Module actions
        $this->app->singleton(GetModulesHierarchyAction::class);
        $this->app->singleton(CreateModuleAction::class);
        $this->app->singleton(UpdateModuleAction::class);
        $this->app->singleton(DeleteModuleAction::class);
        $this->app->singleton(SeedModulesAction::class);

        // Subscription actions
        $this->app->singleton(CreateSubscriptionAction::class);
        $this->app->singleton(RenewSubscriptionAction::class);
        $this->app->singleton(CancelSubscriptionAction::class);

        // Impersonation actions
        $this->app->singleton(ImpersonateTenantAction::class);
        $this->app->singleton(EndImpersonationAction::class);
    }

    public function boot(): void
    {
        $this->registerPolicies();

        $this->loadModularRoutes();
    }
}
