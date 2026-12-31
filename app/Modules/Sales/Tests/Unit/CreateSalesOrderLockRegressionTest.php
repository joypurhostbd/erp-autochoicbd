<?php

declare(strict_types=1);

namespace App\Modules\Sales\Tests\Unit;

use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Sales\Actions\CreateSalesOrderAction;
use App\Modules\Sales\Actions\SettleSalesReturnExchangeAction;
use App\Modules\Sales\Contracts\SalesRepositoryInterface;
use App\Modules\Sales\Dtos\CreateSalesOrderDto;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Services\SalesOrderDiscountValidationService;
use App\Modules\Sales\Services\SalesOrderPaymentValidationService;
use App\Modules\Sales\Services\SalesOrderProcessingService;
use App\Ship\Services\OutboxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class CreateSalesOrderLockRegressionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    protected function tearDown(): void
    {
        Cache::flush();
        parent::tearDown();
    }

    /**
     * Helper to instantiate CreateSalesOrderAction with mocked dependencies.
     *
     * @param  array<string, object>  $overrides
     */
    protected function createAction(array $overrides = []): CreateSalesOrderAction
    {
        $mockSalesOrder = $this->createMock(SalesOrder::class);
        $mockSalesOrder->id = 101;
        $mockSalesOrder->order_number = 'SO-TEST-001';
        $mockSalesOrder->total_amount = 500.0;
        $mockSalesOrder->customer_id = 1;

        $mockSalesRepo = $this->createMock(SalesRepositoryInterface::class);
        $mockSalesRepo->method('generateOrderNumber')->willReturn('SO-TEST-001');
        $mockSalesRepo->method('createOrderWithItems')->willReturn($mockSalesOrder);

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

        return new CreateSalesOrderAction(
            $overrides['salesRepository'] ?? $mockSalesRepo,
            $overrides['inventoryRepository'] ?? $this->createMock(InventoryRepositoryInterface::class),
            $overrides['productRepository'] ?? $this->createMock(ProductRepositoryInterface::class),
            $overrides['discountValidationService'] ?? $this->createMock(SalesOrderDiscountValidationService::class),
            $overrides['outboxService'] ?? $this->createMock(OutboxService::class),
            $overrides['orderProcessingService'] ?? $mockOrderProcessing,
            $overrides['settleExchangeAction'] ?? $this->createMock(SettleSalesReturnExchangeAction::class),
            $overrides['paymentValidationService'] ?? new SalesOrderPaymentValidationService,
        );
    }

    public function test_duplicate_order_submission_within_ttl_throws_validation_exception(): void
    {
        $action = $this->createAction();

        $dto = new CreateSalesOrderDto(
            customer_id: 1,
            subtotal: 500.0,
            total_amount: 500.0,
            paid_amount: 500.0,
            payment_method: 'cash',
            items: [
                ['product_id' => 10, 'quantity' => 2, 'unit_price' => 250.0],
            ],
        );

        // First execution succeeds and acquires lock
        $firstOrder = $action->run($dto);
        $this->assertInstanceOf(SalesOrder::class, $firstOrder);

        // Immediate duplicate submission of identical DTO must be blocked
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('A matching order is currently being processed or was just submitted.');

        $action->run($dto);
    }

    public function test_distinct_orders_with_different_items_do_not_trigger_lock(): void
    {
        $action = $this->createAction();

        $dto1 = new CreateSalesOrderDto(
            customer_id: 1,
            subtotal: 500.0,
            total_amount: 500.0,
            paid_amount: 500.0,
            payment_method: 'cash',
            items: [
                ['product_id' => 10, 'quantity' => 2, 'unit_price' => 250.0],
            ],
        );

        $dto2 = new CreateSalesOrderDto(
            customer_id: 1,
            subtotal: 500.0,
            total_amount: 500.0,
            paid_amount: 500.0,
            payment_method: 'cash',
            items: [
                ['product_id' => 20, 'quantity' => 1, 'unit_price' => 500.0], // Different product
            ],
        );

        $order1 = $action->run($dto1);
        $order2 = $action->run($dto2);

        $this->assertInstanceOf(SalesOrder::class, $order1);
        $this->assertInstanceOf(SalesOrder::class, $order2);
    }

    public function test_lock_is_released_immediately_when_transaction_fails(): void
    {
        $mockSalesRepo = $this->createMock(SalesRepositoryInterface::class);
        $mockSalesRepo->method('generateOrderNumber')->willReturn('SO-FAIL-001');
        // Simulate a database failure during order creation
        $mockSalesRepo->method('createOrderWithItems')->willThrowException(new RuntimeException('Database write failed'));

        $failingAction = $this->createAction([
            'salesRepository' => $mockSalesRepo,
        ]);

        $dto = new CreateSalesOrderDto(
            customer_id: 2,
            subtotal: 500.0,
            total_amount: 500.0,
            paid_amount: 500.0,
            payment_method: 'cash',
            items: [
                ['product_id' => 15, 'quantity' => 1, 'unit_price' => 500.0],
            ],
        );

        try {
            $failingAction->run($dto);
            $this->fail('Expected RuntimeException was not thrown');
        } catch (RuntimeException $e) {
            $this->assertSame('Database write failed', $e->getMessage());
        }

        // Because the lock was released in catch block, a subsequent retry must NOT be blocked by lock
        // Instead it should re-attempt the database operation (and throw the DB error, NOT ValidationException)
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Database write failed');

        $failingAction->run($dto);
    }

    public function test_different_customers_have_isolated_locks(): void
    {
        $action = $this->createAction();

        $dtoCustomer1 = new CreateSalesOrderDto(
            customer_id: 101,
            subtotal: 500.0,
            total_amount: 500.0,
            paid_amount: 500.0,
            payment_method: 'cash',
            items: [
                ['product_id' => 5, 'quantity' => 1, 'unit_price' => 500.0],
            ],
        );

        $dtoCustomer2 = new CreateSalesOrderDto(
            customer_id: 102, // Different customer
            subtotal: 500.0,
            total_amount: 500.0,
            paid_amount: 500.0,
            payment_method: 'cash',
            items: [
                ['product_id' => 5, 'quantity' => 1, 'unit_price' => 500.0],
            ],
        );

        $order1 = $action->run($dtoCustomer1);
        $order2 = $action->run($dtoCustomer2);

        $this->assertInstanceOf(SalesOrder::class, $order1);
        $this->assertInstanceOf(SalesOrder::class, $order2);
    }

    public function test_empty_items_or_zero_total_bypasses_lock(): void
    {
        $action = $this->createAction();

        $dtoZero = new CreateSalesOrderDto(
            customer_id: 1,
            subtotal: 0.0,
            total_amount: 0.0,
            paid_amount: 0.0,
            payment_method: 'cash',
            items: [],
        );

        // Does not throw validation lock exception even on duplicate run
        $order1 = $action->run($dtoZero);
        $order2 = $action->run($dtoZero);

        $this->assertInstanceOf(SalesOrder::class, $order1);
        $this->assertInstanceOf(SalesOrder::class, $order2);
    }

    public function test_html_and_json_response_signatures_handle_null_or_objects_gracefully(): void
    {
        $action = $this->createAction();

        // Object response
        $mockOrder = new SalesOrder;
        $mockOrder->id = 999;
        $mockOrder->setRelation('customer', null);
        $mockOrder->setRelation('items', collect());
        $mockOrder->setRelation('warehouse', null);

        $htmlRes = $action->htmlResponse($mockOrder);
        $this->assertInstanceOf(RedirectResponse::class, $htmlRes);

        $jsonRes = $action->jsonResponse($mockOrder, 201);
        $this->assertInstanceOf(JsonResponse::class, $jsonRes);
        $this->assertSame(201, $jsonRes->getStatusCode());

        // Scalar / Null fallback
        $htmlResScalar = $action->htmlResponse(999);
        $this->assertInstanceOf(RedirectResponse::class, $htmlResScalar);

        $jsonResNull = $action->jsonResponse(null, 200);
        $this->assertInstanceOf(JsonResponse::class, $jsonResNull);
        $this->assertSame(200, $jsonResNull->getStatusCode());
    }
}
