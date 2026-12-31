<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Actions\ListPartnerPackagesAction;
use App\Modules\Partner\Tests\PartnerTestCase;

class ListPartnerPackagesActionTest extends PartnerTestCase
{
    protected ListPartnerPackagesAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = new ListPartnerPackagesAction;
    }

    public function test_lists_partner_packages_with_filtering_and_counts(): void
    {
        $partner1 = $this->createPartner();
        $partner2 = $this->createPartner();

        $plan = $this->createPlan();
        $contract1 = $this->createContract($partner1, $plan);
        $contract2 = $this->createContract($partner2, $plan);

        $pkg1 = $this->createPackage($partner1, $contract1, $plan, [
            'name' => 'Starter Store',
            'is_active' => true,
        ]);
        $pkg2 = $this->createPackage($partner1, $contract1, $plan, [
            'name' => 'Pro Store',
            'is_active' => false,
        ]);
        // Belongs to partner 2
        $this->createPackage($partner2, $contract2, $plan, [
            'name' => 'Partner 2 Store',
        ]);

        $crm = $this->createModule(['slug' => 'crm']);
        $pkg1->modules()->sync([$crm->id]);

        $this->createTenant([
            'partner_id' => $partner1->id,
            'partner_package_id' => $pkg1->id,
        ]);

        // List all for partner 1
        $list = $this->action->run($partner1->id, perPage: 10);
        $this->assertSame(2, $list->total());

        // Filter active
        $activeList = $this->action->run($partner1->id, perPage: 10, filters: ['is_active' => true]);
        $this->assertSame(1, $activeList->total());
        $this->assertSame('Starter Store', $activeList->items()[0]->name);
        $this->assertSame(1, $activeList->items()[0]->tenants_count);
        $this->assertSame(1, $activeList->items()[0]->modules_count);

        // Search
        $searchList = $this->action->run($partner1->id, perPage: 10, filters: ['search' => 'Pro']);
        $this->assertSame(1, $searchList->total());
        $this->assertSame('Pro Store', $searchList->items()[0]->name);
    }
}
