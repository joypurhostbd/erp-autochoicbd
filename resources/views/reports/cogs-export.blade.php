<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Cost of Goods Sold (COGS) Report</title>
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
            border-bottom: 2px solid #E11D48;
            padding-bottom: 12px;
        }
        .header h1 {
            margin: 0 0 4px 0;
            color: #9F1239;
            font-size: 18px;
        }
        .filters {
            margin-bottom: 15px;
            padding: 8px 12px;
            background-color: #FFE4E6;
            border: 1px solid #FDA4AF;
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
            background-color: #E11D48;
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
            background-color: #FFE4E6;
            border: 1px solid #FDA4AF;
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
        <h1>Cost of Goods Sold (COGS) & Margin Audit Report</h1>
        <p style="margin: 0; font-size: 11px;"><strong>{{ config('app.name', 'POS System') }}</strong></p>
        <p style="margin: 2px 0 0 0; font-size: 9px; color: #64748B;">Generated on {{ date('F d, Y h:i A') }}</p>
    </div>

    <div class="filters">
        <p><strong>Period:</strong> {{ $filters['period'] ?? 'Custom' }} ({{ $filters['date_from'] }} to {{ $filters['date_to'] }}) | <strong>Warehouse:</strong> {{ $filters['warehouse_name'] ?? 'All Warehouses' }} | <strong>Category:</strong> {{ $filters['category_name'] ?? 'All Categories' }}</p>
    </div>

    <div class="summary-card">
        <table style="margin-bottom: 0;">
            <tr style="background-color: transparent;">
                <td style="border: none;"><strong>Total Units Sold:</strong> {{ number_format($totalQuantitySold, 2) }}</td>
                <td style="border: none;"><strong>Total COGS:</strong> {{ number_format($totalCOGS, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Total Revenue:</strong> {{ number_format($totalRevenue, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Gross Profit:</strong> {{ number_format($totalProfit, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Profit Margin:</strong> {{ number_format($profitMargin, 1) }}%</td>
            </tr>
        </table>
    </div>

    <table>
        <thead>
            <tr>
                <th>Product Name</th>
                <th>SKU</th>
                <th>Category</th>
                <th>Warehouse</th>
                <th class="text-right">Units Sold</th>
                <th class="text-right">Avg Unit Cost</th>
                <th class="text-right">Total COGS</th>
                <th class="text-right">Total Revenue</th>
                <th class="text-right">Gross Profit</th>
                <th class="text-right">Margin %</th>
            </tr>
        </thead>
        <tbody>
            @foreach($cogsReport as $item)
            <tr>
                <td>{{ $item->product_name }}</td>
                <td>{{ $item->sku }}</td>
                <td>{{ $item->category_name ?? 'N/A' }}</td>
                <td>{{ $item->warehouse_name ?? 'N/A' }}</td>
                <td class="text-right">{{ number_format($item->total_quantity_sold, 2) }}</td>
                <td class="text-right">{{ number_format((float)$item->avg_unit_cost, 2) }}</td>
                <td class="text-right font-bold">{{ number_format((float)$item->total_cogs, 2) }}</td>
                <td class="text-right font-bold">{{ number_format((float)$item->total_revenue, 2) }}</td>
                <td class="text-right font-bold">{{ number_format((float)$item->total_profit, 2) }}</td>
                <td class="text-right">{{ number_format((float)$item->profit_margin, 1) }}%</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="text-bold" style="background-color: #E2E8F0;">
                <td colspan="4">Grand Total</td>
                <td class="text-right">{{ number_format($totalQuantitySold, 2) }}</td>
                <td class="text-right">-</td>
                <td class="text-right">{{ number_format($totalCOGS, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td class="text-right">{{ number_format($totalRevenue, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td class="text-right">{{ number_format($totalProfit, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td class="text-right">{{ number_format($profitMargin, 1) }}%</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
