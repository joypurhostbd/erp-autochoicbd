<?php

namespace App\Modules\Reports\Tests\Feature;

use App\Modules\Identity\Models\User;
use App\Modules\Reports\Contracts\ProfitRepositoryInterface;
use App\Modules\Reports\Dtos\ProfitReportDTO;
use App\Modules\Reports\Dtos\ProfitSummaryDTO;
use App\Modules\Reports\Requests\ProfitReportFilterRequest;
use App\Modules\Reports\UI\WEB\Controllers\ProfitReportController;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderItem;
use App\Modules\Sales\Services\ProfitCalculationService;
use Mockery;
use Tests\TestCase;

class ProfitReportWorkflowTest extends TestCase
{
    public function test_profit_calculation_service_is_bound_and_resolvable(): void
    {
        $repoMock = Mockery::mock(ProfitRepositoryInterface::class);
        $service = new ProfitCalculationService($repoMock);
        $this->assertInstanceOf(ProfitCalculationService::class, $service);
    }

    public function test_profit_report_controller_index_provides_report_for_ssr(): void
    {
        $mockService = Mockery::mock(ProfitCalculationService::class);
        $dummySummary = ProfitSummaryDTO::fromArray([
            'gross_sales' => 1500,
            'sales_returns' => 0,
            'net_sales' => 1500,
            'gross_cost' => 1000,
            'cogs_reversed' => 0,
            'net_cost' => 1000,
            'gross_profit' => 500,
            'total_discount' => 0,
            'coupon_discount' => 0,
            'round_off' => 0,
            'net_profit' => 500,
            'total_orders' => 1,
            'sold_quantity' => 10,
        ]);
        $dummyReport = new ProfitReportDTO(
            summary: $dummySummary,
            items: [],
            filters: ['period' => 'daily', 'date_from' => '2026-08-20', 'date_to' => '2026-08-20'],
            pagination: ['total' => 0, 'per_page' => 10, 'current_page' => 1, 'last_page' => 1, 'from' => 0, 'to' => 0]
        );

        $mockService->shouldReceive('resolveDateRange')->andReturn(['2026-08-20', '2026-08-20', 'daily']);
        $mockService->shouldReceive('generateProfitReport')->andReturn($dummyReport);

        $controller = new ProfitReportController($mockService);

        $request = ProfitReportFilterRequest::create('/reports/todays-profit', 'GET', [
            'period' => 'daily',
            'date_from' => '2026-08-20',
            'date_to' => '2026-08-20',
        ]);

        $user = new User(['id' => 1, 'name' => 'Admin User', 'email' => 'admin@test.com', 'is_super_admin' => true]);
        $request->setUserResolver(fn () => $user);
        $request->setContainer(app());
        $request->validateResolved();

        $view = $controller->index($request);
        $data = $view->getData();

        $this->assertArrayHasKey('report', $data);
        $this->assertArrayHasKey('pinVerified', $data);
        $this->assertArrayHasKey('period', $data);
        $this->assertEquals('1500.00', $data['report']->summary->grossSales);
    }

    public function test_profit_report_controller_data_provides_json(): void
    {
        $mockService = Mockery::mock(ProfitCalculationService::class);
        $dummySummary = ProfitSummaryDTO::fromArray([
            'gross_sales' => 1500,
            'sales_returns' => 0,
            'net_sales' => 1500,
            'gross_cost' => 1000,
            'cogs_reversed' => 0,
            'net_cost' => 1000,
            'gross_profit' => 500,
            'total_discount' => 0,
            'coupon_discount' => 0,
            'round_off' => 0,
            'net_profit' => 500,
            'total_orders' => 1,
            'sold_quantity' => 10,
        ]);
        $dummyReport = new ProfitReportDTO(
            summary: $dummySummary,
            items: [],
            filters: ['period' => 'daily', 'date_from' => '2026-08-20', 'date_to' => '2026-08-20'],
            pagination: ['total' => 0, 'per_page' => 10, 'current_page' => 1, 'last_page' => 1, 'from' => 0, 'to' => 0]
        );

        $mockService->shouldReceive('generateProfitReport')->andReturn($dummyReport);

        $controller = new ProfitReportController($mockService);

        $request = ProfitReportFilterRequest::create('/reports/todays-profit/data', 'GET', [
            'period' => 'daily',
            'date_from' => '2026-08-20',
            'date_to' => '2026-08-20',
        ]);

        $user = new User(['id' => 1, 'name' => 'Admin User', 'email' => 'admin@test.com', 'is_super_admin' => true]);
        $request->setUserResolver(fn () => $user);
        $request->setContainer(app());
        $request->validateResolved();

        $response = $controller->data($request);
        $content = json_decode($response->getContent(), true);

        $this->assertTrue($content['success']);
        $this->assertArrayHasKey('summary', $content['data']);
        $this->assertEquals('1500.00', $content['data']['summary']['gross_sales']);
    }

    public function test_calculate_summary_computes_accurate_kpis_with_discounts_returns_and_due_adjustments(): void
    {
        $repoMock = Mockery::mock(ProfitRepositoryInterface::class);

        $order1 = new SalesOrder([
            'total_amount' => 1800,
            'discount_amount' => 100,
            'coupon_discount' => 50,
            'round_off_amount' => 0,
            'subtotal' => 1950,
        ]);
        $order1->id = 101;

        $orderItem1 = new SalesOrderItem([
            'sales_order_id' => 101,
            'product_id' => 10,
            'variant_id' => null,
            'quantity' => 2,
            'unit_price' => 1000,
            'unit_cost' => 600,
            'discount_amount' => 50,
            'batch_numbers' => null,
            'serial_imei' => null,
        ]);
        $orderItem1->id = 1;
        $orderItem1->setRelation('salesOrder', $order1);

        $orderItemsMock = Mockery::mock();
        $orderItemsMock->shouldReceive('get')->andReturn(collect([$orderItem1]));

        $returnItem = (object) [
            'id' => 501,
            'sales_order_return_id' => 201,
            'product_id' => 10,
            'return_quantity' => 1,
            'unit_cost' => 600,
            'unit_price' => 1000,
            'sales_order_item_id' => 1,
            'salesOrderItem' => (object) ['unit_cost' => 600, 'unit_price' => 1000],
            'product' => (object) ['id' => 10, 'cost_price' => 600, 'category_id' => 5],
        ];

        $salesReturn = (object) [
            'id' => 201,
            'net_return_amount' => 975,
            'settlement_type' => 'adjust_due',
            'refunds' => collect(),
            'items' => collect([$returnItem]),
        ];

        $filters = ['period' => 'daily', 'date_from' => '2026-08-20', 'date_to' => '2026-08-20'];

        $repoMock->shouldReceive('getCompletedOrders')->with(Mockery::type('array'))->andReturn(collect([$order1]));
        $repoMock->shouldReceive('getSalesOrderItemsQuery')->with(Mockery::type('array'))->andReturn($orderItemsMock);
        $repoMock->shouldReceive('getDetailedSalesReturns')->with(Mockery::type('array'))->andReturn(collect([$salesReturn]));

        $service = new ProfitCalculationService($repoMock);
        $summary = $service->calculateSummary($filters);

        // Gross item sales = 2 * 1000 = 2000.00
        $this->assertEquals('2000.00', $summary->grossSales);
        // Total discount = item discount (50) + order discount (100) + coupon (50) = 200.00
        $this->assertEquals('200.00', $summary->totalDiscount);
        // Invoiced sales = 2000 - 200 = 1800.00
        $this->assertEquals('1800.00', $summary->invoicedSales);
        // Sales returns = 975.00
        $this->assertEquals('975.00', $summary->salesReturns);
        // Net sales = 1800 - 975 = 825.00
        $this->assertEquals('825.00', $summary->netSales);
        // Gross cost = 2 * 600 = 1200.00
        $this->assertEquals('1200.00', $summary->grossCost);
        // COGS reversed = 1 * 600 = 600.00
        $this->assertEquals('600.00', $summary->cogsReversed);
        // Net cost = 1200 - 600 = 600.00
        $this->assertEquals('600.00', $summary->netCost);
        // Gross profit = Net sales (825) - Net cost (600) = 225.00
        $this->assertEquals('225.00', $summary->grossProfit);
        // Due adjustment = 975.00
        $this->assertEquals('975.00', $summary->adjustDue);
    }

    public function test_calculate_summary_handles_historical_returns_cogs_fallback(): void
    {
        $repoMock = Mockery::mock(ProfitRepositoryInterface::class);

        $orderItemsMock = Mockery::mock();
        $orderItemsMock->shouldReceive('get')->andReturn(collect());

        // Return from a past date where unit_cost on return item is 0/null
        $returnItem = (object) [
            'id' => 502,
            'sales_order_return_id' => 202,
            'product_id' => 20,
            'return_quantity' => 2,
            'unit_cost' => null,
            'sales_order_item_id' => 999,
            'salesOrderItem' => (object) ['unit_cost' => 450, 'unit_price' => 800],
            'product' => (object) ['id' => 20, 'cost_price' => 450, 'category_id' => 2],
        ];

        $salesReturn = (object) [
            'id' => 202,
            'net_return_amount' => 1600,
            'settlement_type' => 'refund',
            'refunds' => collect([
                (object) ['status' => 'completed', 'amount' => 1600, 'payment_method' => 'cash'],
            ]),
            'items' => collect([$returnItem]),
        ];

        $filters = ['period' => 'daily', 'date_from' => '2026-08-20', 'date_to' => '2026-08-20'];

        $repoMock->shouldReceive('getCompletedOrders')->with(Mockery::type('array'))->andReturn(collect());
        $repoMock->shouldReceive('getSalesOrderItemsQuery')->with(Mockery::type('array'))->andReturn($orderItemsMock);
        $repoMock->shouldReceive('getDetailedSalesReturns')->with(Mockery::type('array'))->andReturn(collect([$salesReturn]));

        $service = new ProfitCalculationService($repoMock);
        $summary = $service->calculateSummary($filters);

        // COGS reversed should fall back to salesOrderItem->unit_cost (450 * 2 = 900.00)
        $this->assertEquals('900.00', $summary->cogsReversed);
        $this->assertEquals('1600.00', $summary->refundedPaid);
        $this->assertEquals('0.00', $summary->adjustDue);
    }

    public function test_calculate_summary_filters_returns_by_product_correctly(): void
    {
        $repoMock = Mockery::mock(ProfitRepositoryInterface::class);

        $orderItemsMock = Mockery::mock();
        $orderItemsMock->shouldReceive('get')->andReturn(collect());

        // Return with 2 different products
        $returnItemA = (object) [
            'id' => 601,
            'sales_order_return_id' => 301,
            'product_id' => 10,
            'return_quantity' => 2,
            'unit_cost' => 500,
            'unit_price' => 1000,
            'sales_order_item_id' => null,
            'salesOrderItem' => null,
            'product' => (object) ['id' => 10, 'cost_price' => 500, 'category_id' => 1],
        ];

        $returnItemB = (object) [
            'id' => 602,
            'sales_order_return_id' => 301,
            'product_id' => 20,
            'return_quantity' => 5,
            'unit_cost' => 200,
            'unit_price' => 400,
            'sales_order_item_id' => null,
            'salesOrderItem' => null,
            'product' => (object) ['id' => 20, 'cost_price' => 200, 'category_id' => 2],
        ];

        $salesReturn = (object) [
            'id' => 301,
            'net_return_amount' => 4000, // Total of both
            'settlement_type' => 'adjust_due',
            'refunds' => collect(),
            'items' => collect([$returnItemA, $returnItemB]),
        ];

        // Filter specifically for product_id = 10
        $filters = ['period' => 'daily', 'date_from' => '2026-08-20', 'date_to' => '2026-08-20', 'product_id' => 10];

        $repoMock->shouldReceive('getCompletedOrders')->with(Mockery::type('array'))->andReturn(collect());
        $repoMock->shouldReceive('getSalesOrderItemsQuery')->with(Mockery::type('array'))->andReturn($orderItemsMock);
        $repoMock->shouldReceive('getDetailedSalesReturns')->with(Mockery::type('array'))->andReturn(collect([$salesReturn]));

        $service = new ProfitCalculationService($repoMock);
        $summary = $service->calculateSummary($filters);

        // Only product 10 returned quantity (2) should be counted, not product 20 (5)
        $this->assertEquals(2.0, $summary->returnedQuantity);
        // Only product 10 return amount (2 * 1000 = 2000.00)
        $this->assertEquals('2000.00', $summary->salesReturns);
        // Only product 10 COGS reversed (2 * 500 = 1000.00)
        $this->assertEquals('1000.00', $summary->cogsReversed);
    }
}
