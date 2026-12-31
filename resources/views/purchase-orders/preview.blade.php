<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Orders Preview</title>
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
        tr {
            page-break-inside: avoid;
        }
        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: bold;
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
            <a href="{{ route('purchase-orders.export', request()->all()) }}" class="btn">
                <i class="fas fa-file-pdf"></i> Export PDF
            </a>
            <a href="{{ route('purchase-orders.index', request()->all()) }}" class="btn" style="background: #6b7280;">
                <i class="fas fa-arrow-left"></i> Back to List
            </a>
        </div>

        <!-- Header -->
        <div class="header">
            <h1>PURCHASE ORDERS REPORT</h1>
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
            <div class="summary-card">
                <div class="summary-label">Total Orders</div>
                <div class="summary-value">{{ number_format($totalOrders) }}</div>
            </div>
            <div class="summary-card">
                <div class="summary-label">Total Amount</div>
                <div class="summary-value">{{ number_format($totalAmount, 2) }} BDT</div>
            </div>
            <div class="summary-card">
                <div class="summary-label">Total Paid</div>
                <div class="summary-value" style="color: #059669;">{{ number_format($totalPaid, 2) }} BDT</div>
            </div>
            <div class="summary-card">
                <div class="summary-label">Total Due</div>
                <div class="summary-value" style="color: #dc2626;">{{ number_format($totalDue, 2) }} BDT</div>
            </div>
        </div>

        <!-- Purchase Orders Table -->
        <h2 style="font-size: 16px; font-weight: bold; margin-bottom: 10px;">Purchase Orders List</h2>
        <table>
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

        <!-- Footer -->
        <div class="footer">
            <p>Generated on {{ now()->format('Y-m-d H:i:s') }} | {{ config('app.name', 'POS System') }}</p>
        </div>
    </div>
</body>
</html>
