<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Tests\Unit;

use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Policies\PurchaseOrderPolicy;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Stancl\Tenancy\Events\TenantCreated;
use Stancl\Tenancy\Events\TenantDeleted;
use Tests\TestCase;

class PurchaseReceivePolicyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['tenancy.bootstrappers' => []]);
        Event::forget(TenantCreated::class);
        Event::forget(TenantDeleted::class);

        if (! Schema::hasTable('users')) {
            Schema::create('users', function ($t) {
                $t->id();
                $t->string('tenant_id')->nullable();
                $t->string('name');
                $t->string('email')->unique();
                $t->string('password');
                $t->boolean('is_super_admin')->default(false);
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function ($t) {
                $t->id();
                $t->string('tenant_id')->nullable();
                $t->string('user_id')->nullable();
                $t->string('user_type')->nullable();
                $t->string('action')->nullable();
                $t->string('model_type')->nullable();
                $t->string('model_id')->nullable();
                $t->string('model_name')->nullable();
                $t->text('old_values')->nullable();
                $t->text('new_values')->nullable();
                $t->text('changes')->nullable();
                $t->text('description')->nullable();
                $t->string('ip_address')->nullable();
                $t->string('user_agent')->nullable();
                $t->string('route')->nullable();
                $t->string('method')->nullable();
                $t->text('request_data')->nullable();
                $t->string('status')->nullable();
                $t->text('error_message')->nullable();
                $t->timestamps();
            });
        }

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

        if (! Schema::hasTable('user_role')) {
            Schema::create('user_role', function ($t) {
                $t->id();
                $t->unsignedBigInteger('role_id');
                $t->unsignedBigInteger('user_id')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('role_permission')) {
            Schema::create('role_permission', function ($t) {
                $t->id();
                $t->unsignedBigInteger('role_id');
                $t->unsignedBigInteger('permission_id')->nullable();
                $t->timestamps();
            });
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
        if (! Schema::connection('central')->hasTable('tenants')) {
            Schema::connection('central')->create('tenants', function ($t) {
                $t->string('id')->primary();
                $t->json('data')->nullable();
                $t->timestamps();
            });
        }

        return Tenant::firstOrCreate(['id' => $id], ['id' => $id]);
    }

    private function makeUser(string $tenantId, bool $superAdmin): User
    {
        return User::create([
            'tenant_id' => $tenantId,
            'name' => 'U',
            'email' => 'u-'.uniqid().'@test.local',
            'password' => 'password',
            'is_super_admin' => $superAdmin,
        ]);
    }

    private function grantPermission(User $user, string $slug): void
    {
        $permission = Permission::firstOrCreate(
            ['tenant_id' => $user->tenant_id, 'slug' => $slug],
            ['tenant_id' => $user->tenant_id, 'name' => $slug, 'slug' => $slug]
        );

        $role = Role::firstOrCreate(
            ['tenant_id' => $user->tenant_id, 'slug' => 'receiver'],
            ['tenant_id' => $user->tenant_id, 'name' => 'Receiver', 'slug' => 'receiver']
        );

        $role->permissions()->syncWithoutDetaching([$permission->id]);
        $user->roles()->syncWithoutDetaching([$role->id]);
    }

    public function test_super_admin_can_receive_own_tenant_approved_order(): void
    {
        tenancy()->initialize($this->makeTenant('pr-policy-a'));

        $user = $this->makeUser('pr-policy-a', true);
        $po = new PurchaseOrder(['tenant_id' => 'pr-policy-a', 'status' => PurchaseOrder::STATUS_APPROVED]);

        $this->assertTrue((new PurchaseOrderPolicy)->receive($user, $po));
    }

    public function test_user_with_permission_can_receive(): void
    {
        tenancy()->initialize($this->makeTenant('pr-policy-b'));

        $user = $this->makeUser('pr-policy-b', false);
        $this->grantPermission($user, 'purchase-orders.receive');

        $po = new PurchaseOrder(['tenant_id' => 'pr-policy-b', 'status' => PurchaseOrder::STATUS_PARTIALLY_RECEIVED]);

        $this->assertTrue((new PurchaseOrderPolicy)->receive($user, $po));
    }

    public function test_user_without_permission_denied(): void
    {
        tenancy()->initialize($this->makeTenant('pr-policy-c'));

        $user = $this->makeUser('pr-policy-c', false);
        $po = new PurchaseOrder(['tenant_id' => 'pr-policy-c', 'status' => PurchaseOrder::STATUS_APPROVED]);

        $this->assertFalse((new PurchaseOrderPolicy)->receive($user, $po));
    }

    public function test_cross_tenant_order_denied(): void
    {
        tenancy()->initialize($this->makeTenant('pr-policy-d'));

        $user = $this->makeUser('pr-policy-d', true);
        $po = new PurchaseOrder(['tenant_id' => 'pr-policy-other', 'status' => PurchaseOrder::STATUS_APPROVED]);

        $this->assertFalse((new PurchaseOrderPolicy)->receive($user, $po));
    }

    public function test_wrong_status_denied(): void
    {
        tenancy()->initialize($this->makeTenant('pr-policy-e'));

        $user = $this->makeUser('pr-policy-e', true);

        foreach ([PurchaseOrder::STATUS_DRAFT, PurchaseOrder::STATUS_PENDING, PurchaseOrder::STATUS_RECEIVED, PurchaseOrder::STATUS_CANCELLED] as $status) {
            $po = new PurchaseOrder(['tenant_id' => 'pr-policy-e', 'status' => $status]);
            $this->assertFalse((new PurchaseOrderPolicy)->receive($user, $po), "Status {$status} should not be receivable.");
        }
    }
}
