<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Actions\GetPartnerTenantAction;
use App\Modules\Partner\Exceptions\UnauthorizedTenantAccessException;
use App\Modules\Partner\Tests\PartnerTestCase;

class GetPartnerTenantActionTest extends PartnerTestCase
{
    protected GetPartnerTenantAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = new GetPartnerTenantAction;
    }

    public function test_resolves_owned_partner_tenant(): void
    {
        $partner = $this->createPartner();
        $tenant = $this->createTenant([
            'id' => 'my-partner-store',
            'partner_id' => $partner->id,
        ]);

        $resolved = $this->action->run($partner->id, 'my-partner-store');
        $this->assertSame('my-partner-store', $resolved->id);
    }

    public function test_blocks_access_to_another_partners_tenant(): void
    {
        $partner1 = $this->createPartner();
        $partner2 = $this->createPartner();

        $tenantPartner2 = $this->createTenant([
            'id' => 'partner2-secret-store',
            'partner_id' => $partner2->id,
        ]);

        $this->expectException(UnauthorizedTenantAccessException::class);
        $this->action->run($partner1->id, 'partner2-secret-store');
    }

    public function test_blocks_access_to_direct_platform_tenant(): void
    {
        $partner = $this->createPartner();
        $directTenant = $this->createTenant([
            'id' => 'direct-store',
            'partner_id' => null,
        ]);

        $this->expectException(UnauthorizedTenantAccessException::class);
        $this->action->run($partner->id, 'direct-store');
    }
}
