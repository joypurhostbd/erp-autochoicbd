<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Orders Export</title>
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
            table-layout: fixed;
        }
        th, td {
            padding: 5px 4px;
            text-align: left;
            border: 1px solid #ddd;
            word-wrap: break-word;
            overflow: hidden;
            font-size: 8px;
        }
        th {
            background-color: #f5f5f5;
            font-weight: bold;
            font-size: 8px;
            text-transform: uppercase;
            page-break-inside: avoid;
        }
        td {
            font-size: 8px;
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
        .badge-draft {
            background-color: #e5e7eb;
            color: #374151;
        }
        .badge-pending {
            background-color: #fef3c7;
            color: #d97706;
        }
        .badge-approved {
            background-color: #dbeafe;
            color: #2563eb;
        }
        .badge-received {
            background-color: #d1fae5;
            color: #059669;
        }
        .badge-cancelled {
            background-color: #fee2e2;
            color: #dc2626;
        }
        .footer {
            border-top: 1px solid #333;
            padding-top: 5px;
            margin-top: 10px;
            text-align: center;
            font-size: 9px;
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
        th:nth-child(1), td:nth-child(1) { width: 10%; } /* PO # */
        th:nth-child(2), td:nth-child(2) { width: 8%; } /* Date */
        th:nth-child(3), td:nth-child(3) { width: 15%; } /* Supplier */
        th:nth-child(4), td:nth-child(4) { width: 12%; } /* Warehouse */
        th:nth-child(5), td:nth-child(5) { width: 10%; } /* Expected Delivery */
        th:nth-child(6), td:nth-child(6) { width: 12%; } /* Total Amount */
        th:nth-child(7), td:nth-child(7) { width: 10%; } /* Paid */
        th:nth-child(8), td:nth-child(8) { width: 10%; } /* Due */
        th:nth-child(9), td:nth-child(9) { width: 13%; } /* Status */
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>PURCHASE ORDERS REPORT</h1>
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
                    <strong>Status:</strong> {{ ucfirst(str_replace('_', ' ', $filters['status'])) }} |
                @endif
                @if($filters['supplier_id'])
                    <strong>Supplier:</strong> {{ $filters['supplier_name'] ?? 'ID: ' . $filters['supplier_id'] }} |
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
                    <div class="summary-label">Total Amount</div>
                    <div class="summary-value">{{ number_format($totalAmount, 2) }} BDT</div>
                </div>
                <div class="summary-cell">
                    <div class="summary-label">Total Paid</div>
                    <div class="summary-value" style="color: #059669;">{{ number_format($totalPaid, 2) }} BDT</div>
                </div>
                <div class="summary-cell">
                    <div class="summary-label">Total Due</div>
                    <div class="summary-value" style="color: #dc2626;">{{ number_format($totalDue, 2) }} BDT</div>
                </div>
            </div>
        </div>

        <!-- Purchase Orders Table -->
        <div class="table-wrapper">
            <h2 style="font-size: 14px; font-weight: bold; margin-bottom: 3px; margin-top: 0;">Purchase Orders List</h2>
            <table style="margin-top: 0; width: 100%;">
            <thead>
                <tr>
                    <th>PO #</th>
                    <th>Date</th>
                    <th>Supplier</th>
                    <th>Warehouse</th>
                    <th>Expected Delivery</th>
                    <th class="text-right">Total Amount</th>
                    <th class="text-right">Paid</th>
                    <th class="text-right">Due</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($purchaseOrders as $order)
                <tr>
                    <td>{{ $order->po_number }}</td>
                    <td>{{ $order->order_date->format('Y-m-d') }}</td>
                    <td>{{ $order->supplier->name ?? 'N/A' }}</td>
                    <td>{{ $order->warehouse->name ?? 'N/A' }}</td>
                    <td>{{ $order->expected_delivery_date ? $order->expected_delivery_date->format('Y-m-d') : 'N/A' }}</td>
                    <td class="text-right">{{ number_format($order->total_amount, 2) }} BDT</td>
                    <td class="text-right">{{ number_format($order->paid_amount, 2) }} BDT</td>
                    <td class="text-right">{{ number_format($order->due_amount, 2) }} BDT</td>
                    <td>
                        <span class="badge badge-{{ str_replace('_', '-', $order->status) }}">
                            {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                        </span>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="text-center" style="padding: 20px;">
                        No purchase orders found
                    </td>
                </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5"><strong>Total</strong></td>
                    <td class="text-right"><strong>{{ number_format($totalAmount, 2) }} BDT</strong></td>
                    <td class="text-right"><strong>{{ number_format($totalPaid, 2) }} BDT</strong></td>
                    <td class="text-right"><strong>{{ number_format($totalDue, 2) }} BDT</strong></td>
                    <td></td>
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
