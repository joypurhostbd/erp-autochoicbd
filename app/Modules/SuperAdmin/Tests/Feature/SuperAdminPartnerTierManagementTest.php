<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Tests\Feature;

use App\Modules\Identity\Models\User;
use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Models\PartnerCommercialTier;
use App\Modules\Partner\Tests\PartnerTestCase;

class SuperAdminPartnerTierManagementTest extends PartnerTestCase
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
        $response = $this->get('/super-admin/partner-tiers');
        $response->assertRedirect('/super-admin/login');
    }

    public function test_non_superadmin_user_forbidden(): void
    {
        $user = $this->createRegularUser();

        $response = $this->actingAs($user)->get('/super-admin/partner-tiers');
        $response->assertStatus(403);
    }

    public function test_superadmin_can_view_commercial_tiers_index_with_stats(): void
    {
        $superAdmin = $this->createSuperAdminUser();

        $response = $this->actingAs($superAdmin)->get('/super-admin/partner-tiers');

        $response->assertStatus(200);
        $response->assertSee('Partner Commercial Tiers');
        $response->assertSee('Standard Reseller');
        $response->assertSee('Silver Partner');
        $response->assertSee('Gold Partner');
        $response->assertSee('Platinum Partner');
    }

    public function test_superadmin_can_view_create_commercial_tier_page(): void
    {
        $superAdmin = $this->createSuperAdminUser();

        $response = $this->actingAs($superAdmin)->get('/super-admin/partner-tiers/create');

        $response->assertStatus(200);
        $response->assertSee('Create Commercial Tier');
        $response->assertSee('Tier Display Name');
        $response->assertSee('UI Badge Theme Color');
    }

    public function test_superadmin_can_create_new_commercial_tier(): void
    {
        $superAdmin = $this->createSuperAdminUser();

        $postData = [
            'name' => 'Diamond Elite Partner',
            'slug' => 'diamond-elite',
            'description' => 'Top echelon reseller tier with dedicated account managers',
            'default_max_tenants_quota' => 250,
            'min_wholesale_discount_percent' => 35,
            'badge_color' => 'cyan',
            'sort_order' => 50,
            'is_active' => '1',
        ];

        $response = $this->actingAs($superAdmin)->post('/super-admin/partner-tiers', $postData);

        $response->assertRedirect(route('superadmin.partner-tiers.index'));
        $response->assertSessionHas('success');

        $tier = PartnerCommercialTier::where('slug', 'diamond-elite')->first();
        $this->assertNotNull($tier);
        $this->assertSame('Diamond Elite Partner', $tier->name);
        $this->assertSame(250, $tier->default_max_tenants_quota);
        $this->assertSame(35, $tier->min_wholesale_discount_percent);
        $this->assertSame('cyan', $tier->badge_color);
        $this->assertTrue($tier->is_active);
    }

    public function test_superadmin_can_view_edit_commercial_tier_page(): void
    {
        $superAdmin = $this->createSuperAdminUser();
        $tier = PartnerCommercialTier::where('slug', 'gold')->firstOrFail();

        $response = $this->actingAs($superAdmin)->get("/super-admin/partner-tiers/{$tier->id}/edit");

        $response->assertStatus(200);
        $response->assertSee('Edit Commercial Tier');
        $response->assertSee('Gold Partner');
    }

    public function test_superadmin_can_update_commercial_tier(): void
    {
        $superAdmin = $this->createSuperAdminUser();
        $tier = PartnerCommercialTier::where('slug', 'silver')->firstOrFail();

        $putData = [
            'name' => 'Silver Plus Partner',
            'slug' => 'silver',
            'description' => 'Enhanced silver tier with updated quota',
            'default_max_tenants_quota' => 35,
            'min_wholesale_discount_percent' => 15,
            'badge_color' => 'blue',
            'sort_order' => 25,
            'is_active' => '1',
        ];

        $response = $this->actingAs($superAdmin)->put("/super-admin/partner-tiers/{$tier->id}", $putData);

        $response->assertRedirect(route('superadmin.partner-tiers.index'));
        $response->assertSessionHas('success');

        $tier->refresh();
        $this->assertSame('Silver Plus Partner', $tier->name);
        $this->assertSame(35, $tier->default_max_tenants_quota);
        $this->assertSame(15, $tier->min_wholesale_discount_percent);
    }

    public function test_superadmin_can_toggle_commercial_tier_status(): void
    {
        $superAdmin = $this->createSuperAdminUser();
        $tier = PartnerCommercialTier::where('slug', 'standard')->firstOrFail();
        $this->assertTrue($tier->is_active);

        $response = $this->actingAs($superAdmin)->post("/super-admin/partner-tiers/{$tier->id}/toggle");
        $response->assertRedirect();

        $tier->refresh();
        $this->assertFalse($tier->is_active);

        // Toggle back
        $response = $this->actingAs($superAdmin)->post("/super-admin/partner-tiers/{$tier->id}/toggle");
        $response->assertRedirect();

        $tier->refresh();
        $this->assertTrue($tier->is_active);
    }

    public function test_superadmin_cannot_delete_commercial_tier_assigned_to_partners(): void
    {
        $superAdmin = $this->createSuperAdminUser();
        $tier = PartnerCommercialTier::where('slug', 'standard')->firstOrFail();

        // Create a partner on this tier
        $this->createPartner(['tier' => 'standard']);

        $response = $this->actingAs($superAdmin)->delete("/super-admin/partner-tiers/{$tier->id}");

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('partner_commercial_tiers', [
            'id' => $tier->id,
            'deleted_at' => null,
        ], 'central');
    }

    public function test_superadmin_can_delete_unassigned_commercial_tier(): void
    {
        $superAdmin = $this->createSuperAdminUser();

        $tier = PartnerCommercialTier::create([
            'name' => 'Temporary Promo Tier',
            'slug' => 'temp-promo',
            'default_max_tenants_quota' => 5,
            'min_wholesale_discount_percent' => 5,
            'badge_color' => 'slate',
            'is_active' => true,
        ]);

        $response = $this->actingAs($superAdmin)->delete("/super-admin/partner-tiers/{$tier->id}");

        $response->assertRedirect(route('superadmin.partner-tiers.index'));
        $response->assertSessionHas('success');

        $this->assertSoftDeleted('partner_commercial_tiers', [
            'id' => $tier->id,
        ], 'central');
    }

    public function test_partner_onboarding_can_use_dynamically_created_tier(): void
    {
        $superAdmin = $this->createSuperAdminUser();
        $plan = $this->createPlan(['price' => 1200.00]);

        // Dynamically create a custom tier
        PartnerCommercialTier::create([
            'name' => 'Enterprise Titan',
            'slug' => 'enterprise-titan',
            'default_max_tenants_quota' => 500,
            'min_wholesale_discount_percent' => 40,
            'badge_color' => 'rose',
            'is_active' => true,
        ]);

        $postData = [
            'name' => 'Titan Dynamics Ltd',
            'slug' => 'titan-dynamics',
            'tier' => 'enterprise-titan',
            'contact_name' => 'Bruce Wayne',
            'contact_email' => 'bruce@titandynamics.com',
            'max_tenants_quota' => 500,
            'platform_plan_id' => $plan->id,
            'wholesale_price' => 600.00,
            'minimum_retail_price' => 1000.00,
            'maximum_retail_discount_percent' => 30,
            'contract_max_tenants' => 500,
            'billing_frequency' => 'monthly',
            'allowed_modules' => ['sales', 'inventory'],
            'owner_name' => 'Bruce Wayne',
            'owner_email' => 'bruce@titandynamics.com',
            'owner_password' => 'Secret123!Pass',
            'initial_credit_balance' => 2000.00,
            'credit_limit' => 10000.00,
        ];

        $response = $this->actingAs($superAdmin)->post('/super-admin/partners', $postData);

        $partner = Partner::where('slug', 'titan-dynamics')->first();
        $this->assertNotNull($partner);
        $response->assertRedirect(route('superadmin.partners.show', $partner->id));

        $this->assertSame('enterprise-titan', (string) $partner->tier);
        $this->assertSame(500, $partner->max_tenants_quota);
        $this->assertNotNull($partner->commercialTier);
        $this->assertSame('Enterprise Titan', $partner->commercialTier->name);
    }

    public function test_partner_tier_update_modal_action_can_assign_dynamically_created_tier(): void
    {
        $superAdmin = $this->createSuperAdminUser();

        // Create partner on baseline tier
        $partner = $this->createPartner([
            'tier' => 'standard',
            'max_tenants_quota' => 10,
        ]);

        // Dynamically create custom tier
        PartnerCommercialTier::create([
            'name' => 'Cosmic Reseller',
            'slug' => 'cosmic',
            'default_max_tenants_quota' => 75,
            'min_wholesale_discount_percent' => 25,
            'badge_color' => 'indigo',
            'is_active' => true,
        ]);

        $response = $this->actingAs($superAdmin)->put("/super-admin/partners/{$partner->id}/tier", [
            'tier' => 'cosmic',
            'reason' => 'Upgrade to newly launched Cosmic Tier',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $partner->refresh();
        $this->assertSame('cosmic', (string) $partner->tier);
        $this->assertSame(75, $partner->max_tenants_quota);
        $this->assertSame('Cosmic Reseller', $partner->commercialTier->name);
        $this->assertStringContainsString('Commercial Tier changed from standard to cosmic', (string) $partner->notes);
    }
}
