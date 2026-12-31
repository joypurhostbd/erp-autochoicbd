<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $isDebitMemo = ($receiptType ?? 'money_receipt') === 'debit_memo';
        $isCreditMemo = ($receiptType ?? 'money_receipt') === 'credit_memo';
        $isPos = isset($isPos) ? (bool) $isPos : (request()->has('pos') || request()->get('format') === 'pos');
        $settlementAdjustment = (float) ($settlementAdjustment ?? 0.0);
    @endphp
    <title>{{ $isDebitMemo ? 'Debit Voucher / Due Memo' : ($isCreditMemo ? 'Credit Voucher / Due Adjustment Memo' : 'Money Receipt') }} - {{ $receiptNumber }}</title>
    
    <link rel="stylesheet" href="{{ function_exists('global_asset') ? global_asset('css/tailwind.min.css') : asset('css/tailwind.min.css') }}">
    @if(file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css'])
    @endif
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        /* Standalone fallback styles to guarantee perfect rendering */
        *, ::before, ::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background-color: #f1f5f9;
            color: #1e293b;
            padding: {{ $isPos ? '1rem 0.5rem' : '2rem 1rem' }};
            -webkit-font-smoothing: antialiased;
        }
        .container-wrapper {
            max-width: {{ $isPos ? '340px' : '650px' }};
            margin: 0 auto;
        }
        .action-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.25rem;
            flex-wrap: wrap;
            gap: 0.75rem;
        }
        .btn-back {
            display: inline-flex;
            align-items: center;
            font-size: 0.75rem;
            font-weight: 700;
            color: #475569;
            background: #ffffff;
            padding: 0.5rem 0.875rem;
            border-radius: 0.75rem;
            border: 1px solid #cbd5e1;
            text-decoration: none;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        }
        .btn-print {
            display: inline-flex;
            align-items: center;
            font-size: 0.75rem;
            font-weight: 700;
            color: #ffffff;
            background: #0f172a;
            padding: 0.5rem 1rem;
            border-radius: 0.75rem;
            border: none;
            cursor: pointer;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .receipt-card {
            background: #ffffff;
            border-radius: {{ $isPos ? '0.5rem' : '1rem' }};
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.03);
            border: 1px solid #e2e8f0;
            padding: {{ $isPos ? '1.25rem' : '2.25rem' }};
        }
        .header-grid {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding-bottom: 1.25rem;
            border-bottom: 1px solid #e2e8f0;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .brand-title {
            font-size: {{ $isPos ? '1rem' : '1.25rem' }};
            font-weight: 900;
            color: #0f172a;
            letter-spacing: -0.025em;
        }
        .brand-sub {
            font-size: 0.75rem;
            color: #64748b;
            margin-top: 0.25rem;
            line-height: 1.4;
        }
        .receipt-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            font-size: 0.65rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            border-radius: 9999px;
            margin-bottom: 0.5rem;
        }
        .info-grid {
            display: grid;
            grid-template-columns: {{ $isPos ? '1fr' : '1fr 1fr' }};
            gap: {{ $isPos ? '0.75rem' : '1.5rem' }};
            padding: 1.25rem 0;
            border-bottom: 1px solid #f1f5f9;
            font-size: 0.75rem;
        }
        .info-label {
            font-size: 0.625rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #94a3b8;
            margin-bottom: 0.25rem;
        }
        .info-value-bold {
            font-size: 0.875rem;
            font-weight: 700;
            color: #0f172a;
        }
        .amount-box {
            margin: 1.5rem 0;
            padding: 1.25rem;
            border-radius: 1rem;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            text-align: center;
        }
        .amount-title {
            font-size: 0.65rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: #065f46;
            display: block;
            margin-bottom: 0.25rem;
        }
        .amount-number {
            font-size: {{ $isPos ? '1.5rem' : '2rem' }};
            font-weight: 900;
            color: #047857;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        }
        .breakdown-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.75rem;
            margin-bottom: 1.5rem;
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            overflow: hidden;
        }
        .breakdown-table th {
            background: #f8fafc;
            padding: 0.625rem 0.75rem;
            font-weight: 700;
            color: #475569;
            text-transform: uppercase;
            font-size: 0.625rem;
            letter-spacing: 0.05em;
            border-bottom: 1px solid #e2e8f0;
        }
        .breakdown-table td {
            padding: 0.625rem 0.75rem;
            border-bottom: 1px solid #f1f5f9;
        }
        .balance-summary {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            background: #f8fafc;
            border-radius: 0.75rem;
            border: 1px solid #e2e8f0;
            padding: 0.875rem;
            text-align: center;
            margin-bottom: 2rem;
            font-size: 0.75rem;
        }
        .signatures {
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px dashed #cbd5e1;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            text-align: center;
            font-size: 0.75rem;
            color: #475569;
        }
        .sig-line {
            border-top: 1px solid #94a3b8;
            padding-top: 0.375rem;
            font-weight: 600;
        }

        @media print {
            .no-print { display: none !important; }
            body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .receipt-card {
                box-shadow: none !important;
                border: 1px solid #e2e8f0 !important;
                max-width: 100% !important;
                padding: {{ $isPos ? '0.5rem' : '1.25rem' }} !important;
            }
            @page {
                size: {{ $isPos ? '80mm auto' : 'A4 portrait' }};
                margin: {{ $isPos ? '3mm' : '10mm' }};
            }
        }
    </style>
</head>
<body>

    <div class="container-wrapper">
        <!-- Action Bar (hidden on print) -->
        <div class="action-bar no-print">
            <a href="{{ route('customers.show', $customer->id) }}" class="btn-back">
                <i class="fas fa-arrow-left" style="margin-right: 0.375rem;"></i> Back to Customer Profile
            </a>
            <div style="display: flex; gap: 0.5rem;">
                @if($isPos)
                    <a href="{{ request()->fullUrlWithQuery(['pos' => null]) }}" class="btn-back" style="padding: 0.5rem 0.75rem;">
                        <i class="fas fa-file-alt" style="margin-right: 0.375rem;"></i> A4 View
                    </a>
                @else
                    <a href="{{ request()->fullUrlWithQuery(['pos' => '1']) }}" class="btn-back" style="padding: 0.5rem 0.75rem;">
                        <i class="fas fa-receipt" style="margin-right: 0.375rem;"></i> 80mm POS Slip
                    </a>
                @endif
                <button onclick="window.print()" class="btn-print">
                    <i class="fas fa-print" style="margin-right: 0.375rem;"></i> Print Receipt
                </button>
            </div>
        </div>

        <!-- Official Money Receipt -->
        <div class="receipt-card">
            
            <!-- Header -->
            <div class="header-grid">
                <div>
                    <h1 class="brand-title">
                        {{ \App\Modules\Settings\Models\Setting::getValue('store_name', config('app.name', 'MaccPro ERP')) }}
                    </h1>
                    <p class="brand-sub">
                        {{ \App\Modules\Settings\Models\Setting::getValue('store_address', 'Official Business Store') }}
                        @if($phone = \App\Modules\Settings\Models\Setting::getValue('store_phone'))
                            <br><span>Phone: {{ $phone }}</span>
                        @endif
                    </p>
                </div>
                <div style="text-align: right;">
                    @if($isDebitMemo)
                        <span class="receipt-badge" style="background: #fef3c7; color: #b45309; border: 1px solid #fde68a;">DEBIT VOUCHER / DUE MEMO</span>
                    @elseif($isCreditMemo)
                        <span class="receipt-badge" style="background: #fdf2f8; color: #be185d; border: 1px solid #fbcfe8;">CREDIT VOUCHER / ADJUSTMENT MEMO</span>
                    @else
                        <span class="receipt-badge">MONEY RECEIPT</span>
                    @endif
                    <div style="font-size: 0.625rem; font-weight: 700; color: #94a3b8; text-transform: uppercase;">{{ ($isDebitMemo || $isCreditMemo) ? 'Voucher / Memo No' : 'Receipt No' }}</div>
                    <div style="font-size: 0.875rem; font-weight: 900; font-family: monospace; color: #0f172a;">{{ $receiptNumber }}</div>
                    <div style="font-size: 0.625rem; color: #64748b; margin-top: 0.25rem;">{{ $paidAt }}</div>
                </div>
            </div>

            <!-- Customer & Payment Info -->
            <div class="info-grid">
                <div>
                    <div class="info-label">{{ $isDebitMemo ? 'Customer (Account Debited)' : ($isCreditMemo ? 'Customer (Account Credited)' : 'Received From (Customer)') }}</div>
                    <div class="info-value-bold">{{ $customer->name }}</div>
                    @if($customer->business_name)
                        <div style="color: #475569; font-size: 0.75rem;">{{ $customer->business_name }}</div>
                    @endif
                    <div style="color: #64748b; font-family: monospace; font-size: 0.75rem; margin-top: 0.25rem;">
                        {{ $customer->phone ?? 'N/A' }}
                    </div>
                    @if($customer->address)
                        <div style="color: #64748b; font-size: 0.7rem; margin-top: 0.25rem;">{{ $customer->address }}</div>
                    @endif
                </div>

                <div style="text-align: right;">
                    <div class="info-label">{{ ($isDebitMemo || $isCreditMemo) ? 'Transaction Nature' : 'Payment Channel' }}</div>
                    <div style="display: inline-block; padding: 0.25rem 0.625rem; background: #f1f5f9; border-radius: 0.5rem; font-weight: 700; font-size: 0.75rem; text-transform: uppercase;">
                        @if($isDebitMemo)
                            Opening / Direct Due Addition
                        @elseif($isCreditMemo)
                            Due Balance Credit Adjustment / Waiver
                        @else
                            {{ ucfirst(str_replace('_', ' ', $paymentMethod)) }}
                            @if(!empty($bankName)) ({{ $bankName }}) @endif
                        @endif
                    </div>
                    @if(!empty($referenceNumber))
                        <div style="font-size: 0.7rem; color: #475569; margin-top: 0.375rem;">
                            Ref / Trx: <strong style="font-family: monospace;">{{ $referenceNumber }}</strong>
                        </div>
                    @endif
                    @if(!empty($notes))
                        <div style="font-size: 0.7rem; color: #64748b; font-style: italic; margin-top: 0.25rem;">
                            "{{ $notes }}"
                        </div>
                    @endif
                </div>
            </div>

            @php
                $amountBoxStyle = '';
                $amountTitleStyle = '';
                $amountNumberStyle = '';
                $amountTitleText = 'Total Amount Received';
                $amountSign = '';

                if ($isDebitMemo) {
                    $amountBoxStyle = 'background: #fffbeb; border: 1px solid #fde68a;';
                    $amountTitleStyle = 'color: #b45309;';
                    $amountNumberStyle = 'color: #b45309;';
                    $amountTitleText = 'Total Due / Balance Added';
                    $amountSign = '+';
                } elseif ($isCreditMemo) {
                    $amountBoxStyle = 'background: #fdf2f8; border: 1px solid #fbcfe8;';
                    $amountTitleStyle = 'color: #be185d;';
                    $amountNumberStyle = 'color: #be185d;';
                    $amountTitleText = 'Total Due / Balance Adjusted (Deducted)';
                    $amountSign = '-';
                }
            @endphp
            <!-- Amount Highlight Box -->
            <div class="amount-box" style="{{ $amountBoxStyle }}">
                <span class="amount-title" style="{{ $amountTitleStyle }}">
                    {{ $amountTitleText }}
                </span>
                <div class="amount-number" style="{{ $amountNumberStyle }}">
                    {{ $amountSign }}{{ number_format($amount, 2) }} <span style="font-size: 1.125rem; font-weight: 700;">{{ $currency }}</span>
                </div>
                <div style="font-size: 0.75rem; color: {{ $isDebitMemo ? '#b45309' : ($isCreditMemo ? '#be185d' : '#065f46') }}; margin-top: 0.375rem; font-style: italic;">
                    In Words: <strong>{{ number_format($amount, 2) }} {{ $currency }} Only</strong>
                </div>
                @if(!$isDebitMemo && !$isCreditMemo && isset($settlementAdjustment) && $settlementAdjustment > 0)
                    <div style="margin-top: 0.625rem; padding-top: 0.5rem; border-top: 1px dashed rgba(5, 150, 105, 0.3); font-size: 0.75rem; color: #047857; display: flex; align-items: center; justify-content: center; gap: 0.5rem; flex-wrap: wrap;">
                        <span style="font-weight: 700; color: #065f46;">Total Due Cleared:</span>
                        <strong style="font-family: monospace; font-size: 0.875rem; color: #0f172a;">{{ number_format($amount + $settlementAdjustment, 2) }} {{ $currency }}</strong>
                        <span style="font-size: 0.7rem; color: #64748b;">(Cash: {{ number_format($amount, 2) }} + Settlement Difference: {{ number_format($settlementAdjustment, 2) }})</span>
                    </div>
                @endif
            </div>

            <!-- Settlement Breakdown Details -->
            <div>
                <div style="font-size: 0.625rem; font-weight: 800; text-transform: uppercase; color: #475569; letter-spacing: 0.05em; margin-bottom: 0.5rem;">
                    {{ ($isDebitMemo || $isCreditMemo) ? 'Due Adjustment Breakdown' : 'Payment Settlement Details' }}
                </div>
                <table class="breakdown-table">
                    <thead>
                        <tr>
                            <th style="text-align: left;">Description / Purpose</th>
                            <th style="text-align: center;">Category</th>
                            <th style="text-align: right;">{{ $isDebitMemo ? 'Added Amount' : ($isCreditMemo ? 'Deducted Amount' : 'Settled Amount') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if($isDebitMemo)
                            <tr>
                                <td>Opening / Manual Customer Balance Due Addition</td>
                                <td style="text-align: center;">
                                    <span style="display: inline-block; padding: 0.125rem 0.375rem; background: #fef3c7; border: 1px solid #fde68a; color: #b45309; border-radius: 0.25rem; font-size: 0.625rem; font-weight: 700;">
                                        Debit Adjustment
                                    </span>
                                </td>
                                <td style="text-align: right; font-family: monospace; font-weight: 700; color: #b45309;">
                                    +{{ number_format($amount, 2) }} {{ $currency }}
                                </td>
                            </tr>
                        @elseif($isCreditMemo)
                            <tr>
                                <td>Opening / Customer Balance Due Reduction / Adjustment</td>
                                <td style="text-align: center;">
                                    <span style="display: inline-block; padding: 0.125rem 0.375rem; background: #fdf2f8; border: 1px solid #fbcfe8; color: #be185d; border-radius: 0.25rem; font-size: 0.625rem; font-weight: 700;">
                                        Credit Adjustment
                                    </span>
                                </td>
                                <td style="text-align: right; font-family: monospace; font-weight: 700; color: #be185d;">
                                    -{{ number_format($amount, 2) }} {{ $currency }}
                                </td>
                            </tr>
                        @elseif(!empty($settledOrdersList) && count($settledOrdersList) > 0)
                            @foreach($settledOrdersList as $ord)
                            @php
                                $ordAlloc = (float) ($ord['allocated_amount'] ?? $amount);
                                $ordAdj = (float) ($ord['settlement_adjustment'] ?? 0.0);
                                $ordTotalSettled = (float) ($ord['total_settled'] ?? ($ordAlloc + $ordAdj));
                            @endphp
                            <tr>
                                <td>
                                    Invoice: <strong style="font-family: monospace; color: #ea580c;">{{ $ord['order_number'] ?? $ord }}</strong>
                                    @if(isset($ord['total_amount']))
                                        <span style="display: block; font-size: 0.65rem; color: #94a3b8;">Invoice Total: {{ number_format($ord['total_amount'], 2) }} {{ $currency }}</span>
                                    @endif
                                    @if($ordAdj > 0)
                                        <div style="font-size: 0.65rem; color: #475569; margin-top: 0.25rem; line-height: 1.4; background: #f8fafc; padding: 0.25rem 0.5rem; border-radius: 0.25rem; border: 1px solid #f1f5f9;">
                                            <div>&bull; Cash Paid: <strong style="color: #059669; font-family: monospace;">{{ number_format($ordAlloc, 2) }} {{ $currency }}</strong></div>
                                            <div>&bull; Payment Difference (Settled): <strong style="color: #b45309; font-family: monospace;">{{ number_format($ordAdj, 2) }} {{ $currency }}</strong></div>
                                        </div>
                                    @endif
                                </td>
                                <td style="text-align: center;">
                                    <span style="display: inline-block; padding: 0.125rem 0.375rem; background: #fff7ed; border: 1px solid #fed7aa; color: #c2410c; border-radius: 0.25rem; font-size: 0.625rem; font-weight: 700;">
                                        Invoice Due
                                    </span>
                                    @if($ordAdj > 0)
                                        <span style="display: block; padding: 0.125rem 0.375rem; background: #fef3c7; border: 1px solid #fde68a; color: #b45309; border-radius: 0.25rem; font-size: 0.575rem; font-weight: 700; margin-top: 0.25rem;">
                                            Settled
                                        </span>
                                    @endif
                                </td>
                                <td style="text-align: right; font-family: monospace; font-weight: 700;">
                                    @if($ordAdj > 0)
                                        <span style="font-size: 0.875rem; color: #0f172a;">{{ number_format($ordTotalSettled, 2) }} {{ $currency }}</span>
                                        <span style="display: block; font-size: 0.65rem; font-weight: normal; color: #64748b;">(Cash: {{ number_format($ordAlloc, 2) }})</span>
                                    @else
                                        {{ number_format($ordAlloc, 2) }} {{ $currency }}
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                            @php
                                $totalOrderAdj = collect($settledOrdersList)->sum('settlement_adjustment');
                            @endphp
                            @if($settlementAdjustment > 0 && $totalOrderAdj == 0)
                            <tr>
                                <td>
                                    <strong style="color: #b45309;">Payment Difference (Settlement Adjustment)</strong>
                                    <span style="display: block; font-size: 0.65rem; color: #94a3b8;">Difference recorded under PDIFF001 &amp; customer adjustment pool</span>
                                </td>
                                <td style="text-align: center;">
                                    <span style="display: inline-block; padding: 0.125rem 0.375rem; background: #fef3c7; border: 1px solid #fde68a; color: #b45309; border-radius: 0.25rem; font-size: 0.625rem; font-weight: 700;">
                                        Settlement
                                    </span>
                                </td>
                                <td style="text-align: right; font-family: monospace; font-weight: 700; color: #b45309;">
                                    {{ number_format($settlementAdjustment, 2) }} {{ $currency }}
                                </td>
                            </tr>
                            @endif
                        @elseif($allocatedInvoices > 0)
                            <tr>
                                <td>Auto-allocated to Unsettled Sales Invoices (FIFO)</td>
                                <td style="text-align: center;">
                                    <span style="display: inline-block; padding: 0.125rem 0.375rem; background: #fff7ed; border: 1px solid #fed7aa; color: #c2410c; border-radius: 0.25rem; font-size: 0.625rem; font-weight: 700;">
                                        Invoice Due
                                    </span>
                                </td>
                                <td style="text-align: right; font-family: monospace; font-weight: 700;">
                                    {{ number_format($allocatedInvoices, 2) }} {{ $currency }}
                                </td>
                            </tr>
                        @endif

                        @if(!$isDebitMemo && !$isCreditMemo && ($allocatedOpening > 0 || (empty($settledOrdersList) && $allocatedInvoices <= 0)))
                            <tr>
                                <td>Opening / Manual Customer Balance Due</td>
                                <td style="text-align: center;">
                                    <span style="display: inline-block; padding: 0.125rem 0.375rem; background: #fef3c7; border: 1px solid #fde68a; color: #b45309; border-radius: 0.25rem; font-size: 0.625rem; font-weight: 700;">
                                        Opening Due
                                    </span>
                                </td>
                                <td style="text-align: right; font-family: monospace; font-weight: 700;">
                                    {{ number_format($allocatedOpening > 0 ? $allocatedOpening : $amount, 2) }} {{ $currency }}
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>

            <!-- Due Balance Summary -->
            @if(!$isDebitMemo && !$isCreditMemo && isset($settlementAdjustment) && $settlementAdjustment > 0)
            <div class="balance-summary" style="grid-template-columns: repeat(4, 1fr);">
                <div>
                    <div style="font-size: 0.625rem; color: #94a3b8; font-weight: 700; text-transform: uppercase;">Previous Due</div>
                    <div style="font-size: 0.875rem; font-weight: 700; font-family: monospace; color: #334155;">{{ number_format($previousDue, 2) }} {{ $currency }}</div>
                </div>
                <div style="border-left: 1px solid #e2e8f0; border-right: 1px solid #e2e8f0;">
                    <div style="font-size: 0.625rem; color: #059669; font-weight: 700; text-transform: uppercase;">Paid Today</div>
                    <div style="font-size: 0.875rem; font-weight: 700; font-family: monospace; color: #059669;">-{{ number_format($amount, 2) }} {{ $currency }}</div>
                </div>
                <div style="border-right: 1px solid #e2e8f0; background: #fffbeb;">
                    <div style="font-size: 0.625rem; color: #b45309; font-weight: 700; text-transform: uppercase;">Settled Diff</div>
                    <div style="font-size: 0.875rem; font-weight: 700; font-family: monospace; color: #b45309;">-{{ number_format($settlementAdjustment, 2) }} {{ $currency }}</div>
                </div>
                <div>
                    <div style="font-size: 0.625rem; color: {{ $remainingDue > 0 ? '#e11d48' : '#64748b' }}; font-weight: 700; text-transform: uppercase;">Current Due</div>
                    <div style="font-size: 0.875rem; font-weight: 700; font-family: monospace; color: {{ $remainingDue > 0 ? '#e11d48' : '#0f172a' }};">{{ number_format($remainingDue, 2) }} {{ $currency }}</div>
                </div>
            </div>
            @else
            <div class="balance-summary">
                <div>
                    <div style="font-size: 0.625rem; color: #94a3b8; font-weight: 700; text-transform: uppercase;">Previous Due</div>
                    <div style="font-size: 0.875rem; font-weight: 700; font-family: monospace; color: #334155;">{{ number_format($previousDue, 2) }} {{ $currency }}</div>
                </div>
                <div style="border-left: 1px solid #e2e8f0; border-right: 1px solid #e2e8f0; {{ $isCreditMemo ? 'background: #fdf2f8;' : '' }}">
                    <div style="font-size: 0.625rem; color: {{ $isDebitMemo ? '#b45309' : ($isCreditMemo ? '#be185d' : '#059669') }}; font-weight: 700; text-transform: uppercase;">
                        {{ $isDebitMemo ? 'Added Today' : ($isCreditMemo ? 'Adjusted (Reduced)' : 'Paid Today') }}
                    </div>
                    <div style="font-size: 0.875rem; font-weight: 700; font-family: monospace; color: {{ $isDebitMemo ? '#b45309' : ($isCreditMemo ? '#be185d' : '#059669') }};">
                        {{ $isDebitMemo ? '+' : '-' }}{{ number_format($amount, 2) }} {{ $currency }}
                    </div>
                </div>
                <div>
                    <div style="font-size: 0.625rem; color: {{ $remainingDue > 0 ? '#e11d48' : '#64748b' }}; font-weight: 700; text-transform: uppercase;">Current Balance Due</div>
                    <div style="font-size: 0.875rem; font-weight: 700; font-family: monospace; color: {{ $remainingDue > 0 ? '#e11d48' : '#0f172a' }};">{{ number_format($remainingDue, 2) }} {{ $currency }}</div>
                </div>
            </div>
            @endif

            <!-- Signatures -->
            <div class="signatures">
                <div>
                    <div style="height: 2rem;"></div>
                    <div class="sig-line">{{ $preparedBy ?? 'Cashier / Officer' }}</div>
                    <div style="font-size: 0.625rem; color: #94a3b8; margin-top: 0.125rem;">Received &amp; Prepared By</div>
                </div>
                <div>
                    <div style="height: 2rem;"></div>
                    <div class="sig-line">{{ $customer->name }}</div>
                    <div style="font-size: 0.625rem; color: #94a3b8; margin-top: 0.125rem;">Customer / Payer Signature</div>
                </div>
            </div>

            <!-- Footer -->
            <div style="margin-top: 1.5rem; padding-top: 0.75rem; border-top: 1px solid #f1f5f9; display: flex; justify-content: space-between; font-size: 0.625rem; color: #94a3b8;">
                <span>Official Computer-Generated Money Receipt &bull; Valid without stamp</span>
                <span>Generated: {{ date('d M, Y h:i A') }}</span>
            </div>
        </div>
    </div>

    <script>
        if (new URLSearchParams(window.location.search).get('print') === '1') {
            window.onload = function() {
                setTimeout(function() {
                    window.print();
                }, 300);
            }
        }
    </script>
</body>
</html>
