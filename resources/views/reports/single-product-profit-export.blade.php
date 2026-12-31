<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Single Product Profit Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 10px;
            margin: 15px;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 15px;
            border-bottom: 2px solid #059669;
            padding-bottom: 12px;
        }
        .header h1 {
            margin: 0 0 4px 0;
            color: #065F46;
            font-size: 18px;
        }
        .filters {
            margin-bottom: 15px;
            padding: 8px 12px;
            background-color: #ECFDF5;
            border: 1px solid #A7F3D0;
            border-radius: 6px;
            font-size: 10px;
        }
        .filters p {
            margin: 2px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        th, td {
            border: 1px solid #CBD5E1;
            padding: 5px 7px;
            text-align: left;
        }
        th {
            background-color: #059669;
            color: white;
            font-weight: bold;
            font-size: 9px;
            text-transform: uppercase;
        }
        tr:nth-child(even) {
            background-color: #F8FAFC;
        }
        .summary-card {
            margin-bottom: 15px;
            padding: 10px;
            background-color: #ECFDF5;
            border: 1px solid #A7F3D0;
            border-radius: 6px;
        }
        .text-right {
            text-align: right;
        }
        .text-bold {
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Single Product Profit Audit Report</h1>
        <p style="margin: 0; font-size: 11px;"><strong>{{ config('app.name', 'POS System') }}</strong></p>
        <p style="margin: 2px 0 0 0; font-size: 9px; color: #64748B;">Generated on {{ date('F d, Y h:i A') }}</p>
    </div>

    <div class="filters">
        <p><strong>Period:</strong> {{ ucfirst($period) }} ({{ \Carbon\Carbon::parse($dateFrom)->format('M d, Y') }} — {{ \Carbon\Carbon::parse($dateTo)->format('M d, Y') }})</p>
    </div>

    <div class="summary-card">
        <table style="margin-bottom: 0;">
            <tr style="background-color: transparent;">
                <td style="border: none;"><strong>Total Revenue:</strong> {{ number_format($totalRevenue, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Total COGS:</strong> {{ number_format($totalCogs, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Total Profit:</strong> {{ number_format($totalProfit, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Profit Margin:</strong> {{ number_format($profitMargin, 2) }}%</td>
                <td style="border: none;"><strong>Qty Sold:</strong> {{ number_format($totalQuantity, 2) }} units</td>
                <td style="border: none;"><strong>Sale Lines:</strong> {{ number_format($totalSaleLines) }}</td>
            </tr>
        </table>
    </div>

    <table>
        <thead>
            <tr>
                <th>Product Name</th>
                <th>SKU</th>
                <th>Category</th>
                <th class="text-right">Qty Sold</th>
                <th class="text-right">Sale Lines</th>
                <th class="text-right">Revenue ({{ $currency ?? 'BDT' }})</th>
                <th class="text-right">COGS ({{ $currency ?? 'BDT' }})</th>
                <th class="text-right">Profit ({{ $currency ?? 'BDT' }})</th>
                <th class="text-right">Avg / Sale</th>
                <th class="text-right">Margin</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $row)
            <tr>
                <td>{{ $row->product_name }}</td>
                <td>{{ $row->sku }}</td>
                <td>{{ $row->category_name ?? 'N/A' }}</td>
                <td class="text-right">{{ number_format($row->total_quantity_sold, 2) }}</td>
                <td class="text-right">{{ number_format($row->sale_count) }}</td>
                <td class="text-right">{{ number_format($row->total_revenue, 2) }}</td>
                <td class="text-right">{{ number_format($row->total_cogs, 2) }}</td>
                <td class="text-right">{{ number_format($row->total_profit, 2) }}</td>
                <td class="text-right">{{ number_format((float)($row->avg_profit_per_sale ?? 0), 2) }}</td>
                <td class="text-right">{{ number_format((float)($row->profit_margin ?? 0), 1) }}%</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="text-bold" style="background-color: #E2E8F0;">
                <td colspan="3">Grand Total</td>
                <td class="text-right">{{ number_format($totalQuantity, 2) }}</td>
                <td class="text-right">{{ number_format($totalSaleLines) }}</td>
                <td class="text-right">{{ number_format($totalRevenue, 2) }}</td>
                <td class="text-right">{{ number_format($totalCogs, 2) }}</td>
                <td class="text-right">{{ number_format($totalProfit, 2) }}</td>
                <td class="text-right">-</td>
                <td class="text-right">{{ number_format($profitMargin, 1) }}%</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
