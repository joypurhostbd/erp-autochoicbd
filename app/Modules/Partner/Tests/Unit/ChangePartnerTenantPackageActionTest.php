<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Actions\ChangePartnerTenantPackageAction;
use App\Modules\Partner\Actions\SyncTenantEntitlementsAction;
use App\Modules\Partner\Exceptions\PartnerProvisioningException;
use App\Modules\Partner\Tests\PartnerTestCase;
use App\Modules\SuperAdmin\Models\Subscription;

class ChangePartnerTenantPackageActionTest extends PartnerTestCase
{
    protected ChangePartnerTenantPackageAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = new ChangePartnerTenantPackageAction(new SyncTenantEntitlementsAction);
    }

    public function test_successfully_changes_tenant_package(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan);

        $package1 = $this->createPackage($partner, $contract, $plan, [
            'name' => 'Starter Package',
            'retail_price' => 1000.00,
            'max_users' => 5,
        ]);

        $package2 = $this->createPackage($partner, $contract, $plan, [
            'name' => 'Pro Package',
            'retail_price' => 2000.00,
            'max_users' => 15,
        ]);

        $tenant = $this->createTenant([
            'id' => 'upgrading-store',
            'partner_id' => $partner->id,
            'partner_package_id' => $package1->id,
        ]);

        $subscription = Subscription::create([
            'tenant_id' => $tenant->id,
            'partner_id' => $partner->id,
            'partner_package_id' => $package1->id,
            'status' => Subscription::STATUS_ACTIVE,
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
            'amount' => 1000.00,
            'currency' => 'BDT',
        ]);

        $result = $this->action->run($partner->id, $tenant, $package2->id, 'Customer requested upgrade');

        $this->assertSame($package2->id, $result['tenant']->partner_package_id);
        $this->assertSame(15, $result['tenant']->resource_limits['max_users']);
        $this->assertSame(2000.00, (float) $result['subscription']->amount);
        $this->assertSame('Pro Package', $result['snapshot']['package_name']);
    }

    public function test_blocks_changing_to_another_partners_package(): void
    {
        $partner1 = $this->createPartner();
        $partner2 = $this->createPartner();

        $plan = $this->createPlan();
        $contract1 = $this->createContract($partner1, $plan);
        $contract2 = $this->createContract($partner2, $plan);

        $package1 = $this->createPackage($partner1, $contract1, $plan);
        $packagePartner2 = $this->createPackage($partner2, $contract2, $plan);

        $tenant = $this->createTenant([
            'id' => 'test-store',
            'partner_id' => $partner1->id,
            'partner_package_id' => $package1->id,
        ]);

        $this->expectException(PartnerProvisioningException::class);
        $this->action->run($partner1->id, $tenant, $packagePartner2->id);
    }
}
