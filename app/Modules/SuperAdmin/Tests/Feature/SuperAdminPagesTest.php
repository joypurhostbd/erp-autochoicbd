<?php

namespace App\Modules\SuperAdmin\Tests\Feature;

use App\Modules\SuperAdmin\Actions\GetModulesHierarchyAction;
use App\Modules\SuperAdmin\Actions\ListPlansAction;
use App\Modules\SuperAdmin\Actions\ListTenantOwnersAction;
use App\Modules\SuperAdmin\Actions\ListTenantsAction;
use App\Modules\SuperAdmin\Policies\ModulePolicy;
use App\Modules\SuperAdmin\Policies\PlanPolicy;
use App\Modules\SuperAdmin\Policies\TenantPolicy;
use App\Modules\SuperAdmin\UI\WEB\Controllers\ModuleController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\PlanController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\SuperAdminController;
use App\Modules\SuperAdmin\UI\WEB\Controllers\TenantController;
use Tests\TestCase;

class SuperAdminPagesTest extends TestCase
{
    public function test_policies_are_properly_instantiable(): void
    {
        $this->assertInstanceOf(TenantPolicy::class, new TenantPolicy);
        $this->assertInstanceOf(PlanPolicy::class, new PlanPolicy);
        $this->assertInstanceOf(ModulePolicy::class, new ModulePolicy);
    }

    public function test_super_admin_actions_are_resolvable_from_container(): void
    {
        $this->assertInstanceOf(ListTenantsAction::class, $this->app->make(ListTenantsAction::class));
        $this->assertInstanceOf(ListTenantOwnersAction::class, $this->app->make(ListTenantOwnersAction::class));
        $this->assertInstanceOf(ListPlansAction::class, $this->app->make(ListPlansAction::class));
        $this->assertInstanceOf(GetModulesHierarchyAction::class, $this->app->make(GetModulesHierarchyAction::class));
    }

    public function test_super_admin_controllers_are_resolvable(): void
    {
        $this->assertInstanceOf(SuperAdminController::class, $this->app->make(SuperAdminController::class));
        $this->assertInstanceOf(TenantController::class, $this->app->make(TenantController::class));
        $this->assertInstanceOf(PlanController::class, $this->app->make(PlanController::class));
        $this->assertInstanceOf(ModuleController::class, $this->app->make(ModuleController::class));
    }
}
