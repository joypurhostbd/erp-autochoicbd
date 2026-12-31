<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Income & Profit Report</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 10px;
            line-height: 1.4;
            color: #333;
            padding: 8px;
            background: #fff;
        }
        @page {
            margin: 0.8cm;
            size: A4 landscape;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .header {
            border-bottom: 2px solid #333;
            padding-bottom: 15px;
            margin-bottom: 15px;
        }
        .header h1 {
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 5px;
            color: #059669;
        }
        .header-info {
            display: table;
            width: 100%;
            margin-top: 10px;
        }
        .header-info-row {
            display: table-row;
        }
        .header-info-cell {
            display: table-cell;
            width: 50%;
            padding-right: 20px;
            vertical-align: top;
        }
        .summary {
            display: table;
            width: 100%;
            margin-bottom: 15px;
        }
        .summary-row {
            display: table-row;
        }
        .summary-cell {
            display: table-cell;
            width: 20%;
            padding: 10px;
            background: #f5f5f5;
            border: 1px solid #ddd;
            vertical-align: top;
        }
        .summary-label {
            font-size: 10px;
            color: #666;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        .summary-value {
            font-size: 16px;
            font-weight: bold;
            color: #333;
        }
        .breakdown {
            background: #f9fafb;
            border: 1px solid #ddd;
            padding: 15px;
            margin-bottom: 15px;
        }
        .breakdown h2 {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 10px;
            color: #333;
        }
        .breakdown-row {
            display: table;
            width: 100%;
            margin-bottom: 5px;
        }
        .breakdown-item {
            display: table-row;
        }
        .breakdown-label {
            display: table-cell;
            padding: 5px 10px;
            width: 70%;
        }
        .breakdown-value {
            display: table-cell;
            padding: 5px 10px;
            text-align: right;
            font-weight: bold;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            margin-top: 0;
            page-break-inside: auto;
            table-layout: fixed;
        }
        th, td {
            padding: 5px 4px;
            text-align: left;
            border: 1px solid #ddd;
            word-wrap: break-word;
            overflow: hidden;
            font-size: 8px;
        }
        th {
            background-color: #f5f5f5;
            font-weight: bold;
            font-size: 8px;
            text-transform: uppercase;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .text-green {
            color: #059669;
        }
        .text-red {
            color: #dc2626;
        }
        .text-amber {
            color: #d97706;
        }
        .footer {
            margin-top: 15px;
            padding-top: 10px;
            border-top: 1px solid #ddd;
            text-align: center;
            font-size: 8px;
            color: #666;
        }
        .total-row {
            background-color: #fff3e0;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>INCOME & PROFIT REPORT</h1>
            <div class="header-info">
                <div class="header-info-row">
                    <div class="header-info-cell">
                        <strong>Generated:</strong> {{ now()->format('F d, Y h:i A') }}<br>
                        <strong>Tenant:</strong> {{ tenant('id') ?? 'N/A' }}
                    </div>
                    <div class="header-info-cell">
                        <strong>Period:</strong> {{ \Carbon\Carbon::parse($filters['date_from'])->format('M d, Y') }} - {{ \Carbon\Carbon::parse($filters['date_to'])->format('M d, Y') }}<br>
                        @if($filters['warehouse_name'])
                            <strong>Warehouse:</strong> {{ $filters['warehouse_name'] }}<br>
                        @endif
                        @if($filters['customer_name'])
                            <strong>Customer:</strong> {{ $filters['customer_name'] }}
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="summary">
            <div class="summary-row">
                <div class="summary-cell">
                    <div class="summary-label">Total Revenue</div>
                    <div class="summary-value">{{ ($pinVerified ?? false) ? number_format($totalRevenue, 2) . ' ' . ($storeCurrency ?? 'BDT') : '***' }}</div>
                </div>
                <div class="summary-cell">
                    <div class="summary-label">Gross Profit</div>
                    <div class="summary-value text-green">{{ ($pinVerified ?? false) ? number_format($totalProfit, 2) . ' ' . ($storeCurrency ?? 'BDT') : '***' }}</div>
                </div>
                <div class="summary-cell">
                    <div class="summary-label">Expenses</div>
                    <div class="summary-value text-red">{{ ($pinVerified ?? false) ? number_format($expenses, 2) . ' ' . ($storeCurrency ?? 'BDT') : '***' }}</div>
                </div>
                <div class="summary-cell">
                    <div class="summary-label">Payment Differences</div>
                    <div class="summary-value text-amber">{{ ($pinVerified ?? false) ? number_format($periodPaymentDiff ?? 0, 2) . ' ' . ($storeCurrency ?? 'BDT') : '***' }}</div>
                </div>
                <div class="summary-cell">
                    <div class="summary-label">Net {{ $netProfit >= 0 ? 'Profit' : 'Loss' }}</div>
                    <div class="summary-value {{ $netProfit >= 0 ? 'text-green' : 'text-red' }}">{{ ($pinVerified ?? false) ? number_format($netProfit, 2) . ' ' . ($storeCurrency ?? 'BDT') : '***' }}</div>
                </div>
            </div>
        </div>

        <div class="breakdown">
            <h2>PROFIT & LOSS BREAKDOWN</h2>
            <div class="breakdown-row">
                <div class="breakdown-item">
                    <div class="breakdown-label">Total Revenue (Sales)</div>
                    <div class="breakdown-value">{{ ($pinVerified ?? false) ? number_format($totalRevenue, 2) . ' ' . ($storeCurrency ?? 'BDT') : '***' }}</div>
                </div>
            </div>
            <div class="breakdown-row">
                <div class="breakdown-item">
                    <div class="breakdown-label">Cost of Goods Sold (COGS)</div>
                    <div class="breakdown-value text-red">{{ ($pinVerified ?? false) ? '-' . number_format($totalCOGS, 2) . ' ' . ($storeCurrency ?? 'BDT') : '***' }}</div>
                </div>
            </div>
            <div class="breakdown-row">
                <div class="breakdown-item">
                    <div class="breakdown-label">Gross Profit</div>
                    <div class="breakdown-value text-green">{{ ($pinVerified ?? false) ? number_format($totalProfit, 2) . ' ' . ($storeCurrency ?? 'BDT') . ' (' . number_format($profitMargin, 1) . '%)' : '***' }}</div>
                </div>
            </div>
            <div class="breakdown-row">
                <div class="breakdown-item">
                    <div class="breakdown-label">Operating Expenses</div>
                    <div class="breakdown-value text-red">{{ ($pinVerified ?? false) ? '-' . number_format($expenses, 2) . ' ' . ($storeCurrency ?? 'BDT') : '***' }}</div>
                </div>
            </div>
            <div class="breakdown-row">
                <div class="breakdown-item">
                    <div class="breakdown-label">Payment Differences (Settlements)</div>
                    <div class="breakdown-value text-amber">{{ ($pinVerified ?? false) ? '-' . number_format($periodPaymentDiff ?? 0, 2) . ' ' . ($storeCurrency ?? 'BDT') : '***' }}</div>
                </div>
            </div>
            <div class="breakdown-row" style="background: #fff; padding: 8px; margin-top: 5px; border-top: 2px solid #333;">
                <div class="breakdown-item">
                    <div class="breakdown-label" style="font-size: 12px; font-weight: bold;">Net {{ $netProfit >= 0 ? 'Profit' : 'Loss' }}</div>
                    <div class="breakdown-value {{ $netProfit >= 0 ? 'text-green' : 'text-red' }}" style="font-size: 14px;">{{ ($pinVerified ?? false) ? number_format($netProfit, 2) . ' ' . ($storeCurrency ?? 'BDT') . ' (' . number_format($netProfitMargin, 1) . '%)' : '***' }}</div>
                </div>
            </div>
        </div>

        <div class="breakdown" style="background: #f3e8ff; border-color: #9333ea;">
            <h2 style="color: #9333ea;">CAPITAL AMOUNTS (INVESTMENTS)</h2>
            <div class="breakdown-row">
                <div class="breakdown-item">
                    <div class="breakdown-label">Period Capital Amounts</div>
                    <div class="breakdown-value" style="color: #9333ea; font-weight: bold;">{{ ($pinVerified ?? false) ? number_format($capitalAmounts ?? 0, 2) . ' ' . ($storeCurrency ?? 'BDT') : '***' }}</div>
                </div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 10%;">Order #</th>
                    <th style="width: 15%;">Customer</th>
                    <th style="width: 12%;">Warehouse</th>
                    <th style="width: 10%;">Date</th>
                    <th style="width: 12%;" class="text-right">Revenue ({{ $storeCurrency ?? 'BDT' }})</th>
                    <th style="width: 12%;" class="text-right">COGS ({{ $storeCurrency ?? 'BDT' }})</th>
                    <th style="width: 12%;" class="text-right">Profit ({{ $storeCurrency ?? 'BDT' }})</th>
                    <th style="width: 7%;" class="text-right">Margin %</th>
                </tr>
            </thead>
            <tbody>
                @forelse($salesOrders as $order)
                    @php
                        $orderRealized = \App\Modules\Sales\Services\SalesRevenueService::realizedAmountsForOrder($order);
                        $orderRevenue = $orderRealized['gross_revenue'];
                        $orderCOGS = $orderRealized['cogs'];
                        $orderProfit = $orderRealized['profit'];
                        $orderProfitMargin = $orderRealized['margin'];
                        $orderSettlement = (float) ($order->payments ? $order->payments->where('status', 'completed')->sum('settlement_adjustment') : 0);
                    @endphp
                    <tr>
                        <td>{{ $order->order_number }}</td>
                        <td>{{ $order->customer->name ?? 'Walk-in' }}</td>
                        <td>{{ $order->warehouse->name ?? 'N/A' }}</td>
                        <td>{{ $order->order_date->format('Y-m-d') }}</td>
                        <td class="text-right">
                            @if($pinVerified ?? false)
                                {{ number_format($orderRevenue, 2) }}
                                @if($orderSettlement > 0)
                                    <br><span class="text-amber" style="font-size: 7px;">(Settled -{{ number_format($orderSettlement, 2) }})</span>
                                @endif
                            @else
                                ***
                                @if($orderSettlement > 0)
                                    <br><span class="text-amber" style="font-size: 7px;">(Settled)</span>
                                @endif
                            @endif
                        </td>
                        <td class="text-right text-red">{{ ($pinVerified ?? false) ? number_format($orderCOGS, 2) : '***' }}</td>
                        <td class="text-right {{ ($pinVerified ?? false) ? ($orderProfit >= 0 ? 'text-green' : 'text-red') : '' }}">{{ ($pinVerified ?? false) ? number_format($orderProfit, 2) : '***' }}</td>
                        <td class="text-right">{{ ($pinVerified ?? false) ? number_format($orderProfitMargin, 1) . '%' : '***' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center" style="padding: 20px;">
                            No sales orders found for the selected filters.
                        </td>
                    </tr>
                @endforelse
                @if($salesOrders->count() > 0)
                    <tr class="total-row">
                        <td colspan="4" class="text-right" style="font-weight: bold;">TOTAL:</td>
                        <td class="text-right" style="font-weight: bold;">{{ ($pinVerified ?? false) ? number_format($totalRevenue, 2) . ' ' . ($storeCurrency ?? 'BDT') : '***' }}</td>
                        <td class="text-right" style="font-weight: bold;">{{ ($pinVerified ?? false) ? number_format($totalCOGS, 2) . ' ' . ($storeCurrency ?? 'BDT') : '***' }}</td>
                        <td class="text-right {{ ($pinVerified ?? false) ? ($totalProfit >= 0 ? 'text-green' : 'text-red') : '' }}" style="font-weight: bold;">{{ ($pinVerified ?? false) ? number_format($totalProfit, 2) . ' ' . ($storeCurrency ?? 'BDT') : '***' }}</td>
                        <td class="text-right" style="font-weight: bold;">{{ ($pinVerified ?? false) ? number_format($profitMargin, 1) . '%' : '***' }}</td>
                    </tr>
                @endif
            </tbody>
        </table>

        <div class="footer">
            <p><strong>{{ config('app.name', 'POS System') }}</strong> - Income & Profit Report</p>
            <p>Generated on {{ now()->format('F d, Y h:i A') }} | Page 1</p>
        </div>
    </div>
</body>
</html>
