<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Expiring Batches Audit Report</title>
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
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        th, td {
            border: 1px solid #CBD5E1;
            padding: 5px 6px;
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
        .text-center {
            text-align: center;
        }
        .text-bold {
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Expiring Batches & Shelf-Life Risk Report</h1>
        <p style="margin: 0; font-size: 11px;"><strong>{{ config('app.name', 'POS System') }}</strong></p>
        <p style="margin: 2px 0 0 0; font-size: 9px; color: #64748B;">Generated on {{ date('F d, Y h:i A') }} (Horizon: Next {{ $days }} Days)</p>
    </div>

    <div class="summary-card">
        <table style="margin-bottom: 0;">
            <tr style="background-color: transparent;">
                <td style="border: none;"><strong>Expiring Batches:</strong> {{ number_format($summary['total_batches_count'] ?? 0) }}</td>
                <td style="border: none;"><strong>Total Units:</strong> {{ number_format($summary['total_quantity'] ?? 0, 2) }}</td>
                <td style="border: none;"><strong>Cost Value:</strong> {{ number_format($summary['total_cost_value'] ?? 0, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Critical (<=7d):</strong> {{ number_format($summary['critical_7d_count'] ?? 0) }} Batches ({{ number_format($summary['critical_7d_value'] ?? 0, 2) }} {{ $currency ?? 'BDT' }})</td>
            </tr>
        </table>
    </div>

    <table>
        <thead>
            <tr>
                <th>Batch Number</th>
                <th>Product Name</th>
                <th>SKU</th>
                <th>Warehouse</th>
                <th class="text-right">Quantity</th>
                <th class="text-right">Unit Cost</th>
                <th class="text-right">Total Value</th>
                <th>Expiry Date</th>
                <th class="text-center">Days Left</th>
            </tr>
        </thead>
        <tbody>
            @foreach($expiringBatches as $batch)
            @php
                $daysLeft = (int) max(0, \Carbon\Carbon::now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($batch->expiry_date)->startOfDay(), false));
                $unitCost = ($batch->unit_cost && $batch->unit_cost > 0) ? $batch->unit_cost : ($batch->product_cost_price ?? 0);
                $totalVal = $batch->total_cost ?: ($batch->quantity * $unitCost);
            @endphp
            <tr>
                <td>{{ $batch->batch_number }}</td>
                <td>{{ $batch->product_name }}</td>
                <td>{{ $batch->product_sku ?? 'N/A' }}</td>
                <td>{{ $batch->warehouse_name }}</td>
                <td class="text-right font-bold">{{ number_format($batch->quantity, 2) }}</td>
                <td class="text-right">{{ number_format($unitCost, 2) }}</td>
                <td class="text-right font-bold">{{ number_format($totalVal, 2) }}</td>
                <td>{{ \Carbon\Carbon::parse($batch->expiry_date)->format('Y-m-d') }}</td>
                <td class="text-center font-bold">{{ $daysLeft }} days</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
