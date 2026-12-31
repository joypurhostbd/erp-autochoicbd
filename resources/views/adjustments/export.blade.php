<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adjustment Export - {{ $referenceNo ?? '#' . $adjustment->id }}</title>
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
        @page {
            margin: 1cm;
        }
        .container {
            max-width: 800px;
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
        }
        .info-grid {
            display: table;
            width: 100%;
            margin-bottom: 20px;
        }
        .info-row {
            display: table-row;
        }
        .info-cell {
            display: table-cell;
            width: 50%;
            padding-right: 20px;
            vertical-align: top;
        }
        .info-item {
            margin-bottom: 10px;
        }
        .info-label {
            font-size: 10px;
            color: #666;
            text-transform: uppercase;
            margin-bottom: 3px;
        }
        .info-value {
            font-size: 14px;
            font-weight: bold;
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
        tr {
            page-break-inside: avoid;
        }
        .addition {
            color: #059669;
            font-weight: bold;
        }
        .subtraction {
            color: #dc2626;
            font-weight: bold;
        }
        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: bold;
        }
        .badge-addition {
            background-color: #d1fae5;
            color: #059669;
        }
        .badge-subtraction {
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
        .note-box {
            background-color: #f9fafb;
            border: 1px solid #e5e7eb;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        tfoot {
            background-color: #f5f5f5;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>STOCK ADJUSTMENT</h1>
            <p style="font-size: 11px; color: #666;">{{ config('app.name', 'POS System') }}</p>
            <div class="header-info">
                <div>
                    @if($referenceNo)
                        <strong>Reference:</strong> {{ $referenceNo }}<br>
                    @endif
                    <strong>Date:</strong> {{ $adjustment->transaction_date->format('Y-m-d H:i') }}
                </div>
            </div>
        </div>

        <!-- Adjustment Information -->
        <div class="info-grid">
            <div class="info-row">
                <div class="info-cell">
                    <div class="info-item">
                        <div class="info-label">Warehouse</div>
                        <div class="info-value">{{ $adjustment->warehouse->name ?? 'N/A' }}</div>
                    </div>
                </div>
                <div class="info-cell">
                    <div class="info-item">
                        <div class="info-label">Created By</div>
                        <div class="info-value">
                            @if($adjustment->creator)
                                {{ $adjustment->creator->name }}
                            @elseif($adjustment->created_by)
                                User ID: {{ $adjustment->created_by }}
                            @else
                                System
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Products Table -->
        <h2 style="font-size: 16px; font-weight: bold; margin-bottom: 10px;">Products Adjusted</h2>
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>SKU/Barcode</th>
                    <th>Type</th>
                    <th class="text-right">Adjustment Qty</th>
                    <th class="text-right">Unit Cost</th>
                    <th class="text-right">Total Cost</th>
                    <th class="text-right">Balance Qty</th>
                </tr>
            </thead>
            <tbody>
                @foreach($relatedAdjustments as $adj)
                    @php
                        $isIncrease = $adj->quantity > 0;
                        $type = $isIncrease ? 'addition' : 'subtraction';
                        $adjustmentQty = abs($adj->quantity);
                    @endphp
                    <tr>
                        <td>{{ $adj->product->name ?? 'N/A' }}</td>
                        <td>
                            @if($adj->product)
                                {{ $adj->product->sku ? 'SKU: ' . $adj->product->sku : '' }}
                                {{ $adj->product->barcode ? ($adj->product->sku ? ' | ' : '') . 'Barcode: ' . $adj->product->barcode : '' }}
                            @else
                                N/A
                            @endif
                        </td>
                        <td>
                            <span class="badge badge-{{ $type }}">
                                {{ ucfirst($type) }}
                            </span>
                        </td>
                        <td class="text-right {{ $type === 'addition' ? 'addition' : 'subtraction' }}">
                            {{ $type === 'addition' ? '+' : '-' }}{{ number_format($adjustmentQty, 2) }}
                        </td>
                        <td class="text-right">{{ number_format($adj->unit_cost ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                        <td class="text-right">{{ number_format($adj->total_cost ?? 0, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                        <td class="text-right">{{ number_format($adj->balance_quantity ?? 0, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3"><strong>Total</strong></td>
                    <td class="text-right"><strong>{{ number_format($relatedAdjustments->sum('quantity'), 2) }}</strong></td>
                    <td class="text-right">-</td>
                    <td class="text-right"><strong>{{ number_format($relatedAdjustments->sum('total_cost'), 2) }} {{ $storeCurrency ?? 'BDT' }}</strong></td>
                    <td class="text-right">-</td>
                </tr>
            </tfoot>
        </table>

        @if($note)
        <div class="note-box">
            <div class="info-label" style="margin-bottom: 5px;">Note</div>
            <div>{{ $note }}</div>
        </div>
        @endif

        @if(!empty($attachments))
        <div style="margin-bottom: 20px;">
            <div class="info-label" style="margin-bottom: 5px;">Attachments</div>
            <div>
                @foreach($attachments as $attachment)
                    @php
                        $attachment = trim($attachment);
                        $fileName = basename($attachment);
                    @endphp
                    <span style="display: inline-block; background: #f5f5f5; padding: 4px 8px; margin: 2px; border-radius: 4px; font-size: 10px;">
                        📎 {{ $fileName }}
                    </span>
                @endforeach
            </div>
        </div>
        @endif

        <!-- Footer -->
        <div class="footer">
            <p>Generated on {{ now()->format('Y-m-d H:i:s') }}</p>
        </div>
    </div>
</body>
</html>
