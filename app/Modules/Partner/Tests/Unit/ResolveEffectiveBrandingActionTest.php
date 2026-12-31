<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Actions\ResolveEffectiveBrandingAction;
use App\Modules\Partner\Enums\PartnerDomainStatus;
use App\Modules\Partner\Tests\PartnerTestCase;

class ResolveEffectiveBrandingActionTest extends PartnerTestCase
{
    protected ResolveEffectiveBrandingAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = app(ResolveEffectiveBrandingAction::class);
    }

    public function test_resolves_partner_branding_for_partner_owned_tenant(): void
    {
        $partner = $this->createPartner(['name' => 'ABC Tech Hub']);
        $this->createBranding($partner, [
            'brand_name' => 'ABC Cloud ERP',
            'tagline' => 'Smart business software',
            'primary_color' => '#10b981',
            'secondary_color' => '#047857',
            'support_email' => 'support@abctech.com',
        ]);

        $tenant = $this->createTenant([
            'id' => 'partner-store-1',
            'partner_id' => $partner->id,
        ]);

        $branding = $this->action->run(tenant: $tenant);

        $this->assertSame('partner', $branding->source);
        $this->assertSame($partner->id, $branding->partner_id);
        $this->assertSame('ABC Cloud ERP', $branding->brand_name);
        $this->assertSame('Smart business software', $branding->tagline);
        $this->assertSame('#10b981', $branding->primary_color);
        $this->assertSame('#047857', $branding->secondary_color);
        $this->assertSame('support@abctech.com', $branding->support_email);
        $this->assertTrue($branding->is_white_labeled);
        $this->assertStringContainsString('--brand-primary: #10b981;', $branding->css_variables);
    }

    public function test_resolves_platform_branding_for_direct_tenant(): void
    {
        config(['app.name' => 'MACCPRO Enterprise']);

        $tenant = $this->createTenant([
            'id' => 'direct-store-1',
            'partner_id' => null,
        ]);

        $branding = $this->action->run(tenant: $tenant);

        $this->assertSame('platform', $branding->source);
        $this->assertNull($branding->partner_id);
        $this->assertSame('MACCPRO Enterprise', $branding->brand_name);
        $this->assertFalse($branding->is_white_labeled);
    }

    public function test_resolves_partner_branding_by_active_host_domain(): void
    {
        $partner = $this->createPartner(['name' => 'Apex Cloud']);
        $this->createBranding($partner, [
            'brand_name' => 'Apex Commerce',
        ]);
        $this->createPartnerDomain($partner, [
            'domain' => 'portal.apexcloud.com.bd',
            'status' => PartnerDomainStatus::ACTIVE,
        ]);

        $branding = $this->action->run(host: 'portal.apexcloud.com.bd');

        $this->assertSame('partner', $branding->source);
        $this->assertSame($partner->id, $branding->partner_id);
        $this->assertSame('Apex Commerce', $branding->brand_name);
        $this->assertTrue($branding->is_white_labeled);
    }

    public function test_falls_back_to_partner_profile_when_no_branding_configured(): void
    {
        $partner = $this->createPartner([
            'name' => 'Bare Partner Ltd',
            'contact_email' => 'admin@barepartner.com',
            'contact_phone' => '01799999999',
        ]);
        // No createBranding called

        $branding = $this->action->run(partnerId: $partner->id);

        $this->assertSame('partner', $branding->source);
        $this->assertSame('Bare Partner Ltd', $branding->brand_name);
        $this->assertSame('admin@barepartner.com', $branding->support_email);
        $this->assertSame('01799999999', $branding->support_phone);
        $this->assertTrue($branding->is_white_labeled);
    }
}
