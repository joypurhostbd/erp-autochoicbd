<?php

declare(strict_types=1);

namespace App\Modules\Sales\Tests\Unit;

use App\Modules\Sales\Actions\GetPosInitialDataAction;
use App\Modules\Sales\Actions\PosCheckoutAction;
use App\Modules\Sales\Actions\QuickCreatePosCustomerAction;
use App\Modules\Sales\Actions\RefreshPosStockAction;
use App\Modules\Sales\Contracts\PosServiceInterface;
use App\Modules\Sales\Dtos\PosCheckoutDto;
use App\Modules\Sales\Dtos\PosInitialDataDto;
use App\Modules\Sales\Dtos\QuickCreateCustomerDto;
use App\Modules\Sales\Dtos\RefreshPosStockDto;
use App\Modules\Sales\Models\SalesOrderItem;
use App\Modules\Sales\Services\PosService;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Tests\TestCase;

class PosModularTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app->bind(PosServiceInterface::class, PosService::class);
    }
    // ─── DTO Tests ───────────────────────────────────────────────────────

    public function test_pos_checkout_dto_constructor_sets_all_fields(): void
    {
        $dto = new PosCheckoutDto(
            customer_id: 1,
            warehouse_id: 2,
            items: [['product_id' => 10, 'quantity' => 3, 'unit_price' => 100.00]],
            payment_method: 'card',
            payment_amount: 300.00,
            discount_rate: 5.0,
            tax_rate: 10.0,
            loyalty_points_used: 50.0,
            store_credit_used: 20.0,
            change_to_wallet: 5.0,
            payment_type: 'full',
            emi_plan_id: null,
            down_payment: 0.0,
            payments: [],
            is_due_sale: false,
            round_off_amount: 0.50,
            notes: 'Test order',
            salesperson_id: 3,
            coupon_code: 'SAVE10',
        );

        $this->assertEquals(1, $dto->customer_id);
        $this->assertEquals(2, $dto->warehouse_id);
        $this->assertCount(1, $dto->items);
        $this->assertEquals('card', $dto->payment_method);
        $this->assertEquals(300.00, $dto->payment_amount);
        $this->assertEquals(5.0, $dto->discount_rate);
        $this->assertEquals(10.0, $dto->tax_rate);
        $this->assertEquals(50.0, $dto->loyalty_points_used);
        $this->assertEquals(20.0, $dto->store_credit_used);
        $this->assertEquals(5.0, $dto->change_to_wallet);
        $this->assertEquals('full', $dto->payment_type);
        $this->assertNull($dto->emi_plan_id);
        $this->assertEquals(0.0, $dto->down_payment);
        $this->assertEmpty($dto->payments);
        $this->assertFalse($dto->is_due_sale);
        $this->assertEquals(0.50, $dto->round_off_amount);
        $this->assertEquals('Test order', $dto->notes);
        $this->assertEquals(3, $dto->salesperson_id);
        $this->assertEquals('SAVE10', $dto->coupon_code);
    }

    public function test_pos_checkout_dto_to_create_sales_order_array(): void
    {
        $dto = new PosCheckoutDto(
            customer_id: 1,
            warehouse_id: 2,
            items: [['product_id' => 10, 'quantity' => 1, 'unit_price' => 50.00]],
            payment_method: 'cash',
            payment_amount: 50.00,
            discount_rate: 0,
            tax_rate: 0,
            notes: 'POS sale',
        );

        $array = $dto->toCreateSalesOrderArray();

        $this->assertEquals(1, $array['customer_id']);
        $this->assertEquals(2, $array['warehouse_id']);
        $this->assertEquals('pos', $array['order_type']);
        $this->assertEquals('cash', $array['payment_method']);
        $this->assertEquals('full', $array['payment_type']);
        $this->assertEquals(50.00, $array['paid_amount']);
        $this->assertEquals('POS sale', $array['notes']);
    }

    public function test_pos_checkout_dto_defaults(): void
    {
        $dto = new PosCheckoutDto(
            customer_id: 1,
            warehouse_id: 2,
        );

        $this->assertEquals('cash', $dto->payment_method);
        $this->assertEquals(0.0, $dto->payment_amount);
        $this->assertEquals(0.0, $dto->discount_rate);
        $this->assertEquals(0.0, $dto->tax_rate);
        $this->assertEquals(0.0, $dto->loyalty_points_used);
        $this->assertEquals(0.0, $dto->store_credit_used);
        $this->assertEquals(0.0, $dto->change_to_wallet);
        $this->assertEquals('full', $dto->payment_type);
        $this->assertFalse($dto->is_due_sale);
        $this->assertEmpty($dto->items);
        $this->assertEmpty($dto->payments);
    }

    public function test_pos_initial_data_dto_constructor(): void
    {
        $dto = new PosInitialDataDto(
            customers: collect(),
            warehouses: collect(),
            categories: collect(),
            products: collect(),
            users: collect(),
            defaultWarehouse: null,
            banks: collect(),
            emiPlans: collect(),
            defaultCustomerId: null,
            hideSerialBatchField: false,
            storeCurrency: 'BDT',
        );

        $this->assertNull($dto->defaultWarehouse);
        $this->assertNull($dto->defaultCustomerId);
        $this->assertFalse($dto->hideSerialBatchField);
        $this->assertEquals('BDT', $dto->storeCurrency);
    }

    public function test_pos_initial_data_dto_to_array(): void
    {
        $dto = new PosInitialDataDto(
            customers: collect(['c1']),
            warehouses: collect(['w1']),
            categories: collect(['cat1']),
            products: collect(['p1']),
            users: collect(['u1']),
            defaultWarehouse: null,
            banks: collect(['b1']),
            emiPlans: collect(['e1']),
            defaultCustomerId: 5,
            hideSerialBatchField: true,
            storeCurrency: 'USD',
        );

        $array = $dto->toArray();

        $this->assertArrayHasKey('customers', $array);
        $this->assertArrayHasKey('warehouses', $array);
        $this->assertArrayHasKey('products', $array);
        $this->assertEquals(5, $array['defaultCustomerId']);
        $this->assertTrue($array['hideSerialBatchField']);
        $this->assertEquals('USD', $array['storeCurrency']);
    }

    public function test_refresh_pos_stock_dto_from_request(): void
    {
        $request = Request::create('/test', 'POST', [
            'warehouse_id' => '42',
        ]);

        $dto = RefreshPosStockDto::fromRequest($request);

        $this->assertEquals(42, $dto->warehouseId);
    }

    public function test_refresh_pos_stock_dto_from_request_null_warehouse(): void
    {
        $request = Request::create('/test', 'POST', []);

        $dto = RefreshPosStockDto::fromRequest($request);

        $this->assertNull($dto->warehouseId);
    }

    public function test_quick_create_customer_dto_from_request(): void
    {
        $request = Request::create('/test', 'POST', [
            'name' => 'John Doe',
            'phone' => '1234567890',
            'email' => 'john@example.com',
            'address' => '123 Main St',
        ]);

        $dto = QuickCreateCustomerDto::fromRequest($request);

        $this->assertEquals('John Doe', $dto->name);
        $this->assertEquals('1234567890', $dto->phone);
        $this->assertEquals('john@example.com', $dto->email);
        $this->assertEquals('123 Main St', $dto->address);
    }

    public function test_quick_create_customer_dto_from_request_partial(): void
    {
        $request = Request::create('/test', 'POST', [
            'phone' => '5551234567',
        ]);

        $dto = QuickCreateCustomerDto::fromRequest($request);

        $this->assertNull($dto->name);
        $this->assertEquals('5551234567', $dto->phone);
        $this->assertNull($dto->email);
        $this->assertNull($dto->address);
    }

    // ─── Action Rules Tests ──────────────────────────────────────────────

    public function test_pos_checkout_action_has_validation_rules(): void
    {
        $action = PosCheckoutAction::make();
        $rules = $action->rules();

        $this->assertArrayHasKey('warehouse_id', $rules);
        $this->assertArrayHasKey('items', $rules);
        $this->assertArrayHasKey('payment_method', $rules);
        $this->assertContains('required', $rules['warehouse_id']);
        $this->assertContains('required', $rules['items']);
        $this->assertContains('min:1', $rules['items']);
    }

    public function test_pos_checkout_action_requires_warehouse(): void
    {
        $action = PosCheckoutAction::make();
        $rules = $action->rules();

        $this->assertContains('required', $rules['warehouse_id']);
        $this->assertContains('exists:warehouses,id', $rules['warehouse_id']);
    }

    public function test_pos_checkout_action_requires_items(): void
    {
        $action = PosCheckoutAction::make();
        $rules = $action->rules();

        $this->assertContains('required', $rules['items']);
        $this->assertContains('min:1', $rules['items']);
    }

    public function test_pos_checkout_action_item_rules(): void
    {
        $action = PosCheckoutAction::make();
        $rules = $action->rules();

        $this->assertArrayHasKey('items.*.product_id', $rules);
        $this->assertArrayHasKey('items.*.quantity', $rules);
        $this->assertArrayHasKey('items.*.unit_price', $rules);
        $this->assertContains('required', $rules['items.*.product_id']);
        $this->assertContains('min:1', $rules['items.*.quantity']);
        $this->assertContains('min:0', $rules['items.*.unit_price']);
    }

    public function test_pos_checkout_action_payment_type_rule(): void
    {
        $action = PosCheckoutAction::make();
        $rules = $action->rules();

        $this->assertArrayHasKey('payment_type', $rules);
        $this->assertContains('in:full,emi', $rules['payment_type']);
    }

    public function test_get_pos_initial_data_action_has_rules(): void
    {
        $action = GetPosInitialDataAction::make();
        $rules = $action->rules();

        $this->assertArrayHasKey('warehouse_id', $rules);
        $this->assertArrayHasKey('customer_id', $rules);
    }

    // ─── Action Authorization Tests ──────────────────────────────────────

    public function test_pos_actions_require_authentication(): void
    {
        $checkoutAction = PosCheckoutAction::make();
        $initialDataAction = GetPosInitialDataAction::make();
        $refreshAction = RefreshPosStockAction::make();
        $customerAction = QuickCreatePosCustomerAction::make();

        // Without auth, authorize should return false
        $this->assertFalse($checkoutAction->authorize());
        $this->assertFalse($initialDataAction->authorize());
        $this->assertFalse($refreshAction->authorize());
        $this->assertFalse($customerAction->authorize());
    }

    // ─── Service Interface Binding Tests ─────────────────────────────────

    public function test_pos_service_interface_is_bound(): void
    {
        $service = $this->app->make(PosServiceInterface::class);

        $this->assertInstanceOf(PosService::class, $service);
    }

    public function test_pos_actions_are_resolvable(): void
    {
        $checkoutAction = $this->app->make(PosCheckoutAction::class);
        $initialDataAction = $this->app->make(GetPosInitialDataAction::class);
        $refreshAction = $this->app->make(RefreshPosStockAction::class);
        $customerAction = $this->app->make(QuickCreatePosCustomerAction::class);

        $this->assertInstanceOf(PosCheckoutAction::class, $checkoutAction);
        $this->assertInstanceOf(GetPosInitialDataAction::class, $initialDataAction);
        $this->assertInstanceOf(RefreshPosStockAction::class, $refreshAction);
        $this->assertInstanceOf(QuickCreatePosCustomerAction::class, $customerAction);
    }

    public function test_pos_service_is_resolvable(): void
    {
        $service = $this->app->make(PosService::class);

        $this->assertInstanceOf(PosService::class, $service);
        $this->assertInstanceOf(PosServiceInterface::class, $service);
    }

    // ─── DTO fromRequest Integration Tests ───────────────────────────────

    public function test_pos_checkout_dto_from_request(): void
    {
        $request = Request::create('/test', 'POST', [
            'customer_id' => '5',
            'warehouse_id' => '2',
            'items' => [
                ['product_id' => 10, 'quantity' => 2, 'unit_price' => 150.00],
            ],
            'payment_method' => 'card',
            'payment_amount' => '300',
            'discount_rate' => '5',
            'tax_rate' => '10',
            'loyalty_points_used' => '100',
            'store_credit_used' => '25',
            'change_to_wallet' => '10',
            'payment_type' => 'full',
            'payments' => [['method' => 'card', 'amount' => 300]],
            'is_due_sale' => false,
            'round_off_amount' => '0.50',
            'notes' => 'Test',
            'salesperson_id' => '3',
            'coupon_code' => 'DISCOUNT',
        ]);

        $dto = PosCheckoutDto::fromRequest($request);

        $this->assertEquals(5, $dto->customer_id);
        $this->assertEquals(2, $dto->warehouse_id);
        $this->assertCount(1, $dto->items);
        $this->assertEquals('card', $dto->payment_method);
        $this->assertEquals(300.0, $dto->payment_amount);
        $this->assertEquals(5.0, $dto->discount_rate);
        $this->assertEquals(10.0, $dto->tax_rate);
        $this->assertEquals(100.0, $dto->loyalty_points_used);
        $this->assertEquals(25.0, $dto->store_credit_used);
        $this->assertEquals(10.0, $dto->change_to_wallet);
        $this->assertEquals('full', $dto->payment_type);
        $this->assertCount(1, $dto->payments);
        $this->assertFalse($dto->is_due_sale);
        $this->assertEquals(0.50, $dto->round_off_amount);
        $this->assertEquals('Test', $dto->notes);
        $this->assertEquals(3, $dto->salesperson_id);
        $this->assertEquals('DISCOUNT', $dto->coupon_code);
    }

    // ─── Route Registration Tests ────────────────────────────────────────

    public function test_pos_api_routes_are_registered(): void
    {
        $router = $this->app->make(Router::class);
        $routes = $router->getRoutes()->getRoutes();

        $posRoutes = [];
        foreach ($routes as $route) {
            $uri = $route->uri();
            if (str_contains($uri, 'pos')) {
                $posRoutes[] = $uri;
            }
        }

        // At minimum, the POS API routes should exist in the route collection
        // (they may be prefixed with api/v1/ by ModuleServiceProvider)
        $this->assertNotEmpty($posRoutes, 'POS routes should be registered');
    }

    public function test_sales_order_item_calculate_totals(): void
    {
        $item = new SalesOrderItem([
            'quantity' => 2,
            'unit_price' => 100,
            'discount_rate' => 10,
            'tax_rate' => 5,
        ]);

        $item->calculateTotals();

        $this->assertEquals(200.0, (float) $item->subtotal);
        $this->assertEquals(20.0, (float) $item->discount_amount);
        $this->assertEquals(9.0, (float) $item->tax_amount); // 5% of (200 - 20) = 9
        $this->assertEquals(189.0, (float) $item->total_amount); // (200 - 20) + 9 = 189
    }
}
