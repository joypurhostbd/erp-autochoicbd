<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Actions\UpdatePartnerPackageAction;
use App\Modules\Partner\Dtos\UpdatePartnerPackageDto;
use App\Modules\Partner\Exceptions\WholesaleCeilingViolationException;
use App\Modules\Partner\Services\WholesaleBoundaryValidator;
use App\Modules\Partner\Tests\PartnerTestCase;

class UpdatePartnerPackageActionTest extends PartnerTestCase
{
    protected UpdatePartnerPackageAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = new UpdatePartnerPackageAction(new WholesaleBoundaryValidator);
    }

    public function test_updates_non_structural_attributes_without_incrementing_version(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan);
        $package = $this->createPackage($partner, $contract, $plan, [
            'version' => 1,
            'description' => 'Original description',
        ]);

        $dto = new UpdatePartnerPackageDto(
            description: 'Updated new description',
            sort_order: 5,
        );

        $updated = $this->action->run($package, $dto);

        $this->assertSame('Updated new description', $updated->description);
        $this->assertSame(5, $updated->sort_order);
        $this->assertSame(1, $updated->version);
    }

    public function test_increments_version_when_resource_limits_change(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan, [
            'resource_ceilings' => ['max_users' => 30],
        ]);
        $package = $this->createPackage($partner, $contract, $plan, [
            'version' => 1,
            'max_users' => 10,
        ]);

        $dto = new UpdatePartnerPackageDto(
            max_users: 15,
        );

        $updated = $this->action->run($package, $dto);

        $this->assertSame(15, $updated->max_users);
        $this->assertSame(2, $updated->version);
    }

    public function test_increments_version_when_modules_change(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan, [
            'allowed_modules' => ['crm', 'sales', 'inventory'],
        ]);

        $crm = $this->createModule(['slug' => 'crm']);
        $sales = $this->createModule(['slug' => 'sales']);
        $inventory = $this->createModule(['slug' => 'inventory']);

        $package = $this->createPackage($partner, $contract, $plan, ['version' => 1]);
        $package->modules()->sync([$crm->id]);

        $dto = new UpdatePartnerPackageDto(
            module_ids: [$crm->id, $inventory->id],
        );

        $updated = $this->action->run($package, $dto);

        $this->assertSame(2, $updated->version);
        $this->assertCount(2, $updated->modules);
        $this->assertTrue($updated->hasModule('inventory'));
    }

    public function test_aborts_update_if_changes_violate_wholesale_ceilings(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan, [
            'resource_ceilings' => ['max_users' => 20],
        ]);
        $package = $this->createPackage($partner, $contract, $plan, [
            'max_users' => 10,
        ]);

        $dto = new UpdatePartnerPackageDto(
            max_users: 50, // exceeds ceiling of 20
        );

        $this->expectException(WholesaleCeilingViolationException::class);
        $this->action->run($package, $dto);
    }
}
