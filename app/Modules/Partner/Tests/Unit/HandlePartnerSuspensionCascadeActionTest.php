<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Actions\HandlePartnerSuspensionCascadeAction;
use App\Modules\Partner\Enums\PartnerStatus;
use App\Modules\Partner\Tests\PartnerTestCase;

class HandlePartnerSuspensionCascadeActionTest extends PartnerTestCase
{
    protected HandlePartnerSuspensionCascadeAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = new HandlePartnerSuspensionCascadeAction;
    }

    public function test_enforces_14_day_grace_period_without_terminating_stores(): void
    {
        $partner = $this->createPartner(['status' => PartnerStatus::SUSPENDED]);

        $store1 = $this->createTenant([
            'id' => 'grace-store-1',
            'partner_id' => $partner->id,
            'is_active' => true,
        ]);
        $store2 = $this->createTenant([
            'id' => 'grace-store-2',
            'partner_id' => $partner->id,
            'is_active' => true,
        ]);

        $affectedCount = $this->action->run($partner, graceDays: 14);

        $this->assertSame(2, $affectedCount);

        // Verify stores remain active
        $this->assertTrue($store1->fresh()->is_active);
        $this->assertTrue($store2->fresh()->is_active);

        // Verify grace period metadata is set
        $this->assertArrayHasKey('partner_resolution_grace_ends_at', $store1->fresh()->resource_limits);
        $this->assertArrayHasKey('partner_resolution_grace_ends_at', $store2->fresh()->resource_limits);
        $this->assertSame('suspended', $store1->fresh()->resource_limits['partner_status']);
    }
}
