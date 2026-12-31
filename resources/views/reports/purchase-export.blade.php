<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Purchase Report - {{ ucfirst($reportType) }}</title>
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
            border-bottom: 2px solid #4F46E5;
            padding-bottom: 12px;
        }
        .header h1 {
            margin: 0 0 4px 0;
            color: #3730A3;
            font-size: 18px;
        }
        .filters {
            margin-bottom: 15px;
            padding: 8px 12px;
            background-color: #EEF2FF;
            border: 1px solid #C7D2FE;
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
            background-color: #4F46E5;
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
            background-color: #EEF2FF;
            border: 1px solid #C7D2FE;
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
        <h1>Purchase & Procurement Audit Report</h1>
        <p style="margin: 0; font-size: 11px;"><strong>{{ config('app.name', 'POS System') }}</strong></p>
        <p style="margin: 2px 0 0 0; font-size: 9px; color: #64748B;">Generated on {{ date('F d, Y h:i A') }}</p>
    </div>

    <div class="filters">
        <p><strong>Report Mode:</strong> {{ $reportType === 'per_product' ? 'Product Sourcing Velocity' : ($reportType === 'per_order' ? 'Purchase Orders Ledger' : 'Financial Statement Summary') }} | <strong>Period:</strong> {{ ucfirst($filters['period']) }}</p>
        <p><strong>Date Range:</strong> {{ \Carbon\Carbon::parse($filters['date_from'])->format('M d, Y') }} to {{ \Carbon\Carbon::parse($filters['date_to'])->format('M d, Y') }}</p>
    </div>

    <div class="summary-card">
        <table style="margin-bottom: 0;">
            <tr style="background-color: transparent;">
                <td style="border: none;"><strong>Net Purchases:</strong> {{ number_format($totalCost, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Paid to Vendors:</strong> {{ number_format($totalPaid, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Due Payables:</strong> {{ number_format($totalDue, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Quantity:</strong> {{ number_format($totalQuantity, 2) }} units</td>
                <td style="border: none;"><strong>Orders:</strong> {{ number_format($totalOrders) }}</td>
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
                    <th class="text-right">Qty Sourced</th>
                    <th class="text-right">Avg Unit Cost</th>
                    <th class="text-right">Total Cost ({{ $currency ?? 'BDT' }})</th>
                    <th class="text-right">Orders</th>
                </tr>
            </thead>
            <tbody>
                @foreach($purchaseData as $item)
                <tr>
                    <td>{{ $item->product_name }}</td>
                    <td>{{ $item->sku }}</td>
                    <td>{{ $item->category_name ?? 'N/A' }}</td>
                    <td class="text-right">{{ number_format($item->total_quantity_purchased, 2) }}</td>
                    <td class="text-right">{{ number_format((float)($item->avg_unit_cost ?? 0), 2) }}</td>
                    <td class="text-right">{{ number_format($item->total_cost, 2) }}</td>
                    <td class="text-right">{{ number_format($item->total_orders) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="text-bold" style="background-color: #E2E8F0;">
                    <td colspan="3">Grand Total</td>
                    <td class="text-right">{{ number_format($totalQuantity, 2) }}</td>
                    <td class="text-right">-</td>
                    <td class="text-right">{{ number_format($totalCost, 2) }}</td>
                    <td class="text-right">{{ number_format($totalOrders) }}</td>
                </tr>
            </tfoot>
        </table>
    @elseif($reportType === 'per_order')
        <table>
            <thead>
                <tr>
                    <th>PO #</th>
                    <th>Date</th>
                    <th>Supplier</th>
                    <th>Warehouse</th>
                    <th>Status</th>
                    <th class="text-right">Subtotal</th>
                    <th class="text-right">Discount</th>
                    <th class="text-right">Net Total ({{ $currency ?? 'BDT' }})</th>
                    <th class="text-right">Paid</th>
                    <th class="text-right">Due</th>
                </tr>
            </thead>
            <tbody>
                @foreach($purchaseData as $po)
                <tr>
                    <td><strong>{{ $po->po_number }}</strong></td>
                    <td>{{ \Carbon\Carbon::parse($po->order_date)->format('M d, Y') }}</td>
                    <td>{{ $po->supplier_name ?? 'Walk-in Vendor' }}</td>
                    <td>{{ $po->warehouse_name ?? 'Default' }}</td>
                    <td>{{ ucfirst($po->status) }}</td>
                    <td class="text-right">{{ number_format($po->subtotal, 2) }}</td>
                    <td class="text-right">-{{ number_format($po->discount_amount, 2) }}</td>
                    <td class="text-right font-bold">{{ number_format($po->total_amount, 2) }}</td>
                    <td class="text-right">{{ number_format($po->paid_amount, 2) }}</td>
                    <td class="text-right">{{ number_format($po->due_amount, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="text-bold" style="background-color: #E2E8F0;">
                    <td colspan="5">Grand Total</td>
                    <td class="text-right">{{ number_format($totalSubtotal, 2) }}</td>
                    <td class="text-right">-{{ number_format($totalDiscount, 2) }}</td>
                    <td class="text-right">{{ number_format($totalCost, 2) }}</td>
                    <td class="text-right">{{ number_format($totalPaid, 2) }}</td>
                    <td class="text-right">{{ number_format($totalDue, 2) }}</td>
                </tr>
            </tfoot>
        </table>
    @else
        <table>
            <thead>
                <tr>
                    <th>Procurement Financial Metric</th>
                    <th class="text-right">Amount ({{ $currency ?? 'BDT' }})</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Gross Sourcing Subtotal (Before Discounts)</td>
                    <td class="text-right font-bold">{{ number_format($totalSubtotal, 2) }}</td>
                </tr>
                <tr>
                    <td>Supplier Discounts Received</td>
                    <td class="text-right font-bold" style="color: #DC2626;">- {{ number_format($totalDiscount, 2) }}</td>
                </tr>
                <tr>
                    <td>Tax / VAT Incurred</td>
                    <td class="text-right font-bold" style="color: #2563EB;">+ {{ number_format($totalTax, 2) }}</td>
                </tr>
                <tr>
                    <td>Shipping / Freight Charges</td>
                    <td class="text-right font-bold" style="color: #4F46E5;">+ {{ number_format($totalShipping, 2) }}</td>
                </tr>
                <tr style="background-color: #EEF2FF; font-weight: bold;">
                    <td>Net Invoiced Purchase Cost</td>
                    <td class="text-right">{{ number_format($totalCost, 2) }}</td>
                </tr>
                <tr>
                    <td>Settled Cash / Bank Paid to Vendors</td>
                    <td class="text-right font-bold" style="color: #059669;">{{ number_format($totalPaid, 2) }}</td>
                </tr>
                <tr>
                    <td>Outstanding Accounts Payable (Due to Vendors)</td>
                    <td class="text-right font-bold" style="color: #DC2626;">{{ number_format($totalDue, 2) }}</td>
                </tr>
                <tr>
                    <td>Total Procured Product Units</td>
                    <td class="text-right font-bold">{{ number_format($totalQuantity, 2) }} units</td>
                </tr>
                <tr>
                    <td>Total Purchase Orders Created</td>
                    <td class="text-right font-bold">{{ number_format($totalOrders) }} POs</td>
                </tr>
            </tbody>
        </table>
    @endif
</body>
</html>
