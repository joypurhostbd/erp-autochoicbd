<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Dtos\WholesaleCatalogDto;
use App\Modules\Partner\Enums\PartnerContractStatus;
use App\Modules\Partner\Services\WholesaleCatalogService;
use App\Modules\Partner\Tests\PartnerTestCase;
use RuntimeException;

class WholesaleCatalogServiceTest extends PartnerTestCase
{
    protected WholesaleCatalogService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new WholesaleCatalogService;
    }

    public function test_resolves_wholesale_catalog_dto_for_active_partner(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan(['name' => 'Enterprise Base Plan']);
        $contract = $this->createContract($partner, $plan, [
            'wholesale_price' => 850.00,
            'minimum_retail_price' => 1200.00,
            'max_tenants' => 25,
            'allowed_modules' => ['crm', 'sales'],
            'resource_ceilings' => [
                'max_users' => 50,
                'storage_limit_mb' => 10240,
            ],
        ]);

        $this->createModule(['name' => 'CRM Module', 'slug' => 'crm']);
        $this->createModule(['name' => 'Sales Module', 'slug' => 'sales']);
        $this->createModule(['name' => 'HRM Module', 'slug' => 'hrm']); // Not in contract

        $dto = $this->service->getCatalogForPartner($partner);

        $this->assertInstanceOf(WholesaleCatalogDto::class, $dto);
        $this->assertSame($contract->id, $dto->contract_id);
        $this->assertSame($partner->id, $dto->partner_id);
        $this->assertSame(850.00, $dto->wholesale_price);
        $this->assertSame(1200.00, $dto->minimum_retail_price);
        $this->assertSame(25, $dto->max_tenants);
        $this->assertTrue($dto->is_operable);
        $this->assertSame('Enterprise Base Plan', $dto->platform_plan_name);

        // Modules should only contain crm and sales
        $moduleSlugs = array_column($dto->allowed_modules, 'slug');
        $this->assertContains('crm', $moduleSlugs);
        $this->assertContains('sales', $moduleSlugs);
        $this->assertNotContains('hrm', $moduleSlugs);
    }

    public function test_throws_when_partner_has_no_active_contract(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $this->createContract($partner, $plan, [
            'status' => PartnerContractStatus::TERMINATED,
        ]);

        $this->expectException(RuntimeException::class);
        $this->service->getCatalogForPartner($partner);
    }
}
