<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Tests\Unit;

use App\Modules\Accounting\Models\Voucher;
use App\Modules\Accounting\Policies\VoucherPolicy;
use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Stancl\Tenancy\Events\TenantCreated;
use Stancl\Tenancy\Events\TenantDeleted;
use Tests\TestCase;

class VoucherPolicyTest extends TestCase
{
    protected VoucherPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();

        config(['tenancy.bootstrappers' => []]);
        Event::forget(TenantCreated::class);
        Event::forget(TenantDeleted::class);

        $this->createTables();
        $this->policy = new VoucherPolicy;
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

        $create('vouchers', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->nullable();
            $t->string('voucher_number');
            $t->string('voucher_type')->default('journal');
            $t->date('voucher_date');
            $t->string('reference_number')->nullable();
            $t->text('narration')->nullable();
            $t->decimal('total_amount', 15, 2)->default(0);
            $t->string('payment_mode')->nullable();
            $t->unsignedBigInteger('bank_account_id')->nullable();
            $t->unsignedBigInteger('cash_account_id')->nullable();
            $t->string('status')->default('draft');
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->unsignedBigInteger('posted_by')->nullable();
            $t->timestamp('posted_at')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->string('attachment')->nullable();
            $t->text('notes')->nullable();
            $t->unsignedBigInteger('reversal_of')->nullable();
            $t->unsignedBigInteger('reversed_by')->nullable();
            $t->timestamp('reversed_at')->nullable();
            $t->softDeletes();
            $t->timestamps();
        });
    }

    protected function createUserWithPermission(string $permissionSlug, string $tenantId = 'tenant_a'): User
    {
        $user = User::create([
            'tenant_id' => $tenantId,
            'name' => 'Test User',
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

    public function test_super_admin_can_perform_all_actions(): void
    {
        $superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'is_super_admin' => true,
        ]);

        $voucher = new Voucher([
            'tenant_id' => 'tenant_a',
            'voucher_number' => 'VOU-001',
            'status' => 'posted',
        ]);

        $this->assertTrue($this->policy->viewAny($superAdmin));
        $this->assertTrue($this->policy->view($superAdmin, $voucher));
        $this->assertTrue($this->policy->create($superAdmin));
        $this->assertTrue($this->policy->post($superAdmin, $voucher));
        $this->assertTrue($this->policy->reverse($superAdmin, $voucher));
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

        $voucher = new Voucher([
            'tenant_id' => 'tenant_a',
            'voucher_number' => 'VOU-001',
            'status' => 'draft',
        ]);

        $this->assertFalse($this->policy->viewAny($user));
        $this->assertFalse($this->policy->view($user, $voucher));
        $this->assertFalse($this->policy->create($user));
        $this->assertFalse($this->policy->post($user, $voucher));
        $this->assertFalse($this->policy->reverse($user, $voucher));
    }

    public function test_user_with_view_permission_can_view_only(): void
    {
        $user = $this->createUserWithPermission('accounting.view', 'tenant_a');

        $voucher = new Voucher([
            'tenant_id' => 'tenant_a',
            'voucher_number' => 'VOU-001',
            'status' => 'posted',
        ]);

        $this->assertTrue($this->policy->viewAny($user));
        $this->assertTrue($this->policy->view($user, $voucher));
        $this->assertFalse($this->policy->create($user));
        $this->assertFalse($this->policy->post($user, $voucher));
        $this->assertFalse($this->policy->reverse($user, $voucher));
    }

    public function test_user_with_post_permission_can_post_and_reverse(): void
    {
        $user = $this->createUserWithPermission('accounting.post', 'tenant_a');

        $voucher = new Voucher([
            'tenant_id' => 'tenant_a',
            'voucher_number' => 'VOU-001',
            'status' => 'draft',
        ]);

        $this->assertTrue($this->policy->create($user));
        $this->assertTrue($this->policy->post($user, $voucher));
        $this->assertTrue($this->policy->reverse($user, $voucher));
    }
}
