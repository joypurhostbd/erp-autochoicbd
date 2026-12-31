<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expenses & Purchase Report</title>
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
            color: #f97316;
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
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .footer {
            margin-top: 15px;
            padding-top: 10px;
            border-top: 1px solid #ddd;
            text-align: center;
            font-size: 8px;
            color: #666;
        }
        .total-row {
            background-color: #fff3e0;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>EXPENSES & PURCHASE REPORT</h1>
            <div class="header-info">
                <div class="header-info-row">
                    <div class="header-info-cell">
                        <strong>Generated:</strong> {{ now()->format('F d, Y h:i A') }}<br>
                        <strong>Tenant:</strong> {{ tenant('id') ?? 'N/A' }}
                    </div>
                    <div class="header-info-cell">
                        @if($filters['date_from'] || $filters['date_to'])
                            <strong>Date Range:</strong> 
                            {{ $filters['date_from'] ? \Carbon\Carbon::parse($filters['date_from'])->format('M d, Y') : 'Start' }} - 
                            {{ $filters['date_to'] ? \Carbon\Carbon::parse($filters['date_to'])->format('M d, Y') : 'End' }}<br>
                        @endif
                        @if($filters['warehouse_name'])
                            <strong>Warehouse:</strong> {{ $filters['warehouse_name'] }}<br>
                        @endif
                        @if($filters['user_name'])
                            <strong>User:</strong> {{ $filters['user_name'] }}<br>
                        @endif
                        @if($filters['category'])
                            <strong>Category:</strong> {{ $filters['category'] }}<br>
                        @endif
                        @if($filters['po_supplier_name'])
                            <strong>PO Supplier:</strong> {{ $filters['po_supplier_name'] }}<br>
                        @endif
                        @if($filters['po_status'])
                            <strong>PO Status:</strong> {{ ucfirst(str_replace('_', ' ', $filters['po_status'])) }}
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="summary">
            <div class="summary-row">
                <div class="summary-cell">
                    <div class="summary-label">Total Expenses</div>
                    <div class="summary-value">{{ $totalExpenses }}</div>
                </div>
                <div class="summary-cell">
                    <div class="summary-label">Expenses Amount</div>
                    <div class="summary-value">{{ number_format($totalAmount, 2) }} {{ $storeCurrency ?? 'BDT' }}</div>
                </div>
                <div class="summary-cell">
                    <div class="summary-label">Purchase Orders</div>
                    <div class="summary-value">{{ $poStats['total'] ?? 0 }}</div>
                </div>
                <div class="summary-cell">
                    <div class="summary-label">PO Total Amount</div>
                    <div class="summary-value">{{ number_format($poStats['total_amount'] ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</div>
                </div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 8%;">Expense #</th>
                    <th style="width: 10%;">Date</th>
                    <th style="width: 18%;">Title</th>
                    <th style="width: 12%;">Warehouse</th>
                    <th style="width: 12%;">Category</th>
                    <th style="width: 12%;">User</th>
                    <th style="width: 10%;" class="text-right">Amount ({{ $storeCurrency ?? 'BDT' }})</th>
                    <th style="width: 18%;">Details</th>
                </tr>
            </thead>
            <tbody>
                @forelse($expenses as $expense)
                    <tr>
                        <td>{{ $expense->expense_number }}</td>
                        <td>{{ $expense->expense_date->format('M d, Y H:i') }}</td>
                        <td>{{ $expense->expense_title }}</td>
                        <td>{{ $expense->warehouse->name ?? 'N/A' }}</td>
                        <td>{{ $expense->category ?? 'N/A' }}</td>
                        <td>{{ $expense->user->name ?? 'N/A' }}</td>
                        <td class="text-right">{{ number_format($expense->amount, 2) }}</td>
                        <td>{{ Str::limit($expense->details ?? 'N/A', 50) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center" style="padding: 20px;">
                            No expenses found for the selected filters.
                        </td>
                    </tr>
                @endforelse
                @if($expenses->count() > 0)
                    <tr class="total-row">
                        <td colspan="6" class="text-right" style="font-weight: bold;">TOTAL:</td>
                        <td class="text-right" style="font-weight: bold;">{{ number_format($totalAmount, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                        <td></td>
                    </tr>
                @endif
            </tbody>
        </table>

        @if(isset($purchaseOrders) && $purchaseOrders->count() > 0)
            <div style="page-break-before: always; margin-top: 30px;">
                <h2 style="font-size: 16px; font-weight: bold; margin-bottom: 15px; border-bottom: 2px solid #333; padding-bottom: 10px;">PURCHASE ORDERS</h2>
                
                <table>
                    <thead>
                        <tr>
                            <th style="width: 10%;">PO Number</th>
                            <th style="width: 15%;">Supplier</th>
                            <th style="width: 12%;">Warehouse</th>
                            <th style="width: 10%;">Order Date</th>
                            <th style="width: 12%;" class="text-right">Total ({{ $storeCurrency ?? 'BDT' }})</th>
                            <th style="width: 12%;" class="text-right">Paid ({{ $storeCurrency ?? 'BDT' }})</th>
                            <th style="width: 12%;" class="text-right">Due ({{ $storeCurrency ?? 'BDT' }})</th>
                            <th style="width: 7%;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($purchaseOrders as $order)
                            <tr>
                                <td>{{ $order->po_number }}</td>
                                <td>{{ $order->supplier->name ?? 'N/A' }}</td>
                                <td>{{ $order->warehouse->name ?? 'N/A' }}</td>
                                <td>{{ $order->order_date->format('M d, Y') }}</td>
                                <td class="text-right">{{ number_format($order->total_amount, 2) }}</td>
                                <td class="text-right">{{ number_format($order->paid_amount, 2) }}</td>
                                <td class="text-right">{{ number_format($order->due_amount, 2) }}</td>
                                <td>{{ ucfirst(str_replace('_', ' ', $order->status)) }}</td>
                            </tr>
                        @endforeach
                        <tr class="total-row">
                            <td colspan="4" class="text-right" style="font-weight: bold;">TOTAL:</td>
                            <td class="text-right" style="font-weight: bold;">{{ number_format($poStats['total_amount'] ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                            <td class="text-right" style="font-weight: bold;">{{ number_format($poStats['total_paid'] ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                            <td class="text-right" style="font-weight: bold;">{{ number_format($poStats['total_due'] ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        @endif

        <div class="footer">
            <p><strong>{{ config('app.name', 'POS System') }}</strong> - Expenses & Purchase Report</p>
            <p>Generated on {{ now()->format('F d, Y h:i A') }} | Page 1</p>
        </div>
    </div>
</body>
</html>
