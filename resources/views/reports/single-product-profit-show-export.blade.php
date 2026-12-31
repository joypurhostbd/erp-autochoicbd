<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Product Profit Breakdown - {{ $product->name }}</title>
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
        .product-meta {
            margin-bottom: 15px;
            padding: 8px 12px;
            background-color: #ECFDF5;
            border: 1px solid #A7F3D0;
            border-radius: 6px;
            font-size: 10px;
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
        <h1>Product Sale-by-Sale Profit Breakdown</h1>
        <p style="margin: 0; font-size: 12px;"><strong>{{ $product->name }}</strong> (SKU: {{ $product->sku ?? 'N/A' }})</p>
        <p style="margin: 2px 0 0 0; font-size: 9px; color: #64748B;">Generated on {{ date('F d, Y h:i A') }}</p>
    </div>

    <div class="product-meta">
        <table style="margin-bottom: 0;">
            <tr style="background-color: transparent;">
                <td style="border: none;"><strong>Period:</strong> {{ ucfirst($period) }} ({{ \Carbon\Carbon::parse($dateFrom)->format('M d, Y') }} — {{ \Carbon\Carbon::parse($dateTo)->format('M d, Y') }})</td>
                <td style="border: none;"><strong>Total Revenue:</strong> {{ number_format($totalRevenue, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Total COGS:</strong> {{ number_format($totalCogs, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Total Profit:</strong> {{ number_format($totalProfit, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Margin:</strong> {{ number_format($profitMargin, 1) }}%</td>
            </tr>
        </table>
    </div>

    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Invoice #</th>
                <th>Customer</th>
                <th>Branch</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Unit Price</th>
                <th class="text-right">Unit Cost</th>
                <th class="text-right">Revenue ({{ $currency ?? 'BDT' }})</th>
                <th class="text-right">COGS ({{ $currency ?? 'BDT' }})</th>
                <th class="text-right">Profit ({{ $currency ?? 'BDT' }})</th>
                <th class="text-right">Margin</th>
            </tr>
        </thead>
        <tbody>
            @foreach($saleLines as $line)
            @php
                $margin = $line->line_revenue > 0 ? (($line->line_profit / $line->line_revenue) * 100) : 0;
            @endphp
            <tr>
                <td>{{ \Carbon\Carbon::parse($line->order_date)->format('M d, Y') }}</td>
                <td><strong>{{ $line->order_number }}</strong></td>
                <td>{{ $line->customer_name ?? 'Walk-in Customer' }}</td>
                <td>{{ $line->warehouse_name ?? 'Default' }}</td>
                <td class="text-right">{{ number_format($line->quantity, 2) }}</td>
                <td class="text-right">{{ number_format($line->unit_price, 2) }}</td>
                <td class="text-right">{{ number_format($line->unit_cost, 2) }}</td>
                <td class="text-right">{{ number_format($line->line_revenue, 2) }}</td>
                <td class="text-right">{{ number_format($line->line_cogs, 2) }}</td>
                <td class="text-right font-bold">{{ number_format($line->line_profit, 2) }}</td>
                <td class="text-right">{{ number_format($margin, 1) }}%</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="text-bold" style="background-color: #E2E8F0;">
                <td colspan="4">Total</td>
                <td class="text-right">{{ number_format($summary->total_quantity_sold ?? 0, 2) }}</td>
                <td class="text-right">-</td>
                <td class="text-right">-</td>
                <td class="text-right">{{ number_format($totalRevenue, 2) }}</td>
                <td class="text-right">{{ number_format($totalCogs, 2) }}</td>
                <td class="text-right">{{ number_format($totalProfit, 2) }}</td>
                <td class="text-right">{{ number_format($profitMargin, 1) }}%</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
