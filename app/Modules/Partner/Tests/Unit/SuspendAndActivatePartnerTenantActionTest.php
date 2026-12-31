<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Actions\ActivatePartnerTenantAction;
use App\Modules\Partner\Actions\SuspendPartnerTenantAction;
use App\Modules\Partner\Exceptions\UnauthorizedTenantAccessException;
use App\Modules\Partner\Tests\PartnerTestCase;

class SuspendAndActivatePartnerTenantActionTest extends PartnerTestCase
{
    protected SuspendPartnerTenantAction $suspendAction;

    protected ActivatePartnerTenantAction $activateAction;

    protected function setUp(): void
    {
        parent::setUp();
        $this->suspendAction = new SuspendPartnerTenantAction;
        $this->activateAction = new ActivatePartnerTenantAction;
    }

    public function test_suspends_and_activates_owned_tenant(): void
    {
        $partner = $this->createPartner();
        $tenant = $this->createTenant([
            'id' => 'lifecycle-store',
            'partner_id' => $partner->id,
            'is_suspended' => false,
        ]);

        // 1. Suspend
        $suspended = $this->suspendAction->run($partner->id, $tenant, 'Payment overdue');
        $this->assertTrue($suspended->is_suspended);
        $this->assertSame('Payment overdue', $suspended->suspension_reason);

        // 2. Activate
        $activated = $this->activateAction->run($partner->id, $tenant);
        $this->assertFalse($activated->is_suspended);
        $this->assertNull($activated->suspension_reason);
    }

    public function test_forbids_suspending_another_partners_tenant(): void
    {
        $partner1 = $this->createPartner();
        $partner2 = $this->createPartner();

        $tenant2 = $this->createTenant([
            'id' => 'partner2-store',
            'partner_id' => $partner2->id,
        ]);

        $this->expectException(UnauthorizedTenantAccessException::class);
        $this->suspendAction->run($partner1->id, $tenant2);
    }
}
