<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Orders Export</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 10px;
            line-height: 1.4;
            color: #333;
            padding: 8px;
            background: #fff;
        }
        @page {
            margin: 0.8cm;
            size: A4 landscape;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .header {
            border-bottom: 2px solid #333;
            padding-bottom: 15px;
            margin-bottom: 15px;
        }
        .header h1 {
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .header-info {
            display: table;
            width: 100%;
            margin-top: 10px;
        }
        .header-info-row {
            display: table-row;
        }
        .header-info-cell {
            display: table-cell;
            width: 50%;
            padding-right: 20px;
            vertical-align: top;
        }
        .summary {
            display: table;
            width: 100%;
            margin-bottom: 15px;
        }
        .summary-row {
            display: table-row;
        }
        .summary-cell {
            display: table-cell;
            width: 25%;
            padding: 10px;
            background: #f5f5f5;
            border: 1px solid #ddd;
            vertical-align: top;
        }
        .summary-label {
            font-size: 10px;
            color: #666;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        .summary-value {
            font-size: 16px;
            font-weight: bold;
            color: #333;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            margin-top: 0;
            page-break-inside: auto;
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
        thead tr {
            page-break-inside: avoid;
            page-break-after: avoid;
        }
        tbody tr {
            page-break-inside: avoid;
            page-break-after: auto;
        }
        tfoot {
            display: table-footer-group;
            background-color: #f5f5f5;
            font-weight: bold;
        }
        tfoot tr {
            page-break-inside: avoid;
        }
        .badge {
            display: inline-block;
            padding: 1px 4px;
            border-radius: 8px;
            font-size: 7px;
            font-weight: bold;
            white-space: nowrap;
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
        .filters {
            background-color: #f9fafb;
            border: 1px solid #e5e7eb;
            padding: 8px;
            border-radius: 4px;
            margin-bottom: 15px;
            font-size: 11px;
        }
        .filters-label {
            font-weight: bold;
            margin-bottom: 5px;
        }
        tfoot {
            background-color: #f5f5f5;
            font-weight: bold;
        }
        .table-wrapper {
            page-break-inside: auto;
        }
        .table-wrapper h2 {
            page-break-after: avoid;
            page-break-inside: avoid;
        }
        .table-wrapper table {
            page-break-before: avoid;
        }
        /* Column width adjustments for better fit */
        th:nth-child(1), td:nth-child(1) { width: 8%; } /* Order # */
        th:nth-child(2), td:nth-child(2) { width: 7%; } /* Date */
        th:nth-child(3), td:nth-child(3) { width: 12%; } /* Customer */
        th:nth-child(4), td:nth-child(4) { width: 10%; } /* Warehouse */
        th:nth-child(5), td:nth-child(5) { width: 6%; } /* Type */
        th:nth-child(6), td:nth-child(6) { width: 10%; } /* Total Amount */
        th:nth-child(7), td:nth-child(7) { width: 9%; } /* Paid */
        th:nth-child(8), td:nth-child(8) { width: 9%; } /* Due */
        th:nth-child(9), td:nth-child(9) { width: 8%; } /* Status */
        th:nth-child(10), td:nth-child(10) { width: 8%; } /* Payment */
        th:nth-child(11), td:nth-child(11) { width: 13%; } /* Payment Method */
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>SALES ORDERS REPORT</h1>
            <p style="font-size: 11px; color: #666;">{{ config('app.name', 'POS System') }}</p>
            <div class="header-info">
                <div class="header-info-row">
                    <div class="header-info-cell">
                        <strong>Generated:</strong> {{ now()->format('Y-m-d H:i:s') }}<br>
                        <strong>Total Orders:</strong> {{ $totalOrders }}
                    </div>
                    <div class="header-info-cell">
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
            <div class="summary-row">
                <div class="summary-cell">
                    <div class="summary-label">Total Orders</div>
                    <div class="summary-value">{{ number_format($totalOrders) }}</div>
                </div>
                <div class="summary-cell">
                    <div class="summary-label">Total Revenue</div>
                    <div class="summary-value">{{ number_format($totalRevenue, 2) }} {{ $storeCurrency ?? 'BDT' }}</div>
                </div>
                <div class="summary-cell">
                    <div class="summary-label">Total Paid</div>
                    <div class="summary-value" style="color: #059669;">{{ number_format($totalPaid, 2) }} {{ $storeCurrency ?? 'BDT' }}</div>
                </div>
                <div class="summary-cell">
                    <div class="summary-label">Total Due</div>
                    <div class="summary-value" style="color: #dc2626;">{{ number_format($totalDue, 2) }} {{ $storeCurrency ?? 'BDT' }}</div>
                </div>
            </div>
        </div>

        <!-- Sales Orders Table -->
        <div class="table-wrapper">
            <h2 style="font-size: 14px; font-weight: bold; margin-bottom: 3px; margin-top: 0;">Sales Orders List</h2>
            <table style="margin-top: 0; width: 100%;">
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
                    <td class="text-right"><strong>{{ number_format($totalRevenue, 2) }} {{ $storeCurrency ?? 'BDT' }}</strong></td>
                    <td></td>
                    <td class="text-right"><strong>{{ number_format($totalPaid, 2) }} {{ $storeCurrency ?? 'BDT' }}</strong></td>
                    <td class="text-right"><strong>{{ number_format($totalDue, 2) }} {{ $storeCurrency ?? 'BDT' }}</strong></td>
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
