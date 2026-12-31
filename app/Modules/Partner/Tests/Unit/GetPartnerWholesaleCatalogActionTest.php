<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Actions\GetPartnerWholesaleCatalogAction;
use App\Modules\Partner\Dtos\WholesaleCatalogDto;
use App\Modules\Partner\Services\WholesaleCatalogService;
use App\Modules\Partner\Tests\PartnerTestCase;

class GetPartnerWholesaleCatalogActionTest extends PartnerTestCase
{
    protected GetPartnerWholesaleCatalogAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = new GetPartnerWholesaleCatalogAction(new WholesaleCatalogService);
    }

    public function test_retrieves_wholesale_catalog_via_action(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan(['name' => 'Wholesale Diamond']);
        $contract = $this->createContract($partner, $plan, [
            'wholesale_price' => 750.00,
            'minimum_retail_price' => 1100.00,
            'allowed_modules' => ['crm'],
        ]);

        $this->createModule(['name' => 'CRM', 'slug' => 'crm']);

        $catalog = $this->action->run($partner);

        $this->assertInstanceOf(WholesaleCatalogDto::class, $catalog);
        $this->assertSame($contract->id, $catalog->contract_id);
        $this->assertSame(750.00, $catalog->wholesale_price);
        $this->assertSame(1100.00, $catalog->minimum_retail_price);
    }
}
