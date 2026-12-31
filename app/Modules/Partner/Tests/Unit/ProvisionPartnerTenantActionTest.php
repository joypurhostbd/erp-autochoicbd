<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Actions\ProvisionPartnerTenantAction;
use App\Modules\Partner\Dtos\ProvisionPartnerTenantDto;
use App\Modules\Partner\Enums\PartnerStatus;
use App\Modules\Partner\Exceptions\PartnerProvisioningException;
use App\Modules\Partner\Tests\PartnerTestCase;
use App\Modules\SuperAdmin\Actions\CreateTenantAction;

class ProvisionPartnerTenantActionTest extends PartnerTestCase
{
    protected ProvisionPartnerTenantAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = new ProvisionPartnerTenantAction(app(CreateTenantAction::class));
    }

    public function test_successfully_provisions_partner_customer_tenant(): void
    {
        $partner = $this->createPartner(['max_tenants_quota' => 5]);
        $plan = $this->createPlan(['name' => 'Wholesale Pro']);
        $contract = $this->createContract($partner, $plan);
        $package = $this->createPackage($partner, $contract, $plan, [
            'name' => 'Retail Starter',
            'trial_days' => 14,
        ]);
        $this->createBillingAccount($partner);

        $dto = new ProvisionPartnerTenantDto(
            partner_id: $partner->id,
            partner_package_id: $package->id,
            tenant_id: 'dhaka-groceries',
            domain: 'dhaka-groceries.partnerstore.com',
            admin_name: 'Store Admin',
            admin_email: 'owner@dhakagroceries.com',
            admin_password: 'Password123!',
            contact_phone: '01700000000',
        );

        $result = $this->action->run($dto);

        $this->assertSame('created', $result['status']);
        $tenant = $result['tenant'];
        $this->assertSame('dhaka-groceries', $tenant->id);
        $this->assertSame($partner->id, (int) $tenant->partner_id);
        $this->assertSame($package->id, (int) $tenant->partner_package_id);
        $this->assertNotNull($tenant->trial_ends_at);

        // Verify domain
        $this->assertCount(1, $tenant->domains);
        $this->assertSame('dhaka-groceries.partnerstore.com', $tenant->domains->first()->domain);

        // Verify resource limits & snapshot
        $this->assertNotNull($result['snapshot']);
        $this->assertSame('Retail Starter', $result['snapshot']['package_name']);
        $this->assertSame(1, $tenant->resource_limits['package_version']);
    }

    public function test_blocks_provisioning_when_partner_is_not_active(): void
    {
        $partner = $this->createPartner(['status' => PartnerStatus::SUSPENDED]);
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan);
        $package = $this->createPackage($partner, $contract, $plan);

        $dto = new ProvisionPartnerTenantDto(
            partner_id: $partner->id,
            partner_package_id: $package->id,
            tenant_id: 'store-blocked',
            domain: 'blocked.partner.com',
            admin_name: 'Admin',
            admin_email: 'admin@blocked.com',
            admin_password: 'Password123!',
        );

        $this->expectException(PartnerProvisioningException::class);
        $this->action->run($dto);
    }

    public function test_blocks_provisioning_when_tenant_quota_is_reached(): void
    {
        $partner = $this->createPartner(['max_tenants_quota' => 1]);
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan);
        $package = $this->createPackage($partner, $contract, $plan);

        // Pre-create 1 active tenant to exhaust quota
        $this->createTenant([
            'partner_id' => $partner->id,
            'is_active' => true,
        ]);

        $dto = new ProvisionPartnerTenantDto(
            partner_id: $partner->id,
            partner_package_id: $package->id,
            tenant_id: 'second-store',
            domain: 'second.partner.com',
            admin_name: 'Admin',
            admin_email: 'admin@second.com',
            admin_password: 'Password123!',
        );

        $this->expectException(PartnerProvisioningException::class);
        $this->action->run($dto);
    }

    public function test_blocks_provisioning_when_package_belongs_to_another_partner(): void
    {
        $partner1 = $this->createPartner();
        $partner2 = $this->createPartner();

        $plan = $this->createPlan();
        $contract1 = $this->createContract($partner1, $plan);
        $contract2 = $this->createContract($partner2, $plan);

        // Package belongs to Partner 2
        $packagePartner2 = $this->createPackage($partner2, $contract2, $plan);

        $dto = new ProvisionPartnerTenantDto(
            partner_id: $partner1->id,
            partner_package_id: $packagePartner2->id,
            tenant_id: 'cross-partner-store',
            domain: 'cross.partner.com',
            admin_name: 'Admin',
            admin_email: 'admin@cross.com',
            admin_password: 'Password123!',
        );

        $this->expectException(PartnerProvisioningException::class);
        $this->action->run($dto);
    }

    public function test_blocks_provisioning_when_store_id_already_exists(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan);
        $package = $this->createPackage($partner, $contract, $plan);

        $this->createTenant(['id' => 'existing-store']);

        $dto = new ProvisionPartnerTenantDto(
            partner_id: $partner->id,
            partner_package_id: $package->id,
            tenant_id: 'existing-store',
            domain: 'unique-domain.com',
            admin_name: 'Admin',
            admin_email: 'admin@unique.com',
            admin_password: 'Password123!',
        );

        $this->expectException(PartnerProvisioningException::class);
        $this->action->run($dto);
    }
}
