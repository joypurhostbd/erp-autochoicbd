<?php

declare(strict_types=1);

namespace App\Modules\Identity\Tests\Feature;

use App\Modules\Hr\Actions\CreateEmployeeAction;
use App\Modules\Hr\Contracts\HrRepositoryInterface;
use App\Modules\Hr\Dtos\CreateEmployeeDto;
use App\Modules\Hr\Models\Employee;
use App\Modules\Hr\Repositories\HrRepository;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\UserEmployeeSyncService;
use App\Modules\Identity\UI\WEB\Controllers\UserController;
use App\Modules\SuperAdmin\Jobs\CreateTenantAdminUser;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Stancl\Tenancy\Events\TenantCreated;
use Stancl\Tenancy\Events\TenantDeleted;
use Tests\TestCase;

class UserEmployeeSyncTest extends TestCase
{
    protected Tenant $tenant;

    protected Role $adminRole;

    protected Role $cashierRole;

    protected Role $managerRole;

    protected function setUp(): void
    {
        parent::setUp();

        config(['tenancy.bootstrappers' => []]);
        Event::forget(TenantCreated::class);
        Event::forget(TenantDeleted::class);

        $this->createCentralTenantsTable();
        $this->createTenantTables();

        $this->tenant = Tenant::create(['id' => 'tenant_sync_test']);
        tenancy()->initialize($this->tenant);

        $this->app->bind(HrRepositoryInterface::class, HrRepository::class);

        $this->setupRoles();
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
            $table->string('admin_name')->nullable();
            $table->string('admin_email')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_suspended')->default(false);
            $table->timestamps();
        });

        Schema::connection('central')->dropIfExists('plans');
        Schema::connection('central')->create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name')->default('Basic');
            $table->string('slug')->default('basic');
            $table->integer('max_users')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    protected function createTenantTables(): void
    {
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
            $t->string('position')->nullable();
            $t->string('department')->nullable();
            $t->date('hire_date')->nullable();
            $t->date('birth_date')->nullable();
            $t->string('gender')->nullable();
            $t->text('address')->nullable();
            $t->string('city')->nullable();
            $t->string('state')->nullable();
            $t->string('zip_code')->nullable();
            $t->string('country')->nullable();
            $t->decimal('salary', 10, 2)->default(0);
            $t->string('employment_type')->default('full-time');
            $t->string('status')->default('active');
            $t->date('termination_date')->nullable();
            $t->text('termination_reason')->nullable();
            $t->string('emergency_contact_name')->nullable();
            $t->string('emergency_contact_phone')->nullable();
            $t->string('emergency_contact_relationship')->nullable();
            $t->string('photo')->nullable();
            $t->text('notes')->nullable();
            $t->json('attributes')->nullable();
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

    protected function setupRoles(): void
    {
        $this->adminRole = Role::create([
            'tenant_id' => 'tenant_sync_test',
            'name' => 'Administrator',
            'slug' => 'administrator',
            'is_system' => true,
            'is_active' => true,
        ]);

        $this->cashierRole = Role::create([
            'tenant_id' => 'tenant_sync_test',
            'name' => 'Cashier',
            'slug' => 'cashier',
            'is_system' => false,
            'is_active' => true,
        ]);

        $this->managerRole = Role::create([
            'tenant_id' => 'tenant_sync_test',
            'name' => 'Store Manager',
            'slug' => 'store-manager',
            'is_system' => false,
            'is_active' => true,
        ]);
    }

    public function test_sync_user_to_employee_auto_creates_employee_with_role_position(): void
    {
        $user = User::create([
            'tenant_id' => 'tenant_sync_test',
            'name' => 'Arif Hossain',
            'email' => 'arif@example.com',
            'password' => Hash::make('password123'),
        ]);
        $user->syncRoles([$this->cashierRole->id]);

        $syncService = app(UserEmployeeSyncService::class);
        $employee = $syncService->syncUserToEmployee($user, [
            'department' => 'Sales',
            'phone' => '+8801700000001',
            'salary' => 20000.00,
        ]);

        $this->assertNotNull($employee);
        $this->assertEquals($user->id, $employee->user_id);
        $this->assertEquals('Arif', $employee->first_name);
        $this->assertEquals('Hossain', $employee->last_name);
        $this->assertEquals('arif@example.com', $employee->email);
        $this->assertEquals('Cashier', $employee->position);
        $this->assertEquals('Sales', $employee->department);
        $this->assertEquals(20000.00, (float) $employee->salary);

        // Verify relationship from User model
        $user->refresh();
        $this->assertNotNull($user->employee);
        $this->assertEquals($employee->id, $user->employee->id);
    }

    public function test_user_controller_store_auto_creates_employee(): void
    {
        $controller = app(UserController::class);

        $request = new Request([
            'name' => 'Tanvir Ahmed',
            'email' => 'tanvir@example.com',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'roles' => [$this->managerRole->id],
            'create_employee' => 1,
            'phone' => '+8801800000002',
            'department' => 'Operations',
            'salary' => 35000.00,
        ]);

        $response = $controller->store($request);
        $this->assertEquals(302, $response->getStatusCode());

        $user = User::where('email', 'tanvir@example.com')->first();
        $this->assertNotNull($user);

        $employee = Employee::where('user_id', $user->id)->first();
        $this->assertNotNull($employee);
        $this->assertEquals('Tanvir', $employee->first_name);
        $this->assertEquals('Ahmed', $employee->last_name);
        $this->assertEquals('Store Manager', $employee->position);
        $this->assertEquals('Operations', $employee->department);
    }

    public function test_user_controller_update_syncs_employee_position(): void
    {
        $user = User::create([
            'tenant_id' => 'tenant_sync_test',
            'name' => 'Kamal Hasan',
            'email' => 'kamal@example.com',
            'password' => Hash::make('secret1234'),
        ]);
        $user->syncRoles([$this->cashierRole->id]);

        $syncService = app(UserEmployeeSyncService::class);
        $employee = $syncService->syncUserToEmployee($user);
        $this->assertEquals('Cashier', $employee->position);

        // Update role to Administrator
        $controller = app(UserController::class);
        $request = new Request([
            'name' => 'Kamal Hasan Senior',
            'email' => 'kamal@example.com',
            'roles' => [$this->adminRole->id],
        ]);

        $controller->update($request, (string) $user->id);

        $employee->refresh();
        $this->assertEquals('Administrator', $employee->position);
    }

    public function test_create_employee_with_user_login_account(): void
    {
        $action = app(CreateEmployeeAction::class);

        $dto = new CreateEmployeeDto(
            first_name: 'Nusrat',
            last_name: 'Jahan',
            email: 'nusrat@example.com',
            phone: '+8801900000003',
            department: 'Cashier',
            role_id: $this->cashierRole->id,
            create_user: true,
            user_password: 'password12345',
        );

        $employee = $action->run($dto);

        $this->assertNotNull($employee);
        $this->assertEquals('Cashier', $employee->position);
        $this->assertNotNull($employee->user_id);

        $user = User::find($employee->user_id);
        $this->assertNotNull($user);
        $this->assertEquals('nusrat@example.com', $user->email);
        $this->assertTrue(Hash::check('password12345', $user->password));
        $this->assertTrue($user->roles()->where('roles.id', $this->cashierRole->id)->exists());
    }

    public function test_sync_all_existing_users_and_employees(): void
    {
        // 1. Create a user without an employee
        $user = User::create([
            'tenant_id' => 'tenant_sync_test',
            'name' => 'Standalone User',
            'email' => 'standalone@example.com',
            'password' => Hash::make('password'),
        ]);
        $user->syncRoles([$this->managerRole->id]);

        // 2. Create an employee without user_id
        $unlinkedEmployee = Employee::create([
            'tenant_id' => 'tenant_sync_test',
            'employee_id' => 'EMP-TEST-999',
            'first_name' => 'Legacy',
            'last_name' => 'Staff',
            'email' => 'legacy@example.com',
            'status' => 'active',
            'employment_type' => 'full-time',
        ]);

        // Create matching user for legacy employee
        $legacyUser = User::create([
            'tenant_id' => 'tenant_sync_test',
            'name' => 'Legacy Staff',
            'email' => 'legacy@example.com',
            'password' => Hash::make('password'),
        ]);
        $legacyUser->syncRoles([$this->cashierRole->id]);

        $syncService = app(UserEmployeeSyncService::class);
        $stats = $syncService->syncAll();

        $this->assertGreaterThanOrEqual(2, $stats['users_synced']);

        // Assert standalone user now has employee with role position
        $standaloneEmp = Employee::where('user_id', $user->id)->first();
        $this->assertNotNull($standaloneEmp);
        $this->assertEquals('Store Manager', $standaloneEmp->position);

        // Assert legacy employee has user_id linked and position updated
        $unlinkedEmployee->refresh();
        $this->assertEquals($legacyUser->id, $unlinkedEmployee->user_id);
        $this->assertEquals('Cashier', $unlinkedEmployee->position);
    }

    public function test_employee_model_resolved_position_accessor(): void
    {
        $user = User::create([
            'tenant_id' => 'tenant_sync_test',
            'name' => 'Support User',
            'email' => 'support@example.com',
            'password' => Hash::make('password'),
        ]);
        $user->syncRoles([$this->managerRole->id]);

        $employee = Employee::create([
            'tenant_id' => 'tenant_sync_test',
            'user_id' => $user->id,
            'employee_id' => 'EMP-TEST-001',
            'first_name' => 'Support',
            'last_name' => 'User',
            'email' => 'support@example.com',
            'position' => null, // empty position
            'status' => 'active',
            'employment_type' => 'full-time',
        ]);

        $this->assertEquals('Store Manager', $employee->resolved_position);

        // With explicit position set
        $employee->position = 'Senior Executive';
        $this->assertEquals('Senior Executive', $employee->resolved_position);
    }

    public function test_user_assign_role_and_sync_roles_auto_syncs_employee(): void
    {
        $user = User::create([
            'tenant_id' => 'tenant_sync_test',
            'name' => 'Role Hook User',
            'email' => 'rolehook@example.com',
            'password' => Hash::make('password123'),
        ]);

        // Assign role directly via Model method
        $user->assignRole($this->cashierRole->id);

        $employee = Employee::where('user_id', $user->id)->first();
        $this->assertNotNull($employee);
        $this->assertEquals('Cashier', $employee->position);

        // Now sync roles to manager
        $user->syncRoles([$this->managerRole->id]);

        $employee->refresh();
        $this->assertEquals('Store Manager', $employee->position);
    }

    public function test_tenant_creation_admin_user_provisions_employee_automatically(): void
    {
        $this->tenant->admin_name = 'Super Tenant Admin';
        $this->tenant->admin_email = 'tenantadmin@testcorp.com';
        $this->tenant->admin_password = 'secretPassword123';
        $this->tenant->save();

        // Run the CreateTenantAdminUser job
        $job = new CreateTenantAdminUser($this->tenant);
        $job->handle();

        // Verify User was created
        $user = User::where('email', 'tenantadmin@testcorp.com')->first();
        $this->assertNotNull($user, 'Tenant admin user should be created.');
        $this->assertEquals('Super Tenant Admin', $user->name);

        // Verify Employee profile was automatically created and linked
        $employee = Employee::where('user_id', $user->id)->first();
        $this->assertNotNull($employee, 'Tenant admin employee profile should be auto-created.');
        $this->assertEquals('tenantadmin@testcorp.com', $employee->email);
        $this->assertEquals('Administrator', $employee->position);
        $this->assertEquals('Administration', $employee->department);
        $this->assertEquals('active', $employee->status);
    }

    public function test_create_employee_linked_to_existing_user_without_role_wipe(): void
    {
        $existingUser = User::create([
            'tenant_id' => 'tenant_sync_test',
            'name' => 'Existing Executive',
            'email' => 'exec@example.com',
            'password' => Hash::make('password123'),
        ]);
        $existingUser->assignRole($this->adminRole->id);

        $action = app(CreateEmployeeAction::class);
        $dto = new CreateEmployeeDto(
            first_name: 'Existing',
            last_name: 'Executive',
            email: 'exec@example.com',
            user_id: $existingUser->id,
            role_id: $this->managerRole->id,
        );

        $employee = $action->run($dto);

        $this->assertEquals($existingUser->id, $employee->user_id);
        $this->assertEquals('Store Manager', $employee->position);

        // Ensure user retains original admin role AND has new manager role (no overwrite)
        $existingUser->refresh();
        $this->assertTrue($existingUser->roles()->where('roles.id', $this->adminRole->id)->exists());
        $this->assertTrue($existingUser->roles()->where('roles.id', $this->managerRole->id)->exists());
    }

    public function test_create_employee_action_rules_require_unique_email_when_create_user_is_true(): void
    {
        // Existing user
        User::create([
            'tenant_id' => 'tenant_sync_test',
            'name' => 'Original Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
        ]);

        $action = app(CreateEmployeeAction::class);

        // 1. Missing email when create_user is true
        $validator1 = validator([
            'first_name' => 'Test',
            'last_name' => 'Employee',
            'create_user' => '1',
            'user_password' => 'password123',
            'user_password_confirmation' => 'password123',
        ], $action->rules());

        $this->assertTrue($validator1->fails());
        $this->assertArrayHasKey('email', $validator1->errors()->toArray());

        // 2. Colliding email when create_user is true
        $validator2 = validator([
            'first_name' => 'Test',
            'last_name' => 'Employee',
            'email' => 'admin@example.com',
            'create_user' => '1',
            'user_password' => 'password123',
            'user_password_confirmation' => 'password123',
        ], $action->rules());

        $this->assertTrue($validator2->fails());
        $this->assertArrayHasKey('email', $validator2->errors()->toArray());
    }
}
