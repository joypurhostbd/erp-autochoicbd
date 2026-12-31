<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Tests\Unit;

use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Policies\StockPolicy;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Stancl\Tenancy\Events\TenantCreated;
use Stancl\Tenancy\Events\TenantDeleted;
use Tests\TestCase;

class StockTransferPolicyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['tenancy.bootstrappers' => []]);
        Event::forget(TenantCreated::class);
        Event::forget(TenantDeleted::class);

        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $t) {
                $t->id();
                $t->string('tenant_id')->nullable();
                $t->string('name');
                $t->string('email')->unique();
                $t->string('password');
                $t->boolean('is_super_admin')->default(false);
                $t->timestamps();
            });
        }

        foreach (['roles', 'permissions'] as $table) {
            if (! Schema::hasTable($table)) {
                Schema::create($table, function (Blueprint $t) {
                    $t->id();
                    $t->string('tenant_id')->nullable();
                    $t->string('name');
                    $t->string('slug');
                    $t->timestamps();
                });
            }
        }

        if (! Schema::hasTable('user_role')) {
            Schema::create('user_role', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('role_id');
                $t->unsignedBigInteger('user_id')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('role_permission')) {
            Schema::create('role_permission', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('role_id');
                $t->unsignedBigInteger('permission_id')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('warehouses')) {
            Schema::create('warehouses', function (Blueprint $t) {
                $t->id();
                $t->string('tenant_id')->nullable();
                $t->string('name');
                $t->string('code')->nullable();
                $t->boolean('is_active')->default(true);
                $t->softDeletes();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $t) {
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
            Schema::connection('central')->create('tenants', function (Blueprint $t) {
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
            ['tenant_id' => $user->tenant_id, 'slug' => 'transferor'],
            ['tenant_id' => $user->tenant_id, 'name' => 'Transferor', 'slug' => 'transferor']
        );

        $role->permissions()->syncWithoutDetaching([$permission->id]);
        $user->roles()->syncWithoutDetaching([$role->id]);
    }

    // ======================================================================
    // STOCK POLICY (permission gate)
    // ======================================================================

    public function test_super_admin_can_transfer(): void
    {
        tenancy()->initialize($this->makeTenant('st-policy-a'));

        $user = $this->makeUser('st-policy-a', true);

        $this->assertTrue((new StockPolicy)->transfer($user));
    }

    public function test_user_with_permission_can_transfer(): void
    {
        tenancy()->initialize($this->makeTenant('st-policy-b'));

        $user = $this->makeUser('st-policy-b', false);
        $this->grantPermission($user, 'inventory.transfer');

        $this->assertTrue((new StockPolicy)->transfer($user));
    }

    public function test_user_without_permission_denied(): void
    {
        tenancy()->initialize($this->makeTenant('st-policy-c'));

        $user = $this->makeUser('st-policy-c', false);

        $this->assertFalse((new StockPolicy)->transfer($user));
    }

    public function test_wrong_role_denied(): void
    {
        tenancy()->initialize($this->makeTenant('st-policy-d'));

        $user = $this->makeUser('st-policy-d', false);
        $this->grantPermission($user, 'inventory.adjust');

        $this->assertFalse((new StockPolicy)->transfer($user));
    }

    // ======================================================================
    // TENANT ISOLATION (warehouse resolution through tenant-scoped repository)
    // ======================================================================

    public function test_source_warehouse_from_other_tenant_not_resolvable(): void
    {
        tenancy()->initialize($this->makeTenant('st-policy-e'));

        $otherTenantWarehouse = Warehouse::withoutGlobalScopes()->create([
            'tenant_id' => 'st-policy-other',
            'name' => 'Other Tenant Warehouse',
            'is_active' => true,
        ]);

        $repo = app(InventoryRepositoryInterface::class);

        $this->assertNull($repo->findWarehouseById($otherTenantWarehouse->id));
    }

    public function test_destination_warehouse_from_other_tenant_not_resolvable(): void
    {
        tenancy()->initialize($this->makeTenant('st-policy-f'));

        $otherTenantWarehouse = Warehouse::withoutGlobalScopes()->create([
            'tenant_id' => 'st-policy-other',
            'name' => 'Other Tenant Warehouse',
            'is_active' => true,
        ]);

        $repo = app(InventoryRepositoryInterface::class);

        $this->assertNull($repo->findWarehouseById($otherTenantWarehouse->id));
    }

    public function test_active_warehouse_of_current_tenant_is_resolvable(): void
    {
        tenancy()->initialize($this->makeTenant('st-policy-g'));

        $warehouse = Warehouse::create([
            'tenant_id' => 'st-policy-g',
            'name' => 'Main Warehouse',
            'is_active' => true,
        ]);

        $repo = app(InventoryRepositoryInterface::class);

        $this->assertNotNull($repo->findWarehouseById($warehouse->id));
    }
}
