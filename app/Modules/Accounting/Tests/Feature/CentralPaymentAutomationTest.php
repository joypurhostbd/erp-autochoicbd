<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Tests\Feature;

use App\Modules\Accounting\Actions\ProcessCentralPaymentWebhookAction;
use App\Modules\Accounting\Models\Invoice;
use App\Modules\SuperAdmin\Models\Plan;
use App\Modules\SuperAdmin\Models\Subscription;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Models\TenantImageWallet;
use App\Modules\SuperAdmin\Models\TenantSmsWallet;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CentralPaymentAutomationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $schema = Schema::connection('central');

        $schema->create('tenants', function ($table) {
            $table->string('id')->primary();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('admin_name')->nullable();
            $table->string('admin_email')->nullable();
            $table->string('plan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_suspended')->default(false);
            $table->string('suspension_reason')->nullable();
            $table->timestamp('subscription_ends_at')->nullable();
            $table->json('resource_limits')->nullable();
            $table->json('data')->nullable();
            $table->string('central_api_token')->nullable();
            $table->timestamps();
        });

        $schema->create('plans', function ($table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->decimal('price', 15, 2)->default(0);
            $table->string('billing_period')->default('monthly');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $schema->create('subscriptions', function ($table) {
            $table->id();
            $table->string('tenant_id');
            $table->unsignedBigInteger('plan_id');
            $table->string('status')->default('active');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->string('billing_period')->default('monthly');
            $table->decimal('amount', 15, 2)->default(0);
            $table->string('currency')->default('BDT');
            $table->timestamps();
        });

        $schema->create('tenant_sms_wallets', function ($table) {
            $table->id();
            $table->string('tenant_id')->unique();
            $table->integer('balance_credits')->default(0);
            $table->integer('total_credited')->default(0);
            $table->integer('total_used')->default(0);
            $table->decimal('cost_per_sms', 8, 4)->default(0.40);
            $table->integer('low_balance_threshold')->default(50);
            $table->boolean('is_auto_recharge')->default(false);
            $table->timestamps();
        });

        $schema->create('tenant_sms_transactions', function ($table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('type')->default('credit');
            $table->integer('credits');
            $table->integer('balance_after')->default(0);
            $table->decimal('amount', 15, 2)->default(0);
            $table->string('payment_method')->nullable();
            $table->string('reference_id')->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        $schema->create('tenant_image_wallets', function ($table) {
            $table->id();
            $table->string('tenant_id')->unique();
            $table->integer('balance_credits')->default(0);
            $table->integer('total_credited')->default(0);
            $table->integer('total_used')->default(0);
            $table->decimal('cost_per_image', 8, 4)->default(5.0000);
            $table->integer('low_balance_threshold')->default(10);
            $table->boolean('is_auto_recharge')->default(false);
            $table->timestamps();
        });

        $schema->create('tenant_image_transactions', function ($table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('type')->default('credit');
            $table->integer('credits');
            $table->integer('balance_after')->default(0);
            $table->decimal('amount', 15, 2)->default(0);
            $table->string('payment_method')->nullable();
            $table->string('reference_id')->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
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
            $table->string('billing_email')->nullable();
            $table->string('billing_phone')->nullable();
            $table->text('notes')->nullable();
            $table->date('invoice_date')->nullable();
            $table->date('due_date')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function test_webhook_renews_subscription_and_lifts_suspension(): void
    {
        $plan = Plan::on('central')->create([
            'name' => 'Growth',
            'slug' => 'growth',
            'price' => 1500.00,
        ]);

        $tenant = Tenant::on('central')->create([
            'id' => 'suspended_store',
            'plan' => 'growth',
            'is_active' => false,
            'is_suspended' => true,
            'suspension_reason' => 'Unpaid subscription bill',
            'subscription_ends_at' => now()->subDay(),
        ]);

        $subscription = Subscription::on('central')->create([
            'tenant_id' => 'suspended_store',
            'plan_id' => $plan->id,
            'status' => 'suspended',
            'ends_at' => now()->subDay(),
        ]);

        $invoice = Invoice::on('central')->create([
            'tenant_id' => 'suspended_store',
            'plan_slug' => 'growth',
            'plan_name' => 'Growth Plan Subscription Renewal',
            'total_amount' => 1500.00,
            'due_amount' => 1500.00,
            'status' => 'pending',
        ]);

        $action = new ProcessCentralPaymentWebhookAction;
        $result = $action->run(
            invoiceId: $invoice->id,
            paymentMethod: 'bkash',
            transactionReference: 'BKASH-TRX-102938',
            amountPaid: 1500.00
        );

        $this->assertTrue($result['success']);
        $this->assertEquals('subscription_renewal', $result['fulfillment_type']);

        $freshTenant = Tenant::on('central')->find('suspended_store');
        $this->assertTrue($freshTenant->is_active);
        $this->assertFalse($freshTenant->is_suspended);
        $this->assertNull($freshTenant->suspension_reason);
        $this->assertGreaterThan(now()->timestamp, $freshTenant->subscription_ends_at->timestamp);
    }

    public function test_webhook_fulfills_sms_package_purchase(): void
    {
        $tenant = Tenant::on('central')->create([
            'id' => 'sms_buyer_store',
            'is_active' => true,
        ]);

        $wallet = TenantSmsWallet::on('central')->create([
            'tenant_id' => 'sms_buyer_store',
            'balance_credits' => 10,
        ]);

        $invoice = Invoice::on('central')->create([
            'tenant_id' => 'sms_buyer_store',
            'plan_name' => 'SMS Package: Growth (2000 Credits)',
            'total_amount' => 700.00,
            'due_amount' => 700.00,
            'status' => 'pending',
        ]);

        $action = new ProcessCentralPaymentWebhookAction;
        $result = $action->run(
            invoiceId: $invoice->id,
            paymentMethod: 'piprapay',
            transactionReference: 'PP-TRX-876543',
            amountPaid: 700.00
        );

        $this->assertTrue($result['success']);
        $this->assertEquals('sms_recharge', $result['fulfillment_type']);

        $freshWallet = TenantSmsWallet::on('central')->where('tenant_id', 'sms_buyer_store')->first();
        $this->assertEquals(2010, $freshWallet->balance_credits);
    }

    public function test_webhook_is_idempotent_on_replay(): void
    {
        $tenant = Tenant::on('central')->create([
            'id' => 'idempotent_store',
            'is_active' => true,
        ]);

        $wallet = TenantSmsWallet::on('central')->create([
            'tenant_id' => 'idempotent_store',
            'balance_credits' => 100,
        ]);

        $invoice = Invoice::on('central')->create([
            'tenant_id' => 'idempotent_store',
            'plan_name' => 'SMS Package: Starter (500 Credits)',
            'total_amount' => 200.00,
            'due_amount' => 200.00,
            'status' => 'pending',
        ]);

        $action = new ProcessCentralPaymentWebhookAction;

        // 1st Call
        $result1 = $action->run($invoice->id, 'uddoktapay', 'UDD-TRX-555', 200.00);
        $this->assertTrue($result1['success']);
        $this->assertFalse($result1['is_duplicate']);

        $walletAfterFirst = TenantSmsWallet::on('central')->where('tenant_id', 'idempotent_store')->first()->balance_credits;
        $this->assertEquals(600, $walletAfterFirst);

        // 2nd Call (Replay)
        $result2 = $action->run($invoice->id, 'uddoktapay', 'UDD-TRX-555', 200.00);
        $this->assertTrue($result2['success']);
        $this->assertTrue($result2['is_duplicate']);

        // Balance should NOT increase again
        $walletAfterSecond = TenantSmsWallet::on('central')->where('tenant_id', 'idempotent_store')->first()->balance_credits;
        $this->assertEquals(600, $walletAfterSecond);
    }

    public function test_webhook_fulfills_image_package_purchase(): void
    {
        $tenant = Tenant::on('central')->create([
            'id' => 'image_buyer_store',
            'is_active' => true,
        ]);

        $wallet = TenantImageWallet::on('central')->create([
            'tenant_id' => 'image_buyer_store',
            'balance_credits' => 10,
            'total_credited' => 10,
            'total_used' => 0,
            'cost_per_image' => 5.0000,
        ]);

        $invoice = Invoice::on('central')->create([
            'tenant_id' => 'image_buyer_store',
            'plan_name' => 'Image Package: Pro (100 Credits)',
            'notes' => 'Recharge 100 Image credits',
            'total_amount' => 450.00,
            'due_amount' => 450.00,
            'status' => 'pending',
        ]);

        $action = new ProcessCentralPaymentWebhookAction;
        $result = $action->run(
            invoiceId: $invoice->id,
            paymentMethod: 'bkash',
            transactionReference: 'BKASH-IMG-998877',
            amountPaid: 450.00
        );

        $this->assertTrue($result['success']);
        $this->assertEquals('image_recharge', $result['fulfillment_type']);

        $freshWallet = TenantImageWallet::on('central')->where('tenant_id', 'image_buyer_store')->first();
        $this->assertEquals(110, $freshWallet->balance_credits);
        $this->assertEquals(110, $freshWallet->total_credited);
    }
}
