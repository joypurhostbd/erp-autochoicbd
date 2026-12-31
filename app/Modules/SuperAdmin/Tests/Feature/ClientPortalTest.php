<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Tests\Feature;

use App\Modules\Accounting\Models\Invoice;
use App\Modules\Identity\Models\User;
use App\Modules\SuperAdmin\Actions\GenerateTenantSsoTokenAction;
use App\Modules\SuperAdmin\Actions\GetClientDashboardAction;
use App\Modules\SuperAdmin\Models\Plan;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ClientPortalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $schema = Schema::connection('central');

        $schema->create('users', function ($table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('is_super_admin')->default(false);
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        $schema->create('tenants', function ($table) {
            $table->string('id')->primary();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('admin_name')->nullable();
            $table->string('admin_email')->nullable();
            $table->string('admin_password')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone')->nullable();
            $table->string('plan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_suspended')->default(false);
            $table->string('suspension_reason')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('subscription_ends_at')->nullable();
            $table->json('resource_limits')->nullable();
            $table->json('data')->nullable();
            $table->timestamps();
        });

        $schema->create('domains', function ($table) {
            $table->id();
            $table->string('domain')->unique();
            $table->string('tenant_id');
            $table->timestamps();
        });

        $schema->create('plans', function ($table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->decimal('price', 15, 2)->default(0);
            $table->string('billing_period')->default('monthly');
            $table->integer('trial_days')->default(14);
            $table->integer('max_users')->nullable();
            $table->integer('max_products')->nullable();
            $table->integer('max_warehouses')->nullable();
            $table->integer('max_orders_per_month')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $schema->create('subscriptions', function ($table) {
            $table->id();
            $table->string('tenant_id');
            $table->unsignedBigInteger('plan_id');
            $table->string('status')->default('active');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->string('billing_period')->default('monthly');
            $table->decimal('amount', 15, 2)->default(0);
            $table->string('currency')->default('BDT');
            $table->boolean('auto_renew')->default(true);
            $table->timestamps();
        });

        $schema->create('invoices', function ($table) {
            $table->id();
            $table->string('invoice_number')->nullable();
            $table->string('tenant_id')->nullable();
            $table->string('tenant_name')->nullable();
            $table->string('tenant_domain')->nullable();
            $table->string('plan_slug')->nullable();
            $table->string('plan_name')->nullable();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('discount_rate', 5, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->decimal('due_amount', 15, 2)->default(0);
            $table->string('status')->default('pending');
            $table->string('billing_email')->nullable();
            $table->string('billing_phone')->nullable();
            $table->text('notes')->nullable();
            $table->date('invoice_date')->nullable();
            $table->date('due_date')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function test_get_client_dashboard_action_aggregates_stores_correctly(): void
    {
        $owner = User::on('central')->create([
            'name' => 'Store Owner',
            'email' => 'owner@example.com',
            'password' => bcrypt('secret123'),
            'is_super_admin' => false,
        ]);

        $plan = Plan::on('central')->create([
            'name' => 'Growth Plan',
            'slug' => 'growth',
            'price' => 1500.00,
            'billing_period' => 'monthly',
        ]);

        $tenant1 = Tenant::on('central')->create([
            'id' => 'store1',
            'user_id' => $owner->id,
            'admin_name' => 'Store 1 Dhaka',
            'admin_email' => 'owner@example.com',
            'plan' => 'growth',
            'is_active' => true,
        ]);

        $tenant2 = Tenant::on('central')->create([
            'id' => 'store2',
            'user_id' => $owner->id,
            'admin_name' => 'Store 2 Bogura',
            'admin_email' => 'owner@example.com',
            'plan' => 'growth',
            'is_active' => true,
        ]);

        Invoice::on('central')->create([
            'tenant_id' => 'store1',
            'billing_email' => 'owner@example.com',
            'total_amount' => 1500.00,
            'due_amount' => 1500.00,
            'status' => 'pending',
        ]);

        $action = new GetClientDashboardAction;
        $result = $action->run($owner);

        $this->assertEquals(2, $result['total_stores']);
        $this->assertEquals(2, $result['active_stores']);
        $this->assertEquals(3000.00, $result['monthly_billing_total']);
        $this->assertEquals(1, $result['unpaid_invoices_count']);
        $this->assertEquals(1500.00, $result['unpaid_invoices_amount']);
    }

    public function test_generate_tenant_sso_token_action_generates_valid_payload(): void
    {
        $owner = User::on('central')->create([
            'name' => 'Store Owner',
            'email' => 'owner@example.com',
            'password' => bcrypt('secret123'),
            'is_super_admin' => false,
        ]);

        $tenant = Tenant::on('central')->create([
            'id' => 'mybrand',
            'user_id' => $owner->id,
            'admin_name' => 'My Brand Shop',
            'admin_email' => 'owner@example.com',
            'is_active' => true,
        ]);

        $tenant->domains()->create(['domain' => 'mybrand.maccpro.test']);

        $action = new GenerateTenantSsoTokenAction;
        $ssoUrl = $action->run($owner, $tenant);

        $this->assertStringContainsString('mybrand.maccpro.test', $ssoUrl);
        $this->assertStringContainsString('sso_token=', $ssoUrl);

        // Parse and decrypt token
        parse_str(parse_url($ssoUrl, PHP_URL_QUERY), $queryParams);
        $this->assertArrayHasKey('sso_token', $queryParams);

        $decrypted = Crypt::decrypt($queryParams['sso_token']);
        $this->assertEquals($owner->id, $decrypted['sso_user_id']);
        $this->assertEquals('mybrand', $decrypted['tenant_id']);
        $this->assertEquals('owner@example.com', $decrypted['sso_email']);
        $this->assertGreaterThan(now()->timestamp, $decrypted['expires_at']);
    }

    public function test_tenant_owned_by_scope_and_is_owned_by_method(): void
    {
        $owner = User::on('central')->create([
            'name' => 'Alice Owner',
            'email' => 'alice@example.com',
            'password' => bcrypt('password'),
            'is_super_admin' => false,
        ]);

        $otherUser = User::on('central')->create([
            'name' => 'Bob Other',
            'email' => 'bob@example.com',
            'password' => bcrypt('password'),
            'is_super_admin' => false,
        ]);

        // Tenant matched by user_id
        $tenant1 = Tenant::on('central')->create([
            'id' => 'alice-store-1',
            'user_id' => $owner->id,
            'admin_name' => 'Alice Store 1',
            'admin_email' => 'other@example.com',
            'contact_email' => 'contact@example.com',
        ]);

        // Tenant matched by admin_email
        $tenant2 = Tenant::on('central')->create([
            'id' => 'alice-store-2',
            'user_id' => null,
            'admin_name' => 'Alice Store 2',
            'admin_email' => 'alice@example.com',
            'contact_email' => 'contact2@example.com',
        ]);

        // Tenant matched by contact_email
        $tenant3 = Tenant::on('central')->create([
            'id' => 'alice-store-3',
            'user_id' => null,
            'admin_name' => 'Alice Store 3',
            'admin_email' => 'someone@example.com',
            'contact_email' => 'alice@example.com',
        ]);

        // Tenant owned by someone else
        $tenantOther = Tenant::on('central')->create([
            'id' => 'bob-store',
            'user_id' => $otherUser->id,
            'admin_name' => 'Bob Store',
            'admin_email' => 'bob@example.com',
            'contact_email' => 'bob@example.com',
        ]);

        // Test scopeOwnedBy
        $aliceTenants = Tenant::on('central')->ownedBy($owner)->pluck('id')->toArray();
        $this->assertContains('alice-store-1', $aliceTenants);
        $this->assertContains('alice-store-2', $aliceTenants);
        $this->assertContains('alice-store-3', $aliceTenants);
        $this->assertNotContains('bob-store', $aliceTenants);

        // Test isOwnedBy helper
        $this->assertTrue($tenant1->isOwnedBy($owner));
        $this->assertTrue($tenant2->isOwnedBy($owner));
        $this->assertTrue($tenant3->isOwnedBy($owner));
        $this->assertFalse($tenantOther->isOwnedBy($owner));

        $this->assertTrue($tenantOther->isOwnedBy($otherUser));
        $this->assertFalse($tenant1->isOwnedBy($otherUser));
    }
}
