<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Purchase vs Sale Comparison</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 10px; margin: 15px; color: #333; }
        .header { text-align: center; margin-bottom: 12px; border-bottom: 2px solid #0D9488; padding-bottom: 10px; }
        .header h1 { margin: 0 0 4px 0; color: #115E59; font-size: 16px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #CBD5E1; padding: 5px 6px; text-align: left; }
        th { background-color: #0D9488; color: white; font-weight: bold; font-size: 9px; text-transform: uppercase; }
        tr:nth-child(even) { background-color: #F8FAFC; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Purchase vs Sale Comparison Report</h1>
        <p style="margin: 0; font-size: 11px;"><strong>{{ config('app.name', 'ERP System') }}</strong></p>
        <p style="margin: 2px 0 0 0; font-size: 9px; color: #64748B;">Period: {{ \Carbon\Carbon::parse($dateFrom)->format('M d, Y') }} to {{ \Carbon\Carbon::parse($dateTo)->format('M d, Y') }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Product Name</th>
                <th>SKU</th>
                <th class="text-right">Purchased Qty</th>
                <th class="text-right">Sold Qty</th>
                <th class="text-right">Variance</th>
                <th class="text-right">Purchase Value ({{ $currency ?? 'BDT' }})</th>
                <th class="text-right">Sale Revenue ({{ $currency ?? 'BDT' }})</th>
                <th class="text-right">Trade Margin ({{ $currency ?? 'BDT' }})</th>
                <th class="text-right">Margin %</th>
            </tr>
        </thead>
        <tbody>
            @foreach($comparisonData as $row)
            <tr>
                <td><strong>{{ $row->product_name }}</strong></td>
                <td>{{ $row->sku ?? 'N/A' }}</td>
                <td class="text-right">{{ number_format($row->qty_purchased, 2) }}</td>
                <td class="text-right font-bold">{{ number_format($row->qty_sold, 2) }}</td>
                <td class="text-right">{{ number_format($row->qty_variance, 2) }}</td>
                <td class="text-right">{{ number_format($row->amount_purchased, 2) }}</td>
                <td class="text-right font-bold">{{ number_format($row->amount_sold, 2) }}</td>
                <td class="text-right font-bold">{{ number_format($row->trade_margin, 2) }}</td>
                <td class="text-right font-bold">{{ number_format($row->margin_pct, 2) }}%</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
