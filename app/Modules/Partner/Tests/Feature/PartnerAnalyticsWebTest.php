<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Feature;

use App\Modules\Partner\Enums\PartnerStatus;
use App\Modules\Partner\Enums\PartnerUserRole;
use App\Modules\Partner\Tests\PartnerTestCase;
use Carbon\Carbon;

class PartnerAnalyticsWebTest extends PartnerTestCase
{
    public function test_unauthenticated_user_redirected_to_partner_login(): void
    {
        $response = $this->get('/partner/analytics');
        $response->assertRedirect('/partner/login');
    }

    public function test_restricted_roles_forbidden_from_fleet_analytics(): void
    {
        $partner = $this->createPartner(['status' => PartnerStatus::ACTIVE]);
        $plan = $this->createPlan();
        $this->createContract($partner, $plan);
        $this->createBillingAccount($partner);

        // Support Agent role
        $supportUser = $this->createPartnerUser($partner, [
            'role' => PartnerUserRole::SUPPORT_AGENT,
        ]);

        $response = $this->actingAs($supportUser, 'partner')->get('/partner/analytics');
        $response->assertStatus(403);

        // Viewer role
        $viewerUser = $this->createPartnerUser($partner, [
            'role' => PartnerUserRole::VIEWER,
        ]);

        $response2 = $this->actingAs($viewerUser, 'partner')->get('/partner/analytics');
        $response2->assertStatus(403);
    }

    public function test_authorized_owner_or_admin_can_view_fleet_analytics(): void
    {
        $partner = $this->createPartner([
            'name' => 'Horizon Digital SaaS',
            'status' => PartnerStatus::ACTIVE,
        ]);
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan, ['wholesale_price' => 750.00]);
        $package = $this->createPackage($partner, $contract, $plan, ['retail_price' => 1250.00]);
        $this->createBillingAccount($partner, ['cached_balance' => 6000.00, 'credit_limit' => 2000.00]);

        $this->createTenantForPartner($partner, [
            'id' => 'horizon-store-1',
            'partner_package_id' => $package->id,
            'is_active' => true,
            'is_suspended' => false,
            'subscription_ends_at' => Carbon::now()->addDays(12)->toDateTimeString(),
        ]);

        $owner = $this->createPartnerUser($partner, [
            'role' => PartnerUserRole::PARTNER_OWNER,
        ]);

        $response = $this->actingAs($owner, 'partner')->get('/partner/analytics');

        $response->assertStatus(200);
        $response->assertSee('Fleet Analytics &amp; Forecasting', false);
        $response->assertSee('Horizon Digital SaaS');
        $response->assertSee('horizon-store-1');
        $response->assertSee(number_format(8000, 2)); // Total purchasing power = 6000 + 2000
        $response->assertSee(number_format(750, 2));  // Monthly wholesale burn
        $response->assertSee(number_format(1250, 2)); // Monthly retail revenue
    }

    public function test_billing_manager_can_access_fleet_analytics_with_refresh(): void
    {
        $partner = $this->createPartner(['status' => PartnerStatus::ACTIVE]);
        $plan = $this->createPlan();
        $this->createContract($partner, $plan);
        $this->createBillingAccount($partner);

        $billingManager = $this->createPartnerUser($partner, [
            'role' => PartnerUserRole::BILLING_MANAGER,
        ]);

        $response = $this->actingAs($billingManager, 'partner')->get('/partner/analytics?refresh=1');

        $response->assertStatus(200);
        $response->assertSee('Fleet Analytics');
    }
}
