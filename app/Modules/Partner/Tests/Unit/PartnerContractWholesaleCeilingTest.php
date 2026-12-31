<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Enums\PartnerContractStatus;
use App\Modules\Partner\Tests\PartnerTestCase;

class PartnerContractWholesaleCeilingTest extends PartnerTestCase
{
    public function test_contract_is_operable_when_active_and_current(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan, [
            'status' => PartnerContractStatus::ACTIVE,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addYear(),
        ]);

        $this->assertTrue($contract->isOperable());
    }

    public function test_contract_is_inoperable_when_expired_or_suspended(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();

        $expiredContract = $this->createContract($partner, $plan, [
            'status' => PartnerContractStatus::ACTIVE,
            'starts_at' => now()->subYear(),
            'ends_at' => now()->subDay(),
        ]);
        $this->assertFalse($expiredContract->isOperable());

        $suspendedContract = $this->createContract($partner, $plan, [
            'status' => PartnerContractStatus::SUSPENDED,
        ]);
        $this->assertFalse($suspendedContract->isOperable());
    }

    public function test_module_authorization_whitelist_check(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan, [
            'allowed_modules' => ['crm', 'sales', 'inventory'],
        ]);

        $this->assertTrue($contract->allowsModule('crm'));
        $this->assertTrue($contract->allowsModule('sales'));
        $this->assertTrue($contract->allowsModule('inventory'));
        $this->assertFalse($contract->allowsModule('accounting'));
        $this->assertFalse($contract->allowsModule('hr'));
    }

    public function test_resource_ceiling_retrieval(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan, [
            'resource_ceilings' => [
                'max_users' => 25,
                'max_products' => 2000,
                'storage_limit_mb' => 10240,
            ],
        ]);

        $this->assertSame(25, $contract->getResourceCeiling('max_users'));
        $this->assertSame(2000, $contract->getResourceCeiling('max_products'));
        $this->assertSame(10240, $contract->getResourceCeiling('storage_limit_mb'));
        $this->assertNull($contract->getResourceCeiling('max_warehouses'));
        $this->assertSame(5, $contract->getResourceCeiling('max_warehouses', 5));
    }

    public function test_minimum_retail_price_validation(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan, [
            'wholesale_price' => 800.00,
            'minimum_retail_price' => 1000.00,
        ]);

        $this->assertTrue($contract->isValidRetailPrice(1200.00));
        $this->assertTrue($contract->isValidRetailPrice(1000.00));
        $this->assertFalse($contract->isValidRetailPrice(999.99));
        $this->assertFalse($contract->isValidRetailPrice(500.00));
    }
}
