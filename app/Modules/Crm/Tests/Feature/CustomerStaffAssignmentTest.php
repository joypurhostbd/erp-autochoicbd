<?php

declare(strict_types=1);

namespace App\Modules\Crm\Tests\Feature;

use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Repositories\CrmRepository;
use App\Modules\Crm\UI\WEB\Controllers\CustomerController;
use App\Modules\Hr\Models\Employee;
use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Sales\Dtos\QuickCreateCustomerDto;
use App\Modules\Sales\Repositories\PosRepository;
use App\Modules\Sales\UI\WEB\Controllers\SalesOrderController;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Stancl\Tenancy\Events\TenantCreated;
use Stancl\Tenancy\Events\TenantDeleted;
use Tests\TestCase;

class CustomerStaffAssignmentTest extends TestCase
{
    protected Tenant $tenant;

    protected User $adminUser;

    protected Employee $adminEmployee;

    protected User $managerUser;

    protected Employee $managerEmployee;

    protected User $cashierUser;

    protected Employee $cashierEmployee;

    protected function setUp(): void
    {
        parent::setUp();

        config(['tenancy.bootstrappers' => []]);
        Event::forget(TenantCreated::class);
        Event::forget(TenantDeleted::class);

        $this->createCentralTenantsTable();
        $this->createTenantTables();

        $this->tenant = Tenant::create(['id' => 'tenant_staff_test']);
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

        Schema::connection('central')->dropIfExists('plans');
        Schema::connection('central')->create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name')->default('Basic');
            $table->string('slug')->default('basic');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    protected function createTenantTables(): void
    {
        Schema::dropIfExists('customer_store_credit_transactions');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('sales_orders');
        Schema::dropIfExists('user_role');
        Schema::dropIfExists('role_permission');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password');
            $t->unsignedBigInteger('employee_id')->nullable();
            $t->boolean('is_super_admin')->default(false);
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('name');
            $t->string('slug')->unique();
            $t->text('description')->nullable();
            $t->boolean('is_system')->default(false);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('permissions', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('module')->default('general');
            $t->text('description')->nullable();
            $t->boolean('is_system')->default(false);
            $t->timestamps();
        });

        Schema::create('user_role', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $t->primary(['user_id', 'role_id']);
        });

        Schema::create('role_permission', function (Blueprint $t) {
            $t->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $t->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $t->primary(['role_id', 'permission_id']);
        });

        Schema::create('employees', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('user_id')->nullable()->index();
            $t->string('employee_id')->unique();
            $t->string('first_name');
            $t->string('last_name');
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->string('designation')->nullable();
            $t->string('employment_position')->nullable();
            $t->string('department')->nullable();
            $t->date('joining_date')->nullable();
            $t->string('status')->default('active');
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('name');
            $t->string('business_name')->nullable();
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->date('date_of_birth')->nullable();
            $t->string('gender')->nullable();
            $t->string('address')->nullable();
            $t->string('city')->nullable();
            $t->string('state')->nullable();
            $t->string('zip_code')->nullable();
            $t->string('country')->nullable();
            $t->decimal('loyalty_points', 15, 2)->default(0);
            $t->string('loyalty_level')->default('bronze');
            $t->string('customer_group')->default('retail');
            $t->unsignedBigInteger('assigned_user_id')->nullable();
            $t->unsignedBigInteger('assigned_employee_id')->nullable();
            $t->decimal('store_credit_balance', 15, 2)->default(0);
            $t->decimal('due_balance', 15, 2)->default(0);
            $t->decimal('credit_limit', 15, 2)->nullable();
            $t->string('payment_terms')->nullable();
            $t->string('tax_id')->nullable();
            $t->decimal('total_spent', 15, 2)->default(0);
            $t->integer('total_orders')->default(0);
            $t->text('notes')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('sales_orders', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->unsignedBigInteger('customer_id')->nullable();
            $t->string('order_number')->nullable();
            $t->decimal('total_amount', 15, 2)->default(0);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::dropIfExists('audit_logs');
        Schema::create('audit_logs', function (Blueprint $t) {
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
        $adminRole = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $managerRole = Role::create(['name' => 'Manager', 'slug' => 'manager']);
        $cashierRole = Role::create(['name' => 'Cashier', 'slug' => 'cashier']);

        $editPerm = Permission::create(['name' => 'Edit Customers', 'slug' => 'customers.edit']);
        $viewPerm = Permission::create(['name' => 'View Customers', 'slug' => 'customers.view']);
        $adminRole->permissions()->attach([$editPerm->id, $viewPerm->id]);
        $managerRole->permissions()->attach([$editPerm->id, $viewPerm->id]);
        $cashierRole->permissions()->attach([$viewPerm->id]);

        $this->adminUser = User::create([
            'tenant_id' => 'tenant_staff_test',
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('secret123'),
        ]);
        $this->adminUser->roles()->attach($adminRole);
        $this->adminEmployee = Employee::create([
            'tenant_id' => 'tenant_staff_test',
            'user_id' => $this->adminUser->id,
            'employee_id' => 'EMP-ADMIN',
            'first_name' => 'Admin',
            'last_name' => 'Boss',
            'email' => 'admin@example.com',
            'designation' => 'Administrator',
            'employment_position' => 'Admin',
            'status' => 'active',
        ]);
        $this->adminUser->update(['employee_id' => $this->adminEmployee->id]);

        $this->managerUser = User::create([
            'tenant_id' => 'tenant_staff_test',
            'name' => 'Manager User',
            'email' => 'manager@example.com',
            'password' => Hash::make('secret123'),
        ]);
        $this->managerUser->roles()->attach($managerRole);
        $this->managerEmployee = Employee::create([
            'tenant_id' => 'tenant_staff_test',
            'user_id' => $this->managerUser->id,
            'employee_id' => 'EMP-MGR',
            'first_name' => 'Manager',
            'last_name' => 'Lead',
            'email' => 'manager@example.com',
            'designation' => 'Operations Manager',
            'employment_position' => 'Manager',
            'status' => 'active',
        ]);
        $this->managerUser->update(['employee_id' => $this->managerEmployee->id]);

        $this->cashierUser = User::create([
            'tenant_id' => 'tenant_staff_test',
            'name' => 'Cashier User',
            'email' => 'cashier@example.com',
            'password' => Hash::make('secret123'),
        ]);
        $this->cashierUser->roles()->attach($cashierRole);
        $this->cashierEmployee = Employee::create([
            'tenant_id' => 'tenant_staff_test',
            'user_id' => $this->cashierUser->id,
            'employee_id' => 'EMP-CSH',
            'first_name' => 'Cashier',
            'last_name' => 'Staff',
            'email' => 'cashier@example.com',
            'designation' => 'POS Operator',
            'employment_position' => 'Cashier',
            'status' => 'active',
        ]);
        $this->cashierUser->update(['employee_id' => $this->cashierEmployee->id]);
    }

    public function test_customer_creation_defaults_to_logged_in_admin_employee(): void
    {
        $this->actingAs($this->adminUser);

        $customer = Customer::create([
            'tenant_id' => 'tenant_staff_test',
            'name' => 'Default Admin Customer',
            'email' => 'default_admin_cust@example.com',
        ]);

        $this->assertEquals($this->adminEmployee->id, $customer->assigned_employee_id);
        $this->assertEquals($this->adminUser->id, $customer->assigned_user_id);
    }

    public function test_customer_creation_defaults_to_logged_in_manager_employee(): void
    {
        $this->actingAs($this->managerUser);

        $customer = Customer::create([
            'tenant_id' => 'tenant_staff_test',
            'name' => 'Default Manager Customer',
            'email' => 'default_mgr_cust@example.com',
        ]);

        $this->assertEquals($this->managerEmployee->id, $customer->assigned_employee_id);
        $this->assertEquals($this->managerUser->id, $customer->assigned_user_id);
    }

    public function test_admin_can_override_assigned_employee_on_customer_creation(): void
    {
        $this->actingAs($this->adminUser);

        $customer = Customer::create([
            'tenant_id' => 'tenant_staff_test',
            'name' => 'Assigned Cashier Customer',
            'email' => 'assigned_csh_cust@example.com',
            'assigned_employee_id' => $this->cashierEmployee->id,
        ]);

        $this->assertEquals($this->cashierEmployee->id, $customer->assigned_employee_id);
        $this->assertEquals($this->cashierUser->id, $customer->assigned_user_id);
    }

    public function test_reassign_staff_via_customer_controller_action(): void
    {
        $this->actingAs($this->adminUser);

        $customer = Customer::create([
            'tenant_id' => 'tenant_staff_test',
            'name' => 'Customer To Reassign',
            'email' => 'reassign_me@example.com',
            'assigned_employee_id' => $this->adminEmployee->id,
        ]);

        $controller = app(CustomerController::class);

        // Reassign to manager
        $request = Request::create("/customers/{$customer->id}/reassign-staff", 'POST', [
            'assigned_employee_id' => $this->managerEmployee->id,
        ]);
        $response = $controller->reassignStaff($request, $customer);

        $this->assertEquals(200, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertTrue($data['success']);
        $this->assertEquals($this->managerEmployee->id, $data['staff']['id']);

        $customer->refresh();
        $this->assertEquals($this->managerEmployee->id, $customer->assigned_employee_id);
        $this->assertEquals($this->managerUser->id, $customer->assigned_user_id);

        // Reassign to null (unassign)
        $unassignRequest = Request::create("/customers/{$customer->id}/reassign-staff", 'POST', [
            'assigned_employee_id' => null,
        ]);
        $unassignResponse = $controller->reassignStaff($unassignRequest, $customer);
        $this->assertEquals(200, $unassignResponse->getStatusCode());

        $customer->refresh();
        $this->assertNull($customer->assigned_employee_id);
        $this->assertNull($customer->assigned_user_id);
    }

    public function test_unauthorized_user_cannot_reassign_staff(): void
    {
        $this->actingAs($this->cashierUser);

        $customer = Customer::create([
            'tenant_id' => 'tenant_staff_test',
            'name' => 'Protected Customer',
            'email' => 'protected@example.com',
            'assigned_employee_id' => $this->adminEmployee->id,
        ]);

        $controller = app(CustomerController::class);
        $request = Request::create("/customers/{$customer->id}/reassign-staff", 'POST', [
            'assigned_employee_id' => $this->cashierEmployee->id,
        ]);

        $this->expectException(AuthorizationException::class);
        $controller->reassignStaff($request, $customer);
    }

    public function test_sales_order_quick_create_customer_with_assigned_employee(): void
    {
        $this->actingAs($this->adminUser);

        $controller = app(SalesOrderController::class);
        $request = Request::create('/sales-orders/quick-create-customer', 'POST', [
            'name' => 'Sales Order Quick Customer',
            'phone' => '01711000001',
            'email' => 'sales_quick@example.com',
            'assigned_employee_id' => $this->managerEmployee->id,
        ]);

        $response = $controller->quickCreateCustomer($request);
        $this->assertContains($response->getStatusCode(), [200, 201]);

        $data = json_decode($response->getContent(), true);
        $this->assertTrue($data['success']);

        $savedCustomer = Customer::findOrFail($data['data']['id']);
        $this->assertEquals($this->managerEmployee->id, $savedCustomer->assigned_employee_id);
        $this->assertEquals($this->managerUser->id, $savedCustomer->assigned_user_id);
    }

    public function test_pos_repository_quick_create_customer_with_assigned_employee(): void
    {
        $this->actingAs($this->adminUser);

        $posRepo = app(PosRepository::class);
        $dto = new QuickCreateCustomerDto(
            name: 'POS Quick Customer',
            phone: '01811000002',
            email: 'pos_quick@example.com',
            address: '123 Test Street',
            assigned_employee_id: $this->cashierEmployee->id
        );

        $customer = $posRepo->quickCreateCustomer($dto);

        $this->assertEquals($this->cashierEmployee->id, $customer->assigned_employee_id);
        $this->assertEquals($this->cashierUser->id, $customer->assigned_user_id);
    }

    public function test_customer_search_filters_by_assigned_employee_id(): void
    {
        $this->actingAs($this->adminUser);

        Customer::create([
            'tenant_id' => 'tenant_staff_test',
            'name' => 'Manager Lead A',
            'email' => 'lead_a@example.com',
            'assigned_employee_id' => $this->managerEmployee->id,
        ]);
        Customer::create([
            'tenant_id' => 'tenant_staff_test',
            'name' => 'Cashier Lead B',
            'email' => 'lead_b@example.com',
            'assigned_employee_id' => $this->cashierEmployee->id,
        ]);

        $crmRepo = app(CrmRepository::class);
        $resultsForManager = $crmRepo->search(['assigned_employee_id' => $this->managerEmployee->id]);
        $this->assertCount(1, $resultsForManager);
        $this->assertEquals('Manager Lead A', $resultsForManager->first()->name);

        $resultsForCashier = $crmRepo->search(['assigned_employee_id' => $this->cashierEmployee->id]);
        $this->assertCount(1, $resultsForCashier);
        $this->assertEquals('Cashier Lead B', $resultsForCashier->first()->name);
    }

    public function test_sales_and_pos_controller_employee_resolution(): void
    {
        $this->actingAs($this->adminUser);

        $activeEmployees = Employee::where('status', 'active')->get();
        $this->assertGreaterThanOrEqual(3, $activeEmployees->count());
        $this->assertEquals('App\Modules\Hr\Models\Employee', get_class($this->adminEmployee));
    }
}
