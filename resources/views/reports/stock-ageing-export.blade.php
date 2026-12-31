<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Stock Ageing & Stale Inventory Audit Report</title>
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
        <h1>Stock Ageing & Stale Inventory Audit Report</h1>
        <p style="margin: 0; font-size: 11px;"><strong>{{ config('app.name', 'POS System') }}</strong></p>
        <p style="margin: 2px 0 0 0; font-size: 9px; color: #64748B;">Generated on {{ date('F d, Y h:i A') }}</p>
    </div>

    <div class="summary-card">
        <table style="margin-bottom: 0;">
            <tr style="background-color: transparent;">
                <td style="border: none;"><strong>Total Units:</strong> {{ number_format($summary['total_quantity'], 2) }}</td>
                <td style="border: none;"><strong>Total Value:</strong> {{ number_format($summary['total_value'], 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Fresh (<30d):</strong> {{ number_format($summary['bucket_0_30'], 2) }}</td>
                <td style="border: none;"><strong>Slow (61-180d):</strong> {{ number_format(($summary['bucket_61_90'] ?? 0) + ($summary['bucket_91_180'] ?? 0), 2) }}</td>
                <td style="border: none;"><strong>Dead Stock (180+d):</strong> {{ number_format($summary['bucket_180_plus'], 2) }} ({{ number_format($summary['dead_stock_percent'], 1) }}%)</td>
            </tr>
        </table>
    </div>

    @if(($reportType ?? '') === 'detailed')
        <table>
            <thead>
                <tr>
                    <th>Product Name</th>
                    <th>SKU</th>
                    <th>Warehouse</th>
                    <th>Batch / Lot #</th>
                    <th>Sourcing Date</th>
                    <th class="text-center">Age Bracket</th>
                    <th class="text-right">Days Old</th>
                    <th class="text-right">Quantity</th>
                    <th class="text-right">Unit Cost</th>
                    <th class="text-right">Total Value</th>
                </tr>
            </thead>
            <tbody>
                @foreach($ageingData as $row)
                <tr>
                    <td>{{ $row->product_name }}</td>
                    <td>{{ $row->sku }}</td>
                    <td>{{ $row->warehouse_name }}</td>
                    <td>{{ $row->batch_number }}</td>
                    <td>{{ $row->sourcing_date }}</td>
                    <td class="text-center">{{ $row->age_bucket }}</td>
                    <td class="text-right">{{ $row->days_old }}</td>
                    <td class="text-right">{{ number_format($row->quantity, 2) }}</td>
                    <td class="text-right">{{ number_format($row->unit_cost, 2) }}</td>
                    <td class="text-right font-bold">{{ number_format($row->total_value, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <table>
            <thead>
                <tr>
                    <th>Product Name</th>
                    <th>SKU</th>
                    <th>Warehouse</th>
                    <th class="text-right">Total Qty</th>
                    <th class="text-right">Valuation</th>
                    <th class="text-right">0-30d</th>
                    <th class="text-right">31-60d</th>
                    <th class="text-right">61-90d</th>
                    <th class="text-right">91-180d</th>
                    <th class="text-right">180+d</th>
                    <th class="text-right">Avg Age</th>
                    <th class="text-center">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($ageingData as $row)
                <tr>
                    <td>{{ $row->product_name }}</td>
                    <td>{{ $row->sku }}</td>
                    <td>{{ $row->warehouse_name }}</td>
                    <td class="text-right font-bold">{{ number_format($row->total_quantity, 2) }}</td>
                    <td class="text-right font-bold">{{ number_format($row->total_value, 2) }}</td>
                    <td class="text-right">{{ number_format($row->qty_0_30, 2) }}</td>
                    <td class="text-right">{{ number_format($row->qty_31_60, 2) }}</td>
                    <td class="text-right">{{ number_format($row->qty_61_90, 2) }}</td>
                    <td class="text-right">{{ number_format($row->qty_91_180, 2) }}</td>
                    <td class="text-right font-bold">{{ number_format($row->qty_180_plus, 2) }}</td>
                    <td class="text-right">{{ $row->avg_days_old }} d</td>
                    <td class="text-center">{{ $row->risk_status }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
