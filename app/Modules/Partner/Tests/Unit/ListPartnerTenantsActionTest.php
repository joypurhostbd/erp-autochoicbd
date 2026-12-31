<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Actions\ListPartnerTenantsAction;
use App\Modules\Partner\Tests\PartnerTestCase;

class ListPartnerTenantsActionTest extends PartnerTestCase
{
    protected ListPartnerTenantsAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = new ListPartnerTenantsAction;
    }

    public function test_lists_only_tenants_belonging_to_the_partner(): void
    {
        $partner1 = $this->createPartner();
        $partner2 = $this->createPartner();

        // Partner 1 tenants
        $tenant1 = $this->createTenant([
            'id' => 'p1-store-1',
            'partner_id' => $partner1->id,
            'admin_name' => 'Rahim',
            'admin_email' => 'rahim@p1.com',
            'is_active' => true,
        ]);
        $tenant2 = $this->createTenant([
            'id' => 'p1-store-2',
            'partner_id' => $partner1->id,
            'admin_name' => 'Karim',
            'admin_email' => 'karim@p1.com',
            'is_active' => false,
        ]);

        // Partner 2 tenant (Must not be visible to Partner 1)
        $this->createTenant([
            'id' => 'p2-store-1',
            'partner_id' => $partner2->id,
        ]);

        // Direct tenant (partner_id = null)
        $this->createTenant([
            'id' => 'direct-store-1',
            'partner_id' => null,
        ]);

        // List for partner 1
        $list = $this->action->run($partner1->id, perPage: 10);
        $this->assertSame(2, $list->total());

        $ids = collect($list->items())->pluck('id')->all();
        $this->assertContains('p1-store-1', $ids);
        $this->assertContains('p1-store-2', $ids);
        $this->assertNotContains('p2-store-1', $ids);
        $this->assertNotContains('direct-store-1', $ids);

        // Filter active
        $activeList = $this->action->run($partner1->id, perPage: 10, filters: ['is_active' => true]);
        $this->assertSame(1, $activeList->total());
        $this->assertSame('p1-store-1', $activeList->items()[0]->id);

        // Search by admin name
        $searchList = $this->action->run($partner1->id, perPage: 10, filters: ['search' => 'Karim']);
        $this->assertSame(1, $searchList->total());
        $this->assertSame('p1-store-2', $searchList->items()[0]->id);
    }
}
