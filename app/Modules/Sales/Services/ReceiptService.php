<?php

namespace App\Modules\Sales\Services;

use App\Modules\Accounting\Models\Invoice;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Services\CustomerService;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Product\Models\Product;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\ReceiptTemplate;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderItem;
use App\Modules\Sales\Models\SalesOrderRefund;
use App\Modules\Settings\Models\Setting;
use App\Ship\Storage\Contracts\TenantStorageInterface;
use Illuminate\Support\Facades\Storage;

class ReceiptService
{
    protected CustomerService $customerService;

    public function __construct(CustomerService $customerService)
    {
        $this->customerService = $customerService;
    }

    protected function signatureBlockHtml(): string
    {
        // Use table layout (DomPDF-safe). Flexbox often breaks in PDF.
        return '<div style="margin-top:20px;">'
            .'<table class="invoice-signature-layout-table" style="width:100%; border-collapse:collapse;"><tr>'
            .'<td style="width:33.33%; text-align:center; vertical-align:bottom; padding:0 8px;">'
            .'<div style="border-top:1px solid #111827; height:1px; margin:0 0 6px;"></div>'
            .'<div style="font-size:11px; font-weight:600; color:#111827;">Customer Signature</div>'
            .'</td>'
            .'<td style="width:33.33%; text-align:center; vertical-align:bottom; padding:0 8px;">'
            .'<div style="border-top:1px solid #111827; height:1px; margin:0 0 6px;"></div>'
            .'<div style="font-size:11px; font-weight:600; color:#111827;">Delivery Signature</div>'
            .'</td>'
            .'<td style="width:33.33%; text-align:center; vertical-align:bottom; padding:0 8px;">'
            .'<div style="border-top:1px solid #111827; height:1px; margin:0 0 6px;"></div>'
            .'<div style="font-size:11px; font-weight:600; color:#111827;">Authorized Signature</div>'
            .'</td>'
            .'</tr></table>'
            .'</div>';
    }

    protected function amountInWords(float $amount, string $currencyCode = 'BDT'): string
    {
        $amount = round($amount, 2);
        $integer = (int) floor($amount);
        $fraction = (int) round(($amount - $integer) * 100);

        $words = $this->numberToWords($integer);
        $currencyLabel = strtoupper($currencyCode) === 'BDT' ? 'Taka' : strtoupper($currencyCode);
        $parts = [trim($words).' '.$currencyLabel.' Only'];
        if ($fraction > 0) {
            $parts = [trim($words).' '.$currencyLabel, 'and '.$this->numberToWords($fraction).' Paisa Only'];
        }

        return implode(' ', $parts);
    }

    protected function numberToWords(int $number): string
    {
        if ($number === 0) {
            return 'Zero';
        }

        $units = [
            '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
            'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen',
        ];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

        $chunkToWords = function (int $n) use ($units, $tens): string {
            $out = '';
            if ($n >= 100) {
                $out .= $units[intdiv($n, 100)].' Hundred';
                $n %= 100;
                if ($n > 0) {
                    $out .= ' ';
                }
            }
            if ($n >= 20) {
                $out .= $tens[intdiv($n, 10)];
                $n %= 10;
                if ($n > 0) {
                    $out .= ' '.$units[$n];
                }
            } elseif ($n > 0) {
                $out .= $units[$n];
            }

            return $out;
        };

        $parts = [];
        $scales = [
            10000000 => 'Crore',
            100000 => 'Lakh',
            1000 => 'Thousand',
            100 => 'Hundred',
        ];

        foreach ($scales as $value => $label) {
            if ($number >= $value) {
                $count = intdiv($number, $value);
                $number %= $value;
                if ($value === 100) {
                    // handled by chunkToWords for last chunk; skip
                    $number += $count * 100;

                    continue;
                }
                $parts[] = $chunkToWords($count).' '.$label;
            }
        }

        if ($number > 0) {
            $parts[] = $chunkToWords($number);
        }

        return trim(implode(' ', $parts));
    }

    /**
     * Resolve public URL and base64 data URI for a tenant-stored branding image path.
     *
     * @return array{url: string, data_uri: string}
     */
    protected function resolveBrandingImage(string $path): array
    {
        $trimmed = trim($path);
        if ($trimmed === '') {
            return ['url' => '', 'data_uri' => ''];
        }

        $url = (string) tenant_storage_url($trimmed);
        $dataUri = '';

        try {
            if (app()->bound(TenantStorageInterface::class)) {
                $storage = app(TenantStorageInterface::class);
                if ($storage->exists($trimmed)) {
                    $stream = $storage->readStream($trimmed);
                    if ($stream) {
                        $content = stream_get_contents($stream);
                        fclose($stream);
                        if (! empty($content)) {
                            $finfo = new \finfo(FILEINFO_MIME_TYPE);
                            $mime = $finfo->buffer($content) ?: 'image/png';
                            $dataUri = 'data:'.$mime.';base64,'.base64_encode($content);
                        }
                    }
                }
            }
            if ($dataUri === '' && Storage::disk('public')->exists($trimmed)) {
                $absolutePath = Storage::disk('public')->path($trimmed);
                if (is_file($absolutePath) && is_readable($absolutePath)) {
                    $mime = mime_content_type($absolutePath) ?: 'image/png';
                    $dataUri = 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($absolutePath));
                }
            }
        } catch (\Throwable) {
            // Fallback to URL
        }

        return ['url' => $url, 'data_uri' => $dataUri];
    }

    protected function headOfficeProfile(): array
    {
        $logo = $this->resolveBrandingImage((string) Setting::getValue('store_logo_path', ''));
        $watermark = $this->resolveBrandingImage((string) Setting::getValue('store_watermark_path', ''));

        return [
            'name' => trim((string) Setting::getValue('store_name', '')),
            'brand' => trim((string) Setting::getValue('store_brand', '')),
            'address' => trim((string) Setting::getValue('store_address', '')),
            'phone' => trim((string) Setting::getValue('store_phone', '')),
            'whatsapp' => trim((string) Setting::getValue(Setting::KEY_STORE_WHATSAPP, '')),
            'email' => trim((string) Setting::getValue('store_email', '')),
            'website' => trim((string) Setting::getValue('store_website', '')),
            'facebook' => trim((string) Setting::getValue(Setting::KEY_STORE_FACEBOOK, '')),
            'footer_tagline' => trim((string) Setting::getValue(Setting::KEY_STORE_FOOTER_TAGLINE, '')),
            'logo_url' => $logo['url'],
            'logo_data_uri' => $logo['data_uri'],
            'watermark_url' => $watermark['url'],
            'watermark_data_uri' => $watermark['data_uri'],
        ];
    }

    /**
     * Currency for receipts: warehouse currency or tenant store currency.
     */
    protected function receiptCurrency(?Warehouse $warehouse): string
    {
        return $warehouse->currency ?? Setting::getValue('currency', 'BDT');
    }

    /**
     * Eager load necessary relationships for receipt generation.
     */
    protected function prepareOrderForReceipt(SalesOrder $salesOrder): void
    {
        $salesOrder->loadMissing([
            'customer',
            'warehouse',
            'salesperson',
            'creator',
            'items.product',
            'items.variant',
            'payments',
            'refunds',
            'emiPlan',
            'emiInstallments',
        ]);
    }

    /**
     * Generate receipt HTML for a sales order.
     *
     * @param  bool  $forInvoice  When true, uses A4 page width for invoice PDF output.
     * @param  bool  $hideSerialBatch  When true, hides Serial/IMEI/Batch column (from Settings).
     * @param  bool  $isPdf  When true, optimizes styles specifically for DomPDF PDF compilation without screen media rules.
     */
    public function generateReceipt(SalesOrder $salesOrder, ?ReceiptTemplate $template = null, bool $forInvoice = false, bool $hideSerialBatch = false, bool $isPdf = false): string
    {
        // Eager load relationships
        $this->prepareOrderForReceipt($salesOrder);
        $warehouse = $salesOrder->warehouse;

        $effectiveTemplate = $template ?? ReceiptTemplate::getDefault();

        // Always render Cash Memo layout with its dedicated full-page renderer (print, PDF, and email).
        if ($effectiveTemplate !== null && $effectiveTemplate->isCashMemoLayout()) {
            return $this->generateCustomInvoiceTemplate($salesOrder, $warehouse, $effectiveTemplate, $hideSerialBatch, $isPdf);
        }

        // If generating A4 Invoice with thermal/null template, keep Enterprise ERP A4 layout intact.
        if ($forInvoice) {
            return $this->generateA4Invoice($salesOrder, $warehouse, $effectiveTemplate, $hideSerialBatch, $isPdf);
        }

        $template = $effectiveTemplate;

        // If no template, use default structure
        if (! $template) {
            return $this->generateDefaultReceipt($salesOrder, $warehouse, $forInvoice, $hideSerialBatch);
        }

        // Get QR code if enabled
        $qrCodeData = null;
        $qrCodeImage = null;
        if ($template->show_qr_code) {
            $qrCodeData = $template->generateQrCodeData($salesOrder);
            if ($qrCodeData) {
                $qrCodeImage = $this->generateQrCodeImage($qrCodeData);
            }
        }

        // Prepare template variables
        $variables = $this->prepareTemplateVariables($salesOrder, $warehouse, $qrCodeImage, $hideSerialBatch, $template, $isPdf);

        // Build receipt HTML
        $html = '<!DOCTYPE html><html><head>';
        $html .= '<meta charset="UTF-8">';
        $html .= '<title>Receipt - '.$salesOrder->order_number.'</title>';
        $html .= $this->getReceiptStyles($template, $forInvoice);
        $bodyClass = $forInvoice ? ' class="receipt-page-a4"' : '';
        $html .= '</head><body'.$bodyClass.'>';
        $receiptWidth = $forInvoice ? '210mm' : ($template->width.'mm');
        // A4: horizontal inset from @page margin only — avoids double padding in DomPDF vs browser print.
        $receiptPadding = '0';
        $receiptClass = 'receipt'.($forInvoice ? ' receipt-a4' : '');
        $html .= '<div class="'.$receiptClass.'" style="width: '.$receiptWidth.'; max-width: 100%; margin: 0 auto; padding: '.$receiptPadding.';">';

        // Header (for invoice PDF, add warehouse block only when template does not already show store info — avoid duplicate)
        $templateHasStoreInfo = $template->header_template && (
            str_contains($template->header_template, '{{store_name}}') ||
            str_contains($template->header_template, '{{store_address}}') ||
            str_contains($template->header_template, '{{store_phone}}')
        );
        if ($template->header_template || ($forInvoice && $warehouse)) {
            $html .= '<div class="receipt-header">';
            if ($forInvoice) {
                $html .= $this->buildInvoiceCompanyHeaderBlock($this->headOfficeProfile(), $warehouse, $salesOrder);
            }
            // If header template already contains store variables, our header replaces it on invoice view to avoid duplicates.
            if ($template->header_template && ! ($forInvoice && $templateHasStoreInfo)) {
                $html .= $this->replaceTemplateVariables($template->header_template, $variables);
            }
            $html .= '</div>';
        }

        // Body
        if ($template->body_template) {
            $bodyTemplate = $template->body_template;
            // If template body lacks discount placeholders and order has discount, inject after subtotal
            if ($salesOrder->hasAnyDiscount() && ! str_contains($bodyTemplate, '{{discount_block}}') && ! str_contains($bodyTemplate, '{{discount}}') && ! str_contains($bodyTemplate, '{{item_discount}}') && ! str_contains($bodyTemplate, '{{total_discount}}')) {
                if (str_contains($bodyTemplate, '{{subtotal}}')) {
                    $bodyTemplate = preg_replace('/(\{\{subtotal\}\}[^<\n\r]*<\/div>)/i', '$1'."\n".'{{discount_block}}', $bodyTemplate);
                }
            }

            $html .= '<div class="receipt-body">';
            $html .= $this->replaceTemplateVariables($bodyTemplate, $variables);
            // If template body doesn't include total in words or cash memo totals, append it near totals area.
            if (! str_contains($template->body_template, '{{total_in_words}}') && ! str_contains($template->body_template, '{{cash_memo_totals}}')) {
                $html .= '<div style="margin-top:10px; font-size:11px;">'
                    .'<strong>In Words:</strong> '.($variables['{{total_in_words}}'] ?? '')
                    .'</div>';
            }
            // Append refund details (returned products) when present if template doesn't include {{refund_details}}
            if (! str_contains($template->body_template, '{{refund_details}}')) {
                $refundHtml = $this->generateRefundDetailsHtml($salesOrder, $hideSerialBatch);
                if ($refundHtml !== '') {
                    $html .= $refundHtml;
                }
            }
            $html .= '</div>';
        } else {
            // Default body if no template
            $html .= $this->generateDefaultReceiptBody($salesOrder, $warehouse, $qrCodeImage, $hideSerialBatch, $forInvoice);
        }

        // Footer
        if ($template->footer_template) {
            $html .= '<div class="receipt-footer">';
            if ($forInvoice) {
                $html .= $this->signatureBlockHtml();
            }
            $html .= $this->replaceTemplateVariables($template->footer_template, $variables);
            $html .= '</div>';
        } elseif ($forInvoice) {
            // If no footer template exists, still show signatures at the bottom.
            $html .= '<div class="receipt-footer">';
            $html .= $this->signatureBlockHtml();
            $html .= '</div>';
        }

        $html .= '</div></body></html>';

        return $html;
    }

    /**
     * Render a custom full-page invoice template (e.g. Classic Cash Memo A4/A5)
     * cleanly for both browser print and DomPDF output.
     */
    protected function generateCustomInvoiceTemplate(
        SalesOrder $salesOrder,
        ?Warehouse $warehouse,
        ReceiptTemplate $template,
        bool $hideSerialBatch = false,
        bool $isPdf = false
    ): string {
        $qrCodeImage = null;
        if ($template->show_qr_code) {
            $qrCodeData = $template->generateQrCodeData($salesOrder);
            if ($qrCodeData) {
                $qrCodeImage = $this->generateQrCodeImage($qrCodeData);
            }
        }

        $variables = $this->prepareTemplateVariables($salesOrder, $warehouse, $qrCodeImage, $hideSerialBatch, $template, $isPdf);
        $isA5 = $template->resolvedPaperSize() === 'a5';
        $paperLabel = $isA5 ? 'A5 portrait' : 'A4 portrait';
        $paperWidthCss = $isA5 ? '148mm' : '210mm';
        $paperMinHeightCss = $isA5 ? '210mm' : '297mm';
        $fontFamily = ReceiptTemplate::sanitizeFontFamily($template->font_family);
        $fontSize = max(8, min(24, (int) ($template->font_size ?: 12)));

        $screenCss = ! $isPdf ? "
            @media screen {
                body.cash-memo-page {
                    background: #e5e7eb;
                    margin: 0;
                    padding: 32px 16px 64px 16px;
                }
                .cash-memo-sheet {
                    width: {$paperWidthCss};
                    max-width: 100%;
                    min-height: {$paperMinHeightCss};
                    margin: 0 auto;
                    padding: 18px 28px 22px 28px;
                    background: #ffffff;
                    box-shadow: 0 12px 30px rgba(15, 23, 42, 0.14);
                    box-sizing: border-box;
                }
            }
        " : '';

        $html = '<!DOCTYPE html><html><head>';
        $html .= '<meta charset="UTF-8">';
        $html .= '<title>Cash Memo - '.e((string) $salesOrder->order_number).'</title>';
        $html .= "<style>
            @page { size: {$paperLabel}; margin: 0mm; }
            * { box-sizing: border-box; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            body.cash-memo-page {
                font-family: '{$fontFamily}', 'Noto Sans Bengali', 'DejaVu Sans', sans-serif;
                font-size: {$fontSize}px;
                color: #111827;
                margin: 0;
                padding: 0;
                line-height: 1.4;
                background: #ffffff;
            }
            .cash-memo-sheet {
                width: 100%;
                margin: 0 auto;
                padding: 18px 28px 22px 28px;
                background: #ffffff;
                position: relative;
                overflow: hidden;
            }
            .cash-memo-sheet table {
                width: 100%;
                border-collapse: collapse;
            }
            @media print {
                body.cash-memo-page { margin: 0 !important; padding: 0 !important; background: #ffffff !important; }
                .cash-memo-sheet { width: 100% !important; min-height: auto !important; margin: 0 !important; padding: 0 !important; box-shadow: none !important; }
                .no-print { display: none !important; }
            }
            {$screenCss}
        </style>";
        $html .= '</head><body class="cash-memo-page">';
        $html .= '<div class="cash-memo-sheet">';

        if ($template->header_template) {
            $safeHeader = ReceiptTemplate::sanitizeTemplateHtml($template->header_template) ?? '';
            $html .= '<div class="receipt-header">'.$this->replaceTemplateVariables($safeHeader, $variables).'</div>';
        }

        if ($template->body_template) {
            $safeBody = ReceiptTemplate::sanitizeTemplateHtml($template->body_template) ?? '';
            $html .= '<div class="receipt-body">'.$this->replaceTemplateVariables($safeBody, $variables).'</div>';

            if (! str_contains($safeBody, '{{refund_details}}')) {
                $refundHtml = $this->generateRefundDetailsHtml($salesOrder, $hideSerialBatch);
                if ($refundHtml !== '') {
                    $html .= $refundHtml;
                }
            }
        }

        if ($template->footer_template) {
            $safeFooter = ReceiptTemplate::sanitizeTemplateHtml($template->footer_template) ?? '';
            $html .= '<div class="receipt-footer">'.$this->replaceTemplateVariables($safeFooter, $variables).'</div>';
        }

        $html .= '</div></body></html>';

        return $html;
    }

    /**
     * Build Cash Memo dotted-grid items HTML for a real SalesOrder.
     *
     * @param  array<string, string>  $headOffice
     */
    protected function buildCashMemoItemsHtml(
        SalesOrder $salesOrder,
        ?ReceiptTemplate $template,
        bool $hideSerialBatch,
        bool $isPdf,
        array $headOffice
    ): string {
        $settings = $template ? $template->resolvedSettings() : [
            'accent_color' => ReceiptTemplate::DEFAULT_ACCENT_COLOR,
            'min_rows' => ReceiptTemplate::DEFAULT_CASH_MEMO_MIN_ROWS,
            'show_watermark' => true,
        ];

        $accentColor = (string) $settings['accent_color'];
        $minRows = (int) $settings['min_rows'];
        $showWatermark = (bool) $settings['show_watermark'];

        $watermarkSrc = '';
        if ($showWatermark) {
            if ($isPdf) {
                $watermarkSrc = $headOffice['watermark_data_uri']
                    ?: $headOffice['logo_data_uri']
                    ?: $headOffice['watermark_url']
                    ?: $headOffice['logo_url'];
            } else {
                $watermarkSrc = $headOffice['watermark_url']
                    ?: $headOffice['logo_url']
                    ?: $headOffice['watermark_data_uri']
                    ?: $headOffice['logo_data_uri'];
            }
        }

        $returnedSerialsPerItem = $this->getReturnedSerialsPerItem($salesOrder);
        $rows = [];
        $sl = 1;

        foreach ($salesOrder->items as $item) {
            $descriptionHtml = '<div style="font-weight: 600; color: #111827;">'.e((string) $item->product_name).'</div>';

            if ($item->product && ! empty($item->product->custom_field)) {
                $descriptionHtml .= '<div style="font-size: 9.5px; color: #4b5563; margin-top: 1px;">'.e((string) $item->product->custom_field).'</div>';
            }

            if (! $hideSerialBatch) {
                $serialDisplay = $this->getFilteredSerialDisplay($item, $returnedSerialsPerItem);
                if ($serialDisplay !== '' && $serialDisplay !== '—') {
                    $descriptionHtml .= '<div style="font-size: 9.5px; color: #6b7280; margin-top: 1px;">S/N: '.e($serialDisplay).'</div>';
                }
            }

            if ((float) $item->discount_amount > 0) {
                $descriptionHtml .= '<div style="font-size: 9.5px; color: #b91c1c; margin-top: 1px;">Disc: -'.number_format((float) $item->discount_amount, 2).'</div>';
            }

            $qtyFloat = (float) $item->quantity;
            $qtyFormatted = abs($qtyFloat - round($qtyFloat)) < 0.0001
                ? number_format($qtyFloat, 0)
                : number_format($qtyFloat, 2);

            $rows[] = [
                'no' => (string) $sl++,
                'description' => $descriptionHtml,
                'qty' => $qtyFormatted,
                'price' => number_format((float) $item->unit_price, 2),
                'amount' => number_format((float) $item->total_amount, 2),
            ];
        }

        return ReceiptTemplatePresetRegistry::renderCashMemoItemsTable(
            $rows,
            $accentColor,
            $minRows,
            $watermarkSrc
        );
    }

    /**
     * Build Cash Memo totals HTML for a real SalesOrder.
     */
    protected function buildCashMemoTotalsHtml(SalesOrder $salesOrder, ?Warehouse $warehouse): string
    {
        $currency = $this->receiptCurrency($warehouse);
        $payableTotal = (float) $salesOrder->payableTotal();

        return ReceiptTemplatePresetRegistry::renderCashMemoTotalsTable(
            subtotal: (float) $salesOrder->subtotal,
            lineItemDiscount: (float) $salesOrder->totalLineItemDiscount(),
            orderDiscount: (float) $salesOrder->totalOrderDiscount(),
            couponDiscount: (float) $salesOrder->totalCouponDiscount(),
            couponCode: (string) ($salesOrder->coupon_code ?? ''),
            tax: (float) $salesOrder->tax_amount,
            roundOff: $this->resolveRoundOffAmount($salesOrder),
            payableTotal: $payableTotal,
            paid: (float) $salesOrder->paid_amount,
            due: (float) ($salesOrder->due_amount ?? 0),
            currency: $currency,
            inWords: $this->amountInWords($payableTotal, $currency)
        );
    }

    /**
     * Generate Enterprise ERP Standard A4 Invoice with unified smart header.
     */
    protected function generateA4Invoice(SalesOrder $salesOrder, ?Warehouse $warehouse, ?ReceiptTemplate $template = null, bool $hideSerialBatch = false, bool $isPdf = false): string
    {
        $html = '<!DOCTYPE html><html><head>';
        $html .= '<meta charset="UTF-8">';
        $html .= '<title>Invoice - '.htmlspecialchars($salesOrder->order_number).'</title>';
        $html .= $this->getReceiptStyles($template, true, $isPdf);
        $html .= '</head><body class="receipt-page-a4">';
        $html .= '<div class="receipt receipt-a4">';

        $headOffice = $this->headOfficeProfile();
        $watermarkSrc = $isPdf
            ? ($headOffice['watermark_data_uri'] ?: $headOffice['watermark_url'])
            : ($headOffice['watermark_url'] ?: $headOffice['watermark_data_uri']);
        if (! empty($watermarkSrc)) {
            $html .= '<div class="invoice-watermark"><img src="'.htmlspecialchars($watermarkSrc).'" alt="Watermark"></div>';
        }

        // 1. Unified Smart Header Card (Company branding + Invoice meta + Bill To customer strip)
        $html .= $this->buildUnifiedSmartInvoiceHeader($headOffice, $warehouse, $salesOrder);

        // 2. Line Items Table (A4 styled with explicit percentage column widths and aligned headers)
        $html .= '<div class="invoice-items-wrap" style="margin-bottom: 14px;">';
        $html .= $this->generateItemsHtml($salesOrder, $hideSerialBatch, true);
        $html .= '</div>';

        // 3. Totals, Discount & Summary Section
        $html .= $this->buildInvoiceTotalsBlock($salesOrder, $warehouse);

        // 4. Refund details if present
        $refundHtml = $this->generateRefundDetailsHtml($salesOrder, $hideSerialBatch);
        if ($refundHtml !== '') {
            $html .= '<div style="margin-bottom: 14px;">'.$refundHtml.'</div>';
        }

        // 5. Signatures Block & Footer
        $html .= '<div class="receipt-footer" style="margin-top: 20px;">';
        $html .= $this->signatureBlockHtml();
        $html .= '<div style="text-align: center; margin-top: 12px; font-size: 10px; color: #64748b;">';
        $html .= '<p style="margin: 0; font-weight: 600;">Thank you for your business!</p>';
        $html .= '<p style="margin: 2px 0 0 0;">This is a computer-generated invoice. Please keep this invoice for warranty and return claims.</p>';
        $html .= '</div>';
        $html .= '</div>';

        $html .= '</div></body></html>';

        return $html;
    }

    /**
     * Build unified compact Smart ERP invoice header with integrated Bill To row.
     */
    protected function buildUnifiedSmartInvoiceHeader(array $headOffice, ?Warehouse $warehouse, SalesOrder $salesOrder): string
    {
        $storeName = trim((string) ($headOffice['name'] ?? ''));
        $storeBrand = trim((string) ($headOffice['brand'] ?? ''));
        $logoSrc = ! empty($headOffice['logo_url']) ? (string) $headOffice['logo_url'] : '';
        $orderNumber = htmlspecialchars($salesOrder->order_number);
        $dateStr = $salesOrder->order_date ? $salesOrder->order_date->format('d M Y, h:i A') : date('d M Y');
        $paymentMethod = ucfirst(str_replace('_', ' ', $salesOrder->payment_method ?? 'Cash'));
        $paymentStatus = ucfirst($salesOrder->payment_status ?? 'pending');
        $staffName = $salesOrder->staff_or_salesperson_name;
        $staffLabel = $salesOrder->salesperson ? 'Salesperson:' : 'Cashier / Served By:';

        $customer = $salesOrder->customer;
        $customerName = $customer ? $customer->name : 'Walk-in Customer';
        $customerPhone = $customer ? ($customer->phone ?? '') : '';
        $customerEmail = $customer ? ($customer->email ?? '') : '';
        $customerAddress = $customer ? ($customer->address ?? '') : '';

        if ($storeName === '') {
            $storeName = $warehouse ? (string) $warehouse->name : (string) config('app.name', 'MaccPro ERP');
        }

        $html = '<table class="invoice-unified-header-card" style="width: 100%; border-collapse: collapse; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; margin-bottom: 14px; background: #fff;">';

        // Top Row: Brand & Invoice Meta
        $html .= '<tr class="receipt-header">';

        // Left: Store Branding & Contact
        $html .= '<td class="invoice-header-left-col" style="width: 58%; vertical-align: top; text-align: left; padding: 14px 12px 14px 16px; border: none;">';
        if (! empty($logoSrc)) {
            $html .= '<div class="invoice-header-logo-wrap" style="margin-bottom: 6px;"><img src="'.htmlspecialchars($logoSrc).'" alt="Logo" style="display: block; max-width: 110px; max-height: 48px; object-fit: contain;"></div>';
        }
        if ($storeName !== '') {
            $html .= '<div class="invoice-copy-brand invoice-header-store-name-line" style="font-weight: 800; font-size: 15px; line-height: 1.25; margin: 0; padding: 0; margin-bottom: 2px; text-align: left;">'.htmlspecialchars($storeName).'</div>';
            if ($storeBrand !== '' && $storeBrand !== $storeName) {
                $html .= '<div class="invoice-copy-brand invoice-header-store-brand-line" style="font-weight: 600; font-size: 12px; line-height: 1.3; margin: 0; padding: 0; margin-bottom: 4px; text-align: left;">'.htmlspecialchars($storeBrand).'</div>';
            }
        } elseif ($storeBrand !== '') {
            $html .= '<div class="invoice-copy-brand invoice-header-store-name-line" style="font-weight: 800; font-size: 15px; line-height: 1.25; margin: 0; padding: 0; margin-bottom: 4px; text-align: left;">'.htmlspecialchars($storeBrand).'</div>';
        }

        // Head Office contacts
        $headOfficeAddressOneLine = ! empty($headOffice['address'])
            ? preg_replace('/\\s+/', ' ', str_replace(["\r\n", "\n", "\r"], ' ', (string) $headOffice['address']))
            : '';
        $hasHeadOfficeAddress = ($headOfficeAddressOneLine !== '');
        $hasHeadOfficePhone = ! empty($headOffice['phone']);
        $hasHeadOfficeEmail = ! empty($headOffice['email']);
        $hasHeadOfficeWebsite = ! empty($headOffice['website']);
        $hasHeadOfficeDetails = $hasHeadOfficeAddress || $hasHeadOfficePhone || $hasHeadOfficeEmail || $hasHeadOfficeWebsite;

        if ($hasHeadOfficeDetails) {
            $html .= '<div class="invoice-copy-address" style="margin: 0; padding: 0; text-align: left; font-size: 10.5px; line-height: 1.4;">';
            if ($hasHeadOfficeAddress) {
                $html .= '<div><span style="font-weight: 700;">Head Office:</span> '.htmlspecialchars($headOfficeAddressOneLine).'</div>';
            }
            $contactLineParts = [];
            if ($hasHeadOfficePhone) {
                $contactLineParts[] = 'Tel: '.htmlspecialchars($headOffice['phone']);
            }
            if ($hasHeadOfficeEmail) {
                $contactLineParts[] = htmlspecialchars($headOffice['email']);
            }
            if ($hasHeadOfficeWebsite) {
                $contactLineParts[] = htmlspecialchars($headOffice['website']);
            }
            if (! empty($contactLineParts)) {
                $html .= '<div style="margin-top: 1px;">'.implode(' · ', $contactLineParts).'</div>';
            }
            $html .= '</div>';
        }

        // Branch Office contacts
        $showBranchOffice = (bool) Setting::getValue('invoice_show_branch_office', true);
        if ($warehouse && $showBranchOffice) {
            $warehouseAddress = trim((string) ($warehouse->address ?? ''));
            $warehousePhone = trim((string) ($warehouse->phone ?? ''));
            $warehouseEmail = trim((string) ($warehouse->email ?? ''));
            $warehouseWebsite = trim((string) ($warehouse->website ?? ''));

            $isDistinct = ($warehouse->name !== $storeName)
                || ($warehouseAddress !== '' && $warehouseAddress !== (string) ($headOffice['address'] ?? ''))
                || ($warehousePhone !== '' && $warehousePhone !== (string) ($headOffice['phone'] ?? ''))
                || ($warehouseEmail !== '' && $warehouseEmail !== (string) ($headOffice['email'] ?? ''));

            if ($isDistinct || ! $hasHeadOfficeDetails) {
                $html .= '<div class="invoice-copy-branch" style="margin: 0; padding: 0; text-align: left; font-size: 10px; margin-top: 4px; line-height: 1.3;">';
                $branchLabel = $hasHeadOfficeDetails ? 'Branch Office:' : 'Branch:';
                $html .= '<div><span style="font-weight: 700;">'.$branchLabel.'</span> '.htmlspecialchars($warehouse->name ?? '—');
                if ($warehouseAddress !== '') {
                    $html .= ' · '.htmlspecialchars(preg_replace('/\\s+/', ' ', str_replace(["\r\n", "\n", "\r"], ' ', $warehouseAddress)));
                }
                if ($warehousePhone !== '') {
                    $html .= ' · Tel: '.htmlspecialchars($warehousePhone);
                }
                $html .= '</div></div>';
            }
        }
        $html .= '</td>';

        // Right: Invoice Meta & Served By
        $html .= '<td class="invoice-header-right-stack" style="width: 42%; vertical-align: top; text-align: right; padding: 14px 16px 14px 12px; border: none;">';
        $html .= '<div style="font-size: 9px; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; margin-bottom: 2px;">INVOICE</div>';
        $html .= '<div style="font-size: 17px; font-weight: 800; line-height: 1.2; margin-bottom: 4px; word-break: break-all;">'.$orderNumber.'</div>';
        $html .= '<div style="font-size: 10.5px; margin-top: 2px;"><span style="font-weight: 700;">Date:</span> '.htmlspecialchars($dateStr).'</div>';
        $html .= '<div style="font-size: 10.5px; margin-top: 2px;"><span style="font-weight: 700;">Payment:</span> '.htmlspecialchars($paymentMethod).' <span style="font-weight: 700; padding: 1px 5px; border-radius: 3px; font-size: 9px; background: '.($salesOrder->payment_status === 'paid' ? 'rgba(255,255,255,0.25)' : 'rgba(255,255,255,0.2)').';">'.strtoupper($paymentStatus).'</span></div>';
        if ($staffName !== 'N/A') {
            $html .= '<div style="font-size: 10.5px; margin-top: 2px;"><span style="font-weight: 700;">'.$staffLabel.'</span> '.htmlspecialchars($staffName).'</div>';
        }
        $html .= '</td>';

        $html .= '</tr>';

        // Bottom Row: Integrated "Bill To" (Customer) Strip
        $html .= '<tr class="invoice-bill-to-strip" style="background: #f8fafc; border-top: 1px solid #e2e8f0;">';
        $html .= '<td style="width: 50%; vertical-align: middle; text-align: left; padding: 8px 12px 8px 16px; border: none; font-size: 11px; color: #334155;">';
        $html .= '<span style="font-size: 9.5px; font-weight: 700; text-transform: uppercase; color: #64748b; letter-spacing: 0.5px; margin-right: 6px;">BILL TO:</span>';
        $html .= '<strong style="font-size: 12px; color: #0f172a;">'.htmlspecialchars($customerName).'</strong>';
        if ($customerPhone !== '') {
            $html .= '<span style="color: #64748b; margin-left: 8px;">· Tel: '.htmlspecialchars($customerPhone).'</span>';
        }
        $html .= '</td>';

        $html .= '<td style="width: 50%; vertical-align: middle; text-align: right; padding: 8px 16px 8px 12px; border: none; font-size: 11px; color: #475569;">';
        $custRight = [];
        if ($customerEmail !== '') {
            $custRight[] = htmlspecialchars($customerEmail);
        }
        if ($customerAddress !== '') {
            $custRight[] = htmlspecialchars(preg_replace('/\\s+/', ' ', str_replace(["\r\n", "\n", "\r"], ' ', $customerAddress)));
        }
        $html .= implode(' · ', $custRight);
        $html .= '</td>';

        $html .= '</tr></table>';

        return $html;
    }

    /**
     * Build Structured Totals & Summary Block for A4 invoices.
     */
    protected function buildInvoiceTotalsBlock(SalesOrder $salesOrder, ?Warehouse $warehouse): string
    {
        $currency = $this->receiptCurrency($warehouse);
        $lineItemDiscount = (float) $salesOrder->totalLineItemDiscount();
        $orderDiscount = (float) $salesOrder->totalOrderDiscount();
        $couponDiscount = (float) $salesOrder->totalCouponDiscount();
        $tax = (float) $salesOrder->tax_amount;
        $total = (float) $salesOrder->payableTotal();
        $paid = (float) $salesOrder->paid_amount;
        $due = (float) ($salesOrder->due_amount ?? 0);
        $roundOff = (float) ($salesOrder->round_off_amount ?? 0);

        $html = '<div class="invoice-summary-wrap" style="margin-top: 14px; margin-bottom: 16px; width: 100%;">';
        $html .= '<table style="width: 100%; border-collapse: collapse; border: none;"><tr>';

        // Left Side: In words & Customer Wallet
        $html .= '<td style="width: 52%; vertical-align: top; padding: 0 16px 0 0; border: none;">';
        $html .= '<div style="font-size: 11px; color: #334155; padding: 10px 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; margin-bottom: 12px;">';
        $html .= '<strong style="color: #0f172a; font-size: 11px;">Amount in Words:</strong><br><span style="line-height: 1.4;">'.htmlspecialchars($this->amountInWords($total, $currency)).'</span>';
        $html .= '</div>';

        // Customer wallet
        $html .= $this->buildCustomerWalletDetailsBlock($salesOrder, $currency);
        $html .= '</td>';

        // Right Side: Structured Totals Table
        $html .= '<td style="width: 48%; vertical-align: top; padding: 0; border: none;">';
        $html .= '<table style="width: 100%; border-collapse: collapse; font-size: 11px; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; background: #fff;">';
        $html .= '<tr style="border-bottom: 1px solid #f1f5f9;"><td style="padding: 6px 12px; color: #64748b;">Subtotal</td><td style="padding: 6px 12px; text-align: right; font-weight: 600; color: #0f172a;">'.number_format($salesOrder->subtotal, 2).' '.$currency.'</td></tr>';

        if ($lineItemDiscount > 0) {
            $html .= '<tr style="border-bottom: 1px solid #f1f5f9; color: #dc2626;"><td style="padding: 6px 12px;">Item Discount</td><td style="padding: 6px 12px; text-align: right; font-weight: 600;">-'.number_format($lineItemDiscount, 2).' '.$currency.'</td></tr>';
        }
        if ($orderDiscount > 0) {
            $html .= '<tr style="border-bottom: 1px solid #f1f5f9; color: #dc2626;"><td style="padding: 6px 12px;">Order Discount</td><td style="padding: 6px 12px; text-align: right; font-weight: 600;">-'.number_format($orderDiscount, 2).' '.$currency.'</td></tr>';
        }
        if ($couponDiscount > 0) {
            $html .= '<tr style="border-bottom: 1px solid #f1f5f9; color: #dc2626;"><td style="padding: 6px 12px;">Coupon Discount ('.htmlspecialchars($salesOrder->coupon_code ?? '').')</td><td style="padding: 6px 12px; text-align: right; font-weight: 600;">-'.number_format($couponDiscount, 2).' '.$currency.'</td></tr>';
        }
        if ($tax > 0) {
            $html .= '<tr style="border-bottom: 1px solid #f1f5f9;"><td style="padding: 6px 12px; color: #64748b;">Tax ('.number_format($salesOrder->tax_rate ?? 0, 1).'%)</td><td style="padding: 6px 12px; text-align: right; font-weight: 600; color: #0f172a;">'.number_format($tax, 2).' '.$currency.'</td></tr>';
        }
        if ($roundOff != 0) {
            $html .= '<tr style="border-bottom: 1px solid #f1f5f9;"><td style="padding: 6px 12px; color: #64748b;">Round Off</td><td style="padding: 6px 12px; text-align: right; font-weight: 600; color: #0f172a;">'.number_format($roundOff, 2).' '.$currency.'</td></tr>';
        }

        $html .= '<tr style="border-top: 2px solid #0f172a; background: #f8fafc; font-size: 12px;"><td style="padding: 7px 12px; font-weight: 800; color: #0f172a;">Net Total Payable</td><td style="padding: 7px 12px; text-align: right; font-weight: 800; color: #0f172a;">'.number_format($total, 2).' '.$currency.'</td></tr>';
        $excessAllocations = $salesOrder->getExcessPaymentAllocations();
        if ($excessAllocations['has_excess']) {
            $html .= '<tr style="border-top: 1px solid #e2e8f0; background: #f0fdf4;"><td style="padding: 6px 12px; color: #166534; font-weight: 700;">Total Cash Collected at Invoice</td><td style="padding: 6px 12px; text-align: right; font-weight: 800; color: #166534;">'.number_format($excessAllocations['total_collected'], 2).' '.$currency.'</td></tr>';
            if ($salesOrder->payments && $salesOrder->payments->count() > 0) {
                foreach ($salesOrder->payments as $payment) {
                    $pDate = $payment->paid_at ?? $payment->created_at;
                    $method = ucfirst(str_replace('_', ' ', $payment->payment_method));
                    $html .= '<tr><td style="padding: 2px 12px 2px 24px; color: #15803d; font-size: 10.5px;">└ Settled this invoice on '.$pDate->format('d-M-Y h:i A').' ('.htmlspecialchars($method).')</td><td style="padding: 2px 12px 2px 12px; text-align: right; font-weight: 600; color: #15803d; font-size: 10.5px;">'.number_format($payment->amount, 2).' '.$currency.'</td></tr>';
                    if ((float) ($payment->settlement_adjustment ?? 0) > 0) {
                        $html .= '<tr><td style="padding: 2px 12px 2px 36px; color: #b45309; font-weight: 500; font-size: 10px;">└ Payment Difference (Settled)</td><td style="padding: 2px 12px 2px 12px; text-align: right; font-weight: 600; color: #b45309; font-size: 10px;">'.number_format($payment->settlement_adjustment, 2).' '.$currency.'</td></tr>';
                    }
                }
            } else {
                $html .= '<tr><td style="padding: 2px 12px 2px 24px; color: #15803d; font-size: 10.5px;">└ Settled this invoice</td><td style="padding: 2px 12px 2px 12px; text-align: right; font-weight: 600; color: #15803d; font-size: 10.5px;">'.number_format($excessAllocations['this_order_paid'], 2).' '.$currency.'</td></tr>';
            }
            foreach ($excessAllocations['other_orders'] as $oo) {
                $html .= '<tr><td style="padding: 2px 12px 2px 24px; color: #c2410c; font-size: 10.5px;">└ Excess Auto-Allocated (FIFO to Order #'.htmlspecialchars($oo['order_number']).')</td><td style="padding: 2px 12px 2px 12px; text-align: right; color: #c2410c; font-size: 10.5px; font-weight: 600;">'.number_format($oo['amount'], 2).' '.$currency.'</td></tr>';
            }
            if ($excessAllocations['opening_due_total'] > 0.005) {
                $html .= '<tr><td style="padding: 2px 12px 2px 24px; color: #b45309; font-size: 10.5px;">└ Excess Applied to Opening Due</td><td style="padding: 2px 12px 2px 12px; text-align: right; color: #b45309; font-size: 10.5px; font-weight: 600;">'.number_format($excessAllocations['opening_due_total'], 2).' '.$currency.'</td></tr>';
            }
        } else {
            if ($paid == 0) {
                $html .= '<tr style="border-top: 1px solid #e2e8f0;"><td style="padding: 6px 12px; color: #16a34a; font-weight: 600;">Paid Amount ('.htmlspecialchars(ucfirst($salesOrder->payment_method ?? 'Cash')).')</td><td style="padding: 6px 12px; text-align: right; font-weight: 700; color: #16a34a;">'.number_format($paid, 2).' '.$currency.'</td></tr>';
            } else {
                $html .= '<tr style="border-top: 1px solid #e2e8f0;"><td style="padding: 6px 12px; color: #16a34a; font-weight: 600;">Total Paid Amount</td><td style="padding: 6px 12px; text-align: right; font-weight: 700; color: #16a34a;">'.number_format($paid, 2).' '.$currency.'</td></tr>';
                if ($salesOrder->payments && $salesOrder->payments->count() > 0) {
                    foreach ($salesOrder->payments as $payment) {
                        $pDate = $payment->paid_at ?? $payment->created_at;
                        $method = ucfirst(str_replace('_', ' ', $payment->payment_method));
                        $html .= '<tr><td style="padding: 2px 12px 2px 24px; color: #15803d; font-weight: 400; font-size: 10.5px;">└ On '.$pDate->format('d-M-Y h:i A').' ('.htmlspecialchars($method).')</td><td style="padding: 2px 12px 2px 12px; text-align: right; font-weight: 500; color: #15803d; font-size: 10.5px;">'.number_format($payment->amount, 2).' '.$currency.'</td></tr>';
                        if ((float) ($payment->settlement_adjustment ?? 0) > 0) {
                            $html .= '<tr><td style="padding: 2px 12px 2px 36px; color: #b45309; font-weight: 500; font-size: 10px;">└ Payment Difference (Settled)</td><td style="padding: 2px 12px 2px 12px; text-align: right; font-weight: 600; color: #b45309; font-size: 10px;">'.number_format($payment->settlement_adjustment, 2).' '.$currency.'</td></tr>';
                        }
                        if (! empty($payment->notes) && preg_match('/Change:\s*([\d,\.]+)/i', $payment->notes, $changeMatches)) {
                            $changeVal = (float) str_replace(',', '', $changeMatches[1]);
                            if ($changeVal > 0) {
                                $html .= '<tr><td style="padding: 2px 12px 2px 36px; color: #64748b; font-weight: 500; font-size: 10px;">└ Change Returned</td><td style="padding: 2px 12px 2px 12px; text-align: right; font-weight: 600; color: #64748b; font-size: 10px;">'.number_format($changeVal, 2).' '.$currency.'</td></tr>';
                            }
                        }
                    }
                } else {
                    $pDate = $salesOrder->updated_at;
                    $html .= '<tr><td style="padding: 2px 12px 2px 24px; color: #15803d; font-weight: 400; font-size: 10.5px;">└ On '.$pDate->format('d-M-Y h:i A').' ('.htmlspecialchars(ucfirst($salesOrder->payment_method ?? 'Cash')).')</td><td style="padding: 2px 12px 2px 12px; text-align: right; font-weight: 500; color: #15803d; font-size: 10.5px;">'.number_format($paid, 2).' '.$currency.'</td></tr>';
                }
            }
        }

        $totalSettlementAdj = (float) ($salesOrder->relationLoaded('payments')
            ? $salesOrder->payments->sum('settlement_adjustment')
            : $salesOrder->payments()->sum('settlement_adjustment'));
        if ($totalSettlementAdj > 0) {
            $html .= '<tr style="border-top: 1px solid #fef3c7; background: #fffbeb; color: #b45309;"><td style="padding: 5px 12px; font-weight: 600; font-size: 10.5px;">Settlement Difference (Cleared)</td><td style="padding: 5px 12px; text-align: right; font-weight: 700; font-size: 10.5px;">'.number_format($totalSettlementAdj, 2).' '.$currency.'</td></tr>';
        }

        if ($due > 0) {
            $html .= '<tr style="border-top: 1px solid #fca5a5; background: #fef2f2; color: #dc2626;"><td style="padding: 6px 12px; font-weight: 700;">Balance Due</td><td style="padding: 6px 12px; text-align: right; font-weight: 800;">'.number_format($due, 2).' '.$currency.'</td></tr>';
        }

        $html .= '</table>';
        $html .= '</td>';

        $html .= '</tr></table></div>';

        return $html;
    }

    /**
     * Build customer wallet & credit summary block for invoice and receipts.
     */
    protected function buildCustomerWalletDetailsBlock(SalesOrder $salesOrder, string $currency): string
    {
        $customer = $salesOrder->customer;
        if (! $customer) {
            return '';
        }

        try {
            $walletSummary = $this->customerService->getCustomerWalletSummary($customer);
            $storeCredit = (float) ($walletSummary['store_credit_balance'] ?? 0);
            $refundOwed = (float) ($walletSummary['refund_owed'] ?? 0);
            $walletSummaryTotalDue = (float) ($walletSummary['total_due'] ?? 0);
            $walletBalance = (float) ($walletSummary['wallet_balance'] ?? 0);
            $loyaltyPoints = (float) ($walletSummary['loyalty_points'] ?? 0);
            $pointsValue = (float) ($walletSummary['points_value'] ?? 0);

            $presentInvoiceDue = (float) ($salesOrder->due_amount ?? 0);
            $excessAllocations = $salesOrder->getExcessPaymentAllocations();
            $excessToPastOrders = (float) ($excessAllocations['total_excess'] ?? 0);

            if ($salesOrder->status === SalesOrder::STATUS_COMPLETED) {
                $previousDue = max(0, $walletSummaryTotalDue - $presentInvoiceDue + $excessToPastOrders);
                $presentDue = $walletSummaryTotalDue;
            } else {
                $previousDue = $walletSummaryTotalDue;
                $presentDue = $previousDue + $presentInvoiceDue;
                if ($presentInvoiceDue > 0) {
                    $walletBalance -= $presentInvoiceDue;
                }
            }

            if ($storeCredit == 0 && $refundOwed == 0 && $presentDue == 0 && $previousDue == 0 && $walletBalance == 0 && $loyaltyPoints == 0) {
                return '';
            }

            $html = '<div style="padding: 10px 12px; border: 1px solid #bfdbfe; background: #eff6ff; border-radius: 6px; font-size: 11px;">';
            $html .= '<div style="font-weight: 700; color: #1d4ed8; margin-bottom: 6px; font-size: 11px;">Customer Balance Summary</div>';

            if ($storeCredit > 0) {
                $html .= '<div style="display: flex; justify-content: space-between; margin: 3px 0;"><span>Store Credit:</span><span>'.number_format($storeCredit, 2).' '.$currency.'</span></div>';
            }
            if ($refundOwed > 0) {
                $html .= '<div style="display: flex; justify-content: space-between; margin: 3px 0;"><span>Refund to Receive:</span><span style="color:#0d9488;">'.number_format($refundOwed, 2).' '.$currency.'</span></div>';
            }
            if ($previousDue > 0) {
                $html .= '<div style="display: flex; justify-content: space-between; margin: 3px 0; color: #64748b;"><span>Previous Due:</span><span style="font-weight:600; font-family:monospace;">'.number_format($previousDue, 2).' '.$currency.'</span></div>';
            }
            if ($presentInvoiceDue > 0) {
                $html .= '<div style="display: flex; justify-content: space-between; margin: 3px 0; color: #64748b;"><span>Present Invoice Due:</span><span style="font-weight:600; font-family:monospace;">'.number_format($presentInvoiceDue, 2).' '.$currency.'</span></div>';
            }
            if ($presentDue > 0) {
                $html .= '<div style="display: flex; justify-content: space-between; margin: 3px 0; font-weight: 700;"><span>Present Due:</span><span style="color:#dc2626; font-weight:700; font-family:monospace;">'.number_format($presentDue, 2).' '.$currency.'</span></div>';
            }

            if ($storeCredit > 0 || $refundOwed > 0 || $walletBalance >= 0) {
                $html .= '<div style="display: flex; justify-content: space-between; margin: 3px 0; font-weight: 700; border-top: 1px dashed #cbd5e1; padding-top: 4px;"><span>Net Wallet Balance:</span><span style="color:'.($walletBalance >= 0 ? '#059669' : '#dc2626').';">'.number_format($walletBalance, 2).' '.$currency.'</span></div>';
            }

            if ($loyaltyPoints > 0) {
                $html .= '<div style="display: flex; justify-content: space-between; margin: 3px 0; font-size: 10px; color: #4b5563;"><span>Loyalty Points:</span><span>'.number_format($loyaltyPoints, 0).' pts ('.number_format($pointsValue, 2).' '.$currency.')</span></div>';
            }
            $html .= '</div>';

            return $html;
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * Generate default receipt HTML.
     */
    protected function generateDefaultReceipt(SalesOrder $salesOrder, ?Warehouse $warehouse, bool $forInvoice = false, bool $hideSerialBatch = false): string
    {
        $qrCodeData = $salesOrder->order_number;
        $qrCodeImage = $this->generateQrCodeImage($qrCodeData);

        $html = '<!DOCTYPE html><html><head>';
        $html .= '<meta charset="UTF-8">';
        $html .= '<title>Receipt - '.$salesOrder->order_number.'</title>';
        $html .= $this->getReceiptStyles(null, $forInvoice);
        $bodyClass = $forInvoice ? ' class="receipt-page-a4"' : '';
        $html .= '</head><body'.$bodyClass.'>';
        $receiptWidth = $forInvoice ? '210mm' : '80mm';
        $receiptClass = 'receipt'.($forInvoice ? ' receipt-a4' : '');
        $html .= '<div class="'.$receiptClass.'" style="width: '.$receiptWidth.'; max-width: 100%; margin: 0 auto; padding: 0;">';
        $html .= $this->generateDefaultReceiptBody($salesOrder, $warehouse, $qrCodeImage, $hideSerialBatch, $forInvoice);
        $html .= '</div></body></html>';

        return $html;
    }

    /**
     * Generate default receipt body.
     */
    protected function generateDefaultReceiptBody(SalesOrder $salesOrder, ?Warehouse $warehouse, ?string $qrCodeImage = null, bool $hideSerialBatch = false, bool $forInvoice = false): string
    {
        $html = '';

        // Header (include email/website for invoice; skip if no warehouse)
        if ($warehouse) {
            $html .= '<div class="receipt-header" style="text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 15px;">';
            if ($warehouse->logo && (app(TenantStorageInterface::class)->exists($warehouse->logo) || Storage::disk('public')->exists($warehouse->logo))) {
                $html .= '<img src="'.tenant_storage_url($warehouse->logo).'" style="max-width: 100px; max-height: 60px; margin-bottom: 10px;">';
            }
            $html .= '<h1 style="margin: 5px 0; font-size: 20px; font-weight: bold;">'.htmlspecialchars($warehouse->name ?? '').'</h1>';
            if (! empty($warehouse->address)) {
                $html .= '<p style="margin: 3px 0; font-size: 11px;">'.htmlspecialchars($warehouse->address).'</p>';
            }
            if (! empty($warehouse->phone)) {
                $html .= '<p style="margin: 3px 0; font-size: 11px;">Tel: '.htmlspecialchars($warehouse->phone).'</p>';
            }
            if ($forInvoice && ! empty($warehouse->email)) {
                $html .= '<p style="margin: 3px 0; font-size: 11px;">Email: '.htmlspecialchars($warehouse->email).'</p>';
            }
            if ($forInvoice && ! empty($warehouse->website)) {
                $html .= '<p style="margin: 3px 0; font-size: 11px;">'.htmlspecialchars($warehouse->website).'</p>';
            }
            $html .= '</div>';
        }

        // Order info
        $html .= '<div class="order-info" style="margin-bottom: 15px; font-size: 12px;">';
        $html .= '<div><strong>Order #:</strong> '.htmlspecialchars($salesOrder->order_number).'</div>';
        $html .= '<div><strong>Date:</strong> '.$salesOrder->order_date->format('Y-m-d H:i:s').'</div>';
        if ($salesOrder->customer) {
            $html .= '<div><strong>Customer:</strong> '.htmlspecialchars($salesOrder->customer->name).'</div>';
            if ($salesOrder->customer->phone) {
                $html .= '<div><strong>Phone:</strong> '.htmlspecialchars($salesOrder->customer->phone).'</div>';
            }
            if ($salesOrder->customer->email) {
                $html .= '<div><strong>Email:</strong> '.htmlspecialchars($salesOrder->customer->email).'</div>';
            }
        }
        // Staff / Salesperson / Cashier info
        $staffName = $salesOrder->staff_or_salesperson_name;
        if ($staffName !== 'N/A') {
            $label = $salesOrder->salesperson ? 'Salesperson:' : 'Cashier / Served By:';
            $html .= '<div><strong>'.$label.'</strong> '.htmlspecialchars($staffName).'</div>';
        }
        $html .= '</div>';

        // Items
        $html .= '<table style="width: 100%; border-collapse: collapse; margin-bottom: 15px; font-size: 12px;">';
        $html .= '<thead><tr style="border-bottom: 1px solid #000;">';
        $html .= '<th style="text-align: left; padding: 5px;">Item</th>';
        if (! $hideSerialBatch) {
            $html .= '<th style="text-align: left; padding: 5px;">Serial/IMEI / Batch</th>';
        }
        $html .= '<th style="text-align: right; padding: 5px;">Qty</th>';
        $html .= '<th style="text-align: right; padding: 5px;">Price</th>';
        $html .= '<th style="text-align: right; padding: 5px;">Total</th>';
        $html .= '</tr></thead><tbody>';

        $returnedSerialsPerItem = $this->getReturnedSerialsPerItem($salesOrder);
        foreach ($salesOrder->items as $item) {
            $serialDisplay = $this->getFilteredSerialDisplay($item, $returnedSerialsPerItem);
            $customFieldHtml = ($item->product && ! empty($item->product->custom_field))
                ? '<div style="font-size: 10px; color: #555; margin-top: 2px;">'.htmlspecialchars($item->product->custom_field).'</div>'
                : '';
            $itemDiscountHtml = ((float) $item->discount_amount > 0)
                ? '<div style="font-size: 10px; color: #dc2626; margin-top: 1px;">Disc: -'.number_format($item->discount_amount, 2).'</div>'
                : '';
            $html .= '<tr style="border-bottom: 1px solid #ddd;">';
            $html .= '<td style="padding: 5px;">'.htmlspecialchars($item->product_name).$customFieldHtml.'</td>';
            if (! $hideSerialBatch) {
                $html .= '<td style="padding: 5px; font-size: 11px;">'.htmlspecialchars($serialDisplay).'</td>';
            }
            $html .= '<td style="text-align: right; padding: 5px;">'.number_format($item->quantity, 2).'</td>';
            $html .= '<td style="text-align: right; padding: 5px;">'.number_format($item->unit_price, 2).$itemDiscountHtml.'</td>';
            $html .= '<td style="text-align: right; padding: 5px;">'.number_format($item->total_amount, 2).'</td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table>';

        $lineItemDiscount = (float) $salesOrder->totalLineItemDiscount();
        $orderDiscount = (float) $salesOrder->totalOrderDiscount();
        $couponDiscount = (float) $salesOrder->totalCouponDiscount();

        // Totals
        $html .= '<div class="totals" style="border-top: 2px solid #000; padding-top: 10px; margin-top: 15px;">';
        $html .= '<div style="display: flex; justify-content: space-between; margin: 5px 0; font-size: 12px;">';
        $html .= '<span>Subtotal:</span><span>'.number_format($salesOrder->subtotal, 2).' '.$this->receiptCurrency($warehouse).'</span>';
        $html .= '</div>';
        if ($lineItemDiscount > 0) {
            $html .= '<div style="display: flex; justify-content: space-between; margin: 5px 0; font-size: 12px; color: #dc2626;">';
            $html .= '<span>Item Discount:</span><span>-'.number_format($lineItemDiscount, 2).' '.$this->receiptCurrency($warehouse).'</span>';
            $html .= '</div>';
        }
        if ($orderDiscount > 0) {
            $html .= '<div style="display: flex; justify-content: space-between; margin: 5px 0; font-size: 12px; color: #dc2626;">';
            $html .= '<span>'.($lineItemDiscount > 0 ? 'Order Discount:' : 'Discount:').'</span><span>-'.number_format($orderDiscount, 2).' '.$this->receiptCurrency($warehouse).'</span>';
            $html .= '</div>';
        }
        if ($salesOrder->tax_amount > 0) {
            $html .= '<div style="display: flex; justify-content: space-between; margin: 5px 0; font-size: 12px;">';
            $html .= '<span>Tax:</span><span>'.number_format($salesOrder->tax_amount, 2).' '.$this->receiptCurrency($warehouse).'</span>';
            $html .= '</div>';
        }
        if ($couponDiscount > 0) {
            $html .= '<div style="display: flex; justify-content: space-between; margin: 5px 0; font-size: 12px; color: #dc2626;">';
            $html .= '<span>Coupon ('.htmlspecialchars($salesOrder->coupon_code ?? '').'):</span><span>-'.number_format($couponDiscount, 2).' '.$this->receiptCurrency($warehouse).'</span>';
            $html .= '</div>';
        }
        if ($salesOrder->loyalty_points_used > 0) {
            $html .= '<div style="display: flex; justify-content: space-between; margin: 5px 0; font-size: 12px;">';
            $html .= '<span>Loyalty Points Used:</span><span>-'.number_format($salesOrder->loyalty_points_used, 2).' '.$this->receiptCurrency($warehouse).'</span>';
            $html .= '</div>';
        }
        $roundOff = $this->resolveRoundOffAmount($salesOrder);
        if ($roundOff != 0.0) {
            $grossTotal = round((float) $salesOrder->grossTotalBeforeRoundOff(), 2);
            $html .= '<div style="display: flex; justify-content: space-between; margin: 5px 0; font-size: 12px;">';
            $html .= '<span>Bill Amount:</span><span>'.number_format($grossTotal, 2).' '.$this->receiptCurrency($warehouse).'</span>';
            $html .= '</div>';
            $html .= '<div style="display: flex; justify-content: space-between; margin: 5px 0; font-size: 12px;">';
            $html .= '<span>Round Off:</span><span>'.number_format($roundOff, 2).' '.$this->receiptCurrency($warehouse).'</span>';
            $html .= '</div>';
        }
        $html .= '<div style="display: flex; justify-content: space-between; margin: 10px 0; font-size: 16px; font-weight: bold; border-top: 1px solid #000; padding-top: 5px;">';
        $html .= '<span>'.($roundOff > 0 ? 'Final Payable:' : 'Total:').'</span><span>'.number_format($salesOrder->payableTotal(), 2).' '.$this->receiptCurrency($warehouse).'</span>';
        $html .= '</div>';

        $html .= '<div style="margin-top:6px; font-size: 11px;">'
            .'<strong>In Words:</strong> '.htmlspecialchars($this->amountInWords((float) $salesOrder->payableTotal(), $this->receiptCurrency($warehouse)))
            .'</div>';
        $html .= '</div>';

        // EMI info (when order is on EMI)
        if ($salesOrder->isEmi()) {
            $salesOrder->loadMissing('emiPlan');
            $currency = $this->receiptCurrency($warehouse);
            $html .= '<div class="emi-info" style="margin-top: 12px; padding: 10px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 12px;">';
            $html .= '<div style="font-weight: bold; margin-bottom: 8px;">EMI Details</div>';
            $html .= '<div style="display: flex; justify-content: space-between; margin: 4px 0;"><span>Total Amount:</span><span>'.number_format($salesOrder->total_amount, 2).' '.$currency.'</span></div>';
            $html .= '<div style="display: flex; justify-content: space-between; margin: 4px 0;"><span>Down Payment:</span><span>'.number_format($salesOrder->down_payment, 2).' '.$currency.'</span></div>';
            $html .= '<div style="display: flex; justify-content: space-between; margin: 4px 0;"><span>EMI Plan:</span><span>'.htmlspecialchars($salesOrder->emiPlan ? $salesOrder->emiPlan->display_name : '').'</span></div>';
            $html .= '<div style="display: flex; justify-content: space-between; margin: 4px 0;"><span>Monthly Installment:</span><span>'.number_format($salesOrder->emi_monthly_amount, 2).' '.$currency.'</span></div>';
            $html .= '<div style="display: flex; justify-content: space-between; margin: 4px 0;"><span>Next Due Date:</span><span>'.($salesOrder->emi_next_due_date ? $salesOrder->emi_next_due_date->format('Y-m-d') : '—').'</span></div>';
            $html .= '<div style="display: flex; justify-content: space-between; margin: 4px 0; font-weight: bold;"><span>Remaining Balance:</span><span>'.number_format($salesOrder->emi_remaining_balance ?? 0, 2).' '.$currency.'</span></div>';
            $html .= '</div>';
        }

        // Payment info
        $html .= '<div class="payment-info" style="margin-top: 15px; font-size: 12px; border-top: 1px solid #ddd; padding-top: 10px;">';
        $html .= '<div><strong>Payment Status:</strong> '.ucfirst($salesOrder->payment_status ?? 'pending').'</div>';

        // Show payment methods (could be multiple)
        if ($salesOrder->payments && $salesOrder->payments->count() > 0) {
            $html .= '<div style="margin-top: 8px;"><strong>Payments Breakdown:</strong></div>';
            foreach ($salesOrder->payments as $payment) {
                $method = ucfirst(str_replace('_', ' ', $payment->payment_method));
                $pDate = $payment->paid_at ?? $payment->created_at;
                $html .= '<div style="margin-left: 15px; font-size: 11px;">';
                $html .= '└ '.$method.': '.number_format($payment->amount, 2).' '.$this->receiptCurrency($warehouse);
                $html .= ' <span style="font-size: 10px; color: #64748b;">('.$pDate->format('d-M-Y h:i A').')</span>';
                if ($payment->reference_number) {
                    $html .= ' (Ref: '.htmlspecialchars($payment->reference_number).')';
                }
                $html .= '</div>';
                if ((float) ($payment->settlement_adjustment ?? 0) > 0) {
                    $html .= '<div style="margin-left: 25px; font-size: 10px; color: #b45309;">';
                    $html .= '└ Payment Difference (Settled): '.number_format($payment->settlement_adjustment, 2).' '.$this->receiptCurrency($warehouse);
                    $html .= '</div>';
                }
            }
        } elseif ($salesOrder->payment_method) {
            $html .= '<div><strong>Payment Method:</strong> '.ucfirst(str_replace('_', ' ', $salesOrder->payment_method)).'</div>';
        }

        $paidFallbackHtml = '';
        if ($salesOrder->paid_amount > 0 && (! $salesOrder->payments || $salesOrder->payments->count() === 0)) {
            $paidFallbackHtml = ' <span style="font-size: 10px; color: #64748b; font-weight: normal;">('.$salesOrder->updated_at->format('d-M-Y h:i A').')</span>';
        }

        $html .= '<div style="margin-top: 5px;"><strong>Total Paid:</strong> '.number_format($salesOrder->paid_amount, 2).' '.$this->receiptCurrency($warehouse).$paidFallbackHtml.'</div>';

        $totalSettlementAdj = (float) ($salesOrder->relationLoaded('payments')
            ? $salesOrder->payments->sum('settlement_adjustment')
            : $salesOrder->payments()->sum('settlement_adjustment'));
        if ($totalSettlementAdj > 0) {
            $html .= '<div style="margin-top: 2px; color: #b45309; font-size: 11px;"><strong>Settlement Difference:</strong> '.number_format($totalSettlementAdj, 2).' '.$this->receiptCurrency($warehouse).'</div>';
        }

        if ($salesOrder->due_amount > 0) {
            $html .= '<div style="color: #dc2626; font-weight: bold;"><strong>Due:</strong> '.number_format($salesOrder->due_amount, 2).' '.$this->receiptCurrency($warehouse).'</div>';
        }

        if ($salesOrder->paid_amount > $salesOrder->total_amount) {
            $html .= '<div><strong>Change:</strong> '.number_format($salesOrder->paid_amount - $salesOrder->total_amount, 2).' '.$this->receiptCurrency($warehouse).'</div>';
        }

        if ($salesOrder->loyalty_points_earned > 0) {
            $html .= '<div style="margin-top: 5px; color: #059669;"><strong>Loyalty Points Earned:</strong> '.number_format($salesOrder->loyalty_points_earned, 0).' points</div>';
        }

        $html .= '</div>';

        // Invoice Refund Details (includes returned products table for product_return refunds)
        $html .= $this->generateRefundDetailsHtml($salesOrder, $hideSerialBatch);

        // QR Code (A4 invoice uses smaller spacing via .receipt-a4 .qr-code in getReceiptStyles)
        if ($qrCodeImage) {
            $html .= '<div class="qr-code" style="text-align: center; margin-top: 20px; padding-top: 15px; border-top: 1px solid #ddd;">';
            $html .= '<img src="'.$qrCodeImage.'" alt="QR Code" style="max-width: 100px; max-height: 100px;">';
            $html .= '<p style="font-size: 10px; margin-top: 5px;">Order #'.htmlspecialchars($salesOrder->order_number).'</p>';
            $html .= '</div>';
        }

        // Footer
        $html .= '<div class="receipt-footer" style="text-align: center; margin-top: 20px; padding-top: 10px; border-top: 1px solid #ddd; font-size: 10px;">';
        if ($warehouse && ! empty($warehouse->receipt_footer)) {
            $html .= '<p>'.nl2br(htmlspecialchars($warehouse->receipt_footer)).'</p>';
        }
        $html .= '<p>Thank you for your business!</p>';
        $html .= '</div>';

        return $html;
    }

    /**
     * Build returned serials/batches per order item from product_return refunds.
     */
    protected function getReturnedSerialsPerItem(SalesOrder $salesOrder): array
    {
        $returnedSerialsPerItem = [];
        foreach ($salesOrder->refunds ?? [] as $refund) {
            if ($refund->refund_type !== SalesOrderRefund::TYPE_PRODUCT_RETURN || empty($refund->details)) {
                continue;
            }
            foreach ($refund->details as $line) {
                $itemId = (int) ($line['item_id'] ?? $line['sales_order_item_id'] ?? 0);
                if ($itemId > 0) {
                    $serialStr = trim((string) ($line['serial_imei'] ?? ''));
                    if ($serialStr !== '') {
                        $parts = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $serialStr))));
                        foreach ($parts as $p) {
                            $returnedSerialsPerItem[$itemId] = $returnedSerialsPerItem[$itemId] ?? [];
                            $returnedSerialsPerItem[$itemId][] = $p;
                        }
                    }
                }
            }
        }

        foreach ($salesOrder->returns ?? [] as $salesReturn) {
            foreach ($salesReturn->items ?? [] as $returnItem) {
                $itemId = (int) ($returnItem->sales_order_item_id ?? 0);
                if ($itemId > 0) {
                    $serialStr = trim((string) ($returnItem->serial_imei ?? ''));
                    if ($serialStr !== '') {
                        $parts = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $serialStr))));
                        foreach ($parts as $p) {
                            $returnedSerialsPerItem[$itemId] = $returnedSerialsPerItem[$itemId] ?? [];
                            $returnedSerialsPerItem[$itemId][] = $p;
                        }
                    }
                }
            }
        }

        return $returnedSerialsPerItem;
    }

    /**
     * Get serial/batch display for an item with returned serials filtered out.
     */
    protected function getFilteredSerialDisplay(SalesOrderItem $item, array $returnedSerialsPerItem): string
    {
        $returnedSerials = $returnedSerialsPerItem[$item->id] ?? [];
        $serialOrBatchRaw = trim((string) ($item->serial_imei ?? ''));
        if ($serialOrBatchRaw === '') {
            $allSerials = $item->getBatchNumbersArray();
        } else {
            $allSerials = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $serialOrBatchRaw))));
        }
        if (empty($allSerials)) {
            $display = $item->serial_or_batch_display ?? '—';

            return $display !== '—' ? $display : '—';
        }
        $remainingSerials = ! empty($returnedSerials)
            ? array_values(array_diff($allSerials, $returnedSerials))
            : $allSerials;

        return ! empty($remainingSerials) ? implode(', ', $remainingSerials) : '—';
    }

    /**
     * Build warehouse info block for invoice PDF header (name, address, phone, email, website).
     */
    protected function buildInvoiceWarehouseHeaderBlock(Warehouse $warehouse): string
    {
        $html = '<div class="receipt-header-store" style="text-align: center; margin-bottom: 12px;">';
        $html .= '<div class="invoice-copy-brand" style="font-weight: bold; font-size: 14px; margin-bottom: 4px;">'.htmlspecialchars($warehouse->name ?? '').'</div>';
        $html .= '<div class="invoice-copy-address">';
        if (! empty($warehouse->address)) {
            $html .= '<div style="font-size: 11px;">'.htmlspecialchars($warehouse->address).'</div>';
        }
        if (! empty($warehouse->phone)) {
            $html .= '<div style="font-size: 11px;">Tel: '.htmlspecialchars($warehouse->phone).'</div>';
        }
        if (! empty($warehouse->email)) {
            $html .= '<div style="font-size: 11px;">Email: '.htmlspecialchars($warehouse->email).'</div>';
        }
        if (! empty($warehouse->website)) {
            $html .= '<div style="font-size: 11px;">'.htmlspecialchars($warehouse->website).'</div>';
        }
        $html .= '</div></div>';

        return $html;
    }

    /**
     * Invoice header (A4): left — logo, store name, optional brand, head office, branch; right — invoice meta.
     */
    protected function buildInvoiceCompanyHeaderBlock(array $headOffice, ?Warehouse $warehouse, SalesOrder $salesOrder): string
    {
        $logoSrc = $headOffice['logo_data_uri'] ?? ($headOffice['logo_url'] ?? '');
        $accentBorder = htmlspecialchars((string) Setting::getValue('invoice_accent_color', '#ea580c'));
        // No border on this wrapper — DomPDF can mis-measure borders on wide blocks and shift columns. Use a bar div below.
        $html = '<div class="invoice-company-header" style="padding-bottom: 0; margin-bottom: 14px; width:100%;">';

        $od = $salesOrder->order_date;
        $dateStr = $od ? $od->format('F j, Y') : '—';
        $timeStr = $od ? $od->format('g:i A') : '—';
        $orderNumber = htmlspecialchars($salesOrder->order_number ?? '', ENT_QUOTES, 'UTF-8');

        $storeName = trim((string) ($headOffice['name'] ?? ''));
        $storeBrand = trim((string) ($headOffice['brand'] ?? ''));

        // If store_name is not configured in Settings, fallback to warehouse name or app name
        if ($storeName === '') {
            $storeName = $warehouse ? (string) $warehouse->name : (string) config('app.name', 'MaccPro ERP');
        }

        // Logo sits above the info row so store name, brand, and right "Invoice" block share the same vertical start.
        if (! empty($logoSrc)) {
            $html .= '<div class="invoice-header-logo-wrap" style="margin-bottom:12px;"><img src="'.htmlspecialchars($logoSrc).'" alt="Logo" style="display:block; max-width:120px; max-height:72px; object-fit:contain;"></div>';
        }

        // PDF-safe: two-column row — left stack and invoice meta top-align to the same baseline row.
        $html .= '<table class="invoice-header-main-table" style="width:100%; border-collapse:collapse;"><tr>';
        $html .= '<td class="invoice-header-left-col" style="width:58%; vertical-align:top; text-align:left; padding:0 14px 0 0;">';

        if ($storeName !== '') {
            $html .= '<div class="invoice-copy-brand invoice-header-store-name-line" style="font-weight:800; font-size:16px; line-height:1.25; margin:0; padding:0; margin-bottom:4px; text-align:left;">'.htmlspecialchars($storeName).'</div>';
            if ($storeBrand !== '' && $storeBrand !== $storeName) {
                $html .= '<div class="invoice-copy-brand invoice-header-store-brand-line" style="font-weight:600; font-size:13px; line-height:1.3; margin:0; padding:0; margin-bottom:8px; text-align:left;">'.htmlspecialchars($storeBrand).'</div>';
            }
        } elseif ($storeBrand !== '') {
            $html .= '<div class="invoice-copy-brand invoice-header-store-name-line" style="font-weight:800; font-size:16px; line-height:1.25; margin:0; padding:0; margin-bottom:8px; text-align:left;">'.htmlspecialchars($storeBrand).'</div>';
        }

        // Head Office / Main Store Info
        $headOfficeAddressOneLine = ! empty($headOffice['address'])
            ? preg_replace('/\\s+/', ' ', str_replace(["\r\n", "\n", "\r"], ' ', (string) $headOffice['address']))
            : '';
        $hasHeadOfficeAddress = ($headOfficeAddressOneLine !== '');
        $hasHeadOfficePhone = ! empty($headOffice['phone']);
        $hasHeadOfficeEmail = ! empty($headOffice['email']);
        $hasHeadOfficeWebsite = ! empty($headOffice['website']);
        $hasHeadOfficeDetails = $hasHeadOfficeAddress || $hasHeadOfficePhone || $hasHeadOfficeEmail || $hasHeadOfficeWebsite;

        if ($hasHeadOfficeDetails) {
            $html .= '<div class="invoice-copy-address" style="margin:0; padding:0; text-align:left;">';
            if ($hasHeadOfficeAddress) {
                $html .= '<div style="font-size:11px; margin-top:2px;"><span style="font-weight:700;">Head Office:</span> '.htmlspecialchars($headOfficeAddressOneLine).'</div>';
            }
            if ($hasHeadOfficePhone) {
                $html .= '<div style="font-size:11px; margin-top:2px;">Tel: '.htmlspecialchars($headOffice['phone']).'</div>';
            }
            if ($hasHeadOfficeEmail) {
                $html .= '<div style="font-size:11px; margin-top:2px;">Email: '.htmlspecialchars($headOffice['email']).'</div>';
            }
            if ($hasHeadOfficeWebsite) {
                $html .= '<div style="font-size:11px; margin-top:2px;">'.htmlspecialchars($headOffice['website']).'</div>';
            }
            $html .= '</div>';
        }

        // Branch Office / Warehouse Info
        $showBranchOffice = (bool) Setting::getValue('invoice_show_branch_office', true);
        if ($warehouse && $showBranchOffice) {
            $warehouseAddress = trim((string) ($warehouse->address ?? ''));
            $warehousePhone = trim((string) ($warehouse->phone ?? ''));
            $warehouseEmail = trim((string) ($warehouse->email ?? ''));
            $warehouseWebsite = trim((string) ($warehouse->website ?? ''));

            // Check if warehouse has distinct info to show
            $isDistinct = ($warehouse->name !== $storeName)
                || ($warehouseAddress !== '' && $warehouseAddress !== (string) ($headOffice['address'] ?? ''))
                || ($warehousePhone !== '' && $warehousePhone !== (string) ($headOffice['phone'] ?? ''))
                || ($warehouseEmail !== '' && $warehouseEmail !== (string) ($headOffice['email'] ?? ''));

            if ($isDistinct || ! $hasHeadOfficeDetails) {
                $html .= '<div class="invoice-copy-branch" style="margin:0; padding:0; text-align:left;">';
                $branchLabel = $hasHeadOfficeDetails ? 'Branch Office:' : 'Branch:';
                $html .= '<div style="font-size:11px; margin-top:'.($hasHeadOfficeDetails ? '6px' : '2px').';"><span style="font-weight:700;">'.$branchLabel.'</span> '.htmlspecialchars($warehouse->name ?? '—').'</div>';
                if ($warehouseAddress !== '') {
                    $html .= '<div style="font-size:11px; margin-top:2px;">'.nl2br(htmlspecialchars($warehouseAddress)).'</div>';
                }
                if ($warehousePhone !== '') {
                    $html .= '<div style="font-size:11px; margin-top:2px;">Tel: '.htmlspecialchars($warehousePhone).'</div>';
                }
                if ($warehouseEmail !== '') {
                    $html .= '<div style="font-size:11px; margin-top:2px;">Email: '.htmlspecialchars($warehouseEmail).'</div>';
                }
                if ($warehouseWebsite !== '') {
                    $html .= '<div style="font-size:11px; margin-top:2px;">'.htmlspecialchars($warehouseWebsite).'</div>';
                }
                $html .= '</div>';
            }
        }

        $html .= '</td>';

        $html .= '<td class="invoice-header-right-stack" style="width:42%; vertical-align:top; text-align:right; padding:0 0 0 14px;">';
        $html .= '<div style="font-size:10px; font-weight:700; letter-spacing:2px; text-transform:uppercase; margin:0; padding:0; margin-bottom:6px; text-align:right;">Invoice</div>';
        $html .= '<div style="font-size:20px; font-weight:800; line-height:1.2; margin:0; padding:0; margin-bottom:12px; word-break:break-all; text-align:right;">'.$orderNumber.'</div>';
        $html .= '<div style="font-size:11px; margin:0; padding:0; margin-top:4px; text-align:right;"><span style="font-weight:700;">Date:</span> '.htmlspecialchars($dateStr).'</div>';
        $html .= '<div style="font-size:11px; margin:0; padding:0; margin-top:4px; text-align:right;"><span style="font-weight:700;">Time:</span> '.htmlspecialchars($timeStr).'</div>';
        $html .= '</td>';

        $html .= '</tr></table>';
        $html .= '<div class="invoice-company-header-accent-bar" style="height:2px; margin-top:12px; margin-bottom:0; padding:0; line-height:0; font-size:0; background:'.$accentBorder.'; border:0;"></div>';
        $html .= '</div>';

        return $html;
    }

    /**
     * Prepare template variables for replacement.
     */
    protected function prepareTemplateVariables(
        SalesOrder $salesOrder,
        ?Warehouse $warehouse,
        ?string $qrCodeImage = null,
        bool $hideSerialBatch = false,
        ?ReceiptTemplate $template = null,
        bool $isPdf = false
    ): array {
        $headOffice = $this->headOfficeProfile();
        $showLogo = $template ? (bool) $template->show_logo : true;
        $storeLogoSrc = $isPdf
            ? ($headOffice['logo_data_uri'] ?: $headOffice['logo_url'])
            : ($headOffice['logo_url'] ?: $headOffice['logo_data_uri']);
        $watermarkSrc = $isPdf
            ? ($headOffice['watermark_data_uri'] ?: $headOffice['logo_data_uri'] ?: $headOffice['watermark_url'] ?: $headOffice['logo_url'])
            : ($headOffice['watermark_url'] ?: $headOffice['logo_url'] ?: $headOffice['watermark_data_uri'] ?: $headOffice['logo_data_uri']);

        $templateSettings = $template ? $template->resolvedSettings() : [
            'accent_color' => ReceiptTemplate::DEFAULT_ACCENT_COLOR,
            'dark_color' => ReceiptTemplate::DEFAULT_DARK_COLOR,
            'min_rows' => ReceiptTemplate::DEFAULT_CASH_MEMO_MIN_ROWS,
            'show_watermark' => true,
            'show_corner_accent' => true,
            'signature_left_label' => ReceiptTemplate::DEFAULT_SIGNATURE_LEFT_LABEL,
            'signature_right_label' => ReceiptTemplate::DEFAULT_SIGNATURE_RIGHT_LABEL,
        ];

        $currency = $this->receiptCurrency($warehouse);
        $roundOff = $this->resolveRoundOffAmount($salesOrder);
        $grossTotal = round((float) $salesOrder->grossTotalBeforeRoundOff(), 2);
        $lineItemDiscount = (float) $salesOrder->totalLineItemDiscount();
        $orderDiscount = (float) $salesOrder->totalOrderDiscount();
        $couponDiscount = (float) $salesOrder->totalCouponDiscount();
        $totalDiscount = (float) $salesOrder->totalAllDiscounts();

        $discountBlockHtml = '';
        if ($lineItemDiscount > 0) {
            $discountBlockHtml .= '<div style="display: flex; justify-content: space-between; margin: 5px 0; font-size: 12px; color: #dc2626;">'
                .'<span>Item Discount:</span><span>-'.number_format($lineItemDiscount, 2).' '.e($currency).'</span></div>';
        }
        if ($orderDiscount > 0) {
            $discountBlockHtml .= '<div style="display: flex; justify-content: space-between; margin: 5px 0; font-size: 12px; color: #dc2626;">'
                .'<span>'.($lineItemDiscount > 0 ? 'Order Discount:' : 'Discount:').'</span><span>-'.number_format($orderDiscount, 2).' '.e($currency).'</span></div>';
        }
        if ($couponDiscount > 0) {
            $discountBlockHtml .= '<div style="display: flex; justify-content: space-between; margin: 5px 0; font-size: 12px; color: #dc2626;">'
                .'<span>Coupon ('.htmlspecialchars($salesOrder->coupon_code ?? '', ENT_QUOTES, 'UTF-8').'):</span><span>-'.number_format($couponDiscount, 2).' '.e($currency).'</span></div>';
        }

        $storeName = ! empty($headOffice['name']) ? $headOffice['name'] : ($warehouse?->name ?? config('app.name', 'MaccPro ERP'));
        $staffName = e((string) $salesOrder->staff_or_salesperson_name);
        $customerAddress = $salesOrder->customer ? (string) ($salesOrder->customer->address ?? '') : '';
        $customerEmail = $salesOrder->customer ? (string) ($salesOrder->customer->email ?? '') : '';
        $excessAllocations = $salesOrder->getExcessPaymentAllocations();
        $combinedTemplate = ($template?->header_template ?? '').($template?->body_template ?? '').($template?->footer_template ?? '');
        $needsCashMemoItems = ($template && $template->isCashMemoLayout()) || str_contains($combinedTemplate, '{{cash_memo_items}}');
        $needsCashMemoTotals = ($template && $template->isCashMemoLayout()) || str_contains($combinedTemplate, '{{cash_memo_totals}}');
        $cashMemoItemsHtml = $needsCashMemoItems
            ? $this->buildCashMemoItemsHtml($salesOrder, $template, $hideSerialBatch, $isPdf, $headOffice)
            : '';
        $cashMemoTotalsHtml = $needsCashMemoTotals
            ? $this->buildCashMemoTotalsHtml($salesOrder, $warehouse)
            : '';

        return [
            // Store branding & contact = Head Office
            '{{store_name}}' => e((string) $storeName),
            '{{store_brand}}' => e((string) ($headOffice['brand'] ?? '')),
            '{{store_address}}' => e((string) ($headOffice['address'] ?? '')),
            '{{store_phone}}' => e((string) ($headOffice['phone'] ?? '')),
            '{{store_whatsapp}}' => e((string) ($headOffice['whatsapp'] ?? '')),
            '{{store_email}}' => e((string) ($headOffice['email'] ?? '')),
            '{{store_website}}' => e((string) ($headOffice['website'] ?? '')),
            '{{store_facebook}}' => e((string) ($headOffice['facebook'] ?? '')),
            '{{store_footer_tagline}}' => e((string) ($headOffice['footer_tagline'] ?? '')),
            '{{store_logo}}' => ($showLogo && ! empty($storeLogoSrc))
                ? '<img src="'.e((string) $storeLogoSrc).'" alt="Logo" style="display: block; max-width: 115px; max-height: 70px; object-fit: contain;">'
                : '',
            '{{store_watermark}}' => ($templateSettings['show_watermark'] && ! empty($watermarkSrc))
                ? '<img src="'.e((string) $watermarkSrc).'" alt="Watermark" style="max-width: 280px; max-height: 280px; object-fit: contain;">'
                : '',
            '{{corner_accent}}' => ReceiptTemplatePresetRegistry::cornerAccentSvg(
                (string) $templateSettings['accent_color'],
                (string) $templateSettings['dark_color'],
                (bool) $templateSettings['show_corner_accent']
            ),
            '{{accent_color}}' => e((string) $templateSettings['accent_color']),
            '{{dark_color}}' => e((string) $templateSettings['dark_color']),
            '{{signature_left_label}}' => e((string) $templateSettings['signature_left_label']),
            '{{signature_right_label}}' => e((string) $templateSettings['signature_right_label']),

            // Branch office = Warehouse
            '{{branch_name}}' => e((string) ($warehouse?->name ?? '')),
            '{{branch_address}}' => e((string) ($warehouse?->address ?? '')),
            '{{branch_phone}}' => e((string) ($warehouse?->phone ?? '')),
            '{{branch_email}}' => e((string) ($warehouse?->email ?? '')),
            '{{branch_website}}' => e((string) ($warehouse?->website ?? '')),

            '{{order_number}}' => e((string) $salesOrder->order_number),
            '{{order_date}}' => $salesOrder->order_date ? $salesOrder->order_date->format('Y-m-d H:i:s') : '',
            '{{order_date_short}}' => $salesOrder->order_date ? $salesOrder->order_date->format('Y-m-d') : '',
            '{{order_time}}' => $salesOrder->order_date ? $salesOrder->order_date->format('H:i:s') : '',
            '{{customer_name}}' => e((string) ($salesOrder->customer->name ?? 'Walk-in Customer')),
            '{{customer_phone}}' => e((string) ($salesOrder->customer->phone ?? '')),
            '{{customer_email}}' => e($customerEmail),
            '{{customer_address}}' => e(preg_replace('/\s+/', ' ', trim($customerAddress)) ?? ''),
            '{{salesperson}}' => $staffName,
            '{{salesperson_name}}' => $staffName,
            '{{cashier}}' => $staffName,
            '{{cashier_name}}' => $staffName,
            '{{served_by}}' => $staffName,
            '{{billed_by}}' => $staffName,
            '{{subtotal}}' => number_format($salesOrder->subtotal, 2),
            '{{discount_block}}' => $discountBlockHtml,
            '{{item_discount}}' => number_format((float) $salesOrder->totalLineItemDiscount(), 2),
            '{{order_discount}}' => number_format((float) $salesOrder->totalOrderDiscount(), 2),
            '{{coupon_discount}}' => number_format((float) $salesOrder->totalCouponDiscount(), 2),
            '{{total_discount}}' => number_format($totalDiscount, 2),
            '{{discount}}' => number_format($totalDiscount, 2),
            '{{tax}}' => number_format($salesOrder->tax_amount, 2),
            '{{total}}' => number_format($salesOrder->payableTotal(), 2),
            '{{paid}}' => number_format($salesOrder->paid_amount, 2),
            '{{total_collected_at_invoice}}' => number_format($excessAllocations['total_collected'], 2),
            '{{excess_allocated_amount}}' => number_format($excessAllocations['total_excess'], 2),
            '{{due}}' => number_format($salesOrder->due_amount ?? 0, 2),
            '{{due_amount}}' => number_format($salesOrder->due_amount ?? 0, 2),
            '{{payment_status}}' => ucfirst($salesOrder->payment_status ?? 'pending'),
            '{{change}}' => number_format(max(0, $salesOrder->paid_amount - $salesOrder->total_amount), 2),
            '{{payment_method}}' => e(ucfirst(str_replace('_', ' ', $salesOrder->payment_method ?? ''))),
            '{{loyalty_points_used}}' => number_format($salesOrder->loyalty_points_used ?? 0, 2),
            '{{loyalty_points_earned}}' => number_format($salesOrder->loyalty_points_earned ?? 0, 0),
            '{{coupon_code}}' => e((string) ($salesOrder->coupon_code ?? '')),
            '{{round_off}}' => number_format($roundOff, 2),
            '{{round_off_amount}}' => number_format($roundOff, 2),
            '{{gross_total}}' => number_format($grossTotal, 2),
            '{{currency}}' => e($currency),
            '{{total_in_words}}' => e($this->amountInWords((float) $salesOrder->payableTotal(), $currency)),
            '{{qr_code}}' => $qrCodeImage ? '<img src="'.$qrCodeImage.'" alt="QR Code" style="max-width: 100px;">' : '',
            '{{items}}' => $this->generateItemsHtml($salesOrder, $hideSerialBatch),
            '{{cash_memo_items}}' => $cashMemoItemsHtml,
            '{{cash_memo_totals}}' => $cashMemoTotalsHtml,
            // EMI (empty when not EMI order)
            '{{emi_plan}}' => $salesOrder->isEmi() && $salesOrder->emiPlan ? e((string) $salesOrder->emiPlan->display_name) : '',
            '{{down_payment}}' => $salesOrder->isEmi() ? number_format($salesOrder->down_payment ?? 0, 2) : '',
            '{{emi_monthly_amount}}' => $salesOrder->isEmi() ? number_format($salesOrder->emi_monthly_amount ?? 0, 2) : '',
            '{{emi_next_due_date}}' => $salesOrder->isEmi() && $salesOrder->emi_next_due_date ? $salesOrder->emi_next_due_date->format('Y-m-d') : '',
            '{{emi_remaining_balance}}' => $salesOrder->isEmi() ? number_format($salesOrder->emi_remaining_balance ?? 0, 2) : '',
            // Refund details
            '{{refund_details}}' => $this->generateRefundDetailsHtml($salesOrder, $hideSerialBatch),
            '{{total_refunded}}' => $salesOrder->refunds ? number_format($salesOrder->refunds->sum('amount'), 2) : '0.00',
        ];
    }

    /**
     * Generate items HTML for template and invoice.
     */
    protected function generateItemsHtml(SalesOrder $salesOrder, bool $hideSerialBatch = false, bool $forInvoice = false): string
    {
        $html = '<table class="receipt-items-table" style="width: 100%; border-collapse: collapse; font-size: 11px;">';
        $html .= '<thead><tr style="border-bottom: 1px solid #000;">';

        if ($forInvoice) {
            $html .= '<th style="width: 5%; text-align: center; padding: 8px 6px;">#</th>';
            $html .= '<th style="width: '.($hideSerialBatch ? '53%' : '37%').'; text-align: left; padding: 8px 6px;">Item Description</th>';
            if (! $hideSerialBatch) {
                $html .= '<th style="width: 22%; text-align: left; padding: 8px 6px;">Serial / IMEI / Batch</th>';
            }
            $html .= '<th style="width: 8%; text-align: right; padding: 8px 6px;">Qty</th>';
            $html .= '<th style="width: 12%; text-align: right; padding: 8px 6px;">Unit Price</th>';
            $html .= '<th style="width: 16%; text-align: right; padding: 8px 6px;">Line Total</th>';
        } else {
            $html .= '<th style="text-align: left; padding: 4px 2px;">Item</th>';
            if (! $hideSerialBatch) {
                $html .= '<th style="text-align: left; padding: 4px 2px;">Serial/Batch</th>';
            }
            $html .= '<th style="text-align: right; padding: 4px 2px;">Qty</th>';
            $html .= '<th style="text-align: right; padding: 4px 2px;">Price</th>';
            $html .= '<th style="text-align: right; padding: 4px 2px;">Total</th>';
        }

        $html .= '</tr></thead><tbody>';

        $returnedSerialsPerItem = $this->getReturnedSerialsPerItem($salesOrder);
        $sl = 1;
        foreach ($salesOrder->items as $item) {
            $serialDisplay = $this->getFilteredSerialDisplay($item, $returnedSerialsPerItem);
            $customFieldHtml = ($item->product && ! empty($item->product->custom_field))
                ? '<div style="font-size: 10px; color: #555; margin-top: 2px;">'.htmlspecialchars($item->product->custom_field).'</div>'
                : '';
            $itemDiscountHtml = ((float) $item->discount_amount > 0)
                ? '<div style="font-size: 10px; color: #dc2626; margin-top: 1px; font-weight: 500;">Disc: -'.number_format($item->discount_amount, 2).'</div>'
                : '';

            $html .= '<tr style="border-bottom: 1px solid #f1f5f9;">';
            if ($forInvoice) {
                $html .= '<td style="text-align: center; padding: 8px 6px; vertical-align: top; color: #64748b;">'.$sl++.'</td>';
            }
            $html .= '<td style="text-align: left; padding: '.($forInvoice ? '8px 6px' : '4px 2px').'; vertical-align: top;">'
                .'<div style="font-weight: 600; color: #0f172a;">'.htmlspecialchars($item->product_name).'</div>'
                .$customFieldHtml
                .'</td>';

            if (! $hideSerialBatch) {
                $html .= '<td style="text-align: left; padding: '.($forInvoice ? '8px 6px' : '4px 2px').'; vertical-align: top; font-size: 10px; color: #475569; word-break: break-all;">'
                    .htmlspecialchars($serialDisplay ?: '—')
                    .'</td>';
            }

            if ($forInvoice) {
                $html .= '<td style="text-align: right; padding: 8px 6px; vertical-align: top; font-weight: 500;">'.number_format($item->quantity, 2).'</td>';
                $html .= '<td style="text-align: right; padding: 8px 6px; vertical-align: top; color: #334155;">'.number_format($item->unit_price, 2).$itemDiscountHtml.'</td>';
                $html .= '<td style="text-align: right; padding: 8px 6px; vertical-align: top; font-weight: 700; color: #0f172a;">'.number_format($item->total_amount, 2).'</td>';
            } else {
                $html .= '<td style="text-align: right; padding: 4px 2px; vertical-align: top;">'.number_format($item->quantity, 2).'</td>';
                $html .= '<td style="text-align: right; padding: 4px 2px; vertical-align: top;">'.number_format($item->unit_price, 2).$itemDiscountHtml.'</td>';
                $html .= '<td style="text-align: right; padding: 4px 2px; vertical-align: top; font-weight: 600;">'.number_format($item->total_amount, 2).'</td>';
            }

            $html .= '</tr>';
        }

        $html .= '</tbody></table>';

        return $html;
    }

    /**
     * Generate refund details HTML for template.
     */
    protected function generateRefundDetailsHtml(SalesOrder $salesOrder, bool $hideSerialBatch = false): string
    {
        $refunds = $salesOrder->refunds ? $salesOrder->refunds->sortByDesc('processed_at') : collect();
        $warehouse = $salesOrder->warehouse;
        $currency = $this->receiptCurrency($warehouse);
        $html = '';

        if ($refunds->isNotEmpty()) {
            $totalRefunded = $refunds->sum('amount');
            $html .= '<div style="margin-top: 12px; padding: 10px; border: 1px solid #fca5a5; background: #fef2f2; border-radius: 6px; font-size: 12px;">';
            $html .= '<div style="font-weight: bold; color: #dc2626; margin-bottom: 8px;">Invoice Refund Details</div>';
            $html .= '<div style="margin-bottom: 6px;"><strong>Total Refunded:</strong> '.number_format($totalRefunded, 2).' '.$currency.'</div>';

            foreach ($refunds->values() as $index => $refund) {
                $refundTypeLabel = $refund->refund_type === 'full'
                    ? 'Full refund'
                    : ($refund->refund_type === 'product_return' ? 'Product return' : 'Partial refund');

                $refundDate = $refund->processed_at
                    ? $refund->processed_at->format('Y-m-d H:i')
                    : ($refund->created_at ? $refund->created_at->format('Y-m-d H:i') : '—');

                $processedBy = $refund->processedByUser ? $refund->processedByUser->name : '—';

                $html .= '<div style="margin-left: 10px; margin-bottom: 6px; font-size: 11px; border-left: 3px solid #fca5a5; padding-left: 8px;">';
                $html .= '<div>';
                $html .= '<strong>Refund #'.($index + 1).':</strong> '.number_format($refund->amount, 2).' '.$currency.' ('.$refundTypeLabel.') — '.$refundDate;
                if ($refund->reason) {
                    $html .= ' — '.htmlspecialchars($refund->reason);
                }
                $html .= ' (by '.htmlspecialchars($processedBy).')';
                $html .= '</div>';

                // Per-product details for product returns
                if ($refund->refund_type === 'product_return' && ! empty($refund->details)) {
                    $html .= '<div style="margin-top: 4px;">';
                    $html .= '<table style="width: 100%; border-collapse: collapse; font-size: 11px; margin-top: 2px; background: #fff7ed;">';
                    $html .= '<thead><tr>';
                    $html .= '<th style="text-align:left; padding:3px; border-bottom:1px solid #fed7aa;">Product</th>';
                    if (! $hideSerialBatch) {
                        $html .= '<th style="text-align:left; padding:3px; border-bottom:1px solid #fed7aa;">Serial / Batch</th>';
                    }
                    $html .= '<th style="text-align:right; padding:3px; border-bottom:1px solid #fed7aa;">Qty</th>';
                    $html .= '<th style="text-align:right; padding:3px; border-bottom:1px solid #fed7aa;">Unit</th>';
                    $html .= '<th style="text-align:right; padding:3px; border-bottom:1px solid #fed7aa;">Refund</th>';
                    $html .= '<th style="text-align:left; padding:3px; border-bottom:1px solid #fed7aa;">Stock</th>';
                    $html .= '</tr></thead><tbody>';

                    foreach ($refund->details as $line) {
                        $qty = (float) ($line['quantity'] ?? 0);
                        $unitPrice = (float) ($line['unit_price'] ?? 0);
                        $lineRefund = $qty * $unitPrice;
                        $serialOrBatch = $line['serial_imei'] ?? '';
                        $productName = $line['product_name'] ?? '—';

                        $html .= '<tr>';
                        $html .= '<td style="padding:3px;">'.htmlspecialchars($productName).'</td>';
                        if (! $hideSerialBatch) {
                            $html .= '<td style="padding:3px; font-family:monospace; font-size:10px;">'.($serialOrBatch ? htmlspecialchars($serialOrBatch) : '—').'</td>';
                        }
                        $html .= '<td style="padding:3px; text-align:right;">'.number_format($qty, 2).'</td>';
                        $html .= '<td style="padding:3px; text-align:right;">'.number_format($unitPrice, 2).'</td>';
                        $html .= '<td style="padding:3px; text-align:right;">'.number_format($lineRefund, 2).'</td>';

                        $restoredToStock = ! empty($line['restored_to_stock']);
                        $stockLabel = $restoredToStock ? 'Restored' : 'Not restored';
                        $stockColor = $restoredToStock ? '#16a34a' : '#6b7280';
                        $html .= '<td style="padding:3px; color:'.$stockColor.'; font-size:10px;">'.$stockLabel.'</td>';

                        $html .= '</tr>';
                    }

                    $html .= '</tbody></table>';
                    $html .= '</div>';
                }

                $html .= '</div>';
            }
            $html .= '</div>';
        }

        return $html;
    }

    /**
     * Replace template variables in string.
     */
    protected function replaceTemplateVariables(string $template, array $variables): string
    {
        $sanitized = ReceiptTemplate::sanitizeTemplateHtml($template) ?? '';

        return str_replace(array_keys($variables), array_values($variables), $sanitized);
    }

    /**
     * Get receipt styles.
     */
    protected function getReceiptStyles(?ReceiptTemplate $template = null, bool $forInvoice = false, bool $isPdf = false): string
    {
        $fontFamily = ReceiptTemplate::sanitizeFontFamily($template?->font_family);
        $fontSize = max(8, min(24, (int) ($template?->font_size ?? 12)));
        $pageRule = $forInvoice ? '@page { size: A4 portrait; margin: 10mm 12mm; }' : '';
        $invoiceHeaderBg = (string) Setting::getValue('invoice_header_bg', '#ea580c');
        $invoiceHeaderText = (string) Setting::getValue('invoice_header_text_color', '#ffffff');
        $invoiceTableHeaderBg = (string) Setting::getValue('invoice_table_header_bg', $invoiceHeaderBg);
        $invoiceAccent = (string) Setting::getValue('invoice_accent_color', $invoiceHeaderBg);
        $copyBrand = (string) Setting::getValue('invoice_copy_brand_name_color', '#ffffff');
        $copyAddress = (string) Setting::getValue('invoice_copy_address_color', '#fff7ed');
        $copyBranch = (string) Setting::getValue('invoice_copy_branch_color', '#ffedd5');

        $screenStyles = ($forInvoice && ! $isPdf) ? '
            @media screen {
                body.receipt-page-a4 {
                    background-color: #f1f5f9 !important;
                    min-height: 100vh;
                    margin: 0 !important;
                    padding: 40px 16px 80px 16px !important;
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                }
                .receipt-a4 {
                    width: 210mm !important;
                    max-width: 820px !important;
                    min-height: 297mm;
                    background: #ffffff !important;
                    padding: 16mm 18mm !important;
                    margin: 0 auto !important;
                    border-radius: 8px;
                    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
                    box-sizing: border-box;
                }
            }
            @media print {
                body.receipt-page-a4 {
                    background: #ffffff !important;
                    margin: 0 !important;
                    padding: 0 !important;
                }
                .receipt-a4 {
                    width: 100% !important;
                    max-width: 100% !important;
                    min-height: auto !important;
                    margin: 0 !important;
                    padding: 0 !important;
                    box-shadow: none !important;
                    border-radius: 0 !important;
                }
            }
        ' : '';

        $pdfDirectStyles = ($forInvoice && $isPdf) ? '
            body.receipt-page-a4 {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .receipt-a4 {
                width: 100% !important;
                max-width: 100% !important;
                min-height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
                border-radius: 0 !important;
            }
        ' : '';

        $a4Styles = $forInvoice ? '
            .receipt-a4 { position: relative !important; }
            .receipt-a4 .invoice-watermark {
                position: absolute;
                top: 35%;
                left: 20%;
                width: 60%;
                text-align: center;
                opacity: 0.08;
                z-index: 0;
                pointer-events: none;
            }
            .receipt-a4 .invoice-watermark img {
                max-width: 100%;
                max-height: 260px;
                display: block;
                margin: 0 auto;
            }
            .receipt-a4 .receipt-header { background: '.$invoiceHeaderBg.'; color: '.$invoiceHeaderText.' !important; padding: 14px 18px !important; margin: 0 !important; border: none !important; text-align: left; }
            .receipt-a4 .invoice-unified-header-card { border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; margin-bottom: 16px; background: #fff; }
            .receipt-a4 .invoice-bill-to-strip { background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 8px 18px; font-size: 11px; color: #334155; }
            .receipt-a4 .receipt-header h1, .receipt-a4 .receipt-header p { color: '.$invoiceHeaderText.' !important; margin: 2px 0; }
            .receipt-a4 .receipt-header .invoice-copy-brand, .receipt-a4 .receipt-header .invoice-copy-brand * { color: '.$copyBrand.' !important; }
            .receipt-a4 .receipt-header .invoice-copy-address, .receipt-a4 .receipt-header .invoice-copy-address div, .receipt-a4 .receipt-header .invoice-copy-address span { color: '.$copyAddress.' !important; }
            .receipt-a4 .receipt-header .invoice-copy-branch, .receipt-a4 .receipt-header .invoice-copy-branch div, .receipt-a4 .receipt-header .invoice-copy-branch span { color: '.$copyBranch.' !important; }
            .receipt-a4 .receipt-header .invoice-header-right-stack, .receipt-a4 .receipt-header .invoice-header-right-stack div, .receipt-a4 .receipt-header .invoice-header-right-stack span { color: '.$invoiceHeaderText.' !important; }
            .receipt-a4 .receipt-header .invoice-company-header { text-align: left !important; }
            .receipt-a4 .invoice-header-main-table { border: none !important; border-radius: 0 !important; overflow: visible !important; box-shadow: none !important; }
            .receipt-a4 .invoice-signature-layout-table { border: none !important; border-radius: 0 !important; overflow: visible !important; box-shadow: none !important; }
            .receipt-a4 .receipt-header .invoice-header-main-table td { padding: 0 !important; vertical-align: top !important; }
            .receipt-a4 .receipt-header .invoice-header-left-col, .receipt-a4 .receipt-header .invoice-header-left-col > div { text-align: left !important; }
            .receipt-a4 .receipt-header .invoice-header-right-stack, .receipt-a4 .receipt-header .invoice-header-right-stack > div { text-align: right !important; }
            .receipt-a4 .receipt-header img { max-height: 52px; }
            .receipt-a4 table:not(.invoice-header-main-table):not(.invoice-signature-layout-table):not(.invoice-unified-header-card) { border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; background: transparent !important; }
            .receipt-a4 table thead tr { background: '.$invoiceTableHeaderBg.'; color: '.$invoiceHeaderText.'; }
            .receipt-a4 table th { padding: 9px 8px !important; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; border: none !important; }
            .receipt-a4 table tbody tr { border-bottom: 1px solid #f1f5f9; }
            .receipt-a4 table tbody tr:nth-child(even) { background: rgba(250, 250, 250, 0.6); }
            .receipt-a4 table td { padding: 8px 8px !important; font-size: 11px; color: #111827; }
            .receipt-a4 .totals { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px !important; margin-top: 14px !important; max-width: 320px; margin-left: auto; }
            .receipt-a4 .payment-info, .receipt-a4 .refund-info { border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px !important; margin-top: 14px !important; background: #fff; }
            .receipt-a4 .qr-code { margin-top: 8px !important; padding-top: 8px !important; }
            .receipt-a4 .receipt-footer { border-top: 2px solid #e2e8f0 !important; margin-top: 12px !important; padding-top: 12px !important; text-align: center; color: #374151; font-size: 11px; }
            .receipt-a4 .emi-info { border-radius: 8px; border-color: #e2e8f0; }
            .receipt-a4 a { color: '.$invoiceAccent.'; }
        ' : '';

        return "
        <style>
            {$pageRule}
            @media print {
                body { margin: 0; padding: 10px; }
                .no-print { display: none !important; }
            }
            body {
                font-family: {$fontFamily}, sans-serif;
                font-size: {$fontSize}px;
                margin: 0;
                padding: 20px;
                color: #111827;
                line-height: 1.5;
            }
            .receipt {
                background: white;
                padding: 15px;
            }
            table {
                width: 100%;
                border-collapse: collapse;
            }
            th, td {
                padding: 5px;
                text-align: left;
            }
            th {
                border-bottom: 1px solid #000;
            }
            .text-right {
                text-align: right;
            }
            .text-center {
                text-align: center;
            }
            {$screenStyles}
            {$pdfDirectStyles}
            {$a4Styles}
        </style>
        ";
    }

    /**
     * Generate QR code image as base64 data URL so it works in both browser and PDF (DomPDF does not load remote images).
     */
    protected function generateQrCodeImage(string $data): string
    {
        $size = 200;
        $url = 'https://api.qrserver.com/v1/create-qr-code/?size='.$size.'x'.$size.'&data='.urlencode($data);

        $context = stream_context_create([
            'http' => ['timeout' => 5],
            'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
        ]);
        $imageContent = @file_get_contents($url, false, $context);

        if ($imageContent !== false && strlen($imageContent) > 0) {
            return 'data:image/png;base64,'.base64_encode($imageContent);
        }

        return '';
    }

    /**
     * POS round-off is applied by adjusting total_amount; derive the adjustment for receipts.
     */
    protected function resolveRoundOffAmount(SalesOrder $salesOrder): float
    {
        return $salesOrder->roundOffAmount();
    }
}
