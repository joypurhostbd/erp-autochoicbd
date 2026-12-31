<?php

declare(strict_types=1);

namespace App\Modules\Crm\Tests\Feature;

use App\Modules\Crm\Actions\CreateCustomerAction;
use App\Modules\Crm\Models\Customer;
use App\Modules\Hr\Models\Employee;
use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Sales\Actions\QuickCreatePosCustomerAction;
use App\Modules\Sales\UI\WEB\Controllers\SalesOrderController;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Stancl\Tenancy\Events\TenantCreated;
use Stancl\Tenancy\Events\TenantDeleted;
use Tests\TestCase;

class CustomerPhoneNormalizationAndDuplicatePreventionTest extends TestCase
{
    protected Tenant $tenant;

    protected User $adminUser;

    protected Employee $adminEmployee;

    protected function setUp(): void
    {
        parent::setUp();

        config(['tenancy.bootstrappers' => []]);
        Event::forget(TenantCreated::class);
        Event::forget(TenantDeleted::class);

        $this->createCentralTenantsTable();
        $this->createTenantTables();

        $this->tenant = Tenant::create(['id' => 'tenant_phone_test']);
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
        Schema::dropIfExists('audit_logs');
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
            $t->timestamps();
        });

        Schema::create('permissions', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('module')->default('crm');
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
            $t->string('status')->default('active');
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('name');
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->date('date_of_birth')->nullable();
            $t->string('gender')->nullable();
            $t->string('address')->nullable();
            $t->string('city')->nullable();
            $t->string('state')->nullable();
            $t->string('zip_code')->nullable();
            $t->string('country')->nullable();
            $t->decimal('loyalty_points', 10, 2)->default(0);
            $t->string('loyalty_level')->default('bronze');
            $t->string('customer_group')->default('retail');
            $t->unsignedBigInteger('assigned_user_id')->nullable();
            $t->unsignedBigInteger('assigned_employee_id')->nullable();
            $t->decimal('store_credit_balance', 10, 2)->default(0);
            $t->decimal('due_balance', 10, 2)->default(0);
            $t->decimal('credit_limit', 10, 2)->default(0);
            $t->decimal('total_spent', 10, 2)->default(0);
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
        $this->adminUser = User::create([
            'tenant_id' => 'tenant_phone_test',
            'name' => 'Admin User',
            'email' => 'admin_phone@example.com',
            'password' => bcrypt('password'),
            'is_super_admin' => false,
        ]);

        $this->adminEmployee = Employee::create([
            'tenant_id' => 'tenant_phone_test',
            'user_id' => $this->adminUser->id,
            'employee_id' => 'EMP-ADMIN-PHONE',
            'first_name' => 'Admin',
            'last_name' => 'Phone',
            'status' => 'active',
        ]);

        $this->adminUser->update(['employee_id' => $this->adminEmployee->id]);

        $permCreate = Permission::create(['name' => 'Create Customers', 'slug' => 'customers.create']);
        $permView = Permission::create(['name' => 'View Customers', 'slug' => 'customers.view']);

        $role = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $role->permissions()->attach([$permCreate->id, $permView->id]);
        $this->adminUser->roles()->attach($role->id);
    }

    public function test_phone_number_normalization_helper(): void
    {
        $this->assertEquals('01972101994', Customer::normalizePhoneNumber('+8801972101994'));
        $this->assertEquals('01972101994', Customer::normalizePhoneNumber('8801972101994'));
        $this->assertEquals('01972101994', Customer::normalizePhoneNumber('008801972101994'));
        $this->assertEquals('01972101994', Customer::normalizePhoneNumber('+88 01972 101994'));
        $this->assertEquals('01972101994', Customer::normalizePhoneNumber('+88-01972101994'));
        $this->assertEquals('01972101994', Customer::normalizePhoneNumber('01972-101994'));
        $this->assertEquals('01972101994', Customer::normalizePhoneNumber('01972101994'));
        $this->assertEquals('01972101994', Customer::normalizePhoneNumber('1972101994'));

        // Other active BD operators (013, 014, 015, 016, 017, 018)
        $this->assertEquals('01712345678', Customer::normalizePhoneNumber('+8801712345678'));
        $this->assertEquals('01812345678', Customer::normalizePhoneNumber('8801812345678'));
        $this->assertEquals('01312345678', Customer::normalizePhoneNumber('+8801312345678'));
        $this->assertEquals('01412345678', Customer::normalizePhoneNumber('+8801412345678'));
        $this->assertEquals('01512345678', Customer::normalizePhoneNumber('+8801512345678'));
        $this->assertEquals('01612345678', Customer::normalizePhoneNumber('+8801612345678'));
    }

    public function test_customer_model_normalizes_phone_on_save(): void
    {
        $this->actingAs($this->adminUser);

        $customer = Customer::create([
            'tenant_id' => 'tenant_phone_test',
            'name' => 'Original Customer',
            'phone' => '+8801972101994',
        ]);

        $this->assertEquals('01972101994', $customer->phone);
        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'phone' => '01972101994',
        ]);
    }

    public function test_crm_create_customer_action_rejects_duplicate_phone_in_different_formats(): void
    {
        $this->actingAs($this->adminUser);

        // First customer with standard format
        Customer::create([
            'tenant_id' => 'tenant_phone_test',
            'name' => 'Existing Customer',
            'phone' => '01972101994',
        ]);

        // Attempting to create with +880 format must fail validation
        $action = app(CreateCustomerAction::class);
        $request = Request::create('/customers', 'POST', [
            'name' => 'Duplicate Attempt',
            'phone' => '+8801972101994',
        ]);

        $this->expectException(ValidationException::class);
        $action->asController($request);
    }

    public function test_sales_order_quick_create_rejects_duplicate_phone_in_different_formats(): void
    {
        $this->actingAs($this->adminUser);

        Customer::create([
            'tenant_id' => 'tenant_phone_test',
            'name' => 'Existing Customer',
            'phone' => '01972101994',
        ]);

        $controller = app(SalesOrderController::class);

        // Attempt duplicate with 880 prefix
        $request = Request::create('/sales-orders/quick-create-customer', 'POST', [
            'name' => 'Duplicate SO Customer',
            'phone' => '8801972101994',
            'email' => 'so_dup@example.com',
        ]);

        $this->expectException(ValidationException::class);
        $controller->quickCreateCustomer($request);
    }

    public function test_sales_order_quick_create_succeeds_and_normalizes_unique_phone(): void
    {
        $this->actingAs($this->adminUser);

        $controller = app(SalesOrderController::class);
        $request = Request::create('/sales-orders/quick-create-customer', 'POST', [
            'name' => 'Valid SO Customer',
            'phone' => '+8801811223344',
            'email' => 'valid_so@example.com',
            'assigned_employee_id' => $this->adminEmployee->id,
        ]);

        $response = $controller->quickCreateCustomer($request);
        $data = json_decode($response->getContent(), true);

        $this->assertTrue($data['success']);
        $this->assertEquals('01811223344', $data['data']['phone']);

        $this->assertDatabaseHas('customers', [
            'id' => $data['data']['id'],
            'phone' => '01811223344',
            'assigned_employee_id' => $this->adminEmployee->id,
        ]);
    }

    public function test_pos_quick_create_action_rejects_duplicate_phone_in_different_formats(): void
    {
        $this->actingAs($this->adminUser);

        Customer::create([
            'tenant_id' => 'tenant_phone_test',
            'name' => 'Existing Customer',
            'phone' => '01972101994',
        ]);

        $action = app(QuickCreatePosCustomerAction::class);

        // Attempt duplicate with spaces and dashes
        $request = Request::create('/pos/customers/quick-create', 'POST', [
            'name' => 'Duplicate POS Customer',
            'phone' => '+88 01972-101994',
        ]);

        $this->expectException(ValidationException::class);
        $action->asController($request);
    }

    public function test_pos_quick_create_action_succeeds_and_normalizes_unique_phone(): void
    {
        $this->actingAs($this->adminUser);

        $action = app(QuickCreatePosCustomerAction::class);
        $request = Request::create('/pos/customers/quick-create', 'POST', [
            'name' => 'Valid POS Customer',
            'phone' => '+8801722334455',
            'address' => 'Mirpur, Dhaka',
            'assigned_employee_id' => $this->adminEmployee->id,
        ], [], [], ['HTTP_ACCEPT' => 'application/json']);

        $response = $action->asController($request);
        $data = json_decode($response->getContent(), true);

        $this->assertTrue($data['success']);
        $this->assertEquals('01722334455', $data['data']['phone']);
        $this->assertEquals($this->adminEmployee->id, $data['data']['assigned_employee_id']);

        $this->assertDatabaseHas('customers', [
            'id' => $data['data']['id'],
            'phone' => '01722334455',
            'assigned_employee_id' => $this->adminEmployee->id,
        ]);
    }
}
