<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Tests\Unit;

use App\Modules\Identity\Models\User;
use App\Modules\Integrations\Models\Webhook;
use App\Modules\Integrations\Policies\WebhookPolicy;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Stancl\Tenancy\Events\TenantCreated;
use Stancl\Tenancy\Events\TenantDeleted;
use Tests\TestCase;

class WebhookPolicyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['tenancy.bootstrappers' => []]);
        Event::forget(TenantCreated::class);
        Event::forget(TenantDeleted::class);
        Event::forget(JobProcessing::class);
        Event::forget(JobProcessed::class);

        Schema::connection('central')->dropIfExists('tenants');
        Schema::connection('central')->create('tenants', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->json('data')->nullable();
            $t->string('plan')->nullable();
            $t->boolean('is_active')->default(true);
            $t->boolean('is_suspended')->default(false);
            $t->timestamps();
        });

        $create = function (string $name, \Closure $fn): void {
            if (Schema::hasTable($name)) {
                Schema::drop($name);
            }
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
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('role_id');
            $t->timestamps();
        });

        $create('role_permission', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('role_id');
            $t->unsignedBigInteger('permission_id');
            $t->timestamps();
        });

        $create('audit_logs', function (Blueprint $t) {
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

        $create('webhooks', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->index();
            $t->string('name')->nullable();
            $t->string('url', 2048);
            $t->json('events');
            $t->string('secret')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamp('last_triggered_at')->nullable();
            $t->unsignedSmallInteger('last_status_code')->nullable();
            $t->timestamps();
        });

        $create('api_keys', function (Blueprint $t) {
            $t->id();
            $t->string('tenant_id')->index();
            $t->string('name');
            $t->string('key_hash');
            $t->string('key_prefix', 8);
            $t->timestamp('last_used_at')->nullable();
            $t->timestamps();
        });
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        parent::tearDown();
    }

    protected function initTenant(string $id): Tenant
    {
        $tenant = Tenant::firstOrCreate(['id' => $id], ['id' => $id]);
        tenancy()->initialize($tenant);

        return $tenant;
    }

    public function test_super_admin_bypasses_all_policy_checks(): void
    {
        $this->initTenant('tenant_policy_1');

        $superAdmin = User::create([
            'tenant_id' => 'tenant_policy_1',
            'name' => 'Super Admin',
            'email' => 'sa@example.test',
            'password' => bcrypt('secret'),
            'is_super_admin' => true,
        ]);

        $webhook = Webhook::create([
            'tenant_id' => 'tenant_policy_1',
            'name' => 'Hook',
            'url' => 'https://example.com/hook',
            'events' => ['sale.created'],
            'secret' => 'secret',
            'is_active' => true,
        ]);

        $policy = new WebhookPolicy;
        $this->assertTrue($policy->before($superAdmin, 'create'));
        $this->assertTrue($policy->before($superAdmin, 'update'));
        $this->assertTrue($policy->before($superAdmin, 'delete'));
    }

    public function test_policy_denies_cross_tenant_access(): void
    {
        $this->initTenant('tenant_A');
        $userA = User::create([
            'tenant_id' => 'tenant_A',
            'name' => 'User A',
            'email' => 'usera@example.test',
            'password' => bcrypt('secret'),
            'is_super_admin' => false,
        ]);

        $webhookB = new Webhook([
            'tenant_id' => 'tenant_B',
            'name' => 'Hook B',
            'url' => 'https://example.com/b',
            'events' => ['sale.created'],
        ]);

        $policy = new WebhookPolicy;
        $this->assertFalse($policy->view($userA, $webhookB));
        $this->assertFalse($policy->update($userA, $webhookB));
        $this->assertFalse($policy->delete($userA, $webhookB));
        $this->assertFalse($policy->rotateSecret($userA, $webhookB));
    }
}
