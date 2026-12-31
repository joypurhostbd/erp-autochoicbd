<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Actions\CreatePartnerPackageAction;
use App\Modules\Partner\Dtos\CreatePartnerPackageDto;
use App\Modules\Partner\Enums\PartnerContractStatus;
use App\Modules\Partner\Exceptions\WholesaleCeilingViolationException;
use App\Modules\Partner\Services\WholesaleBoundaryValidator;
use App\Modules\Partner\Tests\PartnerTestCase;
use RuntimeException;

class CreatePartnerPackageActionTest extends PartnerTestCase
{
    protected CreatePartnerPackageAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = new CreatePartnerPackageAction(new WholesaleBoundaryValidator);
    }

    public function test_creates_partner_package_within_wholesale_limits(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan, [
            'minimum_retail_price' => 1000.00,
            'allowed_modules' => ['crm', 'sales', 'inventory'],
            'resource_ceilings' => [
                'max_users' => 25,
                'max_products' => 1000,
                'storage_limit_mb' => 4096,
            ],
        ]);

        $crm = $this->createModule(['slug' => 'crm']);
        $sales = $this->createModule(['slug' => 'sales']);

        $dto = new CreatePartnerPackageDto(
            partner_id: $partner->id,
            name: 'Gold ERP Package',
            retail_price: 1500.00,
            max_users: 20,
            max_products: 500,
            storage_limit_mb: 2048,
            module_ids: [$crm->id, $sales->id],
        );

        $package = $this->action->run($dto);

        $this->assertNotNull($package->id);
        $this->assertSame($partner->id, $package->partner_id);
        $this->assertSame($contract->id, $package->partner_contract_id);
        $this->assertSame('gold-erp-package', $package->slug);
        $this->assertSame(1, $package->version);
        $this->assertCount(2, $package->modules);
        $this->assertTrue($package->hasModule('crm'));
        $this->assertTrue($package->hasModule('sales'));
    }

    public function test_generates_unique_slug_when_duplicate_name_is_used(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $this->createContract($partner, $plan, [
            'minimum_retail_price' => 500.00,
            'resource_ceilings' => null,
        ]);

        $dto1 = new CreatePartnerPackageDto(
            partner_id: $partner->id,
            name: 'Standard Package',
            retail_price: 800.00,
        );
        $package1 = $this->action->run($dto1);

        $dto2 = new CreatePartnerPackageDto(
            partner_id: $partner->id,
            name: 'Standard Package',
            retail_price: 800.00,
        );
        $package2 = $this->action->run($dto2);

        $this->assertSame('standard-package', $package1->slug);
        $this->assertSame('standard-package-1', $package2->slug);
    }

    public function test_throws_when_partner_has_no_active_contract(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $this->createContract($partner, $plan, [
            'status' => PartnerContractStatus::SUSPENDED,
        ]);

        $dto = new CreatePartnerPackageDto(
            partner_id: $partner->id,
            name: 'Test Package',
            retail_price: 1000.00,
        );

        $this->expectException(RuntimeException::class);
        $this->action->run($dto);
    }

    public function test_throws_when_package_violates_wholesale_boundaries(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $this->createContract($partner, $plan, [
            'minimum_retail_price' => 2000.00,
        ]);

        $dto = new CreatePartnerPackageDto(
            partner_id: $partner->id,
            name: 'Budget Package',
            retail_price: 999.00, // below minimum 2000.00
        );

        $this->expectException(WholesaleCeilingViolationException::class);
        $this->action->run($dto);
    }
}
