<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Tests\PartnerTestCase;
use App\Modules\SuperAdmin\Models\Module;

class PartnerPackageValidationTest extends PartnerTestCase
{
    public function test_package_within_contract_ceilings(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan, [
            'minimum_retail_price' => 1000.00,
            'allowed_modules' => ['crm', 'sales'],
            'resource_ceilings' => ['max_users' => 15, 'max_products' => 500],
        ]);

        $package = $this->createPackage($partner, $contract, $plan, [
            'retail_price' => 1200.00,
            'max_users' => 10,
            'max_products' => 300,
        ]);

        $crmModule = Module::create(['name' => 'CRM', 'slug' => 'crm']);
        $salesModule = Module::create(['name' => 'Sales', 'slug' => 'sales']);
        $package->modules()->attach([$crmModule->id, $salesModule->id]);

        $this->assertTrue($package->isWithinContractCeilings());
    }

    public function test_package_violating_price_floor_is_rejected(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan, [
            'minimum_retail_price' => 1000.00,
        ]);

        $package = $this->createPackage($partner, $contract, $plan, [
            'retail_price' => 800.00, // Below minimum 1000.00
        ]);

        $this->assertFalse($package->isWithinContractCeilings());
    }

    public function test_package_exceeding_max_users_ceiling_is_rejected(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan, [
            'minimum_retail_price' => 1000.00,
            'resource_ceilings' => ['max_users' => 10],
        ]);

        $package = $this->createPackage($partner, $contract, $plan, [
            'retail_price' => 1500.00,
            'max_users' => 20, // Exceeds contract ceiling 10
        ]);

        $this->assertFalse($package->isWithinContractCeilings());
    }

    public function test_package_with_unauthorized_module_is_rejected(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan, [
            'minimum_retail_price' => 1000.00,
            'allowed_modules' => ['crm'], // Only CRM is allowed
        ]);

        $package = $this->createPackage($partner, $contract, $plan, [
            'retail_price' => 1500.00,
        ]);

        $crmModule = Module::create(['name' => 'CRM', 'slug' => 'crm']);
        $accountingModule = Module::create(['name' => 'Accounting', 'slug' => 'accounting']);
        $package->modules()->attach([$crmModule->id, $accountingModule->id]);

        $this->assertFalse($package->isWithinContractCeilings());
    }

    public function test_build_entitlement_snapshot_creates_immutable_audit_structure(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan);

        $package = $this->createPackage($partner, $contract, $plan, [
            'name' => 'Enterprise Suite',
            'slug' => 'enterprise-suite',
            'retail_price' => 3500.00,
            'billing_period' => 'monthly',
            'max_users' => 50,
            'max_products' => 10000,
            'max_warehouses' => 5,
            'max_orders_per_month' => 5000,
            'storage_limit_mb' => 10240,
            'default_sms_credits' => 500,
            'features' => ['priority_support' => true],
            'version' => 2,
        ]);

        $module = Module::create(['name' => 'CRM', 'slug' => 'crm']);
        $package->modules()->attach($module->id);

        $snapshot = $package->buildEntitlementSnapshot();

        $this->assertIsArray($snapshot);
        $this->assertSame($package->id, $snapshot['package_id']);
        $this->assertSame(2, $snapshot['package_version']);
        $this->assertSame('Enterprise Suite', $snapshot['package_name']);
        $this->assertSame(3500.00, $snapshot['retail_price']);
        $this->assertSame(50, $snapshot['max_users']);
        $this->assertSame(10000, $snapshot['max_products']);
        $this->assertSame(5, $snapshot['max_warehouses']);
        $this->assertSame(10240, $snapshot['storage_limit_mb']);
        $this->assertSame(500, $snapshot['default_sms_credits']);
        $this->assertContains('crm', $snapshot['allowed_modules']);
        $this->assertTrue($snapshot['features']['priority_support']);
        $this->assertArrayHasKey('snapshotted_at', $snapshot);
    }
}
