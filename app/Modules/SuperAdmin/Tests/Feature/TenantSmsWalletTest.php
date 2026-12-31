<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Tests\Feature;

use App\Modules\Accounting\Actions\ProcessCentralPaymentWebhookAction;
use App\Modules\Accounting\Models\Invoice;
use App\Modules\Integrations\Services\SmsService;
use App\Modules\Settings\Models\Setting;
use App\Modules\Settings\UI\WEB\Controllers\NotificationSettingsController;
use App\Modules\Settings\UI\WEB\Controllers\TenantSmsWalletController;
use App\Modules\SuperAdmin\Actions\DeductTenantSmsAction;
use App\Modules\SuperAdmin\Actions\GetTenantSmsWalletAction;
use App\Modules\SuperAdmin\Actions\PurchaseResourceAddonAction;
use App\Modules\SuperAdmin\Actions\RechargeTenantSmsAction;
use App\Modules\SuperAdmin\Models\Plan;
use App\Modules\SuperAdmin\Models\SmsPackage;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Models\TenantSmsTransaction;
use App\Modules\SuperAdmin\Models\TenantSmsWallet;
use App\Modules\SuperAdmin\Services\CentralPaymentGatewayService;
use App\Modules\SuperAdmin\UI\WEB\Controllers\BkashPaymentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TenantSmsWalletTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['tenancy.bootstrappers' => []]);

        $schema = Schema::connection('central');

        $schema->create('plans', function ($table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->decimal('price', 15, 2)->default(0);
            $table->integer('default_sms_credits')->default(0)->nullable();
            $table->unsignedBigInteger('sms_package_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $schema->create('tenants', function ($table) {
            $table->string('id')->primary();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('admin_name')->nullable();
            $table->string('admin_email')->nullable();
            $table->string('plan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_suspended')->default(false);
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

        $schema->create('sms_packages', function ($table) {
            $table->id();
            $table->string('name');
            $table->integer('credits');
            $table->decimal('price', 15, 2);
            $table->decimal('cost_per_sms', 8, 4)->default(0.40);
            $table->decimal('min_amount', 15, 2)->default(0);
            $table->decimal('max_amount', 15, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->json('features')->nullable();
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

    public function test_get_tenant_sms_wallet_action_initializes_wallet(): void
    {
        Plan::on('central')->create([
            'name' => 'Pro Plan',
            'slug' => 'pro-tier',
            'price' => 1500.00,
            'default_sms_credits' => 150,
            'is_active' => true,
        ]);

        Tenant::on('central')->create([
            'id' => 'tenant123',
            'admin_name' => 'Store Owner',
            'plan' => 'pro-tier',
            'is_active' => true,
        ]);

        $action = new GetTenantSmsWalletAction;
        $result = $action->run('tenant123');

        $this->assertInstanceOf(TenantSmsWallet::class, $result['wallet']);
        $this->assertEquals('tenant123', $result['wallet']->tenant_id);
        $this->assertEquals(150, $result['wallet']->balance_credits);
        $this->assertEquals(150, $result['wallet']->total_credited);
        $this->assertNotEmpty($result['packages']);
    }

    public function test_recharge_and_deduct_tenant_sms_actions(): void
    {
        $rechargeAction = new RechargeTenantSmsAction;
        $wallet = $rechargeAction->run(
            tenantId: 'tenant_sms_test',
            credits: 500,
            amount: 200.00,
            paymentMethod: 'bkash',
            description: 'Test recharge'
        );

        $this->assertEquals(500, $wallet->balance_credits);
        $this->assertEquals(500, $wallet->total_credited);

        $deductAction = new DeductTenantSmsAction;
        $success = $deductAction->run('tenant_sms_test', 5, null, 'Test send');
        $this->assertTrue($success);

        $freshWallet = TenantSmsWallet::on('central')->where('tenant_id', 'tenant_sms_test')->first();
        $this->assertEquals(495, $freshWallet->balance_credits);
        $this->assertEquals(5, $freshWallet->total_used);

        // Attempt deduction greater than balance
        $fail = $deductAction->run('tenant_sms_test', 1000);
        $this->assertFalse($fail);
    }

    public function test_purchase_resource_addon_action(): void
    {
        $tenant = Tenant::on('central')->create([
            'id' => 'myaddonstore',
            'resource_limits' => [
                'user_limit' => 5,
                'warehouse_limit' => 1,
            ],
            'is_active' => true,
        ]);

        $action = new PurchaseResourceAddonAction;
        $updatedTenant = $action->run($tenant, 'users', 3, 750.00);

        $this->assertEquals(8, $updatedTenant->resource_limits['user_limit']);

        $this->assertDatabaseHas('invoices', [
            'tenant_id' => 'myaddonstore',
            'total_amount' => 750.00,
            'status' => Invoice::STATUS_PAID,
        ], 'central');
    }

    public function test_sms_service_calculates_parts_correctly(): void
    {
        $smsService = new SmsService;

        // Standard GSM English
        $englishShort = 'Hello, your order #100 is ready.';
        $this->assertEquals(1, $smsService->calculateSmsParts($englishShort));

        // Long English
        $englishLong = str_repeat('Sample text 12345 ', 10); // ~180 chars
        $this->assertEquals(2, $smsService->calculateSmsParts($englishLong));

        // Bangla Unicode Short
        $banglaShort = 'আপনার বকেয়া বিল ৫০০ টাকা। ধন্যবাদ।';
        $this->assertEquals(1, $smsService->calculateSmsParts($banglaShort));

        // Bangla Unicode Long
        $banglaLong = str_repeat('আপনার বকেয়া বিল ৫০০ টাকা। ', 4); // > 70 chars
        $this->assertEquals(2, $smsService->calculateSmsParts($banglaLong));
    }

    public function test_flexible_recharge_tier_matching_and_auto_upgrade(): void
    {
        $action = new GetTenantSmsWalletAction;
        $action->run('tier_test_tenant');

        // Packages seeded:
        // Starter Pack: min 10, max 499, cost 0.40
        // Growth Pack: min 500, max 999, cost 0.35
        // Enterprise Pack: min 1000, max null, cost 0.30

        // Test 1: Recharging 10 to 499 qualifies for Starter Pack
        $tier499 = SmsPackage::matchTierForAmount(499.00);
        $this->assertNotNull($tier499);
        $this->assertEquals('Starter Pack', $tier499->name);
        $this->assertEquals(0.40, (float) $tier499->cost_per_sms);
        $this->assertEquals(1247, (int) floor(499 / (float) $tier499->cost_per_sms));

        $nextTierFor499 = SmsPackage::getNextTierForAmount(499.00);
        $this->assertNotNull($nextTierFor499);
        $this->assertEquals('Growth Pack', $nextTierFor499->name);
        $this->assertEquals(1.00, (float) ($nextTierFor499->min_amount - 499.00));

        // Test 2: Recharging 500 automatically qualifies/upgrades for Growth Pack
        $tier500 = SmsPackage::matchTierForAmount(500.00);
        $this->assertNotNull($tier500);
        $this->assertEquals('Growth Pack', $tier500->name);
        $this->assertEquals(0.35, (float) $tier500->cost_per_sms);
        $this->assertEquals(1428, (int) floor(500 / (float) $tier500->cost_per_sms));

        $nextTierFor500 = SmsPackage::getNextTierForAmount(500.00);
        $this->assertNotNull($nextTierFor500);
        $this->assertEquals('Enterprise Pack', $nextTierFor500->name);

        // Test 3: Recharging 1000 automatically qualifies for Enterprise Pack
        $tier1000 = SmsPackage::matchTierForAmount(1000.00);
        $this->assertNotNull($tier1000);
        $this->assertEquals('Enterprise Pack', $tier1000->name);
        $this->assertEquals(0.30, (float) $tier1000->cost_per_sms);
        $this->assertEquals(3333, (int) floor(1000 / (float) $tier1000->cost_per_sms));

        $nextTierFor1000 = SmsPackage::getNextTierForAmount(1000.00);
        $this->assertNull($nextTierFor1000);
    }

    public function test_flexible_recharge_matches_highest_tier_even_when_exceeding_max_amount(): void
    {
        SmsPackage::on('central')->truncate();

        SmsPackage::on('central')->create([
            'name' => 'Pay as You GO',
            'credits' => 10,
            'price' => 10.00,
            'cost_per_sms' => 1.00,
            'min_amount' => 10.00,
            'max_amount' => 249.00,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        SmsPackage::on('central')->create([
            'name' => 'Starter Pack',
            'credits' => 300,
            'price' => 250.00,
            'cost_per_sms' => 0.8330,
            'min_amount' => 250.00,
            'max_amount' => 999.00,
            'sort_order' => 2,
            'is_active' => true,
        ]);

        SmsPackage::on('central')->create([
            'name' => 'Growth Pack',
            'credits' => 1666,
            'price' => 1000.00,
            'cost_per_sms' => 0.6000,
            'min_amount' => 1000.00,
            'max_amount' => 1999.00,
            'sort_order' => 3,
            'is_active' => true,
        ]);

        SmsPackage::on('central')->create([
            'name' => 'Enterprise Pack',
            'credits' => 4000,
            'price' => 2000.00,
            'cost_per_sms' => 0.5000,
            'min_amount' => 2000.00,
            'max_amount' => 5000.00,
            'sort_order' => 4,
            'is_active' => true,
        ]);

        // 1. Amount 100 -> Pay as You GO
        $tier100 = SmsPackage::matchTierForAmount(100.00);
        $this->assertNotNull($tier100);
        $this->assertEquals('Pay as You GO', $tier100->name);
        $nextTier = SmsPackage::getNextTierForAmount(100.00);
        $this->assertNotNull($nextTier);
        $this->assertEquals('Starter Pack', $nextTier->name);

        // 2. Amount 500 -> Starter Pack
        $tier500 = SmsPackage::matchTierForAmount(500.00);
        $this->assertNotNull($tier500);
        $this->assertEquals('Starter Pack', $tier500->name);
        $nextTier500 = SmsPackage::getNextTierForAmount(500.00);
        $this->assertNotNull($nextTier500);
        $this->assertEquals('Growth Pack', $nextTier500->name);

        // 3. Amount 1500 -> Growth Pack
        $tier1500 = SmsPackage::matchTierForAmount(1500.00);
        $this->assertNotNull($tier1500);
        $this->assertEquals('Growth Pack', $tier1500->name);
        $nextTier1500 = SmsPackage::getNextTierForAmount(1500.00);
        $this->assertNotNull($nextTier1500);
        $this->assertEquals('Enterprise Pack', $nextTier1500->name);

        // 4. Amount 2000 -> Enterprise Pack (no next tier)
        $tier2000 = SmsPackage::matchTierForAmount(2000.00);
        $this->assertNotNull($tier2000);
        $this->assertEquals('Enterprise Pack', $tier2000->name);
        $this->assertNull(SmsPackage::getNextTierForAmount(2000.00));

        // 5. Amount 10000 (exceeds max_amount 5000) -> Still Enterprise Pack!
        $tier10000 = SmsPackage::matchTierForAmount(10000.00);
        $this->assertNotNull($tier10000);
        $this->assertEquals('Enterprise Pack', $tier10000->name);
        $this->assertNull(SmsPackage::getNextTierForAmount(10000.00));
    }

    protected function tearDown(): void
    {
        if (function_exists('tenancy') && tenancy()->initialized) {
            tenancy()->end();
        }
        parent::tearDown();
    }

    public function test_sms_service_blocks_dispatch_when_insufficient_credits(): void
    {
        $tenant = Tenant::on('central')->create([
            'id' => 'limit_test_store',
            'admin_name' => 'Limit Tester',
            'plan' => 'standard',
            'is_active' => true,
        ]);

        TenantSmsWallet::on('central')->create([
            'tenant_id' => 'limit_test_store',
            'balance_credits' => 1,
            'total_credited' => 1,
            'total_used' => 0,
            'cost_per_sms' => 0.40,
        ]);

        tenancy()->initialize($tenant);

        config(['services.sms.enabled' => true]);

        $smsService = new SmsService;

        // 1 part to 2 numbers requires 2 credits, but available is only 1
        $result = $smsService->send(['01711111111', '01722222222'], 'Hello Test');

        $this->assertFalse($result['success']);
        $this->assertEquals(0, $result['sent']);
        $this->assertStringContainsString('Insufficient SMS credits', $result['message']);
        $this->assertStringContainsString('Required: 2 credit(s), Available: 1 credit(s)', $result['message']);

        // Assert credit limit strictly maintained: balance is unchanged
        $wallet = TenantSmsWallet::on('central')->where('tenant_id', 'limit_test_store')->first();
        $this->assertEquals(1, $wallet->balance_credits);
        $this->assertEquals(0, $wallet->total_used);

        tenancy()->end();
    }

    public function test_sms_service_deducts_credits_upon_successful_dispatch(): void
    {
        $tenant = Tenant::on('central')->create([
            'id' => 'dispatch_test_store',
            'admin_name' => 'Dispatch Tester',
            'plan' => 'standard',
            'is_active' => true,
        ]);

        TenantSmsWallet::on('central')->create([
            'tenant_id' => 'dispatch_test_store',
            'balance_credits' => 10,
            'total_credited' => 10,
            'total_used' => 0,
            'cost_per_sms' => 0.40,
        ]);

        tenancy()->initialize($tenant);

        Http::fake([
            'sms.joypurhost.com/*' => Http::response('{"status":"success","response_code":200}', 200),
            '*' => Http::response('{"status":"success"}', 200),
        ]);

        config([
            'services.sms.enabled' => true,
            'services.sms.joypur.api_key' => 'test_key',
            'services.sms.joypur.sender_id' => 'test_sender',
            'services.sms.joypur.api_url' => 'http://sms.joypurhost.com/api/smsapi',
        ]);

        $smsService = new SmsService;
        $result = $smsService->send('01711111111', 'Hello Test Customer');

        $this->assertTrue($result['success']);
        $this->assertEquals(1, $result['sent']);

        // Check wallet deducted by 1 credit
        $wallet = TenantSmsWallet::on('central')->where('tenant_id', 'dispatch_test_store')->first();
        $this->assertEquals(9, $wallet->balance_credits);
        $this->assertEquals(1, $wallet->total_used);

        // Check transaction record logged in central database
        $this->assertDatabaseHas('tenant_sms_transactions', [
            'tenant_id' => 'dispatch_test_store',
            'type' => 'debit',
            'credits' => 1,
            'balance_after' => 9,
        ], 'central');

        tenancy()->end();
    }

    public function test_wallet_rate_dynamically_loaded_from_linked_plan_sms_package(): void
    {
        $pkg = SmsPackage::on('central')->create([
            'name' => 'Custom Pro SMS Package',
            'credits' => 1000,
            'price' => 320.00,
            'cost_per_sms' => 0.32,
            'min_amount' => 10.00,
            'max_amount' => 499.00,
            'sort_order' => 10,
            'is_active' => true,
        ]);

        Plan::on('central')->create([
            'name' => 'Custom Pro Plan',
            'slug' => 'custom-pro-plan',
            'price' => 2000.00,
            'default_sms_credits' => 200,
            'sms_package_id' => $pkg->id,
            'is_active' => true,
        ]);

        Tenant::on('central')->create([
            'id' => 'dynamic_rate_tenant',
            'admin_name' => 'Dynamic Rate Store',
            'plan' => 'custom-pro-plan',
            'is_active' => true,
        ]);

        $action = new GetTenantSmsWalletAction;
        $result = $action->run('dynamic_rate_tenant');

        $this->assertNotNull($result['wallet']);
        $this->assertEquals(0.32, (float) $result['wallet']->cost_per_sms);
        $this->assertEquals(0.32, $result['wallet']->getEffectiveRate());
    }

    public function test_wallet_rate_dynamically_updated_upon_recharge(): void
    {
        $rechargeAction = new RechargeTenantSmsAction;
        $wallet = $rechargeAction->run(
            tenantId: 'tier_upgrade_tenant',
            credits: 1428,
            amount: 500.00,
            paymentMethod: 'bkash',
            description: 'Upgraded to Growth Pack',
            costPerSms: 0.35
        );

        $this->assertEquals(0.35, (float) $wallet->cost_per_sms);
        $this->assertEquals(0.35, $wallet->getEffectiveRate());

        // Further upgrade to Enterprise Pack
        $updatedWallet = $rechargeAction->run(
            tenantId: 'tier_upgrade_tenant',
            credits: 3333,
            amount: 1000.00,
            paymentMethod: 'bkash',
            description: 'Upgraded to Enterprise Pack',
            costPerSms: 0.30
        );

        $this->assertEquals(0.30, (float) $updatedWallet->cost_per_sms);
        $this->assertEquals(0.30, $updatedWallet->getEffectiveRate());
    }

    public function test_legacy_stale_rate_auto_corrected_to_active_plan_package_rate(): void
    {
        $pkg = SmsPackage::on('central')->create([
            'name' => 'PAYG Custom',
            'credits' => 10,
            'price' => 10.00,
            'cost_per_sms' => 1.00,
            'min_amount' => 10.00,
            'max_amount' => 249.00,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        Plan::on('central')->create([
            'name' => 'Pro Test Plan',
            'slug' => 'pro-test',
            'price' => 100.00,
            'default_sms_credits' => 10,
            'sms_package_id' => $pkg->id,
            'is_active' => true,
        ]);

        Tenant::on('central')->create([
            'id' => 'stale_rate_tenant',
            'admin_name' => 'Stale Rate Tester',
            'plan' => 'pro-test',
            'is_active' => true,
        ]);

        // Pre-create wallet with legacy 0.40 rate in database
        TenantSmsWallet::on('central')->create([
            'tenant_id' => 'stale_rate_tenant',
            'balance_credits' => 10,
            'total_credited' => 10,
            'total_used' => 0,
            'cost_per_sms' => 0.40,
        ]);

        $action = new GetTenantSmsWalletAction;
        $result = $action->run('stale_rate_tenant');

        // Verify that stale 0.40 is automatically purged and updated to 1.00
        $this->assertEquals(1.00, (float) $result['wallet']->cost_per_sms);
        $this->assertEquals(1.00, $result['wallet']->getEffectiveRate());

        $freshInDb = TenantSmsWallet::on('central')->where('tenant_id', 'stale_rate_tenant')->first();
        $this->assertEquals(1.00, (float) $freshInDb->cost_per_sms);
    }

    public function test_sms_blocked_immediately_when_balance_is_zero_without_gateway_call(): void
    {
        $tenant = Tenant::on('central')->create([
            'id' => 'zero_balance_store',
            'admin_name' => 'Zero Tester',
            'plan' => 'standard',
            'is_active' => true,
        ]);

        TenantSmsWallet::on('central')->create([
            'tenant_id' => 'zero_balance_store',
            'balance_credits' => 0,
            'total_credited' => 0,
            'total_used' => 0,
            'cost_per_sms' => 0.40,
        ]);

        tenancy()->initialize($tenant);
        config(['services.sms.enabled' => true]);

        Http::fake();

        $smsService = new SmsService;
        $result = $smsService->send('01711111111', 'Hello Test Order Confirmation');

        // Verify zero external API calls made to telecommunications gateway
        Http::assertNothingSent();

        // Verify dispatch rejected with strict credit error
        $this->assertFalse($result['success']);
        $this->assertEquals(0, $result['sent']);
        $this->assertEquals(1, $result['failed']);
        $this->assertStringContainsString('Insufficient SMS credits', $result['message']);
        $this->assertStringContainsString('Required: 1 credit(s), Available: 0 credit(s)', $result['message']);

        // Verify balance remains exactly 0
        $wallet = TenantSmsWallet::on('central')->where('tenant_id', 'zero_balance_store')->first();
        $this->assertEquals(0, $wallet->balance_credits);
        $this->assertEquals(0, $wallet->total_used);

        tenancy()->end();
    }

    public function test_failed_sms_dispatch_automatically_refunds_credits_to_wallet(): void
    {
        $tenant = Tenant::on('central')->create([
            'id' => 'refund_test_store',
            'admin_name' => 'Refund Tester',
            'plan' => 'standard',
            'is_active' => true,
        ]);

        TenantSmsWallet::on('central')->create([
            'tenant_id' => 'refund_test_store',
            'balance_credits' => 5,
            'total_credited' => 5,
            'total_used' => 0,
            'cost_per_sms' => 0.40,
        ]);

        tenancy()->initialize($tenant);

        // Simulate gateway 500 error
        Http::fake([
            '*' => Http::response('Gateway 500 Error', 500),
        ]);

        config([
            'services.sms.enabled' => true,
            'services.sms.joypur.api_key' => 'test_key',
            'services.sms.joypur.sender_id' => 'test_sender',
            'services.sms.joypur.api_url' => 'http://sms.joypurhost.com/api/smsapi',
        ]);

        $smsService = new SmsService;
        $result = $smsService->send('01711111111', 'Hello Test Customer');

        $this->assertFalse($result['success']);
        $this->assertEquals(0, $result['sent']);
        $this->assertEquals(1, $result['failed']);

        // Verify wallet balance was safely restored to 5 credits after refund
        $wallet = TenantSmsWallet::on('central')->where('tenant_id', 'refund_test_store')->first();
        $this->assertEquals(5, $wallet->balance_credits);
        $this->assertEquals(0, $wallet->total_used);

        // Verify both debit and refund entries exist in ledger
        $this->assertDatabaseHas('tenant_sms_transactions', [
            'tenant_id' => 'refund_test_store',
            'type' => 'debit',
            'credits' => 1,
            'balance_after' => 4,
        ], 'central');

        $this->assertDatabaseHas('tenant_sms_transactions', [
            'tenant_id' => 'refund_test_store',
            'type' => 'refund',
            'credits' => 1,
            'balance_after' => 5,
        ], 'central');

        tenancy()->end();
    }

    public function test_multi_part_unicode_message_calculates_and_reserves_exact_credits(): void
    {
        $tenant = Tenant::on('central')->create([
            'id' => 'unicode_test_store',
            'admin_name' => 'Unicode Tester',
            'plan' => 'standard',
            'is_active' => true,
        ]);

        TenantSmsWallet::on('central')->create([
            'tenant_id' => 'unicode_test_store',
            'balance_credits' => 1,
            'total_credited' => 1,
            'total_used' => 0,
            'cost_per_sms' => 0.40,
        ]);

        tenancy()->initialize($tenant);
        config(['services.sms.enabled' => true]);

        // 80 characters of Bengali unicode (70 is 1 part, 80 requires 2 parts)
        $unicodeMessage = 'প্রিয় গ্রাহক, আপনার অর্ডারটি সফলভাবে গৃহীত হয়েছে। শীঘ্রই ডেলিভারি দেওয়া হবে। ধন্যবাদ!';

        $smsService = new SmsService;
        $parts = $smsService->calculateSmsParts($unicodeMessage);
        $this->assertEquals(2, $parts);

        // 1 balance vs 2 required -> should be blocked immediately
        $result = $smsService->send('01711111111', $unicodeMessage);
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Required: 2 credit(s), Available: 1 credit(s)', $result['message']);

        // Now credit 2 more credits to wallet -> balance becomes 3
        $wallet = TenantSmsWallet::on('central')->where('tenant_id', 'unicode_test_store')->first();
        $wallet->balance_credits = 3;
        $wallet->save();

        Http::fake([
            '*' => Http::response('{"status":"success"}', 200),
        ]);

        config([
            'services.sms.joypur.api_key' => 'test_key',
            'services.sms.joypur.sender_id' => 'test_sender',
            'services.sms.joypur.api_url' => 'http://sms.joypurhost.com/api/smsapi',
        ]);

        $result = $smsService->send('01711111111', $unicodeMessage);
        $this->assertTrue($result['success']);
        $this->assertEquals(1, $result['sent']);

        // Balance was 3, 2 credits deducted for 2-part unicode SMS -> final balance 1
        $wallet->refresh();
        $this->assertEquals(1, $wallet->balance_credits);
        $this->assertEquals(2, $wallet->total_used);

        tenancy()->end();
    }

    public function test_notification_settings_sms_update_defaults_to_platform_without_sms_provider_field(): void
    {
        $tenant = Tenant::on('central')->create([
            'id' => 'settings_test_store',
            'admin_name' => 'Settings Tester',
            'plan' => 'standard',
            'is_active' => true,
        ]);

        tenancy()->initialize($tenant);

        if (! Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function ($t) {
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
        }

        if (! Schema::hasTable('settings')) {
            Schema::create('settings', function ($table) {
                $table->id();
                $table->string('tenant_id')->nullable()->index();
                $table->string('key')->index();
                $table->text('value')->nullable();
                $table->string('type')->default('string');
                $table->string('group')->default('general');
                $table->string('description')->nullable();
                $table->timestamps();
            });
        }

        $controller = app(NotificationSettingsController::class);
        $request = Request::create('/settings/notifications/sms', 'POST', [
            'sms_enabled' => '1',
        ]);

        $response = $controller->updateSms($request);

        $this->assertEquals(302, $response->getStatusCode());
        $this->assertEquals('1', Setting::getValue('sms_enabled'));
        $this->assertEquals('platform', Setting::getValue('sms_provider'));

        tenancy()->end();
    }

    public function test_tenant_sms_wallet_controller_recharge_with_fixed_package(): void
    {
        config([
            'bkash.bkash_app_key' => 'test_app_key',
            'bkash.bkash_app_secret' => 'test_app_secret',
            'bkash.bkash_username' => 'test_username',
            'bkash.bkash_password' => 'test_password',
            'bkash.enabled' => true,
        ]);

        $tenant = Tenant::on('central')->create([
            'id' => 'recharge_test_store',
            'admin_name' => 'Recharge Tester',
            'plan' => 'standard',
            'is_active' => true,
        ]);

        $package = SmsPackage::on('central')->create([
            'name' => 'Fixed 500 Bundle',
            'credits' => 500,
            'price' => 200.00,
            'cost_per_sms' => 0.40,
            'min_amount' => 200.00,
            'max_amount' => 499.00,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        tenancy()->initialize($tenant);

        $controller = app(TenantSmsWalletController::class);
        $gatewayService = app(CentralPaymentGatewayService::class);

        $request = Request::create('/settings/sms-wallet/recharge', 'POST', [
            'package_id' => $package->id,
            'payment_method' => 'bkash',
        ]);

        $response = $controller->recharge($request, $gatewayService);

        $this->assertEquals(302, $response->getStatusCode());

        // Verify pending invoice was generated on central without immediate free recharge
        $invoice = Invoice::on('central')
            ->where('tenant_id', 'recharge_test_store')
            ->latest('id')
            ->first();

        $this->assertNotNull($invoice);
        $this->assertEquals(200.00, (float) $invoice->total_amount);
        $this->assertEquals(Invoice::STATUS_PENDING, $invoice->status);
        $this->assertEquals(200.00, (float) $invoice->due_amount);
        $this->assertEquals(0.0, (float) $invoice->paid_amount);

        // Redirects away to the bKash payment checkout create route
        $this->assertStringContainsString("/invoices/{$invoice->id}/payment/bkash/create", (string) $response->headers->get('Location'));

        // Verify wallet was NOT credited before payment
        $walletBefore = TenantSmsWallet::on('central')
            ->where('tenant_id', 'recharge_test_store')
            ->first();
        $this->assertTrue($walletBefore === null || $walletBefore->balance_credits === 0);

        tenancy()->end();
    }

    public function test_tenant_sms_wallet_controller_recharge_with_custom_amount(): void
    {
        config([
            'piprapay.api_key' => 'test_key',
            'piprapay.api_secret' => 'test_secret',
            'piprapay.enabled' => true,
        ]);

        $tenant = Tenant::on('central')->create([
            'id' => 'custom_recharge_store',
            'admin_name' => 'Custom Tester',
            'plan' => 'standard',
            'is_active' => true,
        ]);

        SmsPackage::on('central')->create([
            'name' => 'Tier 1000',
            'credits' => 3000,
            'price' => 1000.00,
            'cost_per_sms' => 0.3333,
            'min_amount' => 500.00,
            'max_amount' => 2000.00,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        tenancy()->initialize($tenant);

        $controller = app(TenantSmsWalletController::class);
        $gatewayService = app(CentralPaymentGatewayService::class);

        $request = Request::create('/settings/sms-wallet/recharge', 'POST', [
            'custom_amount' => 1000.00,
            'payment_method' => 'piprapay',
        ]);

        $response = $controller->recharge($request, $gatewayService);

        $this->assertEquals(302, $response->getStatusCode());

        $invoice = Invoice::on('central')
            ->where('tenant_id', 'custom_recharge_store')
            ->latest('id')
            ->first();

        $this->assertNotNull($invoice);
        $this->assertEquals(1000.00, (float) $invoice->total_amount);
        $this->assertEquals(Invoice::STATUS_PENDING, $invoice->status);
        $this->assertStringContainsString("/invoices/{$invoice->id}/payment/piprapay/create", (string) $response->headers->get('Location'));

        // Verify wallet was NOT credited before payment
        $wallet = TenantSmsWallet::on('central')
            ->where('tenant_id', 'custom_recharge_store')
            ->first();

        $this->assertTrue($wallet === null || $wallet->balance_credits === 0);

        tenancy()->end();
    }

    public function test_webhook_payment_fulfills_sms_recharge_wallet_atomically(): void
    {
        $tenant = Tenant::on('central')->create([
            'id' => 'webhook_sms_store',
            'admin_name' => 'Webhook Tester',
            'plan' => 'standard',
            'is_active' => true,
        ]);

        $invoice = Invoice::on('central')->create([
            'tenant_id' => 'webhook_sms_store',
            'tenant_name' => 'webhook_sms_store',
            'plan_name' => 'SMS Package: 500 SMS',
            'subtotal' => 200.00,
            'total_amount' => 200.00,
            'paid_amount' => 0.0,
            'due_amount' => 200.00,
            'status' => Invoice::STATUS_PENDING,
            'payment_method' => 'bkash',
            'notes' => 'Recharge 500 SMS credits via bkash',
        ]);

        $webhookAction = app(ProcessCentralPaymentWebhookAction::class);
        $webhookAction->run(
            invoiceId: (int) $invoice->id,
            paymentMethod: 'bkash',
            amountPaid: 200.00,
            transactionReference: 'TRX_TEST_12345'
        );

        $invoice->refresh();
        $this->assertEquals(Invoice::STATUS_PAID, $invoice->status);
        $this->assertEquals(200.00, (float) $invoice->paid_amount);
        $this->assertEquals(0.0, (float) $invoice->due_amount);

        $wallet = TenantSmsWallet::on('central')
            ->where('tenant_id', 'webhook_sms_store')
            ->first();

        $this->assertNotNull($wallet);
        $this->assertEquals(500, $wallet->balance_credits);
        $this->assertEquals(500, $wallet->total_credited);
        $this->assertEquals(0.40, (float) $wallet->cost_per_sms);

        $transaction = TenantSmsTransaction::on('central')
            ->where('tenant_id', 'webhook_sms_store')
            ->latest('id')
            ->first();

        $this->assertNotNull($transaction);
        $this->assertEquals('credit', $transaction->type);
        $this->assertEquals(500, $transaction->credits);
        $this->assertEquals('TRX_TEST_12345', $transaction->reference_id);
    }

    public function test_bkash_payment_controller_error_falls_back_to_central_checkout(): void
    {
        $tenant = Tenant::on('central')->create([
            'id' => 'err_fallback_store',
            'admin_name' => 'Error Tester',
            'plan' => 'standard',
            'is_active' => true,
        ]);

        $invoice = Invoice::on('central')->create([
            'tenant_id' => 'err_fallback_store',
            'tenant_name' => 'err_fallback_store',
            'plan_name' => 'SMS Package: 500 SMS',
            'subtotal' => 200.00,
            'total_amount' => 200.00,
            'paid_amount' => 0.0,
            'due_amount' => 200.00,
            'status' => Invoice::STATUS_PENDING,
            'payment_method' => 'bkash',
            'notes' => 'Recharge 500 SMS credits via bkash',
        ]);

        config([
            'bkash.bkash_app_key' => '',
            'bkash.enabled' => false,
        ]);

        $controller = app(BkashPaymentController::class);

        $request = Request::create("/invoices/{$invoice->id}/payment/bkash/create", 'GET');
        $request->attributes->set('_route', 'central.invoices.bkash.create');
        app()->instance('request', $request);

        $response = $controller->createPayment($invoice->id);

        $this->assertEquals(302, $response->getStatusCode());
        // Must redirect to public central.invoices.payment, NEVER to super-admin.invoices.show or super-admin/login!
        $this->assertStringContainsString("/invoices/{$invoice->id}/payment", (string) $response->headers->get('Location'));
        $this->assertStringNotContainsString('super-admin', (string) $response->headers->get('Location'));
    }
}
