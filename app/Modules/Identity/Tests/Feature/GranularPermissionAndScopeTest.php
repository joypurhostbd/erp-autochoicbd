<?php

declare(strict_types=1);

namespace App\Modules\Identity\Tests\Feature;

use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Policies\CustomerPolicy;
use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\UI\WEB\Controllers\RoleController;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Policies\SalesOrderPolicy;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Stancl\Tenancy\Events\TenantCreated;
use Stancl\Tenancy\Events\TenantDeleted;
use Tests\TestCase;

class GranularPermissionAndScopeTest extends TestCase
{
    protected Tenant $tenant;

    protected User $adminUser;

    protected User $cashierUser;

    protected User $otherCashierUser;

    protected Role $adminRole;

    protected Role $cashierRole;

    protected function setUp(): void
    {
        parent::setUp();

        config(['tenancy.bootstrappers' => []]);
        Event::forget(TenantCreated::class);
        Event::forget(TenantDeleted::class);

        $this->createCentralTenantsTable();
        $this->createTenantTables();

        $this->tenant = Tenant::create(['id' => 'tenant_granular_test']);
        tenancy()->initialize($this->tenant);

        $this->setupTestData();
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        parent::tearDown();
    }

    protected function createCentralTenantsTable(): void
    {
        Schema::connection('central')->dropIfExists('tenants');
        Schema::connection('central')->create('tenants', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->json('data')->nullable();
            $table->string('plan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_suspended')->default(false);
            $table->timestamps();
        });
    }

    protected function createTenantTables(): void
    {
        $create = function (string $name, callable $fn) {
            Schema::dropIfExists($name);
            Schema::create($name, $fn);
        };

        $create('users', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password');
            $t->boolean('is_super_admin')->default(false);
            $t->timestamps();
        });

        $create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->index();
            $t->string('name')->unique();
            $t->string('slug')->unique();
            $t->text('description')->nullable();
            $t->boolean('is_system')->default(false);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        $create('permissions', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->index();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('group');
            $t->text('description')->nullable();
            $t->timestamps();
        });

        $create('role_permission', function (Blueprint $t) {
            $t->id();
            $t->foreignId('role_id')->constrained('roles')->onDelete('cascade');
            $t->foreignId('permission_id')->constrained('permissions')->onDelete('cascade');
            $t->timestamps();
            $t->unique(['role_id', 'permission_id']);
        });

        $create('user_role', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $t->foreignId('role_id')->constrained('roles')->onDelete('cascade');
            $t->timestamps();
            $t->unique(['user_id', 'role_id']);
        });

        $create('customers', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('name');
            $t->string('phone')->nullable();
            $t->string('email')->nullable();
            $t->unsignedBigInteger('assigned_user_id')->nullable();
            $t->decimal('due_balance', 15, 2)->default(0);
            $t->boolean('is_active')->default(true);
            $t->softDeletes();
            $t->timestamps();
        });

        $create('sales_orders', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('order_number')->unique();
            $t->date('order_date')->nullable();
            $t->string('order_type')->default('pos');
            $t->string('status')->default('completed');
            $t->decimal('total_amount', 15, 2)->default(0);
            $t->decimal('paid_amount', 15, 2)->default(0);
            $t->decimal('due_amount', 15, 2)->default(0);
            $t->unsignedBigInteger('customer_id')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        $create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('user_id')->nullable();
            $t->string('user_type')->nullable();
            $t->string('action')->nullable();
            $t->string('model_type')->nullable();
            $t->unsignedBigInteger('model_id')->nullable();
            $t->string('model_name')->nullable();
            $t->json('old_values')->nullable();
            $t->json('new_values')->nullable();
            $t->json('changes')->nullable();
            $t->text('description')->nullable();
            $t->string('ip_address')->nullable();
            $t->text('user_agent')->nullable();
            $t->string('route')->nullable();
            $t->string('method')->nullable();
            $t->json('request_data')->nullable();
            $t->string('status')->default('success');
            $t->text('error_message')->nullable();
            $t->timestamps();
        });
    }

    protected function setupTestData(): void
    {
        $tenantId = $this->tenant->id;

        $perms = [
            ['name' => 'View All Customers', 'slug' => 'customers.view.all', 'group' => 'Customers'],
            ['name' => 'View Own Customers Only', 'slug' => 'customers.view.own', 'group' => 'Customers'],
            ['name' => 'Edit All Customers', 'slug' => 'customers.edit.all', 'group' => 'Customers'],
            ['name' => 'Edit Own Customers Only', 'slug' => 'customers.edit.own', 'group' => 'Customers'],
            ['name' => 'Delete All Customers', 'slug' => 'customers.delete.all', 'group' => 'Customers'],
            ['name' => 'Delete Own Customers Only', 'slug' => 'customers.delete.own', 'group' => 'Customers'],

            ['name' => 'View All Sales Orders', 'slug' => 'sales-orders.view.all', 'group' => 'Sales'],
            ['name' => 'View Own Sales Orders Only', 'slug' => 'sales-orders.view.own', 'group' => 'Sales'],
            ['name' => 'Edit All Sales Orders', 'slug' => 'sales-orders.edit.all', 'group' => 'Sales'],
            ['name' => 'Edit Own Sales Orders Only', 'slug' => 'sales-orders.edit.own', 'group' => 'Sales'],
            ['name' => 'Edit Order (Requires Manager Approval)', 'slug' => 'sales-orders.edit.require-manager', 'group' => 'Sales'],
            ['name' => 'Delete All Sales Orders', 'slug' => 'sales-orders.delete.all', 'group' => 'Sales'],
            ['name' => 'Delete Own Sales Orders Only', 'slug' => 'sales-orders.delete.own', 'group' => 'Sales'],
            ['name' => 'Delete Order (Requires Manager Approval)', 'slug' => 'sales-orders.delete.require-manager', 'group' => 'Sales'],
            ['name' => 'Authorize Order Overrides (Manager)', 'slug' => 'sales-orders.approve-overrides', 'group' => 'Sales'],
        ];

        foreach ($perms as $p) {
            Permission::create(array_merge($p, ['tenant_id' => $tenantId]));
        }

        $this->adminRole = Role::create([
            'tenant_id' => $tenantId,
            'name' => 'Admin Role',
            'slug' => 'admin',
            'is_system' => true,
        ]);

        $this->cashierRole = Role::create([
            'tenant_id' => $tenantId,
            'name' => 'Cashier Role',
            'slug' => 'cashier',
            'is_system' => false,
        ]);

        // Assign all perms to admin
        $this->adminRole->permissions()->sync(Permission::where('tenant_id', $tenantId)->pluck('id'));

        // Assign own + manager approval required perms to cashier
        $cashierPermSlugs = [
            'customers.view.own',
            'customers.edit.own',
            'customers.delete.own',
            'sales-orders.view.own',
            'sales-orders.edit.require-manager',
            'sales-orders.delete.require-manager',
        ];
        $this->cashierRole->permissions()->sync(Permission::where('tenant_id', $tenantId)->whereIn('slug', $cashierPermSlugs)->pluck('id'));

        $this->adminUser = User::create([
            'tenant_id' => $tenantId,
            'name' => 'Admin User',
            'email' => 'admin@maccpro.test',
            'password' => bcrypt('secret'),
        ]);
        $this->adminUser->assignRole($this->adminRole->id);

        $this->cashierUser = User::create([
            'tenant_id' => $tenantId,
            'name' => 'Cashier User',
            'email' => 'cashier@maccpro.test',
            'password' => bcrypt('secret'),
        ]);
        $this->cashierUser->assignRole($this->cashierRole->id);

        $this->otherCashierUser = User::create([
            'tenant_id' => $tenantId,
            'name' => 'Other Cashier',
            'email' => 'other@maccpro.test',
            'password' => bcrypt('secret'),
        ]);
        $this->otherCashierUser->assignRole($this->cashierRole->id);
    }

    public function test_hierarchical_permission_resolution(): void
    {
        // Cashier has customers.view.own, which should satisfy base 'customers.view'
        $this->assertTrue($this->cashierUser->hasPermission('customers.view'));
        $this->assertTrue($this->cashierUser->hasPermission('customers.view.own'));
        $this->assertFalse($this->cashierUser->hasPermission('customers.view.all'));

        // Cashier has sales-orders.view.own, which should satisfy base 'sales-orders.view' and 'sales.view'
        $this->assertTrue($this->cashierUser->hasPermission('sales-orders.view'));
        $this->assertTrue($this->cashierUser->hasPermission('sales.view'));
        $this->assertTrue($this->cashierUser->hasPermission('sales-orders.view.own'));
        $this->assertFalse($this->cashierUser->hasPermission('sales-orders.view.all'));
    }

    public function test_user_scoping_helpers(): void
    {
        // Admin
        $this->assertTrue($this->adminUser->canViewAllCustomers());
        $this->assertFalse($this->adminUser->canViewOwnCustomersOnly());
        $this->assertTrue($this->adminUser->canViewAllSalesOrders());
        $this->assertFalse($this->adminUser->canViewOwnSalesOrdersOnly());
        $this->assertTrue($this->adminUser->canAuthorizeOverrides());
        $this->assertFalse($this->adminUser->requiresManagerApprovalFor('sales-orders.edit'));

        // Cashier
        $this->assertFalse($this->cashierUser->canViewAllCustomers());
        $this->assertTrue($this->cashierUser->canViewOwnCustomersOnly());
        $this->assertFalse($this->cashierUser->canViewAllSalesOrders());
        $this->assertTrue($this->cashierUser->canViewOwnSalesOrdersOnly());
        $this->assertTrue($this->cashierUser->requiresManagerApprovalFor('sales-orders.edit'));
        $this->assertTrue($this->cashierUser->requiresManagerApprovalFor('sales-orders.delete'));
        $this->assertFalse($this->cashierUser->canAuthorizeOverrides());
    }

    public function test_customer_policy_ownership_enforcement(): void
    {
        $policy = new CustomerPolicy;

        $ownCustomer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Own Customer',
            'phone' => '01711111111',
            'assigned_user_id' => $this->cashierUser->id,
        ]);

        $otherCustomer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Other Customer',
            'phone' => '01822222222',
            'assigned_user_id' => $this->otherCashierUser->id,
        ]);

        // Admin can view/update/delete any customer
        $this->assertTrue($policy->view($this->adminUser, $ownCustomer));
        $this->assertTrue($policy->view($this->adminUser, $otherCustomer));
        $this->assertTrue($policy->update($this->adminUser, $otherCustomer));
        $this->assertTrue($policy->delete($this->adminUser, $otherCustomer));

        // Cashier can only view/update/delete own customer
        $this->assertTrue($policy->view($this->cashierUser, $ownCustomer));
        $this->assertFalse($policy->view($this->cashierUser, $otherCustomer));
        $this->assertTrue($policy->update($this->cashierUser, $ownCustomer));
        $this->assertFalse($policy->update($this->cashierUser, $otherCustomer));
        $this->assertTrue($policy->delete($this->cashierUser, $ownCustomer));
        $this->assertFalse($policy->delete($this->cashierUser, $otherCustomer));
    }

    public function test_sales_order_policy_ownership_and_manager_elevation(): void
    {
        $policy = new SalesOrderPolicy;

        $ownOrder = SalesOrder::create([
            'tenant_id' => $this->tenant->id,
            'order_number' => 'POS-20260907-0001',
            'status' => 'pending',
            'total_amount' => 1500.00,
            'created_by' => $this->cashierUser->id,
        ]);

        $otherOrder = SalesOrder::create([
            'tenant_id' => $this->tenant->id,
            'order_number' => 'POS-20260907-0002',
            'status' => 'pending',
            'total_amount' => 2500.00,
            'created_by' => $this->otherCashierUser->id,
        ]);

        // Admin can view/update/delete any order directly
        $this->assertTrue($policy->view($this->adminUser, $ownOrder));
        $this->assertTrue($policy->view($this->adminUser, $otherOrder));
        $this->assertTrue($policy->update($this->adminUser, $otherOrder));
        $this->assertTrue($policy->delete($this->adminUser, $otherOrder));

        // Cashier view scoping: can only view own order
        $this->assertTrue($policy->view($this->cashierUser, $ownOrder));
        $this->assertFalse($policy->view($this->cashierUser, $otherOrder));

        // Cashier update/delete: requires manager approval
        // Without manager PIN, update/delete returns false
        $this->assertFalse($policy->update($this->cashierUser, $ownOrder));
        $this->assertFalse($policy->delete($this->cashierUser, $ownOrder));

        // With manager PIN in request, update/delete returns true
        request()->merge(['_verified_pin' => '1234']);
        $this->assertTrue($policy->update($this->cashierUser, $ownOrder));
        $this->assertTrue($policy->delete($this->cashierUser, $ownOrder));
        request()->replace([]);
    }

    public function test_automatic_creation_ownership_hooks(): void
    {
        $this->actingAs($this->cashierUser);

        $customer = Customer::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Auto Created Customer',
            'phone' => '01933333333',
        ]);

        $this->assertEquals($this->cashierUser->id, $customer->assigned_user_id);

        $order = SalesOrder::create([
            'tenant_id' => $this->tenant->id,
            'status' => 'draft',
            'total_amount' => 500.00,
        ]);

        $this->assertEquals($this->cashierUser->id, $order->created_by);
    }

    public function test_role_controller_presets_contain_granular_permissions(): void
    {
        $ref = new \ReflectionClass(RoleController::class);
        $constants = $ref->getConstants();

        $this->assertArrayHasKey('ROLE_PRESETS', $constants);
        $presets = $constants['ROLE_PRESETS'];

        // Manager preset has .all and .approve-overrides
        $this->assertContains('customers.view.all', $presets['manager']);
        $this->assertContains('sales-orders.view.all', $presets['manager']);
        $this->assertContains('sales-orders.approve-overrides', $presets['manager']);

        // Cashier preset has .own and .require-manager
        $this->assertContains('customers.view.own', $presets['cashier']);
        $this->assertContains('sales-orders.view.own', $presets['cashier']);
        $this->assertContains('sales-orders.edit.require-manager', $presets['cashier']);
        $this->assertContains('sales-orders.delete.require-manager', $presets['cashier']);
    }
}
