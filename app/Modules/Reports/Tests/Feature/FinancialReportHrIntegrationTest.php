<?php

namespace App\Modules\Reports\Tests\Feature;

use App\Modules\Reports\Contracts\ProfitRepositoryInterface;
use App\Modules\Reports\Dtos\ProfitSummaryDTO;
use App\Modules\Sales\Services\ProfitCalculationService;
use Mockery;
use Tests\TestCase;

class FinancialReportHrIntegrationTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_profit_summary_dto_calculates_2_tier_metrics_correctly(): void
    {
        $dto = ProfitSummaryDTO::fromArray([
            'gross_sales' => 10000,
            'sales_returns' => 0,
            'net_sales' => 10000,
            'gross_cost' => 6000,
            'cogs_reversed' => 0,
            'net_cost' => 6000,
            'gross_profit' => 4000,
            'payment_differences' => 100,
            'commissions_expenses' => 400,
            'overhead_expenses' => 500,
            'salaries_expenses' => 1500,
            'salaries_included' => false,
        ]);

        // Sales Margin (Trading Margin): 4000 - 100 - 400 = 3500
        $this->assertEquals('3500.00', $dto->salesMargin);
        // Operating Net Profit: 3500 - 500 - 1500 = 1500
        $this->assertEquals('1500.00', $dto->operatingNetProfit);
        // On daily (salaries not included): net_profit = 3500 - 500 = 3000
        $this->assertEquals('3000.00', $dto->netProfit);
        $this->assertEquals('400.00', $dto->commissionsExpenses);
        $this->assertEquals('500.00', $dto->overheadExpenses);
        $this->assertEquals('1500.00', $dto->salariesExpenses);
        $this->assertFalse($dto->salariesIncluded);

        // When salaries are included (e.g. This Month)
        $dtoMonthly = ProfitSummaryDTO::fromArray([
            'gross_sales' => 10000,
            'gross_cost' => 6000,
            'gross_profit' => 4000,
            'payment_differences' => 100,
            'commissions_expenses' => 400,
            'overhead_expenses' => 500,
            'salaries_expenses' => 1500,
            'salaries_included' => true,
        ]);

        $this->assertEquals('1500.00', $dtoMonthly->netProfit);
        $this->assertTrue($dtoMonthly->salariesIncluded);
    }

    protected function createMockService(): ProfitCalculationService
    {
        $queryMock = Mockery::mock();
        $queryMock->shouldReceive('get')->andReturn(collect());

        $repoMock = Mockery::mock(ProfitRepositoryInterface::class);
        $repoMock->shouldReceive('getCompletedOrders')->andReturn(collect());
        $repoMock->shouldReceive('getSalesOrderItemsQuery')->andReturn($queryMock);
        $repoMock->shouldReceive('getDetailedSalesReturns')->andReturn(collect());

        return new ProfitCalculationService($repoMock);
    }

    public function test_daily_profit_excludes_salaries_on_daily_period(): void
    {
        $service = $this->createMockService();

        $summary = $service->calculateSummary([
            'period' => 'daily',
            'date_from' => '2026-09-07',
            'date_to' => '2026-09-07',
        ]);

        $this->assertFalse($summary->salariesIncluded);
    }

    public function test_monthly_profit_includes_salaries_on_monthly_period(): void
    {
        $service = $this->createMockService();

        $summary = $service->calculateSummary([
            'period' => 'monthly',
            'date_from' => '2026-09-01',
            'date_to' => '2026-09-30',
        ]);

        $this->assertTrue($summary->salariesIncluded);
    }

    public function test_custom_period_respects_include_salaries_flag(): void
    {
        $service = $this->createMockService();

        // Explicitly true
        $summaryTrue = $service->calculateSummary([
            'period' => 'custom',
            'date_from' => '2026-09-01',
            'date_to' => '2026-09-05',
            'include_salaries' => true,
        ]);
        $this->assertTrue($summaryTrue->salariesIncluded);

        // Explicitly false
        $summaryFalse = $service->calculateSummary([
            'period' => 'custom',
            'date_from' => '2026-09-01',
            'date_to' => '2026-09-30',
            'include_salaries' => false,
        ]);
        $this->assertFalse($summaryFalse->salariesIncluded);
    }

    public function test_salesperson_filter_zeros_out_general_overhead_and_salaries(): void
    {
        $service = $this->createMockService();

        $summary = $service->calculateSummary([
            'period' => 'monthly',
            'date_from' => '2026-09-01',
            'date_to' => '2026-09-30',
            'salesperson_id' => 99999,
        ]);

        // General store overhead and other staff salaries must be 0 for an individual rep's margin
        $this->assertEquals('0.00', $summary->overheadExpenses);
        $this->assertEquals('0.00', $summary->salariesExpenses);
        $this->assertFalse($summary->salariesIncluded);
    }
}
