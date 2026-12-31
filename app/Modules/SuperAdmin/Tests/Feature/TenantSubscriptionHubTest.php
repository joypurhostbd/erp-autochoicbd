<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Tests\Feature;

use App\Modules\Accounting\Models\Invoice;
use App\Modules\Identity\Models\User;
use App\Modules\Settings\UI\WEB\Controllers\TenantSubscriptionController;
use App\Modules\SuperAdmin\Actions\ChangeTenantPlanAction;
use App\Modules\SuperAdmin\Actions\GetTenantSubscriptionDetailsAction;
use App\Modules\SuperAdmin\Models\Plan;
use App\Modules\SuperAdmin\Models\Subscription;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Services\ResourceLimitService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TenantSubscriptionHubTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['tenancy.bootstrappers' => []]);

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
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->string('billing_period')->default('monthly');
            $table->decimal('amount', 15, 2)->default(0);
            $table->string('currency')->default('BDT');
            $table->boolean('auto_renew')->default(true);
            $table->json('metadata')->nullable();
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
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('due_amount', 15, 2)->default(0);
            $table->string('status')->default('pending');
            $table->string('payment_method')->nullable();
            $table->string('payment_reference')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('billing_email')->nullable();
            $table->string('billing_phone')->nullable();
            $table->text('notes')->nullable();
            $table->date('invoice_date')->nullable();
            $table->date('due_date')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        // Tenant connection tables for live resource count
        Schema::create('users', function ($table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->timestamps();
        });
    }

    public function test_get_tenant_subscription_details_computes_accurate_metrics(): void
    {
        $plan = Plan::on('central')->create([
            'name' => 'Pro Business Plan',
            'slug' => 'pro_business',
            'price' => 2500.00,
            'max_users' => 10,
            'max_products' => 5000,
            'max_warehouses' => 3,
            'max_orders_per_month' => 1000,
        ]);

        $tenant = Tenant::on('central')->create([
            'id' => 'myteststore',
            'plan' => 'pro_business',
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Manager 1',
            'email' => 'm1@store.local',
            'password' => bcrypt('secret'),
        ]);

        User::create([
            'name' => 'Manager 2',
            'email' => 'm2@store.local',
            'password' => bcrypt('secret'),
        ]);

        $action = new GetTenantSubscriptionDetailsAction;
        $details = $action->run('myteststore');

        $this->assertEquals('myteststore', $details['tenant']->id);
        $this->assertEquals('Pro Business Plan', $details['current_plan']->name);
        $this->assertEquals(2500.00, (float) $details['current_plan']->price);
        $this->assertEquals(2, $details['metrics']['users']['count']);
        $this->assertEquals(10, $details['metrics']['users']['limit']);
        $this->assertEquals(20, $details['metrics']['users']['percent']);
    }

    public function test_change_tenant_plan_action_updates_plan_and_limits(): void
    {
        $basicPlan = Plan::on('central')->create([
            'name' => 'Basic Plan',
            'slug' => 'basic',
            'price' => 1000.00,
            'max_users' => 3,
            'max_products' => 500,
            'max_warehouses' => 1,
            'max_orders_per_month' => 200,
        ]);

        $proPlan = Plan::on('central')->create([
            'name' => 'Pro Plan',
            'slug' => 'pro',
            'price' => 3000.00,
            'max_users' => 15,
            'max_products' => 10000,
            'max_warehouses' => 5,
            'max_orders_per_month' => 5000,
        ]);

        $tenant = Tenant::on('central')->create([
            'id' => 'tenantupgrade',
            'plan' => 'basic',
            'is_active' => true,
        ]);

        Subscription::on('central')->create([
            'tenant_id' => 'tenantupgrade',
            'plan_id' => $basicPlan->id,
            'status' => 'active',
            'amount' => 1000.00,
        ]);

        $action = new ChangeTenantPlanAction;
        $result = $action->run($tenant, 'pro');
        $updatedTenant = $result['tenant'];

        $this->assertEquals('pro', $updatedTenant->plan);
        $this->assertEquals(15, $updatedTenant->resource_limits['user_limit']);
        $this->assertEquals(10000, $updatedTenant->resource_limits['product_limit']);

        $this->assertDatabaseHas('subscriptions', [
            'tenant_id' => 'tenantupgrade',
            'plan_id' => $proPlan->id,
            'amount' => 3000.00,
        ], 'central');
    }

    public function test_enterprise_plan_with_zero_limits_resolves_as_unlimited(): void
    {
        Plan::on('central')->create([
            'name' => 'Enterprise Plan',
            'slug' => 'enterprise',
            'price' => 5000.00,
            'max_users' => 0,
            'max_products' => 0,
            'max_warehouses' => 0,
            'max_orders_per_month' => 0,
        ]);

        Tenant::on('central')->create([
            'id' => 'enterprisestore',
            'plan' => 'enterprise',
            'is_active' => true,
        ]);

        $action = new GetTenantSubscriptionDetailsAction;
        $details = $action->run('enterprisestore');

        $this->assertNull($details['metrics']['users']['limit']);
        $this->assertNull($details['metrics']['products']['limit']);
        $this->assertNull($details['metrics']['warehouses']['limit']);
        $this->assertNull($details['metrics']['orders']['limit']);

        $limits = Tenant::getDefaultLimitsForPlan('enterprise');
        $this->assertNull($limits['user_limit']);
        $this->assertNull($limits['product_limit']);
        $this->assertNull($limits['warehouse_limit']);
        $this->assertNull($limits['order_limit']);
    }

    public function test_resource_limit_service_allows_unlimited_when_limit_is_zero_or_null(): void
    {
        $tenant = Tenant::on('central')->create([
            'id' => 'unlimitedstore',
            'plan' => 'enterprise',
            'resource_limits' => [
                'user_limit' => 0,
                'product_limit' => null,
            ],
            'is_active' => true,
        ]);

        tenancy()->initialize($tenant);

        $this->assertNull(ResourceLimitService::getLimitError('users'));
        $this->assertNull(ResourceLimitService::getLimitError('products'));

        tenancy()->end();
    }

    public function test_print_invoice_protects_against_cross_tenant_idor(): void
    {
        $tenantA = Tenant::on('central')->create([
            'id' => 'store_a',
            'is_active' => true,
        ]);

        $tenantB = Tenant::on('central')->create([
            'id' => 'store_b',
            'is_active' => true,
        ]);

        $invoiceA = Invoice::on('central')->create([
            'tenant_id' => 'store_a',
            'total_amount' => 1500.00,
            'paid_amount' => 1500.00,
            'status' => 'paid',
        ]);

        tenancy()->initialize($tenantB);

        try {
            $controller = new TenantSubscriptionController;
            $this->expectException(ModelNotFoundException::class);
            $controller->printInvoice($invoiceA->id);
        } finally {
            tenancy()->end();
        }
    }

    public function test_print_invoice_renders_for_authorized_tenant(): void
    {
        $tenant = Tenant::on('central')->create([
            'id' => 'auth_store',
            'is_active' => true,
        ]);

        $invoice = Invoice::on('central')->create([
            'tenant_id' => 'auth_store',
            'total_amount' => 2000.00,
            'paid_amount' => 2000.00,
            'status' => 'paid',
        ]);

        tenancy()->initialize($tenant);

        $controller = new TenantSubscriptionController;
        $view = $controller->printInvoice($invoice->id);

        $this->assertEquals('settings.subscription.print', $view->name());
        $this->assertEquals($invoice->id, $view->getData()['invoice']->id);

        tenancy()->end();
    }

    protected function tearDown(): void
    {
        if (function_exists('tenancy') && tenancy()->initialized) {
            tenancy()->end();
        }
        parent::tearDown();
    }
}
