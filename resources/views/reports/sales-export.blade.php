<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Sales Report - {{ ucfirst($filters['report_type'] ?? 'Report') }}</title>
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
            border-bottom: 2px solid #2563EB;
            padding-bottom: 12px;
        }
        .header h1 {
            margin: 0 0 4px 0;
            color: #1E3A8A;
            font-size: 18px;
        }
        .filters {
            margin-bottom: 15px;
            padding: 8px 12px;
            background-color: #F8FAFC;
            border: 1px solid #E2E8F0;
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
            background-color: #1E40AF;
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
            background-color: #EFF6FF;
            border: 1px solid #BFDBFE;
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
        <h1>Sales Analysis & Financial Report</h1>
        <p style="margin: 0; font-size: 11px;"><strong>{{ config('app.name', 'POS System') }}</strong></p>
        <p style="margin: 2px 0 0 0; font-size: 9px; color: #64748B;">Generated on {{ date('F d, Y h:i A') }}</p>
    </div>

    <div class="filters">
        <p><strong>Report Mode:</strong> {{ $reportType === 'per_product' ? 'Per-Product Sales Velocity' : ($reportType === 'per_invoice' ? 'Invoices & Orders Ledger' : 'Financial Statement Summary') }} | <strong>Period:</strong> {{ ucfirst($filters['period']) }}</p>
        <p><strong>Date Range:</strong> {{ \Carbon\Carbon::parse($filters['date_from'])->format('M d, Y') }} to {{ \Carbon\Carbon::parse($filters['date_to'])->format('M d, Y') }}</p>
    </div>

    <div class="summary-card">
        <table style="margin-bottom: 0;">
            <tr style="background-color: transparent;">
                <td style="border: none;"><strong>Net Sales:</strong> {{ number_format($totalRevenue, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Collected:</strong> {{ number_format($totalPaid, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Receivable Due:</strong> {{ number_format($totalDue, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Gross Profit:</strong> {{ number_format($totalProfit, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Margin:</strong> {{ number_format($profitMargin, 2) }}%</td>
                <td style="border: none;"><strong>Invoices:</strong> {{ number_format($totalOrders) }}</td>
            </tr>
        </table>
    </div>

    @if($reportType === 'per_product')
        <table>
            <thead>
                <tr>
                    <th>Product Name</th>
                    <th>SKU</th>
                    <th>Category</th>
                    <th class="text-right">Qty Sold</th>
                    <th class="text-right">Revenue ({{ $currency ?? 'BDT' }})</th>
                    <th class="text-right">COGS ({{ $currency ?? 'BDT' }})</th>
                    <th class="text-right">Profit ({{ $currency ?? 'BDT' }})</th>
                    <th class="text-right">Margin</th>
                    <th class="text-right">Invoices</th>
                </tr>
            </thead>
            <tbody>
                @foreach($salesData as $item)
                <tr>
                    <td>{{ $item->product_name }}</td>
                    <td>{{ $item->sku }}</td>
                    <td>{{ $item->category_name ?? 'N/A' }}</td>
                    <td class="text-right">{{ number_format($item->total_quantity_sold, 2) }}</td>
                    <td class="text-right">{{ number_format($item->total_revenue, 2) }}</td>
                    <td class="text-right">{{ number_format($item->total_cogs, 2) }}</td>
                    <td class="text-right">{{ number_format($item->total_profit, 2) }}</td>
                    <td class="text-right">
                        @php
                            $itemMargin = $item->total_revenue > 0 ? (($item->total_profit / $item->total_revenue) * 100) : 0;
                        @endphp
                        {{ number_format($itemMargin, 1) }}%
                    </td>
                    <td class="text-right">{{ number_format($item->total_orders) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="text-bold" style="background-color: #E2E8F0;">
                    <td colspan="3">Grand Total</td>
                    <td class="text-right">{{ number_format($totalQuantity, 2) }}</td>
                    <td class="text-right">{{ number_format($totalRevenue, 2) }}</td>
                    <td class="text-right">{{ number_format($totalCOGS, 2) }}</td>
                    <td class="text-right">{{ number_format($totalProfit, 2) }}</td>
                    <td class="text-right">{{ number_format($profitMargin, 1) }}%</td>
                    <td class="text-right">{{ number_format($totalOrders) }}</td>
                </tr>
            </tfoot>
        </table>
    @elseif($reportType === 'per_invoice')
        <table>
            <thead>
                <tr>
                    <th>Invoice #</th>
                    <th>Date</th>
                    <th>Customer</th>
                    <th>Branch</th>
                    <th>Channel</th>
                    <th>Status</th>
                    <th class="text-right">Subtotal</th>
                    <th class="text-right">Discount</th>
                    <th class="text-right">Net Total ({{ $currency ?? 'BDT' }})</th>
                    <th class="text-right">Paid</th>
                    <th class="text-right">Due</th>
                </tr>
            </thead>
            <tbody>
                @foreach($salesData as $inv)
                <tr>
                    <td><strong>{{ $inv->order_number }}</strong></td>
                    <td>{{ \Carbon\Carbon::parse($inv->order_date)->format('M d, Y') }}</td>
                    <td>{{ $inv->customer_name ?? 'Walk-in Customer' }}</td>
                    <td>{{ $inv->warehouse_name ?? 'Default' }}</td>
                    <td>{{ strtoupper($inv->order_type) }}</td>
                    <td>{{ ucfirst($inv->payment_status) }}</td>
                    <td class="text-right">{{ number_format($inv->subtotal, 2) }}</td>
                    <td class="text-right">-{{ number_format($inv->discount_amount, 2) }}</td>
                    <td class="text-right font-bold">{{ number_format($inv->total_amount, 2) }}</td>
                    <td class="text-right">{{ number_format($inv->paid_amount, 2) }}</td>
                    <td class="text-right">{{ number_format($inv->due_amount, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="text-bold" style="background-color: #E2E8F0;">
                    <td colspan="6">Grand Total</td>
                    <td class="text-right">-</td>
                    <td class="text-right">-{{ number_format($totalDiscount, 2) }}</td>
                    <td class="text-right">{{ number_format($totalRevenue, 2) }}</td>
                    <td class="text-right">{{ number_format($totalPaid, 2) }}</td>
                    <td class="text-right">{{ number_format($totalDue, 2) }}</td>
                </tr>
            </tfoot>
        </table>
    @else
        <table>
            <thead>
                <tr>
                    <th>Financial Metric</th>
                    <th class="text-right">Amount ({{ $currency ?? 'BDT' }})</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Gross Subtotal (Before Discounts)</td>
                    <td class="text-right font-bold">{{ number_format($totalSubtotal ?? $totalRevenue, 2) }}</td>
                </tr>
                <tr>
                    <td>Discounts & Coupons Given</td>
                    <td class="text-right text-rose-600 font-bold">- {{ number_format($totalDiscount, 2) }}</td>
                </tr>
                <tr>
                    <td>VAT / Taxes Collected</td>
                    <td class="text-right text-blue-600 font-bold">+ {{ number_format($totalTax, 2) }}</td>
                </tr>
                <tr style="background-color: #DBEAFE; font-weight: bold;">
                    <td>Net Invoiced Sales Revenue</td>
                    <td class="text-right">{{ number_format($totalRevenue, 2) }}</td>
                </tr>
                <tr>
                    <td>Collected Cash / Bank</td>
                    <td class="text-right font-bold text-emerald-600">{{ number_format($totalPaid, 2) }}</td>
                </tr>
                <tr>
                    <td>Outstanding Due / Receivable</td>
                    <td class="text-right font-bold text-rose-600">{{ number_format($totalDue, 2) }}</td>
                </tr>
                <tr>
                    <td>Cost of Goods Sold (COGS)</td>
                    <td class="text-right font-bold">{{ number_format($totalCOGS, 2) }}</td>
                </tr>
                <tr style="background-color: #D1FAE5; font-weight: bold;">
                    <td>Gross Realized Profit</td>
                    <td class="text-right">{{ number_format($totalProfit, 2) }}</td>
                </tr>
                <tr>
                    <td>Overall Profit Margin (%)</td>
                    <td class="text-right font-bold">{{ number_format($profitMargin, 2) }}%</td>
                </tr>
            </tbody>
        </table>
    @endif
</body>
</html>
