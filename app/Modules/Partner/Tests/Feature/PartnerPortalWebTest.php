<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Feature;

use App\Modules\Partner\Enums\PartnerStatus;
use App\Modules\Partner\Enums\PartnerUserRole;
use App\Modules\Partner\Models\PartnerPackage;
use App\Modules\Partner\Models\PartnerSupportSession;
use App\Modules\Partner\Models\PartnerUser;
use App\Modules\Partner\Tests\PartnerTestCase;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Support\Facades\Auth;

class PartnerPortalWebTest extends PartnerTestCase
{
    public function test_unauthenticated_partner_route_redirects_to_login(): void
    {
        $response = $this->get('/partner/dashboard');
        $response->assertRedirect('/partner/login');

        $response2 = $this->get('/partner');
        $response2->assertRedirect('/partner/login');
    }

    public function test_login_page_renders_successfully(): void
    {
        $response = $this->get('/partner/login');
        $response->assertStatus(200);
        $response->assertSee('Partner Control Plane');
    }

    public function test_authenticated_staff_can_login_and_access_dashboard(): void
    {
        $partner = $this->createPartner(['status' => PartnerStatus::ACTIVE]);
        $user = $this->createPartnerUser($partner, [
            'email' => 'reseller-admin@test.com',
            'password' => bcrypt('Secret123!'),
            'role' => PartnerUserRole::PARTNER_OWNER,
        ]);

        $response = $this->post('/partner/login', [
            'email' => 'reseller-admin@test.com',
            'password' => 'Secret123!',
        ]);

        $response->assertRedirect('/partner/dashboard');
        $this->assertTrue(Auth::guard('partner')->check());
        $this->assertSame($user->id, Auth::guard('partner')->id());
    }

    public function test_login_with_invalid_credentials_fails(): void
    {
        $partner = $this->createPartner();
        $this->createPartnerUser($partner, [
            'email' => 'admin@test.com',
            'password' => bcrypt('CorrectPassword123!'),
        ]);

        $response = $this->post('/partner/login', [
            'email' => 'admin@test.com',
            'password' => 'WrongPassword!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertFalse(Auth::guard('partner')->check());
    }

    public function test_staff_logout_clears_session_and_redirects_to_login(): void
    {
        $partner = $this->createPartner();
        $user = $this->createPartnerUser($partner);

        $this->actingAs($user, 'partner');
        $this->assertTrue(Auth::guard('partner')->check());

        $response = $this->post('/partner/logout');
        $response->assertRedirect('/partner/login');
        $this->assertFalse(Auth::guard('partner')->check());
    }

    public function test_dashboard_renders_metrics_and_partner_info(): void
    {
        $partner = $this->createPartner(['name' => 'Apex Cloud Solutions']);
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan);
        $package = $this->createPackage($partner, $contract, $plan);
        $user = $this->createPartnerUser($partner);
        $billingAccount = $this->createBillingAccount($partner, ['cached_balance' => 8500.00]);

        $this->createTenantForPartner($partner, ['id' => 'store-apex-1']);
        $this->createTenantForPartner($partner, ['id' => 'store-apex-2']);

        $response = $this->actingAs($user, 'partner')->get('/partner/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Apex Cloud Solutions');
        $response->assertSee('store-apex-1');
        $response->assertSee('store-apex-2');
    }

    public function test_tenants_index_and_create_views(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan);
        $package = $this->createPackage($partner, $contract, $plan);
        $user = $this->createPartnerUser($partner);
        $this->createBillingAccount($partner, ['cached_balance' => 5000.00]);

        $tenant = $this->createTenantForPartner($partner, [
            'id' => 'alpha-shop',
            'admin_name' => 'Alice Merchant',
        ]);

        $response = $this->actingAs($user, 'partner')->get('/partner/tenants');
        $response->assertStatus(200);
        $response->assertSee('Customer Stores');
        $response->assertSee('alpha-shop');

        $createResponse = $this->actingAs($user, 'partner')->get('/partner/tenants/create');
        $createResponse->assertStatus(200);
        $createResponse->assertSee('Provision New Customer Store');
    }

    public function test_tenant_show_view_and_lifecycle_actions(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan);
        $package = $this->createPackage($partner, $contract, $plan);
        $user = $this->createPartnerUser($partner);

        $tenant = $this->createTenantForPartner($partner, [
            'id' => 'beta-shop',
            'admin_name' => 'Bob Merchant',
            'is_active' => true,
            'is_suspended' => false,
        ]);

        $response = $this->actingAs($user, 'partner')->get("/partner/tenants/{$tenant->id}");
        $response->assertStatus(200);
        $response->assertSee('beta-shop');

        // Suspend store
        $suspendResponse = $this->actingAs($user, 'partner')
            ->post("/partner/tenants/{$tenant->id}/suspend", [
                'reason' => 'Commercial agreement overdue',
            ]);
        $suspendResponse->assertRedirect();
        $tenant->refresh();
        $this->assertTrue((bool) $tenant->is_suspended);
        $this->assertSame('Commercial agreement overdue', $tenant->suspension_reason);

        // Activate store
        $activateResponse = $this->actingAs($user, 'partner')
            ->post("/partner/tenants/{$tenant->id}/activate");
        $activateResponse->assertRedirect();
        $tenant->refresh();
        $this->assertFalse((bool) $tenant->is_suspended);
    }

    public function test_packages_index_and_crud_flow(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan, [
            'wholesale_price' => 500.00,
            'minimum_retail_price' => 800.00,
            'allowed_modules' => ['crm', 'sales', 'inventory'],
        ]);
        $user = $this->createPartnerUser($partner);

        $response = $this->actingAs($user, 'partner')->get('/partner/packages');
        $response->assertStatus(200);
        $response->assertSee('Retail Packages');

        // Show create form
        $createResponse = $this->actingAs($user, 'partner')->get('/partner/packages/create');
        $createResponse->assertStatus(200);
        $createResponse->assertSee('Assemble New Package');

        // Store new package
        $storeResponse = $this->actingAs($user, 'partner')->post('/partner/packages', [
            'name' => 'Standard Cloud Bundle',
            'retail_price' => 1250.00,
            'yearly_price' => 12500.00,
            'billing_period' => 'monthly',
            'max_users' => 12,
            'max_products' => 800,
            'storage_limit_mb' => 2048,
        ]);

        $storeResponse->assertRedirect(route('partner.packages.index'));

        $createdPackage = PartnerPackage::where('partner_id', $partner->id)
            ->where('name', 'Standard Cloud Bundle')
            ->first();
        $this->assertNotNull($createdPackage);
        $this->assertEquals(1250.00, (float) $createdPackage->retail_price);

        // Edit form
        $editResponse = $this->actingAs($user, 'partner')->get("/partner/packages/{$createdPackage->id}/edit");
        $editResponse->assertStatus(200);
        $editResponse->assertSee('Standard Cloud Bundle');

        // Update package
        $updateResponse = $this->actingAs($user, 'partner')->put("/partner/packages/{$createdPackage->id}", [
            'name' => 'Standard Cloud Bundle Updated',
            'retail_price' => 1350.00,
            'billing_period' => 'monthly',
            'max_users' => 15,
        ]);

        $updateResponse->assertRedirect(route('partner.packages.index'));
        $createdPackage->refresh();
        $this->assertSame('Standard Cloud Bundle Updated', $createdPackage->name);
        $this->assertEquals(1350.00, (float) $createdPackage->retail_price);

        // Delete package
        $deleteResponse = $this->actingAs($user, 'partner')->delete("/partner/packages/{$createdPackage->id}");
        $deleteResponse->assertRedirect(route('partner.packages.index'));
        $this->assertSoftDeleted($createdPackage);
    }

    public function test_wallet_overview_and_deposit_action(): void
    {
        $partner = $this->createPartner();
        $user = $this->createPartnerUser($partner);
        $billingAccount = $this->createBillingAccount($partner, ['cached_balance' => 2000.00]);

        $response = $this->actingAs($user, 'partner')->get('/partner/wallet');
        $response->assertStatus(200);
        $response->assertSee('Wholesale Wallet');
        $response->assertSee(number_format(2000, 2));

        // Deposit funds
        $depositResponse = $this->actingAs($user, 'partner')->post('/partner/wallet/deposit', [
            'amount' => 5000.00,
            'reference_id' => 'TOPUP-REF-99',
            'description' => 'Direct bank transfer topup',
        ]);

        $depositResponse->assertRedirect(route('partner.wallet.index'));
        $billingAccount->refresh();
        $this->assertEquals(7000.00, (float) $billingAccount->cached_balance);
    }

    public function test_branding_index_and_update(): void
    {
        $partner = $this->createPartner();
        $user = $this->createPartnerUser($partner);

        $response = $this->actingAs($user, 'partner')->get('/partner/branding');
        $response->assertStatus(200);
        $response->assertSee('White-Label Branding');

        // Update branding
        $updateResponse = $this->actingAs($user, 'partner')->put('/partner/branding', [
            'brand_name' => 'CyberPOS Enterprise',
            'tagline' => 'Next-gen retail point of sale',
            'primary_color' => '#059669',
            'secondary_color' => '#047857',
            'support_email' => 'help@cyberpos.com',
        ]);

        $updateResponse->assertRedirect(route('partner.branding.index'));

        $branding = $partner->fresh()->branding;
        $this->assertNotNull($branding);
        $this->assertSame('CyberPOS Enterprise', $branding->brand_name);
        $this->assertSame('#059669', $branding->primary_color);
    }

    public function test_staff_management_crud_flow(): void
    {
        $partner = $this->createPartner();
        $owner = $this->createPartnerUser($partner, [
            'name' => 'Lead Reseller',
            'role' => PartnerUserRole::PARTNER_OWNER,
        ]);

        $response = $this->actingAs($owner, 'partner')->get('/partner/staff');
        $response->assertStatus(200);
        $response->assertSee('Team and Staff Access');
        $response->assertSee('Lead Reseller');

        // Create new staff
        $createResponse = $this->actingAs($owner, 'partner')->post('/partner/staff', [
            'name' => 'Charlie Support',
            'email' => 'charlie@supportcorp.com',
            'password' => 'StaffPass123!',
            'role' => 'support_agent',
        ]);

        $createResponse->assertRedirect(route('partner.staff.index'));

        $charlie = PartnerUser::where('partner_id', $partner->id)
            ->where('email', 'charlie@supportcorp.com')
            ->first();
        $this->assertNotNull($charlie);
        $this->assertSame('Charlie Support', $charlie->name);
        $this->assertSame(PartnerUserRole::SUPPORT_AGENT, $charlie->role);

        // Update staff
        $updateResponse = $this->actingAs($owner, 'partner')->put("/partner/staff/{$charlie->id}", [
            'name' => 'Charlie Senior Tech',
            'email' => 'charlie@supportcorp.com',
            'role' => 'partner_admin',
            'is_active' => 1,
        ]);

        $updateResponse->assertRedirect(route('partner.staff.index'));
        $charlie->refresh();
        $this->assertSame('Charlie Senior Tech', $charlie->name);
        $this->assertSame(PartnerUserRole::PARTNER_ADMIN, $charlie->role);

        // Delete staff
        $deleteResponse = $this->actingAs($owner, 'partner')->delete("/partner/staff/{$charlie->id}");
        $deleteResponse->assertRedirect(route('partner.staff.index'));
        $this->assertSoftDeleted($charlie);
    }

    public function test_launch_support_session_redirects_with_token(): void
    {
        $partner = $this->createPartner();
        $user = $this->createPartnerUser($partner, ['role' => PartnerUserRole::PARTNER_ADMIN]);

        $tenant = $this->createTenantForPartner($partner, [
            'id' => 'delta-store',
        ]);

        // Attach domain to tenant
        $tenant->domains()->create([
            'domain' => 'delta-store.maccpro.test',
        ]);

        $response = $this->actingAs($user, 'partner')->post("/partner/tenants/{$tenant->id}/support", [
            'purpose' => 'Urgent database sync diagnosis',
            'duration_minutes' => 45,
        ]);

        // Should redirect away to tenant domain with support token
        $response->assertRedirect();
        $targetUrl = $response->headers->get('Location');
        $this->assertStringContainsString('delta-store.maccpro.test', $targetUrl);
        $this->assertStringContainsString('token=', $targetUrl);

        // Support session record created
        $session = PartnerSupportSession::where('partner_id', $partner->id)
            ->where('tenant_id', $tenant->id)
            ->first();
        $this->assertNotNull($session);
        $this->assertSame('Urgent database sync diagnosis', $session->purpose);
    }
}
