<?php

namespace App\Modules\Reports\Dtos;

class ProfitSummaryDTO
{
    public function __construct(
        public string $grossSales,
        public string $salesReturns,
        public string $netSales,
        public string $grossCost,
        public string $cogsReversed,
        public string $netCost,
        public string $grossProfit,
        public string $totalDiscount,
        public string $couponDiscount,
        public string $roundOff,
        public string $netProfit,
        public int $totalOrders,
        public float $soldQuantity,
        public float $returnedQuantity = 0.0,
        public float $profitMargin = 0.0,
        public string $refundedPaid = '0.00',
        public string $storeCredit = '0.00',
        public string $returnProfitImpact = '0.00',
        public string $totalSales = '0.00',
        public string $totalCost = '0.00',
        public string $paymentDifferences = '0.00',
        public string $operatingExpenses = '0.00',
        public string $salesMargin = '0.00',
        public string $commissionsExpenses = '0.00',
        public string $overheadExpenses = '0.00',
        public string $salariesExpenses = '0.00',
        public string $operatingNetProfit = '0.00',
        public bool $salariesIncluded = false,
        public string $invoicedSales = '0.00',
        public string $adjustDue = '0.00'
    ) {}

    public static function fromArray(array $data): self
    {
        $grossSales = (float) ($data['gross_sales'] ?? $data['total_sales'] ?? 0);
        $totalDiscount = (float) ($data['total_discount'] ?? 0);
        $invoicedSales = (float) ($data['invoiced_sales'] ?? max(0, $grossSales - $totalDiscount));
        $salesReturns = (float) ($data['sales_returns'] ?? 0);
        $netSales = (float) ($data['net_sales'] ?? max(0, $invoicedSales - $salesReturns));

        $grossCost = (float) ($data['gross_cost'] ?? $data['total_cost'] ?? 0);
        $cogsReversed = (float) ($data['cogs_reversed'] ?? 0);
        $netCost = (float) ($data['net_cost'] ?? max(0, $grossCost - $cogsReversed));

        $grossProfit = (float) ($data['gross_profit'] ?? ($netSales - $netCost));
        $paymentDifferences = (float) ($data['payment_differences'] ?? $data['payment_difference'] ?? 0);
        $operatingExpenses = (float) ($data['operating_expenses'] ?? $data['expenses'] ?? 0);

        $commissionsExpenses = (float) ($data['commissions_expenses'] ?? 0);
        $overheadExpenses = (float) ($data['overhead_expenses'] ?? 0);
        $salariesExpenses = (float) ($data['salaries_expenses'] ?? 0);
        $salariesIncluded = (bool) ($data['salaries_included'] ?? false);

        $salesMargin = (float) ($data['sales_margin'] ?? ($grossProfit - $paymentDifferences - $commissionsExpenses));
        $operatingNetProfit = (float) ($data['operating_net_profit'] ?? ($salesMargin - $overheadExpenses - $salariesExpenses));

        $netProfit = (float) ($data['net_profit'] ?? ($salariesIncluded ? $operatingNetProfit : ($salesMargin - $overheadExpenses)));
        $margin = $netSales > 0 ? round(($netProfit / $netSales) * 100, 2) : 0.0;

        return new self(
            grossSales: number_format($grossSales, 2, '.', ''),
            salesReturns: number_format($salesReturns, 2, '.', ''),
            netSales: number_format($netSales, 2, '.', ''),
            grossCost: number_format($grossCost, 2, '.', ''),
            cogsReversed: number_format($cogsReversed, 2, '.', ''),
            netCost: number_format($netCost, 2, '.', ''),
            grossProfit: number_format($grossProfit, 2, '.', ''),
            totalDiscount: number_format((float) ($data['total_discount'] ?? 0), 2, '.', ''),
            couponDiscount: number_format((float) ($data['coupon_discount'] ?? 0), 2, '.', ''),
            roundOff: number_format((float) ($data['round_off'] ?? 0), 2, '.', ''),
            netProfit: number_format($netProfit, 2, '.', ''),
            totalOrders: (int) ($data['total_orders'] ?? 0),
            soldQuantity: round((float) ($data['sold_quantity'] ?? 0), 2),
            returnedQuantity: round((float) ($data['returned_quantity'] ?? $data['return_quantity'] ?? 0), 2),
            profitMargin: $margin,
            refundedPaid: number_format((float) ($data['refunded_paid'] ?? 0), 2, '.', ''),
            storeCredit: number_format((float) ($data['store_credit'] ?? 0), 2, '.', ''),
            returnProfitImpact: number_format((float) ($data['return_profit_impact'] ?? 0), 2, '.', ''),
            totalSales: number_format($netSales, 2, '.', ''),
            totalCost: number_format($netCost, 2, '.', ''),
            paymentDifferences: number_format($paymentDifferences, 2, '.', ''),
            operatingExpenses: number_format($operatingExpenses, 2, '.', ''),
            salesMargin: number_format($salesMargin, 2, '.', ''),
            commissionsExpenses: number_format($commissionsExpenses, 2, '.', ''),
            overheadExpenses: number_format($overheadExpenses, 2, '.', ''),
            salariesExpenses: number_format($salariesExpenses, 2, '.', ''),
            operatingNetProfit: number_format($operatingNetProfit, 2, '.', ''),
            salariesIncluded: $salariesIncluded,
            invoicedSales: number_format($invoicedSales, 2, '.', ''),
            adjustDue: number_format((float) ($data['adjust_due'] ?? 0), 2, '.', '')
        );
    }

    public function toArray(): array
    {
        return [
            'gross_sales' => $this->grossSales,
            'sales_returns' => $this->salesReturns,
            'invoiced_sales' => $this->invoicedSales,
            'net_sales' => $this->netSales,
            'gross_cost' => $this->grossCost,
            'cogs_reversed' => $this->cogsReversed,
            'net_cost' => $this->netCost,
            'gross_profit' => $this->grossProfit,
            'payment_differences' => $this->paymentDifferences,
            'operating_expenses' => $this->operatingExpenses,
            'sales_margin' => $this->salesMargin,
            'commissions_expenses' => $this->commissionsExpenses,
            'overhead_expenses' => $this->overheadExpenses,
            'salaries_expenses' => $this->salariesExpenses,
            'operating_net_profit' => $this->operatingNetProfit,
            'salaries_included' => $this->salariesIncluded,
            'total_discount' => $this->totalDiscount,
            'coupon_discount' => $this->couponDiscount,
            'round_off' => $this->roundOff,
            'net_profit' => $this->netProfit,
            'total_orders' => $this->totalOrders,
            'sold_quantity' => $this->soldQuantity,
            'returned_quantity' => $this->returnedQuantity,
            'return_quantity' => $this->returnedQuantity,
            'profit_margin' => $this->profitMargin,
            'refunded_paid' => $this->refundedPaid,
            'store_credit' => $this->storeCredit,
            'adjust_due' => $this->adjustDue,
            'return_profit_impact' => $this->returnProfitImpact,
            'total_sales' => $this->netSales,
            'total_cost' => $this->netCost,
        ];
    }

    /**
     * Backward-compatible accessor for consumers that need float values.
     * Returns all monetary values as floats — use only at display/API boundaries.
     */
    public function toFloatArray(): array
    {
        return [
            'gross_sales' => (float) $this->grossSales,
            'sales_returns' => (float) $this->salesReturns,
            'invoiced_sales' => (float) $this->invoicedSales,
            'net_sales' => (float) $this->netSales,
            'gross_cost' => (float) $this->grossCost,
            'cogs_reversed' => (float) $this->cogsReversed,
            'net_cost' => (float) $this->netCost,
            'gross_profit' => (float) $this->grossProfit,
            'payment_differences' => (float) $this->paymentDifferences,
            'operating_expenses' => (float) $this->operatingExpenses,
            'sales_margin' => (float) $this->salesMargin,
            'commissions_expenses' => (float) $this->commissionsExpenses,
            'overhead_expenses' => (float) $this->overheadExpenses,
            'salaries_expenses' => (float) $this->salariesExpenses,
            'operating_net_profit' => (float) $this->operatingNetProfit,
            'salaries_included' => $this->salariesIncluded,
            'total_discount' => (float) $this->totalDiscount,
            'coupon_discount' => (float) $this->couponDiscount,
            'round_off' => (float) $this->roundOff,
            'net_profit' => (float) $this->netProfit,
            'total_orders' => $this->totalOrders,
            'sold_quantity' => $this->soldQuantity,
            'returned_quantity' => $this->returnedQuantity,
            'profit_margin' => $this->profitMargin,
            'refunded_paid' => (float) $this->refundedPaid,
            'store_credit' => (float) $this->storeCredit,
            'adjust_due' => (float) $this->adjustDue,
            'return_profit_impact' => (float) $this->returnProfitImpact,
            'total_sales' => (float) $this->totalSales,
            'total_cost' => (float) $this->totalCost,
        ];
    }
}
