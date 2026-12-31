<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Orders Preview</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 12px;
            line-height: 1.6;
            color: #333;
            padding: 20px;
            background: #fff;
        }
        @media print {
            body {
                margin: 0;
                padding: 10px;
            }
            .no-print {
                display: none;
            }
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .header {
            border-bottom: 2px solid #333;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }
        .header h1 {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .header-info {
            display: flex;
            justify-content: space-between;
            margin-top: 10px;
            flex-wrap: wrap;
        }
        .summary {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .summary-card {
            flex: 1;
            min-width: 200px;
            background: #f5f5f5;
            padding: 15px;
            border-radius: 4px;
            border-left: 4px solid #f97316;
        }
        .summary-label {
            font-size: 10px;
            color: #666;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        .summary-value {
            font-size: 18px;
            font-weight: bold;
            color: #333;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            page-break-inside: avoid;
        }
        th, td {
            padding: 8px;
            text-align: left;
            border: 1px solid #ddd;
            word-wrap: break-word;
        }
        th {
            background-color: #f5f5f5;
            font-weight: bold;
            font-size: 10px;
            text-transform: uppercase;
        }
        td {
            font-size: 11px;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        thead {
            display: table-header-group;
        }
        tfoot {
            display: table-footer-group;
        }
        tr {
            page-break-inside: auto;
        }
        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: bold;
        }
        .badge-completed {
            background-color: #d1fae5;
            color: #059669;
        }
        .badge-pending {
            background-color: #fef3c7;
            color: #d97706;
        }
        .badge-cancelled {
            background-color: #fee2e2;
            color: #dc2626;
        }
        .badge-paid {
            background-color: #d1fae5;
            color: #059669;
        }
        .badge-partial {
            background-color: #fef3c7;
            color: #d97706;
        }
        .footer {
            border-top: 2px solid #333;
            padding-top: 20px;
            margin-top: 20px;
            text-align: center;
            font-size: 10px;
            color: #666;
        }
        .table-wrapper {
            page-break-inside: auto;
        }
        h2 + table {
            margin-top: 0 !important;
            page-break-before: avoid;
        }
        .filters {
            background-color: #f9fafb;
            border: 1px solid #e5e7eb;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-size: 11px;
        }
        .filters-label {
            font-weight: bold;
            margin-bottom: 5px;
        }
        .actions {
            margin-bottom: 20px;
            padding: 15px;
            background: #f5f5f5;
            border-radius: 4px;
            text-align: center;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            margin: 0 5px;
            background: #f97316;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            font-weight: bold;
        }
        .btn:hover {
            background: #ea580c;
        }
        .btn-print {
            background: #059669;
        }
        .btn-print:hover {
            background: #047857;
        }
    </style>
    <script>
        function printPage() {
            window.print();
        }
    </script>
</head>
<body>
    <div class="container">
        <!-- Actions -->
        <div class="actions no-print">
            <button onclick="printPage()" class="btn btn-print">
                <i class="fas fa-print"></i> Print
            </button>
            <a href="{{ route('sales-orders.export', request()->all()) }}" class="btn">
                <i class="fas fa-file-pdf"></i> Export PDF
            </a>
            <a href="{{ route('sales-orders.index', request()->all()) }}" class="btn" style="background: #6b7280;">
                <i class="fas fa-arrow-left"></i> Back to List
            </a>
        </div>

        <!-- Header -->
        <div class="header">
            <h1>SALES ORDERS REPORT</h1>
            <p style="font-size: 11px; color: #666;">{{ config('app.name', 'POS System') }}</p>
            <div class="header-info">
                <div>
                    <strong>Generated:</strong> {{ now()->format('Y-m-d H:i:s') }}<br>
                    <strong>Total Orders:</strong> {{ $totalOrders }}
                </div>
                <div>
                    @if($filters['date_from'] || $filters['date_to'])
                        <strong>Date Range:</strong> 
                        {{ $filters['date_from'] ? $filters['date_from'] : 'Start' }} 
                        to 
                        {{ $filters['date_to'] ? $filters['date_to'] : 'End' }}
                    @else
                        <strong>All Orders</strong>
                    @endif
                </div>
            </div>
        </div>

        <!-- Filters Applied -->
        @if(array_filter($filters))
        <div class="filters">
            <div class="filters-label">Filters Applied:</div>
            <div>
                @if($filters['search'])
                    <strong>Search:</strong> {{ $filters['search'] }} |
                @endif
                @if($filters['status'])
                    <strong>Status:</strong> {{ ucfirst($filters['status']) }} |
                @endif
                @if($filters['order_type'])
                    <strong>Type:</strong> {{ strtoupper($filters['order_type']) }} |
                @endif
                @if($filters['customer_id'])
                    <strong>Customer:</strong> {{ $filters['customer_name'] ?? 'ID: ' . $filters['customer_id'] }} |
                @endif
                @if($filters['warehouse_id'])
                    <strong>Warehouse:</strong> {{ $filters['warehouse_name'] ?? 'ID: ' . $filters['warehouse_id'] }}
                @endif
            </div>
        </div>
        @endif

        <!-- Summary Statistics -->
        <div class="summary">
            <div class="summary-card">
                <div class="summary-label">Total Orders</div>
                <div class="summary-value">{{ number_format($totalOrders) }}</div>
            </div>
            <div class="summary-card">
                <div class="summary-label">Total Revenue</div>
                <div class="summary-value">{{ number_format($totalRevenue, 2) }} {{ $storeCurrency ?? 'BDT' }}</div>
            </div>
            <div class="summary-card">
                <div class="summary-label">Total Paid</div>
                <div class="summary-value" style="color: #059669;">{{ number_format($totalPaid, 2) }} {{ $storeCurrency ?? 'BDT' }}</div>
            </div>
            <div class="summary-card">
                <div class="summary-label">Total Due</div>
                <div class="summary-value" style="color: #dc2626;">{{ number_format($totalDue, 2) }} {{ $storeCurrency ?? 'BDT' }}</div>
            </div>
        </div>

        <!-- Sales Orders Table -->
        <div class="table-wrapper">
            <h2 style="font-size: 16px; font-weight: bold; margin-bottom: 5px; margin-top: 0; page-break-after: avoid;">Sales Orders List</h2>
            <table style="margin-top: 0;">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Date</th>
                    <th>Customer</th>
                    <th>Warehouse</th>
                    <th>Type</th>
                    <th class="text-right">Total Amount</th>
                    <th class="text-right">Round Off</th>
                    <th class="text-right">Paid</th>
                    <th class="text-right">Due</th>
                    <th>Status</th>
                    <th>Payment</th>
                    <th>Payment Method</th>
                </tr>
            </thead>
            <tbody>
                @forelse($salesOrders as $order)
                <tr>
                    <td>{{ $order->order_number }}</td>
                    <td>{{ $order->order_date->format('Y-m-d') }}</td>
                    <td>{{ $order->customer->name ?? 'Walk-in' }}</td>
                    <td>{{ $order->warehouse->name ?? 'N/A' }}</td>
                    <td>{{ strtoupper($order->order_type) }}</td>
                    <td class="text-right">{{ number_format($order->total_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                    <td class="text-right">
                        @if($order->hasRoundOff())
                            @php $orderRoundOff = $order->roundOffAmount(); @endphp
                            {{ number_format($orderRoundOff, 2) }} {{ $storeCurrency ?? 'BDT' }}
                        @else
                            —
                        @endif
                    </td>
                    <td class="text-right">{{ number_format($order->paid_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                    <td class="text-right">@if(in_array($order->status, ['voided', 'cancelled', 'refunded']))—@else{{ number_format($order->due_amount, 2) }} {{ $storeCurrency ?? 'BDT' }}@endif</td>
                    <td>
                        <span class="badge badge-{{ $order->status }}">
                            {{ ucfirst($order->status) }}
                        </span>
                    </td>
                    <td>
                        <span class="badge badge-{{ $order->payment_status }}">
                            {{ ucfirst($order->payment_status) }}
                        </span>
                    </td>
                    <td>{{ $order->payment_method ? ucfirst(str_replace('_', ' ', $order->payment_method)) : 'N/A' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="12" class="text-center" style="padding: 20px;">
                        No sales orders found
                    </td>
                </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5"><strong>Total</strong></td>
                    <td class="text-right"><strong>{{ number_format($totalRevenue, 2) }} BDT</strong></td>
                    <td></td>
                    <td class="text-right"><strong>{{ number_format($totalPaid, 2) }} BDT</strong></td>
                    <td class="text-right"><strong>{{ number_format($totalDue, 2) }} BDT</strong></td>
                    <td colspan="3"></td>
                </tr>
            </tfoot>
        </table>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>Generated on {{ now()->format('Y-m-d H:i:s') }} | {{ config('app.name', 'POS System') }}</p>
        </div>
    </div>
</body>
</html>
