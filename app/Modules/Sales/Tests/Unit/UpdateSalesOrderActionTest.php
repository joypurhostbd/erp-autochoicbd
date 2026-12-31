<?php

declare(strict_types=1);

namespace App\Modules\Sales\Tests\Unit;

use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Sales\Actions\UpdateSalesOrderAction;
use App\Modules\Sales\Contracts\SalesRepositoryInterface;
use App\Modules\Sales\Dtos\UpdateSalesOrderDto;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Services\SalesOrderDiscountValidationService;
use App\Modules\Sales\Services\SalesOrderPaymentValidationService;
use App\Modules\Sales\Services\SalesOrderProcessingService;
use App\Ship\Services\OutboxService;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\TestCase;

class UpdateSalesOrderActionTest extends TestCase
{
    public function test_dto_has_items_and_financial_fields(): void
    {
        $dto = new UpdateSalesOrderDto(
            customer_id: 2,
            subtotal: 1000.00,
            discount_type: 'percentage',
            discount_rate: 10.0,
            discount_amount: 100.0,
            total_amount: 900.0,
            paid_amount: 500.0,
            items: [
                ['product_id' => 10, 'quantity' => 5, 'unit_price' => 200.0],
            ]
        );

        $this->assertEquals(2, $dto->customer_id);
        $this->assertEquals(1000.00, $dto->subtotal);
        $this->assertEquals('percentage', $dto->discount_type);
        $this->assertEquals(900.0, $dto->total_amount);
        $this->assertEquals(500.0, $dto->paid_amount);
        $this->assertCount(1, $dto->items);
    }

    public function test_validation_rules_include_items(): void
    {
        $action = UpdateSalesOrderAction::make();
        $rules = $action->rules();

        $this->assertArrayHasKey('items', $rules);
        $this->assertContains('sometimes', $rules['items']);
        $this->assertArrayHasKey('items.*.product_id', $rules);
        $this->assertArrayHasKey('items.*.quantity', $rules);
        $this->assertArrayHasKey('discount_type', $rules);
        $this->assertArrayHasKey('discount_amount', $rules);
    }

    public function test_service_calculates_financials_with_flat_discount(): void
    {
        $productRepo = $this->createMock(ProductRepositoryInterface::class);
        $discountValidation = new SalesOrderDiscountValidationService;
        $stockService = $this->createMock(StockService::class);

        $service = new SalesOrderProcessingService($productRepo, $discountValidation, $stockService);

        $financials = $service->calculateFinancials(1000.00, [
            'discount_type' => 'flat',
            'discount_amount' => 150.00,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'shipping_cost' => 50.00,
            'paid_amount' => 300.00,
            'total_amount' => 0,
        ]);

        $this->assertEquals(1000.00, $financials['subtotal']);
        $this->assertEquals('flat', $financials['discount_type']);
        $this->assertEquals(150.00, $financials['discount_amount']);
        $this->assertEquals(15.0, $financials['discount_rate']);
        $this->assertEquals(50.00, $financials['shipping_cost']);
        $this->assertEquals(900.00, $financials['total_amount']);
        $this->assertEquals(300.00, $financials['paid_amount']);
        $this->assertEquals(600.00, $financials['due_amount']);
        $this->assertEquals('partial', $financials['payment_status']);
    }

    public function test_service_calculates_financials_with_percentage_discount(): void
    {
        $productRepo = $this->createMock(ProductRepositoryInterface::class);
        $discountValidation = new SalesOrderDiscountValidationService;
        $stockService = $this->createMock(StockService::class);

        $service = new SalesOrderProcessingService($productRepo, $discountValidation, $stockService);

        $financials = $service->calculateFinancials(2000.00, [
            'discount_type' => 'percentage',
            'discount_amount' => 10.00,
            'tax_rate' => 5.0,
            'tax_amount' => 0,
            'shipping_cost' => 0,
            'paid_amount' => 1890.00,
            'total_amount' => 0,
        ]);

        $this->assertEquals(2000.00, $financials['subtotal']);
        $this->assertEquals('percentage', $financials['discount_type']);
        $this->assertEquals(200.00, $financials['discount_amount']);
        $this->assertEquals(10.0, $financials['discount_rate']);
        // 1800 + 5% of 1800 (90) = 1890
        $this->assertEquals(90.00, $financials['tax_amount']);
        $this->assertEquals(1890.00, $financials['total_amount']);
        $this->assertEquals(1890.00, $financials['paid_amount']);
        $this->assertEquals(0.00, $financials['due_amount']);
        $this->assertEquals('paid', $financials['payment_status']);
    }

    public function test_disallow_updating_items_on_completed_order(): void
    {
        $order = new SalesOrder([
            'status' => SalesOrder::STATUS_COMPLETED,
            'order_number' => 'TEST-001',
        ]);
        $order->id = 999;

        $action = UpdateSalesOrderAction::make();
        $dto = new UpdateSalesOrderDto(
            items: [
                ['product_id' => 1, 'quantity' => 1, 'unit_price' => 100],
            ]
        );

        $this->expectException(ValidationException::class);
        $action->run($order, $dto);
    }

    public function test_sync_order_payments_updates_single_payment_amount(): void
    {
        $salesRepo = Mockery::mock(SalesRepositoryInterface::class);
        $orderProcessing = Mockery::mock(SalesOrderProcessingService::class);
        $discountValidation = Mockery::mock(SalesOrderDiscountValidationService::class);
        $inventoryRepo = Mockery::mock(InventoryRepositoryInterface::class);
        $outboxService = Mockery::mock(OutboxService::class);
        $paymentValidation = Mockery::mock(SalesOrderPaymentValidationService::class);

        $action = new class($salesRepo, $orderProcessing, $discountValidation, $inventoryRepo, $outboxService, $paymentValidation) extends UpdateSalesOrderAction
        {
            public function invokeSyncOrderPayments(
                SalesOrder $order,
                float $targetPaidAmount,
                string $paymentMethod = 'cash',
                ?int $bankId = null,
                ?int $warehouseId = null,
                ?string $tenantId = null
            ): void {
                $this->syncOrderPayments($order, $targetPaidAmount, $paymentMethod, $bankId, $warehouseId, $tenantId);
            }
        };

        $order = Mockery::mock(SalesOrder::class)->makePartial();
        $order->id = 678;

        $payment = Mockery::mock(Payment::class)->makePartial();
        $payment->id = 718;
        $payment->amount = 660.00;
        $payment->status = Payment::STATUS_COMPLETED;
        $payment->cash_register_session_id = 46;

        $hasManyRelation = Mockery::mock(HasMany::class);
        $hasManyRelation->shouldReceive('where')
            ->with('status', Payment::STATUS_COMPLETED)
            ->andReturnSelf();
        $hasManyRelation->shouldReceive('get')
            ->andReturn(collect([$payment]));

        $order->shouldReceive('payments')->andReturn($hasManyRelation);

        $salesRepo->shouldReceive('updatePayment')
            ->once()
            ->with($payment, Mockery::on(function ($data) {
                return $data['amount'] === 230.00
                    && $data['payment_method'] === 'cash';
            }));

        $action->invokeSyncOrderPayments(
            $order,
            230.00,
            'cash',
            null,
            null,
            'rekha'
        );

        $this->assertTrue(true);
    }

    public function test_sync_order_payments_cancels_payment_when_target_paid_is_zero(): void
    {
        $salesRepo = Mockery::mock(SalesRepositoryInterface::class);
        $orderProcessing = Mockery::mock(SalesOrderProcessingService::class);
        $discountValidation = Mockery::mock(SalesOrderDiscountValidationService::class);
        $inventoryRepo = Mockery::mock(InventoryRepositoryInterface::class);
        $outboxService = Mockery::mock(OutboxService::class);
        $paymentValidation = Mockery::mock(SalesOrderPaymentValidationService::class);

        $action = new class($salesRepo, $orderProcessing, $discountValidation, $inventoryRepo, $outboxService, $paymentValidation) extends UpdateSalesOrderAction
        {
            public function invokeSyncOrderPayments(
                SalesOrder $order,
                float $targetPaidAmount,
                string $paymentMethod = 'cash',
                ?int $bankId = null,
                ?int $warehouseId = null,
                ?string $tenantId = null
            ): void {
                $this->syncOrderPayments($order, $targetPaidAmount, $paymentMethod, $bankId, $warehouseId, $tenantId);
            }
        };

        $order = Mockery::mock(SalesOrder::class)->makePartial();
        $order->id = 678;

        $payment = Mockery::mock(Payment::class)->makePartial();
        $payment->id = 718;
        $payment->amount = 660.00;
        $payment->status = Payment::STATUS_COMPLETED;

        $payment->shouldReceive('update')
            ->once()
            ->with(Mockery::on(function ($data) {
                return $data['status'] === Payment::STATUS_CANCELLED;
            }));

        $hasManyRelation = Mockery::mock(HasMany::class);
        $hasManyRelation->shouldReceive('where')
            ->with('status', Payment::STATUS_COMPLETED)
            ->andReturnSelf();
        $hasManyRelation->shouldReceive('get')
            ->andReturn(collect([$payment]));

        $order->shouldReceive('payments')->andReturn($hasManyRelation);

        $action->invokeSyncOrderPayments(
            $order,
            0.00,
            'credit',
            null,
            null,
            'rekha'
        );

        $this->assertTrue(true);
    }

    public function test_sync_order_payments_creates_payment_when_no_existing_payments(): void
    {
        $salesRepo = Mockery::mock(SalesRepositoryInterface::class);
        $orderProcessing = Mockery::mock(SalesOrderProcessingService::class);
        $discountValidation = Mockery::mock(SalesOrderDiscountValidationService::class);
        $inventoryRepo = Mockery::mock(InventoryRepositoryInterface::class);
        $outboxService = Mockery::mock(OutboxService::class);
        $paymentValidation = Mockery::mock(SalesOrderPaymentValidationService::class);

        $action = new class($salesRepo, $orderProcessing, $discountValidation, $inventoryRepo, $outboxService, $paymentValidation) extends UpdateSalesOrderAction
        {
            public function invokeSyncOrderPayments(
                SalesOrder $order,
                float $targetPaidAmount,
                string $paymentMethod = 'cash',
                ?int $bankId = null,
                ?int $warehouseId = null,
                ?string $tenantId = null
            ): void {
                $this->syncOrderPayments($order, $targetPaidAmount, $paymentMethod, $bankId, $warehouseId, $tenantId);
            }
        };

        $order = Mockery::mock(SalesOrder::class)->makePartial();
        $order->id = 679;

        $hasManyRelation = Mockery::mock(HasMany::class);
        $hasManyRelation->shouldReceive('where')
            ->with('status', Payment::STATUS_COMPLETED)
            ->andReturnSelf();
        $hasManyRelation->shouldReceive('get')
            ->andReturn(collect([]));

        $order->shouldReceive('payments')->andReturn($hasManyRelation);

        $salesRepo->shouldReceive('createPayment')
            ->once()
            ->with(Mockery::on(function ($data) {
                return $data['sales_order_id'] === 679
                    && $data['amount'] === 500.00
                    && $data['payment_method'] === 'cash'
                    && $data['status'] === Payment::STATUS_COMPLETED;
            }));

        $action->invokeSyncOrderPayments(
            $order,
            500.00,
            'cash',
            null,
            null,
            'rekha'
        );

        $this->assertTrue(true);
    }

    public function test_sync_order_payments_adjusts_last_payment_when_multiple_payments_exist(): void
    {
        $salesRepo = Mockery::mock(SalesRepositoryInterface::class);
        $orderProcessing = Mockery::mock(SalesOrderProcessingService::class);
        $discountValidation = Mockery::mock(SalesOrderDiscountValidationService::class);
        $inventoryRepo = Mockery::mock(InventoryRepositoryInterface::class);
        $outboxService = Mockery::mock(OutboxService::class);
        $paymentValidation = Mockery::mock(SalesOrderPaymentValidationService::class);

        $action = new class($salesRepo, $orderProcessing, $discountValidation, $inventoryRepo, $outboxService, $paymentValidation) extends UpdateSalesOrderAction
        {
            public function invokeSyncOrderPayments(
                SalesOrder $order,
                float $targetPaidAmount,
                string $paymentMethod = 'cash',
                ?int $bankId = null,
                ?int $warehouseId = null,
                ?string $tenantId = null
            ): void {
                $this->syncOrderPayments($order, $targetPaidAmount, $paymentMethod, $bankId, $warehouseId, $tenantId);
            }
        };

        $order = Mockery::mock(SalesOrder::class)->makePartial();
        $order->id = 680;

        $payment1 = Mockery::mock(Payment::class)->makePartial();
        $payment1->id = 1001;
        $payment1->amount = 300.00;
        $payment1->status = Payment::STATUS_COMPLETED;

        $payment2 = Mockery::mock(Payment::class)->makePartial();
        $payment2->id = 1002;
        $payment2->amount = 200.00;
        $payment2->status = Payment::STATUS_COMPLETED;

        $hasManyRelation = Mockery::mock(HasMany::class);
        $hasManyRelation->shouldReceive('where')
            ->with('status', Payment::STATUS_COMPLETED)
            ->andReturnSelf();
        $hasManyRelation->shouldReceive('get')
            ->andReturn(collect([$payment1, $payment2]));

        $order->shouldReceive('payments')->andReturn($hasManyRelation);

        // Sum is 500, target is 450 -> difference is -50 -> payment2 adjusted to 150.00
        $salesRepo->shouldReceive('updatePayment')
            ->once()
            ->with($payment2, Mockery::on(function ($data) {
                return $data['amount'] === 150.00;
            }));

        $action->invokeSyncOrderPayments(
            $order,
            450.00,
            'cash',
            null,
            null,
            'rekha'
        );

        $this->assertTrue(true);
    }
}
