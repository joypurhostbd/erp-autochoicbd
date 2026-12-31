<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Actions\DeletePartnerPackageAction;
use App\Modules\Partner\Exceptions\PackageInUseException;
use App\Modules\Partner\Tests\PartnerTestCase;

class DeletePartnerPackageActionTest extends PartnerTestCase
{
    protected DeletePartnerPackageAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = new DeletePartnerPackageAction;
    }

    public function test_deletes_unused_package(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan);
        $package = $this->createPackage($partner, $contract, $plan);

        $result = $this->action->run($package);

        $this->assertTrue($result);
        $this->assertTrue($package->fresh()->trashed());
    }

    public function test_blocks_deletion_when_package_has_active_tenants(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan);
        $package = $this->createPackage($partner, $contract, $plan);

        // Assign package to active tenant
        $this->createTenant([
            'partner_id' => $partner->id,
            'partner_package_id' => $package->id,
            'is_active' => true,
        ]);

        $this->expectException(PackageInUseException::class);
        $this->action->run($package);
    }

    public function test_permits_force_deactivation_when_package_has_active_tenants(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan);
        $package = $this->createPackage($partner, $contract, $plan);

        $this->createTenant([
            'partner_id' => $partner->id,
            'partner_package_id' => $package->id,
            'is_active' => true,
        ]);

        $result = $this->action->run($package, forceDeactivate: true);

        $this->assertTrue($result);
        $this->assertFalse($package->fresh()->is_active);
        $this->assertFalse($package->fresh()->trashed());
    }
}
