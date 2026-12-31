<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Profit Report</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #333; margin: 0; padding: 20px; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #10b981; padding-bottom: 10px; }
        .header h1 { margin: 0 0 5px 0; color: #065f46; font-size: 20px; }
        .header p { margin: 0; color: #666; font-size: 11px; }
        .kpi-container { width: 100%; margin-bottom: 20px; border-collapse: collapse; }
        .kpi-card { border: 1px solid #e5e7eb; padding: 8px 12px; text-align: center; background-color: #f9fafb; }
        .kpi-title { font-size: 9px; text-transform: uppercase; color: #6b7280; font-weight: bold; }
        .kpi-value { font-size: 13px; font-weight: bold; color: #111827; margin-top: 4px; }
        .kpi-value.positive { color: #059669; }
        .kpi-value.negative { color: #dc2626; }
        table.data-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.data-table th { background-color: #f3f4f6; color: #374151; text-align: left; padding: 6px 8px; border: 1px solid #d1d5db; font-size: 10px; }
        table.data-table td { padding: 6px 8px; border: 1px solid #e5e7eb; font-size: 10px; }
        table.data-table tr:nth-child(even) { background-color: #f9fafb; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .footer { margin-top: 20px; text-align: right; font-size: 9px; color: #9ca3af; }
    </style>
</head>
<body>
    @php
        $currency = \App\Models\Setting::getValue('currency', 'BDT');
        $s = $report->summary;
    @endphp

    <div class="header">
        <h1>Profit & Loss Report</h1>
        <p>Period: {{ $report->filters['date_from'] ?? date('Y-m-d') }} to {{ $report->filters['date_to'] ?? date('Y-m-d') }}</p>
    </div>

    <!-- Summary KPI Table (Accounting Breakdown) -->
    <table class="kpi-container">
        <tr>
            <td class="kpi-card">
                <div class="kpi-title">Gross Sales</div>
                <div class="kpi-value">{{ $pinVerified ? number_format($s->grossSales ?? $s->totalSales, 2) . ' ' . $currency : '***' }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-title">Sales Returns</div>
                <div class="kpi-value" style="color: #be123c;">{{ $pinVerified ? number_format($s->salesReturns ?? 0, 2) . ' ' . $currency : '***' }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-title">Net Sales</div>
                <div class="kpi-value" style="color: #047857;">{{ $pinVerified ? number_format($s->netSales ?? $s->totalSales, 2) . ' ' . $currency : '***' }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-title">Gross COGS</div>
                <div class="kpi-value">{{ $pinVerified ? number_format($s->grossCost ?? $s->totalCost, 2) . ' ' . $currency : '***' }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-title">COGS Reversed</div>
                <div class="kpi-value positive">{{ $pinVerified ? number_format($s->cogsReversed ?? 0, 2) . ' ' . $currency : '***' }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-title">Net COGS</div>
                <div class="kpi-value">{{ $pinVerified ? number_format($s->netCost ?? $s->totalCost, 2) . ' ' . $currency : '***' }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-title">Gross Profit</div>
                <div class="kpi-value {{ $s->grossProfit >= 0 ? 'positive' : 'negative' }}">{{ $pinVerified ? number_format($s->grossProfit, 2) . ' ' . $currency : '***' }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-title">Payment Diff</div>
                <div class="kpi-value" style="color: #b45309;">{{ $pinVerified ? number_format((float)($s->paymentDifferences ?? 0), 2) . ' ' . $currency : '***' }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-title">Expenses</div>
                <div class="kpi-value" style="color: #be123c;">{{ $pinVerified ? number_format((float)($s->operatingExpenses ?? 0), 2) . ' ' . $currency : '***' }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-title">Net Profit</div>
                <div class="kpi-value {{ $s->netProfit >= 0 ? 'positive' : 'negative' }}">{{ $pinVerified ? number_format($s->netProfit, 2) . ' ' . $currency : '***' }}</div>
            </td>
        </tr>
    </table>

    <!-- Returns & Refunds Summary KPI Table -->
    <h3 style="margin-top: 15px; margin-bottom: 5px; color: #be123c; font-size: 13px;">Returns & Refunds Summary</h3>
    <table class="kpi-container">
        <tr>
            <td class="kpi-card">
                <div class="kpi-title">Sales Returns</div>
                <div class="kpi-value" style="color: #be123c;">{{ $pinVerified ? number_format($s->salesReturns ?? 0, 2) . ' ' . $currency : '***' }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-title">Return Qty</div>
                <div class="kpi-value">{{ number_format($s->returnQuantity ?? 0, 2) }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-title">COGS Reversed</div>
                <div class="kpi-value positive">{{ $pinVerified ? number_format($s->cogsReversed ?? 0, 2) . ' ' . $currency : '***' }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-title">Refunded Paid</div>
                <div class="kpi-value" style="color: #1d4ed8;">{{ $pinVerified ? number_format($s->refundedPaid ?? 0, 2) . ' ' . $currency : '***' }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-title">Store Credit</div>
                <div class="kpi-value" style="color: #7e22ce;">{{ $pinVerified ? number_format($s->storeCredit ?? 0, 2) . ' ' . $currency : '***' }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-title">Profit Impact</div>
                <div class="kpi-value {{ ($s->returnProfitImpact ?? 0) < 0 ? 'negative' : 'positive' }}">{{ $pinVerified ? number_format($s->returnProfitImpact ?? 0, 2) . ' ' . $currency : '***' }}</div>
            </td>
        </tr>
    </table>

    <h3 style="margin-top: 20px; margin-bottom: 5px; color: #065f46; font-size: 13px;">Profit Line Item Breakdown</h3>
    <!-- Detailed Profit Table -->
    <table class="data-table">
        <thead>
            <tr>
                <th>Order No</th>
                <th>Product</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Unit Cost</th>
                <th class="text-right">P.Item Disc</th>
                <th class="text-right">P.Ord Disc</th>
                <th class="text-right">Unit Price</th>
                <th class="text-right">Item Disc</th>
                <th class="text-right">Order Disc</th>
                <th class="text-right">Net Sales</th>
                <th class="text-right">Total Cost</th>
                <th class="text-right">Profit</th>
                <th class="text-right">Margin %</th>
            </tr>
        </thead>
        <tbody>
            @forelse($report->items as $item)
                <tr>
                    <td>{{ $item->orderNumber }}</td>
                    <td>{{ $item->productName }}</td>
                    <td class="text-right">{{ $item->quantity }}</td>
                    <td class="text-right">{{ $pinVerified ? number_format($item->unitCost, 2) : '***' }}</td>
                    <td class="text-right">{{ $pinVerified ? number_format($item->purItemDiscount, 2) : '***' }}</td>
                    <td class="text-right">{{ $pinVerified ? number_format($item->purOrderDiscount, 2) : '***' }}</td>
                    <td class="text-right">{{ $pinVerified ? number_format($item->unitPrice, 2) : '***' }}</td>
                    <td class="text-right">{{ $pinVerified ? number_format($item->itemDiscount, 2) : '***' }}</td>
                    <td class="text-right">{{ $pinVerified ? number_format($item->orderDiscount, 2) : '***' }}</td>
                    <td class="text-right">{{ $pinVerified ? number_format($item->netSales, 2) : '***' }}</td>
                    <td class="text-right">{{ $pinVerified ? number_format($item->totalCost, 2) : '***' }}</td>
                    <td class="text-right" style="color: {{ $item->profit >= 0 ? '#059669' : '#dc2626' }}; font-weight: bold;">
                        {{ $pinVerified ? number_format($item->profit, 2) : '***' }}
                    </td>
                    <td class="text-right">{{ $pinVerified ? number_format($item->profitMargin, 2) . '%' : '***' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="13" class="text-center" style="padding: 20px; color: #6b7280;">No sales recorded for this period.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Return & Refund Breakdown Table -->
    <h3 style="margin-top: 20px; margin-bottom: 5px; color: #be123c; font-size: 13px;">Return & Refund Breakdown</h3>
    <table class="data-table">
        <thead>
            <tr style="background-color: #ffe4e6;">
                <th>Return No</th>
                <th>Invoice No</th>
                <th>Customer</th>
                <th>Product</th>
                <th class="text-right">Return Qty</th>
                <th class="text-right">Original Price</th>
                <th class="text-right">Return Disc</th>
                <th class="text-right">Net Return</th>
                <th class="text-right">COGS Reversed</th>
                <th class="text-right">Profit Impact</th>
                <th>Settlement Method</th>
            </tr>
        </thead>
        <tbody>
            @forelse($report->returnItems ?? [] as $rItem)
                <tr>
                    <td style="font-weight: bold; color: #be123c;">{{ $rItem->returnNumber }}</td>
                    <td>{{ $rItem->orderNumber }}</td>
                    <td>{{ $rItem->customerName }}</td>
                    <td>{{ $rItem->productName }}</td>
                    <td class="text-right">{{ number_format($rItem->returnQuantity, 2) }}</td>
                    <td class="text-right">{{ $pinVerified ? number_format($rItem->unitPrice, 2) : '***' }}</td>
                    <td class="text-right">{{ $pinVerified ? number_format($rItem->itemDiscount, 2) : '***' }}</td>
                    <td class="text-right" style="font-weight: bold; color: #be123c;">{{ $pinVerified ? number_format($rItem->netReturn, 2) : '***' }}</td>
                    <td class="text-right" style="font-weight: bold; color: #059669;">{{ $pinVerified ? number_format($rItem->cogsReversed, 2) : '***' }}</td>
                    <td class="text-right" style="font-weight: bold; color: {{ $rItem->profitImpact >= 0 ? '#059669' : '#dc2626' }};">
                        {{ $pinVerified ? number_format($rItem->profitImpact, 2) : '***' }}
                    </td>
                    <td>{{ $rItem->settlementMethod }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" class="text-center" style="padding: 15px; color: #6b7280;">No returns recorded for this period.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Generated on {{ now()->format('Y-m-d H:i:s') }}
    </div>
</body>
</html>
