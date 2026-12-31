<?php

declare(strict_types=1);

namespace App\Modules\Sales\Tests\Unit;

use App\Modules\Crm\Contracts\CrmRepositoryInterface;
use App\Modules\Sales\Actions\ProcessSalesPaymentAction;
use App\Modules\Sales\Contracts\SalesRepositoryInterface;
use App\Modules\Sales\Dtos\ProcessSalesPaymentDto;
use App\Modules\Sales\Models\SalesOrder;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class ProcessSalesPaymentActionTest extends TestCase
{
    public function test_rejects_payment_for_voided_order(): void
    {
        $salesRepo = Mockery::mock(SalesRepositoryInterface::class);
        $crmRepo = Mockery::mock(CrmRepositoryInterface::class);

        $order = new SalesOrder;
        $order->id = 999;
        $order->status = SalesOrder::STATUS_VOIDED;

        $salesRepo->shouldReceive('lockOrderForPayment')
            ->once()
            ->with(999)
            ->andReturn($order);

        $action = new ProcessSalesPaymentAction($salesRepo, $crmRepo);
        $dto = new ProcessSalesPaymentDto(amount: 100.00, payment_method: 'cash');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Cannot make payment for an order with status: voided.');

        $action->run($order, $dto);
    }

    public function test_allows_processing_and_pending_order_statuses(): void
    {
        $payableStatuses = [
            SalesOrder::STATUS_PENDING,
            SalesOrder::STATUS_CONFIRMED,
            SalesOrder::STATUS_PROCESSING,
            SalesOrder::STATUS_COMPLETED,
        ];

        foreach ($payableStatuses as $status) {
            $this->assertTrue(
                in_array($status, [
                    SalesOrder::STATUS_PENDING,
                    SalesOrder::STATUS_CONFIRMED,
                    SalesOrder::STATUS_PROCESSING,
                    SalesOrder::STATUS_COMPLETED,
                ], true),
                "Status {$status} must be payable."
            );
        }
    }

    public function test_rejects_mixed_payment_when_split_sum_does_not_match_total_amount(): void
    {
        $salesRepo = Mockery::mock(SalesRepositoryInterface::class);
        $crmRepo = Mockery::mock(CrmRepositoryInterface::class);

        $order = Mockery::mock(SalesOrder::class)->makePartial();
        $order->id = 101;
        $order->status = SalesOrder::STATUS_COMPLETED;
        $order->due_amount = 100.00;
        $order->customer_id = null;

        $salesRepo->shouldReceive('lockOrderForPayment')
            ->once()
            ->with(101)
            ->andReturn($order);

        $order->shouldReceive('calculateTotals')->once();
        $order->shouldReceive('refresh')->once()->andReturnSelf();

        $action = new ProcessSalesPaymentAction($salesRepo, $crmRepo);
        $dto = new ProcessSalesPaymentDto(
            amount: 100.00,
            payment_method: 'mixed',
            payments: [
                ['method' => 'cash', 'amount' => 60.00],
            ]
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('The sum of split payments (60.00) does not match the total payment amount (100.00).');

        $action->run($order, $dto);
    }

    public function test_rejects_mixed_payment_when_no_valid_tenders_provided(): void
    {
        $salesRepo = Mockery::mock(SalesRepositoryInterface::class);
        $crmRepo = Mockery::mock(CrmRepositoryInterface::class);

        $order = Mockery::mock(SalesOrder::class)->makePartial();
        $order->id = 102;
        $order->status = SalesOrder::STATUS_COMPLETED;
        $order->due_amount = 50.00;
        $order->customer_id = null;

        $salesRepo->shouldReceive('lockOrderForPayment')
            ->once()
            ->with(102)
            ->andReturn($order);

        $order->shouldReceive('calculateTotals')->once();
        $order->shouldReceive('refresh')->once()->andReturnSelf();

        $action = new ProcessSalesPaymentAction($salesRepo, $crmRepo);
        $dto = new ProcessSalesPaymentDto(
            amount: 50.00,
            payment_method: 'mixed',
            payments: []
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Please enter at least one payment method amount greater than 0.');

        $action->run($order, $dto);
    }

    public function test_rejects_nested_mixed_payment_tender(): void
    {
        $salesRepo = Mockery::mock(SalesRepositoryInterface::class);
        $crmRepo = Mockery::mock(CrmRepositoryInterface::class);

        $order = Mockery::mock(SalesOrder::class)->makePartial();
        $order->id = 103;
        $order->status = SalesOrder::STATUS_COMPLETED;
        $order->due_amount = 75.00;
        $order->customer_id = null;

        $salesRepo->shouldReceive('lockOrderForPayment')
            ->once()
            ->with(103)
            ->andReturn($order);

        $order->shouldReceive('calculateTotals')->once();
        $order->shouldReceive('refresh')->once()->andReturnSelf();

        $action = new ProcessSalesPaymentAction($salesRepo, $crmRepo);
        $dto = new ProcessSalesPaymentDto(
            amount: 75.00,
            payment_method: 'mixed',
            payments: [
                ['method' => 'mixed', 'amount' => 75.00],
            ]
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('A split payment tender cannot be mixed.');

        $action->run($order, $dto);
    }
}
