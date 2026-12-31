<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Return Receipt Slip - {{ $salesReturn->return_number }}</title>
    <style>
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            color: #000;
            background: #fff;
            margin: 0;
            padding: 15px;
        }
        .ticket {
            width: 300px;
            max-width: 300px;
            margin: 0 auto;
        }
        .header {
            text-align: center;
            margin-bottom: 10px;
            border-bottom: 1px dashed #000;
            padding-bottom: 5px;
        }
        .header h2 {
            margin: 0;
            font-size: 16px;
            text-transform: uppercase;
        }
        .header p {
            margin: 2px 0;
            font-size: 10px;
        }
        .info-table, .item-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .info-table td {
            padding: 2px 0;
            font-size: 11px;
        }
        .item-table th {
            border-bottom: 1px solid #000;
            text-align: left;
            padding: 3px 0;
            font-size: 11px;
        }
        .item-table td {
            padding: 4px 0;
            font-size: 11px;
        }
        .totals {
            border-top: 1px dashed #000;
            padding-top: 5px;
            margin-top: 5px;
        }
        .totals-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2px;
        }
        .footer {
            text-align: center;
            margin-top: 15px;
            border-top: 1px dashed #000;
            padding-top: 5px;
            font-size: 10px;
        }
        @media print {
            body { padding: 0; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="text-align: center; margin-bottom: 20px;">
        <button onclick="window.print()" style="padding: 8px 16px; background: #ea580c; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold;">Print Return Receipt</button>
    </div>

    <div class="ticket">
        <div class="header">
            <h2>PRODUCT RETURN SLIP</h2>
            <p><strong>MaccPro ERP</strong></p>
            <p>Date: {{ $salesReturn->created_at->format('d/m/Y H:i') }}</p>
        </div>

        <table class="info-table">
            <tr>
                <td><strong>Return #:</strong></td>
                <td>{{ $salesReturn->return_number }}</td>
            </tr>
            <tr>
                <td><strong>Invoice #:</strong></td>
                <td>{{ $salesReturn->salesOrder ? $salesReturn->salesOrder->order_number : 'N/A' }}</td>
            </tr>
            <tr>
                <td><strong>Customer:</strong></td>
                <td>{{ $salesReturn->customer ? $salesReturn->customer->name : 'Walk-in' }}</td>
            </tr>
            <tr>
                <td><strong>Status:</strong></td>
                <td>{{ strtoupper($salesReturn->status) }}</td>
            </tr>
        </table>

        <table class="item-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th style="text-align: center;">Qty</th>
                    <th style="text-align: right;">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($salesReturn->items as $item)
                <tr>
                    <td>
                        {{ $item->product ? $item->product->name : 'N/A' }}
                        @if($item->serial_imei)
                        <br><small>IMEI: {{ $item->serial_imei }}</small>
                        @endif
                    </td>
                    <td style="text-align: center;">{{ (float)$item->return_quantity }}</td>
                    <td style="text-align: right;">{{ number_format($item->line_total, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals">
            <div class="totals-row">
                <span>Subtotal:</span>
                <span>{{ number_format($salesReturn->subtotal, 2) }} BDT</span>
            </div>
            @if($salesReturn->discount_deduction > 0)
            <div class="totals-row">
                <span>Discount Deduction:</span>
                <span>-{{ number_format($salesReturn->discount_deduction, 2) }} BDT</span>
            </div>
            @endif
            @if($salesReturn->restocking_fee > 0)
            <div class="totals-row">
                <span>Restocking Fee:</span>
                <span>-{{ number_format($salesReturn->restocking_fee, 2) }} BDT</span>
            </div>
            @endif
            <div class="totals-row" style="font-weight: bold; font-size: 13px; margin-top: 4px;">
                <span>Net Return Value:</span>
                <span>{{ number_format($salesReturn->net_return_amount, 2) }} BDT</span>
            </div>
        </div>

        @if($salesReturn->refunds && $salesReturn->refunds->count() > 0)
        <div class="totals">
            <div style="font-weight: bold; margin-bottom: 3px; font-size: 11px; text-transform: uppercase;">Settlement Breakdown:</div>
            @foreach($salesReturn->refunds as $ref)
            <div class="totals-row">
                <span>
                    @if($ref->payment_method === 'adjust_due')
                        Invoice Due Offset:
                    @elseif($ref->payment_method === 'store_credit')
                        Store Credit Added:
                    @elseif($ref->payment_method === 'cash')
                        Cash Refund Payout:
                    @elseif($ref->payment_method === 'bank')
                        Bank Refund Payout:
                    @else
                        {{ ucfirst($ref->payment_method) }}:
                    @endif
                </span>
                <span>{{ number_format($ref->amount, 2) }} BDT</span>
            </div>
            @endforeach
            @if($salesReturn->salesOrder)
            <div class="totals-row" style="margin-top: 4px; font-weight: bold;">
                <span>Invoice Due Remaining:</span>
                <span>{{ number_format($salesReturn->salesOrder->due_amount, 2) }} BDT</span>
            </div>
            @endif
        </div>
        @endif

        <div class="footer">
            <p>Thank you for choosing us.</p>
            <p>Generated by MaccPro ERP</p>
        </div>
    </div>
</body>
</html>
