<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Actions\UpdatePartnerBrandingAction;
use App\Modules\Partner\Dtos\UpdatePartnerBrandingDto;
use App\Modules\Partner\Models\PartnerBranding;
use App\Modules\Partner\Tests\PartnerTestCase;

class PartnerBrandingTest extends PartnerTestCase
{
    protected UpdatePartnerBrandingAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = app(UpdatePartnerBrandingAction::class);
    }

    public function test_creates_and_updates_partner_branding(): void
    {
        $partner = $this->createPartner(['name' => 'Tech Solutions Ltd']);

        $dto = new UpdatePartnerBrandingDto(
            partner_id: $partner->id,
            brand_name: 'TechStore Cloud',
            tagline: 'Modern retail ERP for merchants',
            primary_color: '#3b82f6',
            secondary_color: '#1d4ed8',
            support_email: 'help@techstore.com',
            support_phone: '01800000000',
            copyright_text: '© 2026 TechStore Cloud',
            custom_css: 'body { font-family: Inter; }',
        );

        $branding = $this->action->run($dto);

        $this->assertInstanceOf(PartnerBranding::class, $branding);
        $this->assertSame('TechStore Cloud', $branding->brand_name);
        $this->assertSame('#3b82f6', $branding->primary_color);
        $this->assertSame('#1d4ed8', $branding->secondary_color);
        $this->assertSame('help@techstore.com', $branding->support_email);

        // Assert CSS variables format
        $this->assertStringContainsString('--brand-primary: #3b82f6;', $branding->getCssVariables());
        $this->assertStringContainsString('--brand-secondary: #1d4ed8;', $branding->getCssVariables());

        // Update partial attributes
        $updateDto = new UpdatePartnerBrandingDto(
            partner_id: $partner->id,
            brand_name: 'TechStore Enterprise',
        );

        $updated = $this->action->run($updateDto);
        $this->assertSame('TechStore Enterprise', $updated->brand_name);
        // Previous fields should be preserved
        $this->assertSame('#3b82f6', $updated->primary_color);
    }

    public function test_partner_relationship_loads_branding(): void
    {
        $partner = $this->createPartner();
        $this->createBranding($partner, [
            'brand_name' => 'Relational Brand',
        ]);

        $partner->refresh();
        $this->assertNotNull($partner->branding);
        $this->assertSame('Relational Brand', $partner->branding->brand_name);
    }
}
