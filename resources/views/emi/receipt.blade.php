<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EMI Payment Receipt - #{{ $installment->installment_number }} ({{ $salesOrder->order_number }})</title>
    <style>
        @page {
            size: auto;
            margin: 10mm;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #1f2937;
            background-color: #f3f4f6;
            margin: 0;
            padding: 20px;
        }
        .receipt-container {
            max-width: 480px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            padding: 24px;
            border: 1px solid #e5e7eb;
        }
        .header {
            text-align: center;
            border-bottom: 2px dashed #e5e7eb;
            padding-bottom: 16px;
            margin-bottom: 16px;
        }
        .header h1 {
            margin: 0 0 4px 0;
            font-size: 20px;
            font-weight: 700;
            color: #111827;
        }
        .header p {
            margin: 2px 0;
            font-size: 12px;
            color: #6b7280;
        }
        .badge {
            display: inline-block;
            background: #fef3c7;
            color: #92400e;
            font-size: 11px;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 9999px;
            margin-top: 6px;
            text-transform: uppercase;
        }
        .section-title {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            color: #9ca3af;
            letter-spacing: 0.05em;
            margin-bottom: 8px;
        }
        .details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            font-size: 13px;
            margin-bottom: 16px;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            border-bottom: 1px solid #f3f4f6;
            font-size: 13px;
        }
        .detail-row.bold {
            font-weight: 700;
            font-size: 14px;
            border-bottom: 2px solid #e5e7eb;
        }
        .amount-highlight {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 8px;
            padding: 12px;
            text-align: center;
            margin: 16px 0;
        }
        .amount-highlight .label {
            font-size: 11px;
            font-weight: 600;
            color: #166534;
            text-transform: uppercase;
        }
        .amount-highlight .val {
            font-size: 22px;
            font-weight: 800;
            color: #15803d;
            margin-top: 2px;
        }
        .signatures {
            display: flex;
            justify-content: space-between;
            margin-top: 40px;
            padding-top: 10px;
            border-top: 1px dotted #d1d5db;
            font-size: 11px;
            color: #6b7280;
        }
        .actions {
            max-width: 480px;
            margin: 16px auto 0 auto;
            display: flex;
            gap: 10px;
            justify-content: center;
        }
        .btn {
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            text-decoration: none;
        }
        .btn-primary {
            background: #ea580c;
            color: #ffffff;
        }
        .btn-secondary {
            background: #e5e7eb;
            color: #374151;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .receipt-container {
                box-shadow: none;
                border: none;
                max-width: 100%;
                padding: 0;
            }
            .actions {
                display: none !important;
            }
        }
    </style>
</head>
<body>

<div class="receipt-container">
    <div class="header">
        <h1>{{ \App\Modules\Settings\Models\Setting::getValue('company_name', 'MACCPRO POS') }}</h1>
        <p>{{ \App\Modules\Settings\Models\Setting::getValue('company_address', '') }}</p>
        <p>Phone: {{ \App\Modules\Settings\Models\Setting::getValue('company_phone', 'N/A') }}</p>
        <span class="badge">EMI Money Receipt</span>
    </div>

    <div class="section-title">Receipt Information</div>
    <div class="detail-row">
        <span class="text-gray-500">Receipt No:</span>
        <span><strong>MR-EMI-{{ str_pad($installment->id, 6, '0', STR_PAD_LEFT) }}</strong></span>
    </div>
    <div class="detail-row">
        <span class="text-gray-500">Date & Time:</span>
        <span>{{ $installment->paid_at ? $installment->paid_at->format('M d, Y h:i A') : now()->format('M d, Y h:i A') }}</span>
    </div>
    <div class="detail-row">
        <span class="text-gray-500">Order / Invoice:</span>
        <span><strong>{{ $salesOrder->order_number }}</strong></span>
    </div>
    <div class="detail-row">
        <span class="text-gray-500">Customer Name:</span>
        <span>{{ $salesOrder->customer->name ?? 'Walk-in Customer' }}</span>
    </div>
    @if($salesOrder->customer && $salesOrder->customer->phone)
    <div class="detail-row">
        <span class="text-gray-500">Customer Phone:</span>
        <span>{{ $salesOrder->customer->phone }}</span>
    </div>
    @endif

    <div class="section-title" style="margin-top: 16px;">Installment Details</div>
    <div class="detail-row">
        <span class="text-gray-500">EMI Plan:</span>
        <span>{{ $salesOrder->emiPlan->display_name ?? 'Standard EMI' }}</span>
    </div>
    <div class="detail-row">
        <span class="text-gray-500">Installment Number:</span>
        <span><strong>#{{ $installment->installment_number }} of {{ $salesOrder->emiPlan->months ?? '—' }}</strong></span>
    </div>
    <div class="detail-row">
        <span class="text-gray-500">Scheduled Due Date:</span>
        <span>{{ $installment->due_date ? $installment->due_date->format('M d, Y') : '—' }}</span>
    </div>
    <div class="detail-row">
        <span class="text-gray-500">Installment Total:</span>
        <span>{{ number_format($installment->amount + $installment->late_fee, 2) }} {{ $currency }}</span>
    </div>
    <div class="detail-row">
        <span class="text-gray-500">Payment Method:</span>
        <span>{{ strtoupper($installment->payment->payment_method ?? 'CASH') }}</span>
    </div>
    @if($installment->payment && $installment->payment->reference_number)
    <div class="detail-row">
        <span class="text-gray-500">Transaction Reference:</span>
        <span>{{ $installment->payment->reference_number }}</span>
    </div>
    @endif

    <div class="amount-highlight">
        <div class="label">Amount Paid This Receipt</div>
        <div class="val">{{ number_format($installment->payment->amount ?? $installment->paid_amount, 2) }} {{ $currency }}</div>
    </div>

    <div class="section-title">Balance Summary</div>
    <div class="detail-row">
        <span class="text-gray-500">This Installment Balance:</span>
        <span>{{ number_format($installment->remainingAmount(), 2) }} {{ $currency }}</span>
    </div>
    <div class="detail-row bold">
        <span>Total EMI Remaining:</span>
        <span style="color: #ea580c;">{{ number_format($salesOrder->emi_remaining_balance ?? 0, 2) }} {{ $currency }}</span>
    </div>
    @if($salesOrder->emi_next_due_date)
    <div class="detail-row">
        <span class="text-gray-500">Next Due Date:</span>
        <span>{{ $salesOrder->emi_next_due_date->format('M d, Y') }}</span>
    </div>
    @endif

    <div class="signatures">
        <div>
            <p>Customer Signature</p>
        </div>
        <div style="text-align: right;">
            <p>Authorized Cashier</p>
        </div>
    </div>
</div>

<div class="actions">
    <button onclick="window.print()" class="btn btn-primary">Print Receipt</button>
    <a href="{{ route('emi.index') }}" class="btn btn-secondary">Back to EMI</a>
</div>

</body>
</html>
