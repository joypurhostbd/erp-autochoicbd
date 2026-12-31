<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Tests\Unit;

use App\Modules\SuperAdmin\Dtos\CreatePlanDto;
use App\Modules\SuperAdmin\Dtos\UpdatePlanDto;
use App\Modules\SuperAdmin\Enums\BillingPeriod;
use App\Modules\SuperAdmin\Models\Plan;
use App\Modules\SuperAdmin\Policies\PlanPolicy;
use App\Modules\SuperAdmin\Requests\StorePlanRequest;
use App\Modules\SuperAdmin\Requests\UpdatePlanRequest;
use Tests\TestCase;

class PlanManagementActionTest extends TestCase
{
    public function test_create_plan_dto_generates_slug_and_casts_fields(): void
    {
        $dto = CreatePlanDto::fromValidated([
            'name' => 'Enterprise Platinum Plan',
            'price' => '2500.50',
            'billing_period' => 'yearly',
            'trial_days' => '14',
            'max_users' => '50',
            'max_products' => '10000',
            'max_warehouses' => '5',
            'max_orders_per_month' => '20000',
            'storage_limit_mb' => '10240',
            'is_active' => '1',
            'modules' => ['1', '2', '3'],
        ]);

        $this->assertEquals('enterprise-platinum-plan', $dto->slug);
        $this->assertEquals(2500.50, $dto->price);
        $this->assertEquals('yearly', $dto->billing_period);
        $this->assertEquals(14, $dto->trial_days);
        $this->assertEquals(50, $dto->max_users);
        $this->assertEquals(10000, $dto->max_products);
        $this->assertEquals(5, $dto->max_warehouses);
        $this->assertEquals([1, 2, 3], $dto->modules);
        $this->assertTrue($dto->is_active);
    }

    public function test_update_plan_dto_casts_fields_correctly(): void
    {
        $dto = UpdatePlanDto::fromValidated([
            'name' => 'Updated Plan Name',
            'slug' => 'custom-slug',
            'price' => 1500,
            'billing_period' => 'monthly',
            'is_active' => false,
            'modules' => ['4', '5'],
        ]);

        $this->assertEquals('custom-slug', $dto->slug);
        $this->assertEquals(1500.0, $dto->price);
        $this->assertFalse($dto->is_active);
        $this->assertEquals([4, 5], $dto->modules);
    }

    public function test_store_plan_request_has_proper_validation_rules(): void
    {
        $request = new StorePlanRequest;
        $rules = $request->rules();

        $this->assertArrayHasKey('name', $rules);
        $this->assertArrayHasKey('price', $rules);
        $this->assertArrayHasKey('billing_period', $rules);
        $this->assertArrayHasKey('modules', $rules);
        $this->assertArrayHasKey('modules.*', $rules);
    }

    public function test_update_plan_request_has_proper_validation_rules(): void
    {
        $request = new UpdatePlanRequest;
        $rules = $request->rules();

        $this->assertArrayHasKey('name', $rules);
        $this->assertArrayHasKey('price', $rules);
        $this->assertArrayHasKey('billing_period', $rules);
    }

    public function test_plan_policy_instantiation(): void
    {
        $policy = new PlanPolicy;
        $this->assertNotNull($policy);
    }

    public function test_billing_period_enum_has_expected_values_and_labels(): void
    {
        $this->assertContains('monthly', BillingPeriod::values());
        $this->assertContains('yearly', BillingPeriod::values());
        $this->assertContains('lifetime', BillingPeriod::values());
        $this->assertEquals('Monthly', BillingPeriod::MONTHLY->label());
    }

    public function test_create_plan_dto_handles_dynamic_features(): void
    {
        $dto = CreatePlanDto::fromValidated([
            'name' => 'Dynamic Features Plan',
            'price' => '999',
            'billing_period' => 'monthly',
            'features' => [
                'custom_domain' => '1',
                'max_outlets' => '10',
            ],
        ]);

        $this->assertIsArray($dto->features);
        $this->assertEquals('1', $dto->features['custom_domain']);
        $this->assertEquals('10', $dto->features['max_outlets']);
    }

    public function test_plan_dto_and_requests_handle_sms_credits_and_package(): void
    {
        $storeRequest = new StorePlanRequest;
        $storeRules = $storeRequest->rules();
        $this->assertArrayHasKey('default_sms_credits', $storeRules);
        $this->assertArrayHasKey('sms_package_id', $storeRules);

        $updateRequest = new UpdatePlanRequest;
        $updateRules = $updateRequest->rules();
        $this->assertArrayHasKey('default_sms_credits', $updateRules);
        $this->assertArrayHasKey('sms_package_id', $updateRules);

        $dto = CreatePlanDto::fromValidated([
            'name' => 'SMS Enabled Plan',
            'price' => '1500',
            'billing_period' => 'monthly',
            'default_sms_credits' => '250',
            'sms_package_id' => '2',
        ]);

        $this->assertEquals(250, $dto->default_sms_credits);
        $this->assertEquals(2, $dto->sms_package_id);
    }

    public function test_yearly_price_validation_rules_and_dto_mapping(): void
    {
        $storeRequest = new StorePlanRequest;
        $storeRules = $storeRequest->rules();
        $this->assertArrayHasKey('yearly_price', $storeRules);

        $updateRequest = new UpdatePlanRequest;
        $updateRules = $updateRequest->rules();
        $this->assertArrayHasKey('yearly_price', $updateRules);

        $dto = CreatePlanDto::fromValidated([
            'name' => 'Annual Savings Plan',
            'price' => '1000',
            'yearly_price' => '10000',
            'billing_period' => 'both',
        ]);

        $this->assertEquals(1000.0, $dto->price);
        $this->assertEquals(10000.0, $dto->yearly_price);
        $this->assertEquals('both', $dto->billing_period);
    }

    public function test_plan_pricing_methods_and_savings_calculation(): void
    {
        $planWithYearly = new Plan([
            'name' => 'Pro Plan',
            'price' => 1000,
            'yearly_price' => 10000, // 1000 * 12 = 12000 -> 2000 savings (17%)
            'billing_period' => 'both',
        ]);

        $this->assertEquals(1000.0, $planWithYearly->getMonthlyPrice());
        $this->assertEquals(10000.0, $planWithYearly->getYearlyPrice());
        $this->assertTrue($planWithYearly->hasYearlyOption());
        $this->assertEquals(17, $planWithYearly->getYearlySavingsPercent());
        $this->assertEquals(1000.0, $planWithYearly->getPriceForPeriod('monthly'));
        $this->assertEquals(10000.0, $planWithYearly->getPriceForPeriod('yearly'));

        // Plan without explicit yearly price defaults to monthly * 12
        $planWithoutYearly = new Plan([
            'name' => 'Basic Plan',
            'price' => 500,
            'yearly_price' => null,
            'billing_period' => 'monthly',
        ]);

        $this->assertEquals(500.0, $planWithoutYearly->getMonthlyPrice());
        $this->assertEquals(6000.0, $planWithoutYearly->getYearlyPrice());
        $this->assertFalse($planWithoutYearly->hasYearlyOption());
        $this->assertEquals(0, $planWithoutYearly->getYearlySavingsPercent());
        $this->assertEquals(500.0, $planWithoutYearly->getPriceForPeriod('monthly'));
        $this->assertEquals(6000.0, $planWithoutYearly->getPriceForPeriod('yearly'));
    }
}
