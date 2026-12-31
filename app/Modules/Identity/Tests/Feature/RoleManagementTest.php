<?php

declare(strict_types=1);

namespace App\Modules\Identity\Tests\Feature;

use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\UI\WEB\Controllers\RoleController;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Stancl\Tenancy\Events\TenantCreated;
use Stancl\Tenancy\Events\TenantDeleted;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    protected Tenant $tenant;

    protected RoleController $controller;

    protected Permission $perm1;

    protected Permission $perm2;

    protected Permission $perm3;

    protected Role $adminRole;

    protected Role $managerRole;

    protected User $user1;

    protected User $user2;

    protected function setUp(): void
    {
        parent::setUp();

        config(['tenancy.bootstrappers' => []]);
        Event::forget(TenantCreated::class);
        Event::forget(TenantDeleted::class);

        $this->createCentralTenantsTable();
        $this->createTenantTables();

        $this->tenant = Tenant::create(['id' => 'tenant_roles_test']);
        tenancy()->initialize($this->tenant);

        $this->controller = new RoleController;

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

        $this->perm1 = Permission::create([
            'tenant_id' => $tenantId,
            'name' => 'View Products',
            'slug' => 'products.view',
            'group' => 'Products',
        ]);

        $this->perm2 = Permission::create([
            'tenant_id' => $tenantId,
            'name' => 'Create Sales Orders',
            'slug' => 'sales-orders.create',
            'group' => 'Sales',
        ]);

        $this->perm3 = Permission::create([
            'tenant_id' => $tenantId,
            'name' => 'Void Sales Orders',
            'slug' => 'sales-orders.void',
            'group' => 'Sales',
        ]);

        $this->adminRole = Role::create([
            'tenant_id' => $tenantId,
            'name' => 'Administrator',
            'slug' => 'administrator',
            'description' => 'System Core Admin Role',
            'is_system' => true,
            'is_active' => true,
        ]);
        $this->adminRole->assignPermissions([$this->perm1->id, $this->perm2->id, $this->perm3->id]);

        $this->managerRole = Role::create([
            'tenant_id' => $tenantId,
            'name' => 'Store Manager',
            'slug' => 'store-manager',
            'description' => 'Managerial operations',
            'is_system' => false,
            'is_active' => true,
        ]);
        $this->managerRole->assignPermissions([$this->perm1->id, $this->perm2->id]);

        $this->user1 = User::create([
            'tenant_id' => $tenantId,
            'name' => 'User One',
            'email' => 'user1@test.com',
            'password' => 'secret',
        ]);
        $this->user1->assignRole($this->adminRole->id);

        $this->user2 = User::create([
            'tenant_id' => $tenantId,
            'name' => 'User Two',
            'email' => 'user2@test.com',
            'password' => 'secret',
        ]);
    }

    public function test_can_list_roles_with_kpi_counters_and_search_filter(): void
    {
        $request = Request::create('/roles', 'GET');
        $view = $this->controller->index($request);

        $this->assertEquals('roles.index', $view->name());
        $stats = $view->getData()['stats'];

        $this->assertEquals(2, $stats['total_roles']);
        $this->assertEquals(2, $stats['active_roles']);
        $this->assertEquals(1, $stats['system_roles']);
        $this->assertEquals(1, $stats['custom_roles']);
        $this->assertEquals(1, $stats['total_assigned_users']);

        // Search filter
        $searchRequest = Request::create('/roles', 'GET', ['search' => 'Manager']);
        $searchView = $this->controller->index($searchRequest);
        $roles = $searchView->getData()['roles'];

        $this->assertCount(1, $roles);
        $this->assertEquals('Store Manager', $roles->first()->name);

        // System type filter
        $typeRequest = Request::create('/roles', 'GET', ['type' => 'system']);
        $typeView = $this->controller->index($typeRequest);
        $systemRoles = $typeView->getData()['roles'];

        $this->assertCount(1, $systemRoles);
        $this->assertEquals('Administrator', $systemRoles->first()->name);
    }

    public function test_can_create_role_with_permissions_and_slug_auto_generation(): void
    {
        $request = Request::create('/roles', 'POST', [
            'name' => 'Night Cashier',
            'description' => 'Processes night register sales',
            'is_active' => '1',
            'permissions' => [$this->perm1->id, $this->perm2->id],
        ]);

        $response = $this->controller->store($request);

        $this->assertTrue($response->isRedirect());
        $this->assertDatabaseHas('roles', [
            'name' => 'Night Cashier',
            'slug' => 'night-cashier',
            'is_system' => false,
            'is_active' => true,
        ]);

        $createdRole = Role::where('slug', 'night-cashier')->first();
        $this->assertNotNull($createdRole);
        $this->assertEquals(2, $createdRole->permissions()->count());
        $this->assertTrue($createdRole->hasPermission('products.view'));
    }

    public function test_validation_prevents_duplicate_role_name(): void
    {
        $this->expectException(ValidationException::class);

        $request = Request::create('/roles', 'POST', [
            'name' => 'Store Manager', // Already exists
            'description' => 'Duplicate attempt',
        ]);

        $this->controller->store($request);
    }

    public function test_can_clone_role_prepopulating_permissions(): void
    {
        $request = Request::create('/roles/create', 'GET', [
            'clone_from' => $this->managerRole->id,
        ]);

        $view = $this->controller->create($request);

        $this->assertEquals('roles.create', $view->name());
        $data = $view->getData();

        $this->assertNotNull($data['clonedRole']);
        $this->assertEquals('Store Manager', $data['clonedRole']->name);
        $this->assertEquals([$this->perm1->id, $this->perm2->id], $data['clonedPermissionIds']);
    }

    public function test_can_edit_custom_role_with_presets_and_assigned_permissions(): void
    {
        $view = $this->controller->edit($this->managerRole->id);

        $this->assertEquals('roles.edit', $view->name());
        $data = $view->getData();

        $this->assertEquals($this->managerRole->id, $data['role']->id);
        $this->assertEquals([$this->perm1->id, $this->perm2->id], $data['assignedPermissionIds']);
        $this->assertArrayHasKey('manager', $data['presets']);
    }

    public function test_system_role_cannot_be_edited_or_deleted(): void
    {
        // Edit attempt
        $editResponse = $this->controller->edit($this->adminRole->id);
        $this->assertTrue($editResponse->isRedirect());
        $this->assertEquals('System core roles are protected and cannot be edited.', session('error'));

        // Update attempt
        $updateRequest = Request::create('/roles/'.$this->adminRole->id, 'PUT', [
            'name' => 'Hacked Admin',
        ]);
        $updateResponse = $this->controller->update($updateRequest, $this->adminRole->id);
        $this->assertTrue($updateResponse->isRedirect());
        $this->assertEquals('System core roles are protected and cannot be edited.', session('error'));

        // Destroy attempt
        $destroyResponse = $this->controller->destroy($this->adminRole->id);
        $this->assertTrue($destroyResponse->isRedirect());
        $this->assertEquals('System core roles are protected and cannot be deleted.', session('error'));
        $this->assertDatabaseHas('roles', ['id' => $this->adminRole->id]);
    }

    public function test_cannot_delete_role_with_assigned_users(): void
    {
        // Assign user2 to managerRole
        $this->user2->assignRole($this->managerRole->id);

        $destroyResponse = $this->controller->destroy($this->managerRole->id);
        $this->assertTrue($destroyResponse->isRedirect());
        $this->assertStringContainsString('user(s) are currently assigned', (string) session('error'));
        $this->assertDatabaseHas('roles', ['id' => $this->managerRole->id]);
    }

    public function test_can_assign_and_remove_user_from_role(): void
    {
        // Show role view provides unassigned users
        $showView = $this->controller->show($this->managerRole->id);
        $unassignedUsers = $showView->getData()['unassignedUsers'];
        $this->assertTrue($unassignedUsers->contains('id', $this->user2->id));

        // Assign user2 to managerRole
        $assignRequest = Request::create('/roles/'.$this->managerRole->id.'/assign-user', 'POST', [
            'user_id' => $this->user2->id,
        ]);
        $assignResponse = $this->controller->assignUser($assignRequest, $this->managerRole->id);
        $this->assertTrue($assignResponse->isRedirect());
        $this->assertTrue($this->user2->roles()->where('roles.id', $this->managerRole->id)->exists());

        // Remove user2 from managerRole
        $removeRequest = Request::create('/roles/'.$this->managerRole->id.'/remove-user', 'POST', [
            'user_id' => $this->user2->id,
        ]);
        $removeResponse = $this->controller->removeUser($removeRequest, $this->managerRole->id);
        $this->assertTrue($removeResponse->isRedirect());
        $this->assertFalse($this->user2->roles()->where('roles.id', $this->managerRole->id)->exists());

        // Now with 0 users assigned, managerRole can be safely deleted
        $deleteResponse = $this->controller->destroy($this->managerRole->id);
        $this->assertTrue($deleteResponse->isRedirect());
        $this->assertDatabaseMissing('roles', ['id' => $this->managerRole->id]);
    }
}
