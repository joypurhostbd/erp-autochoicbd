<?php

declare(strict_types=1);

namespace App\Modules\Sales\Tests\Unit;

use App\Modules\Identity\Models\User;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Policies\SalesReturnPolicy;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\JobRetryRequested;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Stancl\Tenancy\Events\TenantCreated;
use Stancl\Tenancy\Events\TenantDeleted;
use Tests\TestCase;

class SalesReturnPolicyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['tenancy.bootstrappers' => []]);
        Event::forget(TenantCreated::class);
        Event::forget(TenantDeleted::class);
        Event::forget(JobProcessing::class);
        Event::forget(JobProcessed::class);
        Event::forget(JobFailed::class);
        Event::forget(JobRetryRequested::class);

        // Minimal auth tables so non-super-admin hasPermission() can execute.
        foreach (['roles', 'permissions'] as $table) {
            if (! Schema::hasTable($table)) {
                Schema::create($table, function ($t) {
                    $t->id();
                    $t->string('tenant_id')->nullable();
                    $t->string('name');
                    $t->string('slug');
                    $t->timestamps();
                });
            }
        }
        foreach (['user_role', 'role_permission'] as $table) {
            if (! Schema::hasTable($table)) {
                Schema::create($table, function ($t) {
                    $t->id();
                    $t->unsignedBigInteger('role_id');
                    $t->unsignedBigInteger('user_id')->nullable();
                    $t->unsignedBigInteger('permission_id')->nullable();
                    $t->timestamps();
                });
            }
        }
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        parent::tearDown();
    }

    private function makeTenant(string $id): Tenant
    {
        Schema::connection('central')->dropIfExists('tenants');
        Schema::connection('central')->create('tenants', function ($t) {
            $t->string('id')->primary();
            $t->json('data')->nullable();
            $t->timestamps();
        });

        return Tenant::firstOrCreate(['id' => $id], ['id' => $id]);
    }

    private function userFor(string $tenantId, bool $superAdmin): User
    {
        return new User([
            'tenant_id' => $tenantId,
            'name' => 'U',
            'email' => 'u-'.uniqid().'@test.local',
            'password' => 'x',
            'is_super_admin' => $superAdmin,
        ]);
    }

    public function test_cross_tenant_resource_is_denied(): void
    {
        $this->makeTenant('pol-a');
        tenancy()->initialize($this->makeTenant('pol-a'));

        $superAdmin = $this->userFor('pol-a', true);

        $returnFromOtherTenant = new SalesReturn(['tenant_id' => 'pol-other', 'status' => 'pending_approval']);

        $policy = new SalesReturnPolicy;

        $this->assertFalse($policy->approve($superAdmin, $returnFromOtherTenant));
        $this->assertFalse($policy->refund($superAdmin, $returnFromOtherTenant));
        $this->assertFalse($policy->receive($superAdmin, $returnFromOtherTenant));
        $this->assertFalse($policy->inspect($superAdmin, $returnFromOtherTenant));
        $this->assertFalse($policy->cancel($superAdmin, $returnFromOtherTenant));
        $this->assertFalse($policy->view($superAdmin, $returnFromOtherTenant));
    }

    public function test_same_tenant_resource_is_allowed_for_super_admin(): void
    {
        tenancy()->initialize($this->makeTenant('pol-b'));

        $superAdmin = $this->userFor('pol-b', true);
        $ownReturn = new SalesReturn(['tenant_id' => 'pol-b', 'status' => 'pending_approval']);

        $policy = new SalesReturnPolicy;

        $this->assertTrue($policy->approve($superAdmin, $ownReturn));
        $this->assertTrue($policy->refund($superAdmin, $ownReturn));
    }

    public function test_no_permission_denied_even_for_own_resource(): void
    {
        tenancy()->initialize($this->makeTenant('pol-c'));

        $clerk = $this->userFor('pol-c', false);
        $ownReturn = new SalesReturn(['tenant_id' => 'pol-c', 'status' => 'pending_approval']);

        $policy = new SalesReturnPolicy;

        $this->assertFalse($policy->approve($clerk, $ownReturn));
        $this->assertFalse($policy->create($clerk));
    }
}
