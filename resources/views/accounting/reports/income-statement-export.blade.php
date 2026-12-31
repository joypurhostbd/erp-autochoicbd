<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Income Statement (Profit & Loss)</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 10px; margin: 15px; color: #333; }
        .header { text-align: center; margin-bottom: 12px; border-bottom: 2px solid #059669; padding-bottom: 10px; }
        .header h1 { margin: 0 0 4px 0; color: #065F46; font-size: 16px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #CBD5E1; padding: 5px 6px; text-align: left; }
        th { background-color: #059669; color: white; font-weight: bold; font-size: 9px; text-transform: uppercase; }
        tr:nth-child(even) { background-color: #F8FAFC; }
        .summary-card { margin-bottom: 12px; padding: 8px; background-color: #ECFDF5; border: 1px solid #A7F3D0; border-radius: 6px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .section-header { background-color: #F1F5F9; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Income Statement (Profit & Loss)</h1>
        <p style="margin: 0; font-size: 11px;"><strong>{{ config('app.name', 'ERP System') }}</strong></p>
        <p style="margin: 2px 0 0 0; font-size: 9px; color: #64748B;">Period: {{ \Carbon\Carbon::parse($dateFrom)->format('M d, Y') }} to {{ \Carbon\Carbon::parse($dateTo)->format('M d, Y') }}</p>
    </div>

    <div class="summary-card">
        <table style="margin-bottom: 0;">
            <tr style="background-color: transparent;">
                <td style="border: none;"><strong>Total Revenue:</strong> {{ number_format($totalRevenue, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Total COGS:</strong> {{ number_format($totalCogs, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Gross Profit:</strong> {{ number_format($grossProfit, 2) }} ({{ number_format($grossProfitMargin, 2) }}%)</td>
                <td style="border: none;"><strong>Net Profit:</strong> {{ number_format($netProfit, 2) }} ({{ number_format($netProfitMargin, 2) }}%)</td>
            </tr>
        </table>
    </div>

    <table>
        <thead>
            <tr>
                <th>Particulars / Category</th>
                <th>Account Code</th>
                <th class="text-right">Amount ({{ $currency ?? 'BDT' }})</th>
            </tr>
        </thead>
        <tbody>
            <!-- Revenue -->
            <tr class="section-header">
                <td colspan="3"><strong>1. REVENUES & OPERATING INFLOWS</strong></td>
            </tr>
            @foreach($revenue as $item)
            <tr>
                <td>{{ $item['account']->name }}</td>
                <td>{{ $item['account']->code ?? '-' }}</td>
                <td class="text-right">{{ number_format($item['amount'], 2) }}</td>
            </tr>
            @endforeach
            @if($revenue->isEmpty() && $salesRevenue > 0)
            <tr>
                <td>Sales Orders (Direct POS / Invoices)</td>
                <td>SALES-DIR</td>
                <td class="text-right">{{ number_format($salesRevenue, 2) }}</td>
            </tr>
            @endif
            <tr style="background-color: #ECFDF5; font-weight: bold;">
                <td colspan="2">TOTAL REVENUE</td>
                <td class="text-right">{{ number_format($totalRevenue, 2) }}</td>
            </tr>

            <!-- COGS -->
            <tr class="section-header">
                <td colspan="3"><strong>2. COST OF GOODS SOLD (COGS)</strong></td>
            </tr>
            @foreach($cogs as $item)
            <tr>
                <td>{{ $item['account']->name }}</td>
                <td>{{ $item['account']->code ?? '-' }}</td>
                <td class="text-right">{{ number_format($item['amount'], 2) }}</td>
            </tr>
            @endforeach
            @if($cogs->isEmpty())
                @if($salesCogs > 0)
                <tr>
                    <td>Cost of Sold Items (COGS)</td>
                    <td>SO-COGS</td>
                    <td class="text-right">{{ number_format($salesCogs, 2) }}</td>
                </tr>
                @elseif($purchaseCosts > 0)
                <tr>
                    <td>Purchase Orders Direct Cost</td>
                    <td>PO-COST</td>
                    <td class="text-right">{{ number_format($purchaseCosts, 2) }}</td>
                </tr>
                @endif
            @endif
            <tr style="background-color: #FEF3C7; font-weight: bold;">
                <td colspan="2">TOTAL COGS</td>
                <td class="text-right">{{ number_format($totalCogs, 2) }}</td>
            </tr>

            <!-- Gross Profit -->
            <tr style="background-color: #EFF6FF; font-weight: bold; font-size: 11px;">
                <td colspan="2">GROSS PROFIT (Margin: {{ number_format($grossProfitMargin, 2) }}%)</td>
                <td class="text-right">{{ number_format($grossProfit, 2) }}</td>
            </tr>

            <!-- Operating Expenses -->
            <tr class="section-header">
                <td colspan="3"><strong>3. OPERATING EXPENSES</strong></td>
            </tr>
            @foreach($expenses as $item)
            <tr>
                <td>{{ $item['account']->name }}</td>
                <td>{{ $item['account']->code ?? '-' }}</td>
                <td class="text-right">{{ number_format($item['amount'], 2) }}</td>
            </tr>
            @endforeach
            <tr style="background-color: #F1F5F9; font-weight: bold;">
                <td colspan="2">TOTAL OPERATING EXPENSES</td>
                <td class="text-right">{{ number_format($totalExpenses, 2) }}</td>
            </tr>

            <!-- Net Profit -->
            <tr style="background-color: #DCFCE7; font-weight: bold; font-size: 12px;">
                <td colspan="2">NET PROFIT / (LOSS) (Margin: {{ number_format($netProfitMargin, 2) }}%)</td>
                <td class="text-right">{{ number_format($netProfit, 2) }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
