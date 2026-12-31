<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Tests\Unit;

use App\Modules\Accounting\Policies\AccountingReportPolicy;
use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Stancl\Tenancy\Events\TenantCreated;
use Stancl\Tenancy\Events\TenantDeleted;
use Tests\TestCase;

class AccountingReportPolicyTest extends TestCase
{
    protected AccountingReportPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();

        config(['tenancy.bootstrappers' => []]);
        Event::forget(TenantCreated::class);
        Event::forget(TenantDeleted::class);

        $this->createTables();
        $this->policy = new AccountingReportPolicy;
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        parent::tearDown();
    }

    protected function createTables(): void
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
            $t->string('tenant_id')->nullable();
            $t->string('name');
            $t->string('slug');
            $t->timestamps();
        });

        $create('permissions', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('name');
            $t->string('slug');
            $t->timestamps();
        });

        $create('user_role', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('role_id');
            $t->unsignedBigInteger('user_id');
        });

        $create('role_permission', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('role_id');
            $t->unsignedBigInteger('permission_id');
        });
    }

    protected function createUserWithPermission(string $permissionSlug, string $tenantId = 'tenant_a'): User
    {
        $user = User::create([
            'tenant_id' => $tenantId,
            'name' => 'Report User',
            'email' => 'user_'.uniqid().'@example.com',
            'password' => bcrypt('password'),
            'is_super_admin' => false,
        ]);

        $role = Role::create([
            'tenant_id' => $tenantId,
            'name' => 'Accountant',
            'slug' => 'accountant',
        ]);

        $permission = Permission::firstOrCreate(
            ['slug' => $permissionSlug],
            ['tenant_id' => $tenantId, 'name' => ucfirst($permissionSlug)]
        );

        $user->roles()->attach($role->id);
        $role->permissions()->attach($permission->id);

        return $user;
    }

    public function test_super_admin_can_view_reports(): void
    {
        $superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'is_super_admin' => true,
        ]);

        $this->assertTrue($this->policy->view($superAdmin));
        $this->assertTrue($this->policy->viewAny($superAdmin));
    }

    public function test_unauthorized_user_is_denied(): void
    {
        $user = User::create([
            'tenant_id' => 'tenant_a',
            'name' => 'Plain User',
            'email' => 'plain@example.com',
            'password' => bcrypt('password'),
            'is_super_admin' => false,
        ]);

        $this->assertFalse($this->policy->view($user));
        $this->assertFalse($this->policy->viewAny($user));
    }

    public function test_user_with_accounting_reports_view_permission_can_view(): void
    {
        $user = $this->createUserWithPermission('accounting.reports.view', 'tenant_a');

        $this->assertTrue($this->policy->view($user));
        $this->assertTrue($this->policy->viewAny($user));
    }

    public function test_user_with_accounting_view_permission_can_view(): void
    {
        $user = $this->createUserWithPermission('accounting.view', 'tenant_a');

        $this->assertTrue($this->policy->view($user));
        $this->assertTrue($this->policy->viewAny($user));
    }
}
