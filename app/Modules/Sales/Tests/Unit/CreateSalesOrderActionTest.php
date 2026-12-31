<?php

declare(strict_types=1);

namespace App\Modules\Sales\Tests\Unit;

use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Accounting\Models\Voucher;
use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductVariant;
use App\Modules\Sales\Actions\CreateSalesOrderAction;
use App\Modules\Sales\Actions\SettleSalesReturnExchangeAction;
use App\Modules\Sales\Contracts\SalesRepositoryInterface;
use App\Modules\Sales\Dtos\CreateSalesOrderDto;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderItem;
use App\Modules\Sales\Services\SalesAccountingService;
use App\Modules\Sales\Services\SalesOrderDiscountValidationService;
use App\Modules\Sales\Services\SalesOrderPaymentValidationService;
use App\Modules\Sales\Services\SalesOrderProcessingService;
use App\Ship\Services\OutboxService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CreateSalesOrderActionTest extends TestCase
{
    public function test_dto_has_all_financial_fields(): void
    {
        $dto = new CreateSalesOrderDto(
            customer_id: 1,
            subtotal: 500.00,
            total_amount: 575.00,
            paid_amount: 575.00,
            payment_method: 'cash',
            items: [
                ['product_id' => 1, 'quantity' => 2, 'unit_price' => 250.00],
            ],
        );

        $this->assertEquals(500.00, $dto->subtotal);
        $this->assertEquals(575.00, $dto->total_amount);
        $this->assertEquals('cash', $dto->payment_method);
        $this->assertCount(1, $dto->items);
    }

    public function test_validation_allows_nullable_customer_id_for_walkin(): void
    {
        $action = CreateSalesOrderAction::make();
        $rules = $action->rules();

        $this->assertArrayHasKey('customer_id', $rules);
        $this->assertContains('nullable', $rules['customer_id']);
    }

    public function test_validation_requires_items(): void
    {
        $action = CreateSalesOrderAction::make();
        $rules = $action->rules();

        $this->assertArrayHasKey('items', $rules);
        $this->assertContains('required', $rules['items']);
        $this->assertContains('min:1', $rules['items']);
    }

    public function test_discount_validation_service_resolves_economics(): void
    {
        $service = new SalesOrderDiscountValidationService;
        $product = new Product([
            'selling_price' => 100.00,
            'cost_price' => 80.00,
        ]);
        $product->id = 1;

        $economics = $service->lineEconomics($product, [
            'product_id' => 1,
            'quantity' => 2,
            'unit_price' => 100.00,
            'discount_rate' => 10,
        ]);

        $this->assertEquals(100.00, $economics['unit_price']);
        $this->assertEquals(80.00, $economics['unit_cost']);
        $this->assertEquals(2, $economics['quantity']);
        $this->assertEquals(200.00, $economics['subtotal']);
        $this->assertEquals(20.00, $economics['discount_amount']);
        $this->assertEquals(180.00, $economics['net_amount']);
        $this->assertEquals(160.00, $economics['total_cost']);
    }

    public function test_zero_profit_when_unit_price_equals_unit_cost(): void
    {
        $service = new SalesOrderDiscountValidationService;
        $product = new Product([
            'selling_price' => 100.00,
            'cost_price' => 100.00,
        ]);
        $product->id = 1;

        $economics = $service->lineEconomics($product, [
            'product_id' => 1,
            'quantity' => 1,
            'unit_price' => 100.00,
            'discount_rate' => 0,
        ]);

        $this->assertEquals(100.00, $economics['unit_price']);
        $this->assertEquals(100.00, $economics['unit_cost']);
        $this->assertEquals(0.0, $economics['max_discount_rate']);
        $this->assertEquals(0.0, $economics['max_discount_amount']);
        $this->assertEquals($economics['total_cost'], $economics['net_amount']);
    }

    public function test_validate_allows_sale_below_cost_when_setting_enabled(): void
    {
        $service = new SalesOrderDiscountValidationService;
        $items = [
            [
                'product_id' => 1,
                'quantity' => 1,
                'unit_price' => 50.00,
            ],
        ];

        // When allowBelowCost is true, it should pass without throwing ValidationException
        $service->validate($items, 'percentage', 0, true);
        $this->assertTrue(true);
    }

    public function test_sales_order_and_item_backorder_helpers(): void
    {
        $order = new SalesOrder([
            'fulfillment_status' => SalesOrder::FULFILLMENT_PARTIAL,
        ]);

        $item1 = new SalesOrderItem([
            'quantity' => 55,
            'delivered_quantity' => 50,
            'backorder_quantity' => 5,
        ]);

        $item2 = new SalesOrderItem([
            'quantity' => 10,
            'delivered_quantity' => 10,
            'backorder_quantity' => 0,
        ]);

        $this->assertTrue($item1->isBackordered());
        $this->assertFalse($item2->isBackordered());

        $order->setRelation('items', collect([$item1, $item2]));

        $this->assertTrue($order->hasBackorders());
        $this->assertTrue($order->isPartiallyFulfilled());

        // When item1 is fulfilled
        $item1->delivered_quantity = 55;
        $item1->backorder_quantity = 0;
        $order->fulfillment_status = SalesOrder::FULFILLMENT_FULFILLED;

        $this->assertFalse($item1->isBackordered());
        $this->assertFalse($order->hasBackorders());
        $this->assertFalse($order->isPartiallyFulfilled());
    }

    public function test_sales_order_item_serial_merging(): void
    {
        $item = new SalesOrderItem([
            'serial_imei' => 'SN001, SN002',
            'quantity' => 4,
            'delivered_quantity' => 2,
            'backorder_quantity' => 2,
        ]);

        $existing = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', (string) $item->serial_imei))));
        $newSerials = ['SN003', 'SN004'];
        $merged = array_values(array_unique(array_merge($existing, $newSerials)));
        $item->serial_imei = implode(', ', $merged);
        $item->delivered_quantity += 2;
        $item->backorder_quantity = 0;

        $this->assertEquals('SN001, SN002, SN003, SN004', $item->serial_imei);
        $this->assertEquals(4, $item->delivered_quantity);
        $this->assertEquals(0, $item->backorder_quantity);
        $this->assertFalse($item->isBackordered());
    }

    public function test_post_inventory_entries_uses_delivered_quantity_for_cogs_and_inventory(): void
    {
        $service = new class extends SalesAccountingService
        {
            public function callPostInventoryEntries($salesOrder, $accounts, $voucher, &$entries, $factor = 1.0): void
            {
                $this->postInventoryEntries($salesOrder, $accounts, $voucher, $entries, $factor);
            }
        };

        $cogsAccount = new LedgerAccount(['name' => 'COGS', 'type' => 'expense']);
        $cogsAccount->id = 10;
        $invAccount = new LedgerAccount(['name' => 'Inventory', 'type' => 'asset']);
        $invAccount->id = 20;

        $order = new SalesOrder(['order_number' => 'SO-TEST-01']);
        $item = new SalesOrderItem([
            'unit_cost' => 100.0,
            'quantity' => 50.0,
            'delivered_quantity' => 18.0,
            'backorder_quantity' => 32.0,
        ]);
        $order->setRelation('items', collect([$item]));

        $voucher = new Voucher;
        $entries = [];

        $service->callPostInventoryEntries($order, ['cogs' => $cogsAccount, 'inventory' => $invAccount], $voucher, $entries);

        $this->assertCount(2, $entries);
        // COGS Debit should be 18 * 100 = 1800, NOT 50 * 100 = 5000!
        $this->assertEquals(1800.0, $entries[0]['amount']);
        $this->assertEquals('debit', $entries[0]['entry_type']);
        $this->assertEquals(10, $entries[0]['ledger_account_id']);

        // Inventory Credit should be 18 * 100 = 1800!
        $this->assertEquals(1800.0, $entries[1]['amount']);
        $this->assertEquals('credit', $entries[1]['entry_type']);
        $this->assertEquals(20, $entries[1]['ledger_account_id']);
    }

    public function test_order_cancellation_quantity_uses_delivered_quantity(): void
    {
        $itemWithBackorder = new SalesOrderItem([
            'quantity' => 50,
            'delivered_quantity' => 18,
            'backorder_quantity' => 32,
        ]);

        $itemFullyDelivered = new SalesOrderItem([
            'quantity' => 10,
            'delivered_quantity' => 10,
            'backorder_quantity' => 0,
        ]);

        $qty1 = (float) ($itemWithBackorder->delivered_quantity ?? $itemWithBackorder->quantity);
        $qty2 = (float) ($itemFullyDelivered->delivered_quantity ?? $itemFullyDelivered->quantity);

        $this->assertEquals(18, $qty1);
        $this->assertEquals(10, $qty2);
    }

    public function test_validation_allows_valid_order_types(): void
    {
        $action = CreateSalesOrderAction::make();
        $rules = $action->rules();

        $this->assertArrayHasKey('order_type', $rules);
        $this->assertContains('in:pos,online,wholesale,retail', $rules['order_type']);
    }

    public function test_dto_order_type_defaults_to_null_for_dynamic_setting_resolution(): void
    {
        $dto = new CreateSalesOrderDto(
            customer_id: 1,
            items: [['product_id' => 1, 'quantity' => 1]],
        );

        $this->assertNull($dto->order_type);
    }

    public function test_validation_allows_valid_order_statuses(): void
    {
        $action = CreateSalesOrderAction::make();
        $rules = $action->rules();

        $this->assertArrayHasKey('status', $rules);
        $this->assertContains('in:draft,pending,confirmed,processing,completed', $rules['status']);
    }

    public function test_dto_status_defaults_to_pending(): void
    {
        $dto = new CreateSalesOrderDto(
            customer_id: 1,
            items: [['product_id' => 1, 'quantity' => 1]],
        );

        $this->assertEquals('pending', $dto->status);
    }

    public function test_product_wholesale_price_fallback_to_selling_price(): void
    {
        $productWithoutWholesale = new Product([
            'selling_price' => 150.00,
            'wholesale_selling_price' => null,
        ]);
        $this->assertEquals(150.00, $productWithoutWholesale->getEffectiveWholesalePrice());

        $productWithZeroWholesale = new Product([
            'selling_price' => 150.00,
            'wholesale_selling_price' => 0.00,
        ]);
        $this->assertEquals(150.00, $productWithZeroWholesale->getEffectiveWholesalePrice());

        $productWithWholesale = new Product([
            'selling_price' => 150.00,
            'wholesale_selling_price' => 120.00,
        ]);
        $this->assertEquals(120.00, $productWithWholesale->getEffectiveWholesalePrice());
    }

    public function test_product_variant_wholesale_price_fallback(): void
    {
        $parentProduct = new Product([
            'selling_price' => 200.00,
            'wholesale_selling_price' => 170.00,
        ]);

        $variantWithoutWholesale = new ProductVariant([
            'price' => 220.00,
            'wholesale_price' => null,
        ]);
        // When variant wholesale_price is null, falls back to parent product wholesale price
        $this->assertEquals(170.00, $variantWithoutWholesale->getEffectiveWholesalePrice($parentProduct));

        $variantWithWholesale = new ProductVariant([
            'price' => 220.00,
            'wholesale_price' => 185.00,
        ]);
        $this->assertEquals(185.00, $variantWithWholesale->getEffectiveWholesalePrice($parentProduct));
    }

    public function test_discount_validation_resolves_wholesale_price_for_wholesale_channel(): void
    {
        $product = new Product([
            'cost_price' => 100.00,
            'selling_price' => 150.00,
            'wholesale_selling_price' => 120.00,
        ]);

        $service = new SalesOrderDiscountValidationService;

        // Default retail without item unit_price -> retail selling price
        $retailPrice = $service->resolveUnitPrice($product, [], null, 'retail');
        $this->assertEquals(150.00, $retailPrice);

        // Wholesale channel without item unit_price -> wholesale price
        $wholesalePrice = $service->resolveUnitPrice($product, [], null, 'wholesale');
        $this->assertEquals(120.00, $wholesalePrice);

        // Explicit unit_price passed -> uses explicit unit_price
        $explicitPrice = $service->resolveUnitPrice($product, ['unit_price' => 115.00], null, 'wholesale');
        $this->assertEquals(115.00, $explicitPrice);
    }

    public function test_backorder_quantity_split_calculation(): void
    {
        $currentStock = 3.0;
        $orderedQty = 10.0;
        $allowBackorders = true;

        $this->assertTrue($orderedQty > $currentStock);
        $deliveredQty = min($orderedQty, $currentStock);
        $backorderQty = max(0.0, round($orderedQty - $deliveredQty, 2));

        $this->assertEquals(3.0, $deliveredQty);
        $this->assertEquals(7.0, $backorderQty);
    }

    public function test_backorder_fulfillment_status_resolution(): void
    {
        $hasOrderBackorder = true;
        $fulfillmentStatus = $hasOrderBackorder
            ? SalesOrder::FULFILLMENT_PARTIAL
            : SalesOrder::FULFILLMENT_FULFILLED;

        $this->assertEquals('partial', $fulfillmentStatus);

        $noBackorder = false;
        $fulfillmentStatus2 = $noBackorder
            ? SalesOrder::FULFILLMENT_PARTIAL
            : SalesOrder::FULFILLMENT_FULFILLED;

        $this->assertEquals('fulfilled', $fulfillmentStatus2);
    }

    /**
     * Factory helper to dynamically create CreateSalesOrderAction with mocked dependencies.
     *
     * @param  array<string, object>  $overrides
     */
    protected function createAction(array $overrides = []): CreateSalesOrderAction
    {
        return new CreateSalesOrderAction(
            $overrides['salesRepository'] ?? $this->createMock(SalesRepositoryInterface::class),
            $overrides['inventoryRepository'] ?? $this->createMock(InventoryRepositoryInterface::class),
            $overrides['productRepository'] ?? $this->createMock(ProductRepositoryInterface::class),
            $overrides['discountValidationService'] ?? $this->createMock(SalesOrderDiscountValidationService::class),
            $overrides['outboxService'] ?? $this->createMock(OutboxService::class),
            $overrides['orderProcessingService'] ?? $this->createMock(SalesOrderProcessingService::class),
            $overrides['settleExchangeAction'] ?? $this->createMock(SettleSalesReturnExchangeAction::class),
            $overrides['paymentValidationService'] ?? new SalesOrderPaymentValidationService,
        );
    }

    public function test_walkin_customer_requires_full_payment(): void
    {
        $this->expectException(ValidationException::class);

        $mockOrderProcessing = $this->createMock(SalesOrderProcessingService::class);
        $mockOrderProcessing->method('processLineItems')->willReturn([
            'itemsData' => [],
            'stockMovements' => [],
            'rawSubtotal' => 500.0,
            'hasOrderBackorder' => false,
        ]);

        $mockOrderProcessing->method('calculateFinancials')->willReturn([
            'subtotal' => 500.0,
            'discount_type' => 'flat',
            'discount_rate' => 0.0,
            'discount_amount' => 0.0,
            'tax_rate' => 0.0,
            'tax_amount' => 0.0,
            'shipping_cost' => 0.0,
            'round_off_amount' => 0.0,
            'total_amount' => 500.0,
            'paid_amount' => 200.0,
            'due_amount' => 300.0,
            'payment_status' => 'partial',
        ]);

        $action = $this->createAction([
            'orderProcessingService' => $mockOrderProcessing,
        ]);

        $dto = new CreateSalesOrderDto(
            customer_id: null,
            subtotal: 500.0,
            total_amount: 500.0,
            paid_amount: 200.0,
            items: [
                ['product_id' => 1, 'quantity' => 1, 'unit_price' => 500.0],
            ],
        );

        $action->run($dto);
    }

    public function test_walkin_customer_with_full_payment_does_not_throw_validation_exception(): void
    {
        $mockOrderProcessing = $this->createMock(SalesOrderProcessingService::class);
        $mockOrderProcessing->method('processLineItems')->willReturn([
            'itemsData' => [],
            'stockMovements' => [],
            'rawSubtotal' => 500.0,
            'hasOrderBackorder' => false,
        ]);

        $mockOrderProcessing->method('calculateFinancials')->willReturn([
            'subtotal' => 500.0,
            'discount_type' => 'flat',
            'discount_rate' => 0.0,
            'discount_amount' => 0.0,
            'tax_rate' => 0.0,
            'tax_amount' => 0.0,
            'shipping_cost' => 0.0,
            'round_off_amount' => 0.0,
            'total_amount' => 500.0,
            'paid_amount' => 500.0,
            'due_amount' => 0.0,
            'payment_status' => 'paid',
        ]);

        $mockSalesRepo = $this->createMock(SalesRepositoryInterface::class);
        $orderMock = $this->createMock(SalesOrder::class);
        $mockSalesRepo->method('createOrderWithItems')->willReturn($orderMock);
        $mockSalesRepo->method('generateOrderNumber')->willReturn('SO-20260911-0001');

        $action = $this->createAction([
            'salesRepository' => $mockSalesRepo,
            'orderProcessingService' => $mockOrderProcessing,
        ]);

        $dto = new CreateSalesOrderDto(
            customer_id: null,
            subtotal: 500.0,
            total_amount: 500.0,
            paid_amount: 500.0,
            items: [
                ['product_id' => 1, 'quantity' => 1, 'unit_price' => 500.0],
            ],
        );

        $order = $action->run($dto);
        $this->assertSame($orderMock, $order);
    }

    public function test_registered_customer_allows_partial_or_due_payment(): void
    {
        $mockOrderProcessing = $this->createMock(SalesOrderProcessingService::class);
        $mockOrderProcessing->method('processLineItems')->willReturn([
            'itemsData' => [],
            'stockMovements' => [],
            'rawSubtotal' => 500.0,
            'hasOrderBackorder' => false,
        ]);

        $mockOrderProcessing->method('calculateFinancials')->willReturn([
            'subtotal' => 500.0,
            'discount_type' => 'flat',
            'discount_rate' => 0.0,
            'discount_amount' => 0.0,
            'tax_rate' => 0.0,
            'tax_amount' => 0.0,
            'shipping_cost' => 0.0,
            'round_off_amount' => 0.0,
            'total_amount' => 500.0,
            'paid_amount' => 100.0,
            'due_amount' => 400.0,
            'payment_status' => 'partial',
        ]);

        $mockSalesRepo = $this->createMock(SalesRepositoryInterface::class);
        $orderMock = $this->createMock(SalesOrder::class);
        $mockSalesRepo->method('createOrderWithItems')->willReturn($orderMock);
        $mockSalesRepo->method('generateOrderNumber')->willReturn('SO-20260911-0002');

        $action = $this->createAction([
            'salesRepository' => $mockSalesRepo,
            'orderProcessingService' => $mockOrderProcessing,
        ]);

        $dto = new CreateSalesOrderDto(
            customer_id: 12,
            subtotal: 500.0,
            total_amount: 500.0,
            paid_amount: 100.0,
            items: [
                ['product_id' => 1, 'quantity' => 1, 'unit_price' => 500.0],
            ],
        );

        $order = $action->run($dto);
        $this->assertSame($orderMock, $order);
    }

    public function test_discount_validation_service_resolves_serial_and_batch_cost(): void
    {
        $service = new SalesOrderDiscountValidationService;
        $product = new Product;
        $product->cost_price = '4.00';
        $product->selling_price = '8.00';

        // Without serial or batch, falls back to product cost_price
        $this->assertEquals(4.00, $service->resolveUnitCost($product));

        // When non-existent serial or batch is provided, safely falls back to product cost_price
        $this->assertEquals(4.00, $service->resolveUnitCost($product, null, 'NON_EXISTENT_SERIAL'));
        $this->assertEquals(4.00, $service->resolveUnitCost($product, null, null, 'NON_EXISTENT_BATCH'));
    }

    public function test_bank_payment_method_normalized_and_bank_id_recorded(): void
    {
        $mockOrderProcessing = $this->createMock(SalesOrderProcessingService::class);
        $mockOrderProcessing->method('processLineItems')->willReturn([
            'itemsData' => [],
            'stockMovements' => [],
            'rawSubtotal' => 300.0,
            'hasOrderBackorder' => false,
        ]);

        $mockOrderProcessing->method('calculateFinancials')->willReturn([
            'subtotal' => 300.0,
            'discount_type' => 'flat',
            'discount_rate' => 0.0,
            'discount_amount' => 0.0,
            'tax_rate' => 0.0,
            'tax_amount' => 0.0,
            'shipping_cost' => 0.0,
            'round_off_amount' => 0.0,
            'total_amount' => 300.0,
            'paid_amount' => 300.0,
            'due_amount' => 0.0,
            'payment_status' => 'paid',
        ]);

        $mockSalesRepo = $this->createMock(SalesRepositoryInterface::class);
        $orderMock = $this->createMock(SalesOrder::class);

        $mockSalesRepo->expects($this->once())
            ->method('createOrderWithItems')
            ->with($this->callback(function (array $orderData) {
                return $orderData['payment_method'] === 'bank'
                    && $orderData['bank_id'] === 7;
            }), $this->anything())
            ->willReturn($orderMock);

        $mockSalesRepo->expects($this->once())
            ->method('createPayment')
            ->with($this->callback(function (array $paymentData) {
                return $paymentData['payment_method'] === 'bank'
                    && $paymentData['bank_id'] === 7
                    && $paymentData['amount'] === 300.0;
            }));

        $mockSalesRepo->method('generateOrderNumber')->willReturn('SO-20260923-0001');

        $action = $this->createAction([
            'salesRepository' => $mockSalesRepo,
            'orderProcessingService' => $mockOrderProcessing,
        ]);

        $dto = new CreateSalesOrderDto(
            customer_id: null,
            subtotal: 300.0,
            total_amount: 300.0,
            paid_amount: 300.0,
            payment_method: 'bank_7',
            items: [
                ['product_id' => 1, 'quantity' => 1, 'unit_price' => 300.0],
            ],
        );

        $order = $action->run($dto);
        $this->assertSame($orderMock, $order);
    }
}
