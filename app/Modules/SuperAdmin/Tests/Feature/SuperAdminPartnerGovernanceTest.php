<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Tests\Feature;

use App\Modules\Identity\Models\User;
use App\Modules\Partner\Enums\PartnerStatus;
use App\Modules\Partner\Enums\PartnerSupportSessionStatus;
use App\Modules\Partner\Enums\PartnerTier;
use App\Modules\Partner\Enums\PartnerUserRole;
use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Models\PartnerBillingAccount;
use App\Modules\Partner\Models\PartnerContract;
use App\Modules\Partner\Models\PartnerSupportSession;
use App\Modules\Partner\Models\PartnerUser;
use App\Modules\Partner\Tests\PartnerTestCase;

class SuperAdminPartnerGovernanceTest extends PartnerTestCase
{
    protected function createSuperAdminUser(): User
    {
        return User::on('central')->create([
            'name' => 'Super Administrator',
            'email' => 'admin-'.uniqid().'@platform.test',
            'password' => bcrypt('SuperSecret123!'),
            'is_super_admin' => true,
        ]);
    }

    protected function createRegularUser(): User
    {
        return User::on('central')->create([
            'name' => 'Regular User',
            'email' => 'user-'.uniqid().'@platform.test',
            'password' => bcrypt('UserSecret123!'),
            'is_super_admin' => false,
        ]);
    }

    public function test_unauthenticated_user_redirected_to_superadmin_login(): void
    {
        $response = $this->get('/super-admin/partners');
        $response->assertRedirect('/super-admin/login');
    }

    public function test_non_superadmin_user_forbidden_from_partner_governance(): void
    {
        $user = $this->createRegularUser();

        $response = $this->actingAs($user)->get('/super-admin/partners');
        $response->assertStatus(403);
    }

    public function test_superadmin_can_view_partners_index_with_kpis(): void
    {
        $superAdmin = $this->createSuperAdminUser();

        $partner = $this->createPartner(['name' => 'Prime Cloud Tech']);
        $this->createBillingAccount($partner, ['cached_balance' => 4500.00]);
        $this->createTenantForPartner($partner, ['id' => 'prime-store-1']);

        $response = $this->actingAs($superAdmin)->get('/super-admin/partners');

        $response->assertStatus(200);
        $response->assertSee('Reseller Partners Governance');
        $response->assertSee('Prime Cloud Tech');
        $response->assertSee(number_format(4500, 2));
    }

    public function test_superadmin_can_view_onboarding_form_with_plans_and_modules(): void
    {
        $superAdmin = $this->createSuperAdminUser();
        $plan = $this->createPlan(['name' => 'Wholesale Enterprise Plan']);
        $module = $this->createModule(['name' => 'POS Terminal Module', 'slug' => 'pos-terminal']);

        $response = $this->actingAs($superAdmin)->get('/super-admin/partners/create');

        $response->assertStatus(200);
        $response->assertSee('Onboard New Reseller Partner');
        $response->assertSee('Wholesale Enterprise Plan');
        $response->assertSee('POS Terminal Module');
    }

    public function test_superadmin_can_onboard_new_partner_atomically(): void
    {
        $superAdmin = $this->createSuperAdminUser();
        $plan = $this->createPlan(['price' => 1500.00]);

        $postData = [
            'name' => 'Zenith ERP Partners',
            'slug' => 'zenith-erp',
            'tier' => 'gold',
            'contact_name' => 'Zayn Malik',
            'contact_email' => 'zayn@zenitherp.com',
            'contact_phone' => '01712345678',
            'max_tenants_quota' => 25,
            'notes' => 'Approved at Dhaka FinTech Expo',
            'platform_plan_id' => $plan->id,
            'wholesale_price' => 850.00,
            'minimum_retail_price' => 1200.00,
            'maximum_retail_discount_percent' => 15,
            'contract_max_tenants' => 25,
            'billing_frequency' => 'monthly',
            'allowed_modules' => ['inventory', 'sales'],
            'owner_name' => 'Zayn Malik',
            'owner_email' => 'owner@zenitherp.com',
            'owner_password' => 'Password123!',
            'initial_credit_balance' => 1500.00,
            'credit_limit' => 5000.00,
        ];

        $response = $this->actingAs($superAdmin)->post('/super-admin/partners', $postData);

        $partner = Partner::where('slug', 'zenith-erp')->first();
        $this->assertNotNull($partner);
        $response->assertRedirect(route('superadmin.partners.show', $partner->id));

        // Assert partner attributes
        $this->assertSame('Zenith ERP Partners', $partner->name);
        $this->assertSame(PartnerTier::GOLD, $partner->tier);
        $this->assertSame(25, $partner->max_tenants_quota);

        // Assert billing account (wallet)
        $wallet = PartnerBillingAccount::where('partner_id', $partner->id)->first();
        $this->assertNotNull($wallet);
        $this->assertEquals(1500.00, (float) $wallet->cached_balance);
        $this->assertEquals(5000.00, (float) $wallet->credit_limit);

        // Assert contract envelope
        $contract = PartnerContract::where('partner_id', $partner->id)->first();
        $this->assertNotNull($contract);
        $this->assertEquals(850.00, (float) $contract->wholesale_price);
        $this->assertEquals(1200.00, (float) $contract->minimum_retail_price);
        $this->assertSame(15, $contract->maximum_retail_discount_percent);

        // Assert owner staff user
        $owner = PartnerUser::where('partner_id', $partner->id)->where('email', 'owner@zenitherp.com')->first();
        $this->assertNotNull($owner);
        $this->assertSame('Zayn Malik', $owner->name);
        $this->assertSame(PartnerUserRole::PARTNER_OWNER, $owner->role);

        // Assert branding initialized
        $branding = $partner->branding;
        $this->assertNotNull($branding);
        $this->assertSame('Zenith ERP Partners', $branding->brand_name);
    }

    public function test_superadmin_can_view_partner_360_profile(): void
    {
        $superAdmin = $this->createSuperAdminUser();
        $partner = $this->createPartner(['name' => 'Starlight Retailers']);
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan);
        $package = $this->createPackage($partner, $contract, $plan);
        $wallet = $this->createBillingAccount($partner, ['cached_balance' => 9000.00]);
        $tenant = $this->createTenantForPartner($partner, ['id' => 'starlight-store-1']);

        $response = $this->actingAs($superAdmin)->get("/super-admin/partners/{$partner->id}");

        $response->assertStatus(200);
        $response->assertSee('Starlight Retailers');
        $response->assertSee('starlight-store-1');
        $response->assertSee($package->name);
        $response->assertSee(number_format(9000, 2));
    }

    public function test_superadmin_can_update_wholesale_contract_envelope(): void
    {
        $superAdmin = $this->createSuperAdminUser();
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan, [
            'wholesale_price' => 900.00,
            'minimum_retail_price' => 1200.00,
        ]);

        $response = $this->actingAs($superAdmin)->put("/super-admin/partners/{$partner->id}/contract", [
            'wholesale_price' => 750.00,
            'minimum_retail_price' => 1100.00,
            'maximum_retail_discount_percent' => 25,
            'max_tenants' => 50,
            'billing_frequency' => 'yearly',
            'allowed_modules' => ['crm', 'pos', 'inventory'],
        ]);

        $response->assertRedirect();
        $contract->refresh();

        $this->assertEquals(750.00, (float) $contract->wholesale_price);
        $this->assertEquals(1100.00, (float) $contract->minimum_retail_price);
        $this->assertSame(25, $contract->maximum_retail_discount_percent);
        $this->assertSame(50, $contract->max_tenants);
        $this->assertSame('yearly', $contract->billing_frequency);
    }

    public function test_superadmin_can_suspend_partner_triggering_customer_grace(): void
    {
        $superAdmin = $this->createSuperAdminUser();
        $partner = $this->createPartner(['status' => PartnerStatus::ACTIVE]);
        $store1 = $this->createTenantForPartner($partner, ['id' => 'cust-store-01']);
        $store2 = $this->createTenantForPartner($partner, ['id' => 'cust-store-02']);

        $response = $this->actingAs($superAdmin)->post("/super-admin/partners/{$partner->id}/status", [
            'status' => 'suspended',
            'reason' => 'Commercial wholesale debt review',
        ]);

        $response->assertRedirect();
        $partner->refresh();
        $this->assertSame(PartnerStatus::SUSPENDED, $partner->status);
        $this->assertStringContainsString('Commercial wholesale debt review', (string) $partner->notes);

        // Verify that customer stores have 14-day grace period populated
        $store1->refresh();
        $store2->refresh();

        $this->assertSame('suspended', $store1->resource_limits['partner_status']);
        $this->assertNotEmpty($store1->resource_limits['partner_resolution_grace_ends_at']);
        $this->assertSame('suspended', $store2->resource_limits['partner_status']);
    }

    public function test_superadmin_can_reactivate_suspended_partner(): void
    {
        $superAdmin = $this->createSuperAdminUser();
        $partner = $this->createPartner(['status' => PartnerStatus::SUSPENDED]);
        $store = $this->createTenantForPartner($partner, [
            'id' => 'cust-store-reactivate',
            'resource_limits' => [
                'partner_status' => 'suspended',
                'partner_resolution_grace_ends_at' => now()->addDays(14)->toIso8601String(),
            ],
        ]);

        $response = $this->actingAs($superAdmin)->post("/super-admin/partners/{$partner->id}/status", [
            'status' => 'active',
            'reason' => 'Accounts reconciled and dues cleared',
        ]);

        $response->assertRedirect();
        $partner->refresh();
        $this->assertSame(PartnerStatus::ACTIVE, $partner->status);

        // Verify customer store limits cleared of partner suspension
        $store->refresh();
        $this->assertArrayNotHasKey('partner_status', $store->resource_limits);
    }

    public function test_superadmin_can_adjust_partner_wallet_balance(): void
    {
        $superAdmin = $this->createSuperAdminUser();
        $partner = $this->createPartner();
        $wallet = $this->createBillingAccount($partner, ['cached_balance' => 2000.00]);

        // Credit adjustment
        $creditResponse = $this->actingAs($superAdmin)->post("/super-admin/partners/{$partner->id}/wallet/adjust", [
            'direction' => 'credit',
            'amount' => 3500.00,
            'reason' => 'Approved bank transfer wire top-up',
        ]);

        $creditResponse->assertRedirect();
        $wallet->refresh();
        $this->assertEquals(5500.00, (float) $wallet->cached_balance);

        // Debit adjustment
        $debitResponse = $this->actingAs($superAdmin)->post("/super-admin/partners/{$partner->id}/wallet/adjust", [
            'direction' => 'debit',
            'amount' => 1000.00,
            'reason' => 'Billing correction adjustment',
        ]);

        $debitResponse->assertRedirect();
        $wallet->refresh();
        $this->assertEquals(4500.00, (float) $wallet->cached_balance);
    }

    public function test_superadmin_can_update_partner_credit_limit(): void
    {
        $superAdmin = $this->createSuperAdminUser();
        $partner = $this->createPartner();
        $wallet = $this->createBillingAccount($partner, ['credit_limit' => 2000.00]);

        $response = $this->actingAs($superAdmin)->post("/super-admin/partners/{$partner->id}/wallet/credit-limit", [
            'credit_limit' => 10000.00,
        ]);

        $response->assertRedirect();
        $wallet->refresh();
        $this->assertEquals(10000.00, (float) $wallet->credit_limit);
    }

    public function test_superadmin_can_view_global_support_sessions_audit(): void
    {
        $superAdmin = $this->createSuperAdminUser();
        $partner = $this->createPartner(['name' => 'Support Partner Ltd']);
        $user = $this->createPartnerUser($partner, ['name' => 'Agent Smith']);
        $tenant = $this->createTenantForPartner($partner, ['id' => 'target-client-pos']);

        $session = PartnerSupportSession::create([
            'partner_id' => $partner->id,
            'partner_user_id' => $user->id,
            'tenant_id' => $tenant->id,
            'session_token_id' => 'SESS-TEST-TOKEN-12345678',
            'role_scope' => 'support_restricted',
            'purpose' => 'Emergency database lock investigation',
            'status' => PartnerSupportSessionStatus::ACTIVE,
            'started_at' => now(),
            'expires_at' => now()->addMinutes(30),
        ]);

        $response = $this->actingAs($superAdmin)->get('/super-admin/partner-support-sessions');

        $response->assertStatus(200);
        $response->assertSee('Reseller Support Sessions Audit');
        $response->assertSee('Support Partner Ltd');
        $response->assertSee('Agent Smith');
        $response->assertSee('target-client-pos');
        $response->assertSee('Emergency database lock investigation');
    }

    public function test_superadmin_can_centrally_revoke_active_support_session(): void
    {
        $superAdmin = $this->createSuperAdminUser();
        $partner = $this->createPartner();
        $user = $this->createPartnerUser($partner);
        $tenant = $this->createTenantForPartner($partner, ['id' => 'compromised-store']);

        $session = PartnerSupportSession::create([
            'partner_id' => $partner->id,
            'partner_user_id' => $user->id,
            'tenant_id' => $tenant->id,
            'session_token_id' => 'SESS-CENTRAL-REVOKE-99',
            'role_scope' => 'support_restricted',
            'purpose' => 'Routine inspection',
            'status' => PartnerSupportSessionStatus::ACTIVE,
            'started_at' => now(),
            'expires_at' => now()->addMinutes(45),
        ]);

        $response = $this->actingAs($superAdmin)->post("/super-admin/partner-support-sessions/{$session->session_token_id}/revoke", [
            'reason' => 'Terminated due to security policy infringement',
        ]);

        $response->assertRedirect();
        $session->refresh();

        $this->assertSame(PartnerSupportSessionStatus::REVOKED, $session->status);
        $this->assertSame($superAdmin->id, $session->revoked_by_user_id);
        $this->assertSame('Terminated due to security policy infringement', $session->revocation_reason);
    }

    public function test_superadmin_can_update_partner_commercial_tier_and_quota(): void
    {
        $superAdmin = $this->createSuperAdminUser();
        $partner = $this->createPartner([
            'tier' => PartnerTier::STANDARD,
            'max_tenants_quota' => 10,
            'notes' => 'Initial onboard notes',
        ]);

        $response = $this->actingAs($superAdmin)->put("/super-admin/partners/{$partner->id}/tier", [
            'tier' => 'platinum',
            'max_tenants_quota' => 100,
            'reason' => 'Executive approved Platinum partner upgrade',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $partner->refresh();
        $this->assertSame(PartnerTier::PLATINUM, $partner->tier);
        $this->assertSame(100, $partner->max_tenants_quota);
        $this->assertStringContainsString('Commercial Tier changed from standard to platinum: Executive approved Platinum partner upgrade', (string) $partner->notes);
        $this->assertStringContainsString('Initial onboard notes', (string) $partner->notes);
    }

    public function test_superadmin_cannot_update_partner_tier_with_invalid_tier(): void
    {
        $superAdmin = $this->createSuperAdminUser();
        $partner = $this->createPartner([
            'tier' => PartnerTier::STANDARD,
        ]);

        $response = $this->actingAs($superAdmin)->put("/super-admin/partners/{$partner->id}/tier", [
            'tier' => 'invalid_tier_value',
        ]);

        $response->assertSessionHasErrors(['tier']);
        $partner->refresh();
        $this->assertSame(PartnerTier::STANDARD, $partner->tier);
    }
}
