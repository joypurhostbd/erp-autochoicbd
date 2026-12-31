<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Product Performance Report</title>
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
            border-bottom: 2px solid #7C3AED;
            padding-bottom: 12px;
        }
        .header h1 {
            margin: 0 0 4px 0;
            color: #5B21B6;
            font-size: 18px;
        }
        .filters {
            margin-bottom: 15px;
            padding: 8px 12px;
            background-color: #F5F3FF;
            border: 1px solid #DDD6FE;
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
            background-color: #6D28D9;
            color: white;
            font-weight: bold;
            font-size: 9px;
            text-transform: uppercase;
        }
        tr:nth-child(even) {
            background-color: #F8FAFC;
        }
        .summary-box {
            margin-bottom: 15px;
            padding: 10px;
            background-color: #F8FAFC;
            border: 1px solid #E2E8F0;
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
        <h1>Product Performance & Ranking Report</h1>
        <p style="margin: 0; font-size: 11px;"><strong>{{ config('app.name', 'POS System') }}</strong></p>
        <p style="margin: 2px 0 0 0; font-size: 9px; color: #64748B;">Generated on {{ date('F d, Y h:i A') }}</p>
    </div>

    <div class="filters">
        <p><strong>Period:</strong> {{ ucfirst($period) }} ({{ \Carbon\Carbon::parse($dateFrom)->format('M d, Y') }} — {{ \Carbon\Carbon::parse($dateTo)->format('M d, Y') }}) | <strong>Ranked By:</strong> {{ ucfirst($sortBy) }} ({{ strtoupper($direction) }})</p>
    </div>

    <div class="summary-box">
        <table style="margin-bottom: 0;">
            <tr style="background-color: transparent;">
                <td style="border: none;"><strong>Total Revenue:</strong> {{ number_format($totalRevenue, 2) }} {{ $currency }}</td>
                <td style="border: none;"><strong>Total COGS:</strong> {{ number_format($totalCOGS, 2) }} {{ $currency }}</td>
                <td style="border: none;"><strong>Total Gross Profit:</strong> {{ number_format($totalProfit, 2) }} {{ $currency }}</td>
                <td style="border: none;"><strong>Avg Profit Margin:</strong> {{ number_format($profitMargin, 2) }}%</td>
                <td style="border: none;"><strong>Quantity Sold:</strong> {{ number_format($totalQuantity, 2) }} units</td>
                <td style="border: none;"><strong>Unique Items:</strong> {{ $totalProducts }} SKUs</td>
            </tr>
        </table>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 30px;">#</th>
                <th>Product Name</th>
                <th>SKU</th>
                <th>Category</th>
                <th class="text-right">Stock</th>
                <th class="text-right">Qty Sold</th>
                <th class="text-right">Revenue ({{ $currency }})</th>
                <th class="text-right">COGS ({{ $currency }})</th>
                <th class="text-right">Profit ({{ $currency }})</th>
                <th class="text-right">Margin</th>
                <th class="text-right">Avg Price</th>
                <th class="text-right">Orders</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $rank => $item)
            <tr>
                <td><strong>{{ $rank + 1 }}</strong></td>
                <td>{{ $item->product_name }}</td>
                <td>{{ $item->sku }}</td>
                <td>{{ $item->category_name ?? 'N/A' }}</td>
                <td class="text-right">{{ number_format($item->current_stock ?? 0) }}</td>
                <td class="text-right">{{ number_format($item->total_quantity_sold, 2) }}</td>
                <td class="text-right">{{ number_format($item->total_revenue, 2) }}</td>
                <td class="text-right">{{ number_format($item->total_cogs, 2) }}</td>
                <td class="text-right">{{ number_format($item->total_profit, 2) }}</td>
                <td class="text-right">{{ number_format((float)($item->profit_margin ?? 0), 1) }}%</td>
                <td class="text-right">{{ number_format((float)($item->avg_selling_price ?? 0), 2) }}</td>
                <td class="text-right">{{ number_format($item->times_sold) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="text-bold" style="background-color: #E2E8F0;">
                <td colspan="5">Grand Total</td>
                <td class="text-right">{{ number_format($totalQuantity, 2) }}</td>
                <td class="text-right">{{ number_format($totalRevenue, 2) }}</td>
                <td class="text-right">{{ number_format($totalCOGS, 2) }}</td>
                <td class="text-right">{{ number_format($totalProfit, 2) }}</td>
                <td class="text-right">{{ number_format($profitMargin, 2) }}%</td>
                <td class="text-right">-</td>
                <td class="text-right">{{ number_format($totalOrders) }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
