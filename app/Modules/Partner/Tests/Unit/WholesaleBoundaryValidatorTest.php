<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Exceptions\WholesaleCeilingViolationException;
use App\Modules\Partner\Services\WholesaleBoundaryValidator;
use App\Modules\Partner\Tests\PartnerTestCase;

class WholesaleBoundaryValidatorTest extends PartnerTestCase
{
    protected WholesaleBoundaryValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new WholesaleBoundaryValidator;
    }

    public function test_passes_when_all_package_attributes_are_within_ceilings(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan, [
            'minimum_retail_price' => 1000.00,
            'allowed_modules' => ['crm', 'sales', 'inventory'],
            'resource_ceilings' => [
                'max_users' => 20,
                'max_products' => 1000,
                'storage_limit_mb' => 5120,
            ],
        ]);

        $module1 = $this->createModule(['slug' => 'crm']);
        $module2 = $this->createModule(['slug' => 'sales']);

        $packageData = [
            'retail_price' => 1200.00,
            'max_users' => 15,
            'max_products' => 500,
            'storage_limit_mb' => 2048,
            'module_ids' => [$module1->id, $module2->id],
        ];

        // Should not throw any exception
        $this->validator->assertWithinCeilings($contract, $packageData);
        $this->assertTrue(true);
    }

    public function test_fails_when_retail_price_is_below_minimum_floor(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan, [
            'minimum_retail_price' => 1200.00,
        ]);

        $packageData = [
            'retail_price' => 999.00,
        ];

        $this->expectException(WholesaleCeilingViolationException::class);
        $this->validator->assertWithinCeilings($contract, $packageData);
    }

    public function test_fails_when_resource_exceeds_contract_ceiling(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan, [
            'minimum_retail_price' => 1000.00,
            'resource_ceilings' => [
                'max_users' => 10,
            ],
        ]);

        $packageData = [
            'retail_price' => 1500.00,
            'max_users' => 15, // exceeds ceiling of 10
        ];

        try {
            $this->validator->assertWithinCeilings($contract, $packageData);
            $this->fail('Expected WholesaleCeilingViolationException was not thrown.');
        } catch (WholesaleCeilingViolationException $e) {
            $this->assertArrayHasKey('max_users', $e->getViolations());
        }
    }

    public function test_fails_when_unlimited_resource_is_specified_for_finite_ceiling(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan, [
            'minimum_retail_price' => 1000.00,
            'resource_ceilings' => [
                'max_users' => 10,
            ],
        ]);

        $packageData = [
            'retail_price' => 1500.00,
            'max_users' => null, // unlimited
        ];

        $this->expectException(WholesaleCeilingViolationException::class);
        $this->validator->assertWithinCeilings($contract, $packageData);
    }

    public function test_fails_when_package_contains_unauthorized_module(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan, [
            'minimum_retail_price' => 1000.00,
            'allowed_modules' => ['crm', 'sales'],
        ]);

        $crm = $this->createModule(['slug' => 'crm']);
        $hrm = $this->createModule(['slug' => 'hrm']); // Unauthorized

        $packageData = [
            'retail_price' => 1500.00,
            'module_ids' => [$crm->id, $hrm->id],
        ];

        try {
            $this->validator->assertWithinCeilings($contract, $packageData);
            $this->fail('Expected WholesaleCeilingViolationException was not thrown.');
        } catch (WholesaleCeilingViolationException $e) {
            $this->assertArrayHasKey('modules', $e->getViolations());
            $this->assertStringContainsString('hrm', $e->getViolations()['modules']);
        }
    }

    public function test_assert_merged_package_within_ceilings_detects_violations_on_update(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan, [
            'minimum_retail_price' => 1200.00,
            'resource_ceilings' => ['max_users' => 15],
        ]);

        $package = $this->createPackage($partner, $contract, $plan, [
            'retail_price' => 1400.00,
            'max_users' => 10,
        ]);

        // Merging invalid max_users = 25
        $this->expectException(WholesaleCeilingViolationException::class);
        $this->validator->assertMergedPackageWithinCeilings($contract, $package, [
            'max_users' => 25,
        ]);
    }
}
