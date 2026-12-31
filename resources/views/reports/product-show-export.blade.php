<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Product 360 Audit Report - {{ $product->name }}</title>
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
            border-bottom: 2px solid #EA580C;
            padding-bottom: 12px;
        }
        .header h1 {
            margin: 0 0 4px 0;
            color: #9A3412;
            font-size: 18px;
        }
        .section-title {
            font-size: 12px;
            font-weight: bold;
            color: #1E293B;
            margin-top: 15px;
            margin-bottom: 6px;
            border-left: 3px solid #EA580C;
            padding-left: 6px;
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
            background-color: #EA580C;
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
            background-color: #FFEDD5;
            border: 1px solid #FDBA74;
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
        <h1>Product 360° Audit Report</h1>
        <p style="margin: 0; font-size: 11px;"><strong>{{ $product->name }}</strong> (SKU: {{ $product->sku }})</p>
        <p style="margin: 2px 0 0 0; font-size: 9px; color: #64748B;">Generated on {{ date('F d, Y h:i A') }}</p>
    </div>

    <div class="summary-card">
        <table style="margin-bottom: 0;">
            <tr style="background-color: transparent;">
                <td style="border: none;"><strong>Current Stock:</strong> {{ number_format($product->stock_quantity ?? 0, 2) }} {{ $product->unit ?? '' }}</td>
                <td style="border: none;"><strong>Cost Price:</strong> {{ number_format($product->cost_price ?? 0, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Selling Price:</strong> {{ number_format($product->selling_price ?? 0, 2) }} {{ $currency ?? 'BDT' }}</td>
                <td style="border: none;"><strong>Total Sold:</strong> {{ number_format($totalSold ?? 0, 2) }}</td>
                <td style="border: none;"><strong>Total Sourced:</strong> {{ number_format($totalPurchased ?? 0, 2) }}</td>
            </tr>
        </table>
    </div>

    <div class="section-title">Sales Transactions (Revenue: {{ number_format($totalSalesValue ?? 0, 2) }} {{ $currency ?? 'BDT' }})</div>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Order Number</th>
                <th>Customer</th>
                <th class="text-right">Quantity Sold</th>
                <th class="text-right">Total Amount ({{ $currency ?? 'BDT' }})</th>
            </tr>
        </thead>
        <tbody>
            @forelse($salesItems as $item)
            <tr>
                <td>{{ $item->salesOrder->order_date?->format('Y-m-d H:i') ?? 'N/A' }}</td>
                <td>{{ $item->salesOrder->order_number ?? 'SO-'.$item->salesOrder->id }}</td>
                <td>{{ $item->salesOrder->customer->name ?? 'Walk-in' }}</td>
                <td class="text-right">{{ number_format($item->quantity, 2) }}</td>
                <td class="text-right font-bold">{{ number_format($item->total_amount, 2) }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="5" style="text-align: center; color: #64748B;">No sales records found.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">Procurement History (Spend: {{ number_format($totalPurchaseValue ?? 0, 2) }} {{ $currency ?? 'BDT' }})</div>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>PO Number</th>
                <th>Supplier</th>
                <th class="text-right">Ordered Qty</th>
                <th class="text-right">Received Qty</th>
                <th class="text-right">Total Amount ({{ $currency ?? 'BDT' }})</th>
            </tr>
        </thead>
        <tbody>
            @forelse($purchaseItems as $item)
            <tr>
                <td>{{ $item->purchaseOrder->order_date?->format('Y-m-d H:i') ?? 'N/A' }}</td>
                <td>{{ $item->purchaseOrder->po_number ?? 'PO-'.$item->purchaseOrder->id }}</td>
                <td>{{ $item->purchaseOrder->supplier->name ?? 'N/A' }}</td>
                <td class="text-right">{{ number_format($item->quantity, 2) }}</td>
                <td class="text-right">{{ number_format($item->received_quantity ?? $item->quantity, 2) }}</td>
                <td class="text-right font-bold">{{ number_format($item->total_amount, 2) }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="6" style="text-align: center; color: #64748B;">No purchase records found.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">Stock Movements Ledger</div>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Type</th>
                <th>Warehouse</th>
                <th class="text-right">Quantity</th>
                <th class="text-right">Balance Qty</th>
                <th class="text-right">Balance Cost</th>
                <th>Notes</th>
            </tr>
        </thead>
        <tbody>
            @forelse($stockMovements as $move)
            <tr>
                <td>{{ $move->transaction_date?->format('Y-m-d H:i') ?? 'N/A' }}</td>
                <td>{{ strtoupper($move->transaction_type) }}</td>
                <td>{{ $move->warehouse->name ?? 'N/A' }}</td>
                <td class="text-right font-bold">{{ ($move->quantity >= 0 ? '+' : '') . number_format($move->quantity, 2) }}</td>
                <td class="text-right">{{ number_format($move->balance_quantity ?? 0, 2) }}</td>
                <td class="text-right">{{ number_format($move->balance_cost ?? 0, 2) }}</td>
                <td>{{ $move->notes ?? '' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="7" style="text-align: center; color: #64748B;">No stock ledger movements.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
