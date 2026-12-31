<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Warehouse Stock & Inventory Valuation Report</title>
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
            border-bottom: 2px solid #D97706;
            padding-bottom: 12px;
        }
        .header h1 {
            margin: 0 0 4px 0;
            color: #92400E;
            font-size: 18px;
        }
        .filters {
            margin-bottom: 15px;
            padding: 8px 12px;
            background-color: #FEF3C7;
            border: 1px solid #FCD34D;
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
            background-color: #D97706;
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
            background-color: #FEF3C7;
            border: 1px solid #FCD34D;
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
        <h1>Warehouse Stock & Inventory Valuation Report</h1>
        <p style="margin: 0; font-size: 11px;"><strong>{{ config('app.name', 'POS System') }}</strong></p>
        <p style="margin: 2px 0 0 0; font-size: 9px; color: #64748B;">Generated on {{ date('F d, Y h:i A') }}</p>
    </div>

    <div class="filters">
        <p><strong>Warehouse:</strong> {{ $filters['warehouse_name'] ?? 'All Warehouses' }} | <strong>Category:</strong> {{ $filters['category_name'] ?? 'All Categories' }} | <strong>Status:</strong> {{ $filters['stock_status'] ?? 'All' }}</p>
    </div>

    <div class="summary-card">
        <table style="margin-bottom: 0;">
            <tr style="background-color: transparent;">
                <td style="border: none;"><strong>Total Units in Stock:</strong> {{ number_format($totalStock, 2) }}</td>
                <td style="border: none;"><strong>Valuation (Cost):</strong> {{ number_format($totalCostValue, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Retail Value:</strong> {{ number_format($totalRetailValue, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Potential Profit:</strong> {{ number_format($totalRetailValue - $totalCostValue, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Unique Products:</strong> {{ number_format($totalProducts) }}</td>
            </tr>
        </table>
    </div>

    <table>
        <thead>
            <tr>
                <th>Warehouse</th>
                <th>Product Name</th>
                <th>SKU</th>
                <th>Category</th>
                <th class="text-right">Total In</th>
                <th class="text-right">Total Out</th>
                <th class="text-right">Current Stock</th>
                <th class="text-right">Unit Cost</th>
                <th class="text-right">Valuation (Cost)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($stockReport as $item)
            <tr>
                <td>{{ $item->warehouse_name }}</td>
                <td>{{ $item->product_name }}</td>
                <td>{{ $item->sku }}</td>
                <td>{{ $item->category_name ?? 'N/A' }}</td>
                <td class="text-right">{{ number_format($item->total_in, 2) }}</td>
                <td class="text-right">{{ number_format($item->total_out, 2) }}</td>
                <td class="text-right font-bold">{{ number_format($item->current_stock, 2) }}</td>
                <td class="text-right">{{ number_format((float)$item->avg_unit_cost, 2) }}</td>
                <td class="text-right font-bold">{{ number_format($item->total_cost_value, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="text-bold" style="background-color: #E2E8F0;">
                <td colspan="4">Grand Total</td>
                <td class="text-right">-</td>
                <td class="text-right">-</td>
                <td class="text-right">{{ number_format($totalStock, 2) }}</td>
                <td class="text-right">-</td>
                <td class="text-right">{{ number_format($totalCostValue, 2) }} {{ $currency ?? 'BDT' }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
