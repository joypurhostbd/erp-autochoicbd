<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Purchase Order Invoice - {{ $purchaseOrder->po_number }}</title>
    @php
        $currency = $purchaseOrder->warehouse->currency ?? \App\Models\Setting::getValue('currency', 'BDT');
        $invoiceHeaderBg = (string) \App\Models\Setting::getValue('invoice_header_bg', '#ea580c');
        $invoiceHeaderTextColor = (string) \App\Models\Setting::getValue('invoice_header_text_color', '#ffffff');
        $invoiceTableHeaderBg = (string) \App\Models\Setting::getValue('invoice_table_header_bg', $invoiceHeaderBg);
        $invoiceCopyBrandColor = (string) \App\Models\Setting::getValue('invoice_copy_brand_name_color', '#ffffff');
        $invoiceCopyAddressColor = (string) \App\Models\Setting::getValue('invoice_copy_address_color', '#fff7ed');
        $invoiceCopyBranchColor = (string) \App\Models\Setting::getValue('invoice_copy_branch_color', '#ffedd5');

        $storeName = (string) \App\Models\Setting::getValue('store_name', config('app.name', 'POS System'));
        $storeAddress = (string) \App\Models\Setting::getValue('store_address', '');
        $storePhone = (string) \App\Models\Setting::getValue('store_phone', '');
        $storeEmail = (string) \App\Models\Setting::getValue('store_email', '');
        $storeWebsite = (string) \App\Models\Setting::getValue('store_website', '');

        $logoDataUri = '';
        $logoPath = (string) \App\Models\Setting::getValue('store_logo_path', '');
        if ($logoPath !== '') {
            try {
                $abs = \Illuminate\Support\Facades\Storage::disk('public')->path($logoPath);
                if (is_file($abs) && is_readable($abs)) {
                    $mime = mime_content_type($abs) ?: 'image/png';
                    $logoDataUri = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($abs));
                }
            } catch (\Throwable $e) {
                $logoDataUri = '';
            }
        }

        $watermarkDataUri = '';
        $watermarkPath = (string) \App\Models\Setting::getValue('store_watermark_path', '');
        if ($watermarkPath !== '') {
            try {
                $absW = \Illuminate\Support\Facades\Storage::disk('public')->path($watermarkPath);
                if (is_file($absW) && is_readable($absW)) {
                    $mime = mime_content_type($absW) ?: 'image/png';
                    $watermarkDataUri = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($absW));
                }
            } catch (\Throwable $e) {
                $watermarkDataUri = '';
            }
        }

        $numberToWords = function (int $number): string {
            if ($number === 0) return 'Zero';
            $units = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
                'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
            $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
            $chunkToWords = function (int $n) use ($units, $tens): string {
                $out = '';
                if ($n >= 100) {
                    $out .= $units[intdiv($n, 100)] . ' Hundred';
                    $n %= 100;
                    if ($n > 0) $out .= ' ';
                }
                if ($n >= 20) {
                    $out .= $tens[intdiv($n, 10)];
                    $n %= 10;
                    if ($n > 0) $out .= ' ' . $units[$n];
                } elseif ($n > 0) {
                    $out .= $units[$n];
                }
                return $out;
            };
            $parts = [];
            foreach ([10000000 => 'Crore', 100000 => 'Lakh', 1000 => 'Thousand'] as $value => $label) {
                if ($number >= $value) {
                    $count = intdiv($number, $value);
                    $number %= $value;
                    $parts[] = $chunkToWords($count) . ' ' . $label;
                }
            }
            if ($number > 0) $parts[] = $chunkToWords($number);
            return trim(implode(' ', $parts));
        };
        $amountInWords = function (float $amount) use ($currency, $numberToWords): string {
            $amount = round($amount, 2);
            $integer = (int) floor($amount);
            $fraction = (int) round(($amount - $integer) * 100);
            $currencyLabel = strtoupper($currency) === 'BDT' ? 'Taka' : strtoupper($currency);
            $words = $numberToWords($integer) . ' ' . $currencyLabel;
            if ($fraction > 0) {
                return trim($words . ' and ' . $numberToWords($fraction) . ' Paisa Only');
            }
            return trim($words . ' Only');
        };
    @endphp
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; line-height: 1.45; color: #1e293b; background: #fff; }
        @page { margin: 1.2cm; size: A4 portrait; }
        .page { padding: 0 4px; position: relative; }
        .invoice-watermark {
            position: absolute;
            top: 35%;
            left: 20%;
            width: 60%;
            text-align: center;
            opacity: 0.08;
            z-index: 0;
            pointer-events: none;
        }
        .invoice-watermark img {
            max-width: 100%;
            max-height: 260px;
            display: block;
            margin: 0 auto;
        }
        /* Header strip */
        .invoice-header { background: {{ $invoiceHeaderBg }}; color: {{ $invoiceHeaderTextColor }}; padding: 18px 20px; margin: 0 -4px 20px -4px; }
        .invoice-header table { width: 100%; }
        .invoice-header .brand { font-size: 14px; font-weight: bold; letter-spacing: 0.5px; color: {{ $invoiceCopyBrandColor }}; }
        .invoice-header .doc-title { font-size: 11px; opacity: 0.95; margin-top: 2px; color: {{ $invoiceHeaderTextColor }}; }
        .invoice-header .invoice-copy-head, .invoice-header .invoice-copy-head div { color: {{ $invoiceCopyAddressColor }}; }
        .invoice-header .invoice-copy-branch-block, .invoice-header .invoice-copy-branch-block div { color: {{ $invoiceCopyBranchColor }}; }
        .invoice-header .po-num { font-size: 20px; font-weight: bold; text-align: right; letter-spacing: 1px; }
        .invoice-header .inv-label { font-size: 9px; text-align: right; opacity: 0.9; text-transform: uppercase; letter-spacing: 1.5px; margin-top: 2px; }
        /* Info blocks */
        .info-section { margin-bottom: 20px; }
        .info-section table { width: 100%; border-collapse: separate; border-spacing: 0; }
        .info-section .block { display: table-cell; width: 48%; vertical-align: top; padding: 14px 16px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; }
        .info-section .block:first-child { margin-right: 4%; }
        .info-section .block.right { background: #fff; border-color: #e2e8f0; }
        .info-section .label { font-size: 8px; color: #64748b; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 6px; font-weight: bold; }
        .info-section .value { font-size: 11px; font-weight: bold; color: #0f172a; }
        .info-section .value-sub { font-size: 9px; color: #64748b; margin-top: 2px; }
        .info-section .meta-row { margin-top: 12px; }
        .info-section .meta-row .label { margin-bottom: 3px; }
        .info-section .meta-row .value { font-size: 10px; font-weight: normal; }
        /* Status pill */
        .status { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 9px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; }
        .status-draft { background: #f1f5f9; color: #475569; }
        .status-pending { background: #fef3c7; color: #b45309; }
        .status-approved { background: #dbeafe; color: #1d4ed8; }
        .status-partially-received { background: #ede9fe; color: #5b21b6; }
        .status-received { background: #d1fae5; color: #047857; }
        .status-cancelled { background: #fee2e2; color: #b91c1c; }
        /* Items table */
        .items-wrap { margin: 22px 0; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; }
        table.items { width: 100%; border-collapse: collapse; }
        table.items thead tr { background: {{ $invoiceTableHeaderBg }}; color: {{ $invoiceHeaderTextColor }}; }
        table.items th { padding: 10px 12px; text-align: left; font-size: 9px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; }
        table.items th.text-right { text-align: right; }
        table.items tbody tr { border-bottom: 1px solid #f1f5f9; }
        table.items tbody tr:nth-child(even) { background: #fafafa; }
        table.items tbody tr:last-child { border-bottom: none; }
        table.items td { padding: 10px 12px; font-size: 10px; color: #334155; }
        table.items td.text-right { text-align: right; font-weight: 500; }
        table.items .product-name { font-weight: 600; color: #0f172a; }
        table.items .product-sku { font-size: 8px; color: #64748b; margin-top: 2px; }
        /* Totals panel */
        .totals-panel { width: 260px; margin-left: auto; margin-top: 20px; margin-bottom: 24px; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; background: #f8fafc; }
        .totals-panel table { width: 100%; border-collapse: collapse; }
        .totals-panel td { padding: 8px 14px; font-size: 10px; border-bottom: 1px solid #e2e8f0; }
        .totals-panel tr:last-child td { border-bottom: none; }
        .totals-panel .amt { text-align: right; font-weight: 600; color: #0f172a; }
        .totals-panel tr.total-row td { background: #f1f5f9; font-weight: bold; font-size: 11px; padding: 10px 14px; }
        .totals-panel tr.paid-row .amt { color: #047857; }
        .totals-panel tr.due-row .amt { color: #b91c1c; }
        /* Notes */
        .notes-box { padding: 12px 14px; background: #fffbeb; border: 1px solid #fcd34d; border-radius: 6px; font-size: 9px; color: #78350f; margin-bottom: 24px; }
        .notes-box strong { color: #92400e; }
        /* Footer */
        .invoice-footer { border-top: 2px solid #e2e8f0; padding-top: 12px; margin-top: 8px; text-align: center; font-size: 8px; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px; }
        .signature-wrap { margin-top: 26px; }
        .signature-wrap td { width: 33.33%; text-align: center; vertical-align: bottom; padding: 0 10px; }
        .signature-line { border-top: 1px solid #0f172a; height: 1px; margin: 0 0 6px; }
        .signature-label { font-size: 9px; font-weight: bold; color: #0f172a; }
    </style>
</head>
<body>
    <div class="page">
        @if($watermarkDataUri)
            <div class="invoice-watermark">
                <img src="{{ $watermarkDataUri }}" alt="Watermark">
            </div>
        @endif
        <div class="invoice-header">
            <table>
                <tr>
                    <td>
                        <table style="width:100%; border-collapse:collapse;">
                            <tr>
                                <td style="width:120px; vertical-align:top;">
                                    @if($logoDataUri)
                                        <img src="{{ $logoDataUri }}" alt="Logo" style="max-width: 100px; max-height: 60px;">
                                    @endif
                                </td>
                                <td style="vertical-align:top;">
                                    <div class="brand">{{ $storeName }}</div>
                                    <div class="doc-title">Purchase Order Invoice</div>
                                    <div class="invoice-copy-head" style="font-size:9px; margin-top:6px;">
                                        <div><strong>Head Office:</strong> {{ preg_replace("/\s+/", " ", str_replace(["\r\n","\n","\r"], " ", $storeAddress)) ?: '—' }}</div>
                                        @if($storePhone)<div>Tel: {{ $storePhone }}</div>@endif
                                        @if($storeEmail)<div>Email: {{ $storeEmail }}</div>@endif
                                        @if($storeWebsite)<div>{{ $storeWebsite }}</div>@endif
                                    </div>
                                    <div class="invoice-copy-branch-block" style="font-size:9px; margin-top:6px;">
                                        <div><strong>Branch Office:</strong> {{ $purchaseOrder->warehouse->name ?? '—' }}</div>
                                        @if(!empty($purchaseOrder->warehouse?->address))<div>{!! nl2br(e($purchaseOrder->warehouse->address)) !!}</div>@endif
                                        @if(!empty($purchaseOrder->warehouse?->phone))<div>Tel: {{ $purchaseOrder->warehouse->phone }}</div>@endif
                                        @if(!empty($purchaseOrder->warehouse?->email))<div>Email: {{ $purchaseOrder->warehouse->email }}</div>@endif
                                    </div>
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td style="text-align: right;">
                        <div class="po-num">{{ $purchaseOrder->po_number }}</div>
                        <div class="inv-label">PO Number</div>
                    </td>
                </tr>
            </table>
        </div>

        <div class="info-section">
            <table>
                <tr>
                    <td class="block" style="width: 48%;">
                        <div class="label">Supplier</div>
                        <div class="value">{{ $purchaseOrder->supplier->name ?? 'N/A' }}</div>
                        @if($purchaseOrder->supplier && $purchaseOrder->supplier->company_name)
                            <div class="value-sub">{{ $purchaseOrder->supplier->company_name }}</div>
                        @endif
                        @if($purchaseOrder->supplier && $purchaseOrder->supplier->address)
                            <div class="value-sub">{{ $purchaseOrder->supplier->address }}</div>
                        @endif
                        @if($purchaseOrder->supplier && $purchaseOrder->supplier->phone)
                            <div class="value-sub">Tel: {{ $purchaseOrder->supplier->phone }}</div>
                        @endif
                        @if($purchaseOrder->supplier && $purchaseOrder->supplier->email)
                            <div class="value-sub">Email: {{ $purchaseOrder->supplier->email }}</div>
                        @endif
                        <div class="meta-row">
                            <div class="label">Warehouse</div>
                            <div class="value">{{ $purchaseOrder->warehouse->name ?? 'N/A' }}</div>
                        </div>
                    </td>
                    <td style="width: 4%;"></td>
                    <td class="block right" style="width: 48%;">
                        <div class="label">Order date</div>
                        <div class="value">{{ $purchaseOrder->order_date->format('F d, Y') }}</div>
                        @if($purchaseOrder->expected_delivery_date)
                            <div class="meta-row">
                                <div class="label">Expected delivery</div>
                                <div class="value">{{ $purchaseOrder->expected_delivery_date->format('F d, Y') }}</div>
                            </div>
                        @endif
                        @if($purchaseOrder->payment_due_date)
                            <div class="meta-row">
                                <div class="label">Payment due</div>
                                <div class="value">{{ $purchaseOrder->payment_due_date->format('F d, Y') }}</div>
                            </div>
                        @endif
                        <div class="meta-row">
                            <div class="label">Status</div>
                            <span class="status status-{{ str_replace('_', '-', $purchaseOrder->status) }}">{{ ucfirst(str_replace('_', ' ', $purchaseOrder->status)) }}</span>
                        </div>
                    </td>
                </tr>
            </table>
        </div>

        <div class="items-wrap">
            <table class="items">
                <thead>
                    <tr>
                        <th style="width: 6%;">#</th>
                        <th style="width: 42%;">Product</th>
                        <th class="text-right" style="width: 14%;">Qty</th>
                        <th class="text-right" style="width: 18%;">Unit cost</th>
                        <th class="text-right" style="width: 20%;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($purchaseOrder->items as $index => $item)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>
                            <div class="product-name">{{ $item->product->name ?? 'N/A' }}</div>
                            @if($item->product && $item->product->sku)
                                <div class="product-sku">SKU: {{ $item->product->sku }}</div>
                            @endif
                            @if($item->product && !empty($item->product->custom_field))
                                <div class="product-custom-field" style="font-size: 8.5px; color: #475569; margin-top: 1px;">{{ $item->product->custom_field }}</div>
                            @endif
                        </td>
                        <td class="text-right">{{ number_format($item->quantity, 2) }}</td>
                        <td class="text-right">{{ number_format($item->unit_cost, 2) }} {{ $currency }}</td>
                        <td class="text-right">{{ number_format($item->total_amount ?? ($item->quantity * $item->unit_cost), 2) }} {{ $currency }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="totals-panel">
            <table>
                <tr>
                    <td>Subtotal</td>
                    <td class="amt">{{ number_format($purchaseOrder->subtotal, 2) }} {{ $currency }}</td>
                </tr>
                @if((float) ($purchaseOrder->tax_amount ?? 0) > 0)
                <tr>
                    <td>Tax</td>
                    <td class="amt">{{ number_format($purchaseOrder->tax_amount, 2) }} {{ $currency }}</td>
                </tr>
                @endif
                @if((float) ($purchaseOrder->discount_amount ?? 0) > 0)
                <tr>
                    <td>Discount</td>
                    <td class="amt">−{{ number_format($purchaseOrder->discount_amount, 2) }} {{ $currency }}</td>
                </tr>
                @endif
                @if((float) ($purchaseOrder->shipping_cost ?? 0) > 0)
                <tr>
                    <td>Shipping</td>
                    <td class="amt">{{ number_format($purchaseOrder->shipping_cost, 2) }} {{ $currency }}</td>
                </tr>
                @endif
                <tr class="total-row">
                    <td>Total</td>
                    <td class="amt">{{ number_format($purchaseOrder->total_amount, 2) }} {{ $currency }}</td>
                </tr>
                <tr class="paid-row">
                    <td>Paid</td>
                    <td class="amt">{{ number_format($purchaseOrder->paid_amount, 2) }} {{ $currency }}</td>
                </tr>
                <tr class="due-row">
                    <td>Due</td>
                    <td class="amt">{{ number_format($purchaseOrder->due_amount, 2) }} {{ $currency }}</td>
                </tr>
            </table>
        </div>

        <div style="margin-top: 10px; font-size: 9px;">
            <strong>In Words:</strong> {{ $amountInWords((float) $purchaseOrder->total_amount) }}
        </div>

        @if($purchaseOrder->notes)
        <div class="notes-box">
            <strong>Notes:</strong> {{ $purchaseOrder->notes }}
        </div>
        @endif

        <div class="signature-wrap">
            <table style="width:100%; border-collapse:collapse;">
                <tr>
                    <td>
                        <div class="signature-line"></div>
                        <div class="signature-label">Supplier Signature</div>
                    </td>
                    <td>
                        <div class="signature-line"></div>
                        <div class="signature-label">Received By</div>
                    </td>
                    <td>
                        <div class="signature-line"></div>
                        <div class="signature-label">Authorized Signature</div>
                    </td>
                </tr>
            </table>
        </div>

        <div class="invoice-footer">
            Generated {{ now()->format('M d, Y \a\t H:i') }} · {{ $storeName }}
        </div>
    </div>
</body>
</html>
