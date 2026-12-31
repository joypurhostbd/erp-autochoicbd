<?php

declare(strict_types=1);

namespace App\Modules\Hr\Tests\Unit;

use App\Modules\Hr\Contracts\CommissionSettingsServiceInterface;
use App\Modules\Hr\Dtos\CommissionSettingsDto;
use App\Modules\Hr\Requests\UpdateCommissionSettingsRequest;
use App\Modules\Hr\Services\CommissionService;
use App\Modules\Hr\UI\WEB\Controllers\CommissionSettingsController;
use Illuminate\Http\Request;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class CommissionSettingsTest extends TestCase
{
    public function test_dto_instantiation_and_normalization(): void
    {
        $dto = new CommissionSettingsDto(
            is_enabled: true,
            employee_commission_rate: 5.5,
            employee_commission_customer_added_amount: 50.0,
            employee_commission_min_order_amount: 500.0,
            employee_commission_max_per_order: 1000.0,
            employee_commission_calculation_base: 'subtotal',
            employee_commission_recipient_mode: 'hybrid',
            employee_commission_holding_days: 7,
            employee_commission_rate_retail: 4.0,
            employee_commission_rate_wholesale: 3.0,
            employee_commission_rate_vip: 6.0,
            fixed_products: [
                ['product_id' => 10, 'amount' => 25.5],
                ['product_id' => 10, 'amount' => 30.0], // Duplicate product_id should be deduped
                ['product_id' => 0, 'amount' => 15.0],  // Invalid product_id should be ignored
                ['product_id' => 20, 'amount' => -5.0], // Negative amount ignored
                ['product_id' => 30, 'amount' => 10.0],
            ],
            excluded_categories: [1, 2, '3', 2, 0, -1],
            employee_commission_hybrid_cashier_share: 60.0,
            employee_commission_payout_trigger: 'payment_collected',
            customer_group_rates: [
                'corporate' => 7.5,
                'dealer' => 2.5,
                'retail' => 4.0,
            ],
        );

        $this->assertTrue($dto->is_enabled);
        $this->assertEquals(5.5, $dto->employee_commission_rate);
        $this->assertEquals('subtotal', $dto->employee_commission_calculation_base);
        $this->assertEquals('hybrid', $dto->employee_commission_recipient_mode);
        $this->assertEquals(7, $dto->employee_commission_holding_days);
        $this->assertEquals(60.0, $dto->employee_commission_hybrid_cashier_share);
        $this->assertEquals('payment_collected', $dto->employee_commission_payout_trigger);

        $normalized = $dto->getNormalizedFixedProducts();
        $this->assertCount(2, $normalized);
        $this->assertEquals(10, $normalized[0]['product_id']);
        $this->assertEquals(25.5, $normalized[0]['amount']);
        $this->assertEquals(30, $normalized[1]['product_id']);
        $this->assertEquals(10.0, $normalized[1]['amount']);

        $normalizedExcluded = $dto->getNormalizedExcludedCategories();
        $this->assertEquals([1, 2, 3], $normalizedExcluded);

        $this->assertEquals(7.5, $dto->getCustomerGroupRate('corporate'));
        $this->assertEquals(4.0, $dto->getCustomerGroupRate('retail'));
        $this->assertEquals(3.0, $dto->getCustomerGroupRate('wholesale'));
        $this->assertEquals(6.0, $dto->getCustomerGroupRate('vip'));
        $this->assertNull($dto->getCustomerGroupRate('unknown_group'));
    }

    public function test_request_validation_rules_exist(): void
    {
        $request = new UpdateCommissionSettingsRequest;
        $rules = $request->rules();

        $this->assertArrayHasKey('is_enabled', $rules);
        $this->assertArrayHasKey('employee_commission_rate', $rules);
        $this->assertArrayHasKey('employee_commission_customer_added_amount', $rules);
        $this->assertArrayHasKey('employee_commission_min_order_amount', $rules);
        $this->assertArrayHasKey('employee_commission_max_per_order', $rules);
        $this->assertArrayHasKey('employee_commission_calculation_base', $rules);
        $this->assertArrayHasKey('employee_commission_recipient_mode', $rules);
        $this->assertArrayHasKey('employee_commission_holding_days', $rules);
        $this->assertArrayHasKey('fixed_products', $rules);
        $this->assertArrayHasKey('excluded_categories', $rules);
        $this->assertArrayHasKey('employee_commission_hybrid_cashier_share', $rules);
        $this->assertArrayHasKey('employee_commission_payout_trigger', $rules);
        $this->assertArrayHasKey('customer_group_rates', $rules);
    }

    public function test_service_interface_is_bound_in_container(): void
    {
        $service = app(CommissionSettingsServiceInterface::class);
        $this->assertInstanceOf(CommissionSettingsServiceInterface::class, $service);
    }

    public function test_commission_service_getters_and_defaults(): void
    {
        $service = app(CommissionService::class);
        $this->assertIsBool($service->isEnabled());
        $this->assertIsFloat($service->getCommissionRate());
        $this->assertIsFloat($service->getCustomerAddedAmount());
        $this->assertIsFloat($service->getMinOrderAmount());
        $this->assertIsFloat($service->getMaxCommissionPerOrder());
        $this->assertIsString($service->getCalculationBase());
        $this->assertIsString($service->getRecipientMode());
        $this->assertIsInt($service->getHoldingDays());
        $this->assertIsArray($service->getExcludedCategoryIds());
        $this->assertIsFloat($service->getHybridCashierShare());
        $this->assertIsString($service->getPayoutTrigger());
    }

    public function test_dto_defaults_and_edge_cases(): void
    {
        $dto = new CommissionSettingsDto;
        $this->assertTrue($dto->is_enabled);
        $this->assertEquals(0.0, $dto->employee_commission_rate);
        $this->assertEquals('order_total', $dto->employee_commission_calculation_base);
        $this->assertEquals('assigned_customer_rep', $dto->employee_commission_recipient_mode);
        $this->assertEquals(0, $dto->employee_commission_holding_days);
        $this->assertEquals(50.0, $dto->employee_commission_hybrid_cashier_share);
        $this->assertEquals('order_completed', $dto->employee_commission_payout_trigger);
        $this->assertEmpty($dto->getNormalizedExcludedCategories());
        $this->assertEmpty($dto->getNormalizedCustomerGroupRates());
        $this->assertEmpty($dto->getNormalizedFixedProducts());
    }

    public function test_controller_search_products(): void
    {
        $controller = app(CommissionSettingsController::class);
        $request = new Request(['q' => '']);
        $res = $controller->searchProducts($request);
        $this->assertEquals(200, $res->getStatusCode());
        $data = $res->getData(true);
        $this->assertArrayHasKey('data', $data);
    }

    public function test_view_renders_successfully(): void
    {
        $service = app(CommissionSettingsServiceInterface::class);
        $data = $service->getSettingsForView();
        $view = view('marketing.commission-settings.index', [
            'settings' => $data['settings'],
            'selectedProducts' => $data['selectedProducts'],
            'categories' => $data['categories'] ?? collect(),
            'customerGroups' => $data['customerGroups'] ?? ['retail', 'wholesale', 'vip'],
            'errors' => new ViewErrorBag,
            'hideLayoutAlerts' => true,
        ]);

        $html = $view->render();
        $this->assertStringContainsString('Employee Commission Settings', $html);
        $this->assertStringContainsString('Live Commission Policy Simulator', $html);
        $this->assertStringContainsString('Non-Commissionable Categories', $html);
        $this->assertStringContainsString('Hybrid Mode Split Ratio', $html);
    }
}
