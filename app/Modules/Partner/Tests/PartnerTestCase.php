<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests;

use App\Modules\Partner\Enums\PartnerContractStatus;
use App\Modules\Partner\Enums\PartnerDomainStatus;
use App\Modules\Partner\Enums\PartnerDomainType;
use App\Modules\Partner\Enums\PartnerStatus;
use App\Modules\Partner\Enums\PartnerTier;
use App\Modules\Partner\Enums\PartnerUserRole;
use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Models\PartnerBillingAccount;
use App\Modules\Partner\Models\PartnerBranding;
use App\Modules\Partner\Models\PartnerContract;
use App\Modules\Partner\Models\PartnerDomain;
use App\Modules\Partner\Models\PartnerPackage;
use App\Modules\Partner\Models\PartnerUser;
use App\Modules\Partner\Services\PartnerContext;
use App\Modules\SuperAdmin\Models\Module;
use App\Modules\SuperAdmin\Models\Plan;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

abstract class PartnerTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['tenancy.bootstrappers' => []]);

        $schema = Schema::connection('central');

        // Central users table
        if (! $schema->hasTable('users')) {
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
        }

        // Central plans table
        if (! $schema->hasTable('plans')) {
            $schema->create('plans', function ($table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->text('description')->nullable();
                $table->decimal('price', 15, 2)->default(0);
                $table->string('billing_period')->default('monthly');
                $table->integer('trial_days')->default(14);
                $table->integer('max_users')->nullable();
                $table->integer('max_products')->nullable();
                $table->integer('max_warehouses')->nullable();
                $table->integer('max_orders_per_month')->nullable();
                $table->integer('storage_limit_mb')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // Central modules table
        if (! $schema->hasTable('modules')) {
            $schema->create('modules', function ($table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->string('category')->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // Central plan_module table
        if (! $schema->hasTable('plan_module')) {
            $schema->create('plan_module', function ($table) {
                $table->id();
                $table->foreignId('plan_id');
                $table->foreignId('module_id');
                $table->timestamps();
            });
        }

        // Central partner_commercial_tiers table
        if (! $schema->hasTable('partner_commercial_tiers')) {
            $schema->create('partner_commercial_tiers', function ($table) {
                $table->id();
                $table->string('name', 100);
                $table->string('slug', 50)->unique();
                $table->text('description')->nullable();
                $table->unsignedInteger('default_max_tenants_quota')->default(10);
                $table->unsignedSmallInteger('min_wholesale_discount_percent')->default(0);
                $table->string('badge_color', 30)->default('slate');
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();
            });

            DB::connection('central')->table('partner_commercial_tiers')->insert([
                [
                    'name' => 'Standard Reseller',
                    'slug' => 'standard',
                    'description' => 'Baseline tier for newly onboarded reseller partners.',
                    'default_max_tenants_quota' => 10,
                    'min_wholesale_discount_percent' => 0,
                    'badge_color' => 'slate',
                    'sort_order' => 10,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'name' => 'Silver Partner',
                    'slug' => 'silver',
                    'description' => 'Growing reseller tier with moderate store volume.',
                    'default_max_tenants_quota' => 25,
                    'min_wholesale_discount_percent' => 10,
                    'badge_color' => 'blue',
                    'sort_order' => 20,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'name' => 'Gold Partner',
                    'slug' => 'gold',
                    'description' => 'High-volume enterprise reseller tier with strategic margins.',
                    'default_max_tenants_quota' => 50,
                    'min_wholesale_discount_percent' => 20,
                    'badge_color' => 'amber',
                    'sort_order' => 30,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'name' => 'Platinum Partner',
                    'slug' => 'platinum',
                    'description' => 'Premier flagship partner tier with maximum volume and priority support.',
                    'default_max_tenants_quota' => 100,
                    'min_wholesale_discount_percent' => 30,
                    'badge_color' => 'purple',
                    'sort_order' => 40,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        // Central partners table
        if (! $schema->hasTable('partners')) {
            $schema->create('partners', function ($table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->string('status', 30)->default('pending');
                $table->string('tier', 30)->default('standard');
                $table->string('contact_name')->nullable();
                $table->string('contact_email');
                $table->string('contact_phone', 50)->nullable();
                $table->unsignedInteger('max_tenants_quota')->default(10);
                $table->text('notes')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // Central partner_contracts table
        if (! $schema->hasTable('partner_contracts')) {
            $schema->create('partner_contracts', function ($table) {
                $table->id();
                $table->foreignId('partner_id');
                $table->foreignId('platform_plan_id');
                $table->string('contract_number', 64)->unique();
                $table->decimal('wholesale_price', 12, 2);
                $table->decimal('minimum_retail_price', 12, 2)->default(0.00);
                $table->unsignedSmallInteger('maximum_retail_discount_percent')->default(0);
                $table->unsignedInteger('max_tenants')->default(10);
                $table->json('allowed_modules')->nullable();
                $table->json('resource_ceilings')->nullable();
                $table->string('billing_frequency', 30)->default('monthly');
                $table->string('status', 30)->default('active');
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->string('terms_version', 50)->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // Central partner_packages table
        if (! $schema->hasTable('partner_packages')) {
            $schema->create('partner_packages', function ($table) {
                $table->id();
                $table->foreignId('partner_id');
                $table->foreignId('partner_contract_id');
                $table->foreignId('platform_plan_id');
                $table->string('name');
                $table->string('slug');
                $table->text('description')->nullable();
                $table->decimal('retail_price', 12, 2);
                $table->decimal('yearly_price', 12, 2)->nullable();
                $table->string('billing_period', 30)->default('monthly');
                $table->unsignedInteger('trial_days')->default(0);
                $table->unsignedInteger('max_users')->nullable();
                $table->unsignedInteger('max_products')->nullable();
                $table->unsignedInteger('max_warehouses')->nullable();
                $table->unsignedInteger('max_orders_per_month')->nullable();
                $table->unsignedInteger('storage_limit_mb')->nullable();
                $table->unsignedInteger('default_sms_credits')->default(0);
                $table->json('features')->nullable();
                $table->boolean('is_active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->unsignedInteger('version')->default(1);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // Central partner_package_modules table
        if (! $schema->hasTable('partner_package_modules')) {
            $schema->create('partner_package_modules', function ($table) {
                $table->id();
                $table->foreignId('partner_package_id');
                $table->foreignId('module_id');
                $table->timestamps();
            });
        }

        // Central partner_users table
        if (! $schema->hasTable('partner_users')) {
            $schema->create('partner_users', function ($table) {
                $table->id();
                $table->foreignId('partner_id');
                $table->string('name');
                $table->string('email');
                $table->string('password');
                $table->string('role', 30)->default('partner_admin');
                $table->boolean('is_active')->default(true);
                $table->text('two_factor_secret')->nullable();
                $table->timestamp('two_factor_confirmed_at')->nullable();
                $table->timestamp('email_verified_at')->nullable();
                $table->rememberToken();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // Central partner_billing_accounts table
        if (! $schema->hasTable('partner_billing_accounts')) {
            $schema->create('partner_billing_accounts', function ($table) {
                $table->id();
                $table->foreignId('partner_id');
                $table->string('account_number', 64)->unique();
                $table->string('currency', 10)->default('BDT');
                $table->decimal('cached_balance', 14, 2)->default(0.00);
                $table->decimal('credit_limit', 14, 2)->default(0.00);
                $table->string('status', 30)->default('active');
                $table->timestamps();
            });
        }

        // Central partner_wallet_transactions table
        if (! $schema->hasTable('partner_wallet_transactions')) {
            $schema->create('partner_wallet_transactions', function ($table) {
                $table->id();
                $table->foreignId('partner_id');
                $table->foreignId('billing_account_id');
                $table->string('transaction_number', 64)->unique();
                $table->string('idempotency_key', 128)->nullable()->unique();
                $table->string('type', 50);
                $table->string('direction', 10);
                $table->decimal('amount', 14, 2);
                $table->decimal('balance_before', 14, 2);
                $table->decimal('balance_after', 14, 2);
                $table->string('reference_type')->nullable();
                $table->string('reference_id', 64)->nullable();
                $table->string('description')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        // Central tenants table
        if (! $schema->hasTable('tenants')) {
            $schema->create('tenants', function ($table) {
                $table->string('id')->primary();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('partner_id')->nullable();
                $table->unsignedBigInteger('partner_package_id')->nullable();
                $table->string('admin_name')->nullable();
                $table->string('admin_email')->nullable();
                $table->string('plan')->nullable();
                $table->boolean('is_active')->default(true);
                $table->boolean('is_suspended')->default(false);
                $table->string('suspension_reason')->nullable();
                $table->timestamp('trial_ends_at')->nullable();
                $table->timestamp('subscription_ends_at')->nullable();
                $table->json('resource_limits')->nullable();
                $table->json('usage_stats')->nullable();
                $table->string('contact_email')->nullable();
                $table->string('contact_phone')->nullable();
                $table->text('notes')->nullable();
                $table->string('storage_driver')->default('local');
                $table->unsignedBigInteger('storage_destination_id')->nullable();
                $table->json('storage_config')->nullable();
                $table->timestamp('storage_migrated_at')->nullable();
                $table->unsignedBigInteger('storage_bytes_used')->default(0);
                $table->json('data')->nullable();
                $table->timestamps();
            });
        }

        // Central domains table
        if (! $schema->hasTable('domains')) {
            $schema->create('domains', function ($table) {
                $table->id();
                $table->string('domain', 255)->unique();
                $table->string('tenant_id');
                $table->timestamps();
            });
        }

        // Central subscriptions table
        if (! $schema->hasTable('subscriptions')) {
            $schema->create('subscriptions', function ($table) {
                $table->id();
                $table->string('tenant_id');
                $table->unsignedBigInteger('plan_id')->nullable();
                $table->unsignedBigInteger('partner_id')->nullable();
                $table->unsignedBigInteger('partner_package_id')->nullable();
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
                $table->json('entitlement_snapshot')->nullable();
                $table->timestamps();
            });
        }

        // Central partner_branding table
        if (! $schema->hasTable('partner_branding')) {
            $schema->create('partner_branding', function ($table) {
                $table->id();
                $table->foreignId('partner_id');
                $table->string('brand_name')->nullable();
                $table->string('tagline')->nullable();
                $table->string('logo_path')->nullable();
                $table->string('favicon_path')->nullable();
                $table->string('primary_color', 20)->default('#ec4899');
                $table->string('secondary_color', 20)->default('#8b5cf6');
                $table->string('support_email')->nullable();
                $table->string('support_phone', 50)->nullable();
                $table->string('copyright_text')->nullable();
                $table->text('custom_css')->nullable();
                $table->string('login_banner_path')->nullable();
                $table->string('email_header_logo_path')->nullable();
                $table->timestamps();
            });
        }

        // Central partner_domains table
        if (! $schema->hasTable('partner_domains')) {
            $schema->create('partner_domains', function ($table) {
                $table->id();
                $table->foreignId('partner_id');
                $table->string('domain', 255)->unique();
                $table->string('type', 30)->default('subdomain');
                $table->boolean('is_primary')->default(false);
                $table->string('dns_verification_token', 64)->nullable();
                $table->timestamp('dns_verified_at')->nullable();
                $table->string('ssl_status', 30)->default('pending');
                $table->string('status', 30)->default('pending_verification');
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // Central partner_support_sessions table
        if (! $schema->hasTable('partner_support_sessions')) {
            $schema->create('partner_support_sessions', function ($table) {
                $table->id();
                $table->foreignId('partner_id');
                $table->foreignId('partner_user_id');
                $table->string('tenant_id');
                $table->string('session_token_id', 64)->unique();
                $table->string('role_scope', 50)->default('support_restricted');
                $table->string('purpose')->nullable();
                $table->string('support_ticket_id', 64)->nullable();
                $table->json('permissions_snapshot')->nullable();
                $table->string('status', 30)->default('active');
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamp('started_at');
                $table->timestamp('expires_at');
                $table->timestamp('revoked_at')->nullable();
                $table->unsignedBigInteger('revoked_by_user_id')->nullable();
                $table->text('revocation_reason')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
            });
        }
    }

    /* ── Helper Factories ───────────────────────────────── */

    protected function createPartner(array $attributes = []): Partner
    {
        return Partner::create(array_merge([
            'name' => 'Test Partner',
            'slug' => 'test-partner-'.uniqid(),
            'status' => PartnerStatus::ACTIVE,
            'tier' => PartnerTier::STANDARD,
            'contact_name' => 'Partner Contact',
            'contact_email' => 'partner@test.com',
            'max_tenants_quota' => 10,
        ], $attributes));
    }

    protected function createPlan(array $attributes = []): Plan
    {
        return Plan::create(array_merge([
            'name' => 'Platform Plan',
            'slug' => 'platform-plan-'.uniqid(),
            'price' => 1500.00,
            'max_users' => 20,
            'is_active' => true,
            'description' => 'Test platform plan',
        ], $attributes));
    }

    protected function createContract(Partner $partner, Plan $plan, array $attributes = []): PartnerContract
    {
        return PartnerContract::create(array_merge([
            'partner_id' => $partner->id,
            'platform_plan_id' => $plan->id,
            'contract_number' => 'CTR-'.strtoupper(uniqid()),
            'wholesale_price' => 900.00,
            'minimum_retail_price' => 1200.00,
            'maximum_retail_discount_percent' => 20,
            'max_tenants' => 10,
            'allowed_modules' => ['crm', 'sales', 'inventory'],
            'resource_ceilings' => [
                'max_users' => 20,
                'max_products' => 1000,
                'storage_limit_mb' => 5120,
            ],
            'billing_frequency' => 'monthly',
            'status' => PartnerContractStatus::ACTIVE,
        ], $attributes));
    }

    protected function createPackage(Partner $partner, PartnerContract $contract, Plan $plan, array $attributes = []): PartnerPackage
    {
        return PartnerPackage::create(array_merge([
            'partner_id' => $partner->id,
            'partner_contract_id' => $contract->id,
            'platform_plan_id' => $plan->id,
            'name' => 'Reseller Starter Package',
            'slug' => 'starter-pkg-'.uniqid(),
            'retail_price' => 1400.00,
            'yearly_price' => 14000.00,
            'billing_period' => 'monthly',
            'max_users' => 10,
            'max_products' => 500,
            'storage_limit_mb' => 2048,
            'is_active' => true,
            'version' => 1,
        ], $attributes));
    }

    protected function createBillingAccount(Partner $partner, array $attributes = []): PartnerBillingAccount
    {
        return PartnerBillingAccount::create(array_merge([
            'partner_id' => $partner->id,
            'account_number' => 'WLT-'.strtoupper(uniqid()),
            'currency' => 'BDT',
            'cached_balance' => 10000.00,
            'credit_limit' => 2000.00,
            'status' => 'active',
        ], $attributes));
    }

    protected function createPartnerUser(Partner $partner, array $attributes = []): PartnerUser
    {
        return PartnerUser::create(array_merge([
            'partner_id' => $partner->id,
            'name' => 'Staff Member',
            'email' => 'staff-'.uniqid().'@example.com',
            'password' => Hash::make('Secret123!'),
            'role' => PartnerUserRole::PARTNER_ADMIN,
            'is_active' => true,
        ], $attributes));
    }

    protected function createModule(array $attributes = []): Module
    {
        return Module::create(array_merge([
            'name' => 'Test Module',
            'slug' => 'test-module-'.uniqid(),
            'category' => 'business',
            'is_active' => true,
        ], $attributes));
    }

    protected function createTenant(array $attributes = []): Tenant
    {
        $id = $attributes['id'] ?? ('tenant-'.uniqid());

        return Tenant::create(array_merge([
            'id' => $id,
            'plan' => 'platform-plan',
            'is_active' => true,
            'resource_limits' => [],
        ], $attributes));
    }

    protected function createTenantForPartner(Partner $partner, array $attributes = []): Tenant
    {
        return $this->createTenant(array_merge([
            'partner_id' => $partner->id,
        ], $attributes));
    }

    protected function createBranding(Partner $partner, array $attributes = []): PartnerBranding
    {
        return PartnerBranding::create(array_merge([
            'partner_id' => $partner->id,
            'brand_name' => 'Partner White-Label',
            'tagline' => 'Empowering Retail Businesses',
            'primary_color' => '#2563eb',
            'secondary_color' => '#1e40af',
            'support_email' => 'support@partnerwhitelabel.com',
            'support_phone' => '01711111111',
        ], $attributes));
    }

    protected function createPartnerDomain(Partner $partner, array $attributes = []): PartnerDomain
    {
        return PartnerDomain::create(array_merge([
            'partner_id' => $partner->id,
            'domain' => 'portal-'.uniqid().'.example.com',
            'type' => PartnerDomainType::CUSTOM_SUBDOMAIN,
            'is_primary' => false,
            'dns_verification_token' => 'maccpro-verify-'.uniqid(),
            'dns_verified_at' => now(),
            'status' => PartnerDomainStatus::ACTIVE,
            'ssl_status' => 'active',
        ], $attributes));
    }

    protected function tearDown(): void
    {
        if ($this->app->bound(PartnerContext::class)) {
            app(PartnerContext::class)->clear();
        }

        parent::tearDown();
    }
}
