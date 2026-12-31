<?php

declare(strict_types=1);

namespace App\Modules\Sales\Services;

use App\Modules\Sales\Models\ReceiptTemplate;
use App\Modules\Settings\Models\Setting;
use App\Ship\Storage\Contracts\TenantStorageInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Single source of truth for receipt template presets, placeholder catalog,
 * shared Cash Memo visual fragments, and live tenant preview data.
 */
class ReceiptTemplatePresetRegistry
{
    public const string CASH_MEMO_DEFAULT_SLUG = 'classic-cash-memo-a4';
    /**
     * Get all built-in template presets keyed by layout type.
     *
     * @return array<string, array{
     *     key: string,
     *     label: string,
     *     description: string,
     *     name: string,
     *     width: int,
     *     font_family: string,
     *     font_size: int,
     *     show_logo: bool,
     *     show_qr_code: bool,
     *     settings: array<string, mixed>,
     *     header_template: string,
     *     body_template: string,
     *     footer_template: string
     * }>
     */
    public function presets(): array
    {
        return [
            ReceiptTemplate::LAYOUT_THERMAL => $this->thermalPreset(),
            ReceiptTemplate::LAYOUT_CASH_MEMO => $this->cashMemoPreset(),
        ];
    }

    /**
     * Get a single preset by key, falling back to thermal.
     *
     * @return array<string, mixed>
     */
    public function getPreset(string $key): array
    {
        $presets = $this->presets();

        return $presets[$key] ?? $presets[ReceiptTemplate::LAYOUT_THERMAL];
    }

    /**
     * Idempotently ensure the default Classic Cash Memo (A4) template exists for the current tenant.
     * Never overwrites or restores an existing (active or soft-deleted) template with the same slug.
     */
    public function ensureCashMemoTemplate(?string $tenantId = null, bool $makeDefault = false): ?ReceiptTemplate
    {
        $existing = ReceiptTemplate::withoutGlobalScopes()
            ->withTrashed()
            ->where('slug', self::CASH_MEMO_DEFAULT_SLUG)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $resolvedTenantId = trim((string) ($tenantId ?? ''));
        if ($resolvedTenantId === '' && function_exists('tenant')) {
            $resolvedTenantId = trim((string) (tenant('id') ?? ''));
        }
        if ($resolvedTenantId === '') {
            $resolvedTenantId = trim((string) (config('tenancy.standalone_tenant_id') ?? ''));
        }
        if ($resolvedTenantId === '') {
            $fallbackTenant = DB::table('receipt_templates')->whereNotNull('tenant_id')->value('tenant_id')
                ?? DB::table('users')->whereNotNull('tenant_id')->value('tenant_id');
            $resolvedTenantId = trim((string) ($fallbackTenant ?? ''));
        }

        if ($resolvedTenantId === '') {
            return null;
        }

        $preset = $this->getPreset(ReceiptTemplate::LAYOUT_CASH_MEMO);
        $width = (int) $preset['width'];

        return ReceiptTemplate::withoutGlobalScopes()->create([
            'tenant_id' => $resolvedTenantId,
            'name' => (string) $preset['name'],
            'slug' => self::CASH_MEMO_DEFAULT_SLUG,
            'header_template' => (string) $preset['header_template'],
            'body_template' => (string) $preset['body_template'],
            'footer_template' => (string) $preset['footer_template'],
            'show_logo' => (bool) $preset['show_logo'],
            'show_qr_code' => (bool) $preset['show_qr_code'],
            'qr_code_type' => ReceiptTemplate::QR_TYPE_ORDER_NUMBER,
            'width' => $width,
            'font_family' => (string) $preset['font_family'],
            'font_size' => (int) $preset['font_size'],
            'settings' => ReceiptTemplate::normalizeSettings((array) $preset['settings'], $width, [], true),
            'is_default' => $makeDefault,
            'is_active' => true,
        ]);
    }

    /**
     * Categorized variable catalog for the template builder UI.
     *
     * @return array<string, array{
     *     title: string,
     *     color: string,
     *     variables: array<string, string>
     * }>
     */
    public function availableVariables(): array
    {
        return [
            'totals' => [
                'title' => 'Totals, Discounts & Savings',
                'color' => 'orange',
                'variables' => [
                    '{{cash_memo_totals}}' => 'Cash Memo right-aligned TOTAL = box with conditional breakdown',
                    '{{discount_block}}' => 'Full dynamic discount breakdown block (Item, Order, Coupon)',
                    '{{subtotal}}' => 'Subtotal before discounts and tax',
                    '{{discount}}' => 'Total discount amount',
                    '{{item_discount}}' => 'Line-item discount sum',
                    '{{order_discount}}' => 'Order-level discount amount',
                    '{{coupon_discount}}' => 'Coupon discount amount',
                    '{{coupon_code}}' => 'Coupon code string',
                    '{{tax}}' => 'Tax / VAT amount',
                    '{{round_off}}' => 'Round-off adjustment waiver',
                    '{{gross_total}}' => 'Bill amount before round-off',
                    '{{total}}' => 'Final net payable total',
                    '{{total_in_words}}' => 'Payable amount in spoken words',
                    '{{currency}}' => 'Store currency symbol (e.g. BDT)',
                ],
            ],
            'order' => [
                'title' => 'Order & Customer Information',
                'color' => 'blue',
                'variables' => [
                    '{{cash_memo_items}}' => '5-column Cash Memo dotted grid table with watermark and padding rows',
                    '{{items}}' => 'Standard itemized table rows',
                    '{{order_number}}' => 'Unique order / SL invoice number',
                    '{{order_date}}' => 'Order datetime (YYYY-MM-DD HH:MM:SS)',
                    '{{order_date_short}}' => 'Order date only (YYYY-MM-DD)',
                    '{{order_time}}' => 'Order time only (HH:MM:SS)',
                    '{{customer_name}}' => 'Customer name or Walk-in Customer',
                    '{{customer_phone}}' => 'Customer mobile phone',
                    '{{customer_email}}' => 'Customer email address',
                    '{{customer_address}}' => 'Customer street/city address',
                    '{{salesperson}}' => 'Cashier / Sales agent name',
                ],
            ],
            'store' => [
                'title' => 'Store Branding & Branch Contacts',
                'color' => 'emerald',
                'variables' => [
                    '{{store_name}}' => 'Main store/company name',
                    '{{store_brand}}' => 'Brand name / tagline beneath store title',
                    '{{store_address}}' => 'Head office address',
                    '{{store_phone}}' => 'Head office telephone',
                    '{{store_whatsapp}}' => 'WhatsApp contact number',
                    '{{store_email}}' => 'Company email address',
                    '{{store_website}}' => 'Company website',
                    '{{store_facebook}}' => 'Facebook page name or handle',
                    '{{store_footer_tagline}}' => 'Centered bottom business description tagline',
                    '{{store_logo}}' => 'Store logo image HTML',
                    '{{store_watermark}}' => 'Faint centered watermark logo image HTML',
                    '{{corner_accent}}' => 'Top-right geometric diamond corner SVG accent',
                    '{{accent_color}}' => 'Template primary accent hex color',
                    '{{dark_color}}' => 'Template secondary dark bar hex color',
                    '{{signature_left_label}}' => 'Left signature line label',
                    '{{signature_right_label}}' => 'Right signature line label',
                    '{{branch_name}}' => 'Warehouse / Branch outlet name',
                    '{{branch_address}}' => 'Branch outlet address',
                    '{{branch_phone}}' => 'Branch outlet phone',
                    '{{branch_email}}' => 'Branch outlet email',
                ],
            ],
            'payment' => [
                'title' => 'Payment, Loyalty, EMI & Refunds',
                'color' => 'purple',
                'variables' => [
                    '{{payment_method}}' => 'Payment mode (Cash, Card, Bank, etc.)',
                    '{{payment_status}}' => 'Paid, Partial, or Pending',
                    '{{paid}}' => 'Amount collected',
                    '{{due}}' => 'Remaining outstanding balance',
                    '{{change}}' => 'Change returned to customer',
                    '{{loyalty_points_used}}' => 'Points redeemed',
                    '{{loyalty_points_earned}}' => 'Points awarded',
                    '{{qr_code}}' => 'Rendered QR Code image',
                    '{{refund_details}}' => 'Refund and product return breakdown table',
                    '{{total_refunded}}' => 'Total amount refunded',
                    '{{emi_plan}}' => 'EMI installment plan name',
                    '{{down_payment}}' => 'EMI down payment collected',
                    '{{emi_monthly_amount}}' => 'EMI monthly installment amount',
                    '{{emi_next_due_date}}' => 'Next EMI installment due date',
                ],
            ],
        ];
    }

    /**
     * Build live sample preview variables using the current tenant's dynamic settings.
     *
     * @return array<string, string>
     */
    public function buildPreviewSampleData(?ReceiptTemplate $template = null): array
    {
        $settings = $template ? $template->resolvedSettings() : [
            'accent_color' => ReceiptTemplate::DEFAULT_ACCENT_COLOR,
            'dark_color' => ReceiptTemplate::DEFAULT_DARK_COLOR,
            'min_rows' => ReceiptTemplate::DEFAULT_CASH_MEMO_MIN_ROWS,
            'show_watermark' => true,
            'show_corner_accent' => true,
            'signature_left_label' => ReceiptTemplate::DEFAULT_SIGNATURE_LEFT_LABEL,
            'signature_right_label' => ReceiptTemplate::DEFAULT_SIGNATURE_RIGHT_LABEL,
        ];

        $accentColor = (string) $settings['accent_color'];
        $darkColor = (string) $settings['dark_color'];
        $minRows = (int) $settings['min_rows'];
        $showWatermark = (bool) $settings['show_watermark'];
        $showCornerAccent = (bool) $settings['show_corner_accent'];
        $showLogo = $template ? (bool) $template->show_logo : true;

        $storeName = trim((string) Setting::getValue('store_name', ''));
        $storeBrand = trim((string) Setting::getValue('store_brand', ''));
        $storeAddress = trim((string) Setting::getValue('store_address', ''));
        $storePhone = trim((string) Setting::getValue('store_phone', ''));
        $storeWhatsapp = trim((string) Setting::getValue(Setting::KEY_STORE_WHATSAPP, ''));
        $storeEmail = trim((string) Setting::getValue('store_email', ''));
        $storeWebsite = trim((string) Setting::getValue('store_website', ''));
        $storeFacebook = trim((string) Setting::getValue(Setting::KEY_STORE_FACEBOOK, ''));
        $storeFooterTagline = trim((string) Setting::getValue(Setting::KEY_STORE_FOOTER_TAGLINE, ''));
        $currencyRaw = trim((string) Setting::getValue('currency', 'BDT'));
        $currency = $currencyRaw !== '' ? $currencyRaw : 'BDT';

        $logoUrl = $this->resolveSettingImageUrl((string) Setting::getValue('store_logo_path', ''));
        $watermarkUrl = $this->resolveSettingImageUrl((string) Setting::getValue('store_watermark_path', '')) ?: $logoUrl;

        $storeLogoHtml = ($showLogo && $logoUrl !== '')
            ? '<img src="'.e($logoUrl).'" alt="Logo" style="display: block; max-width: 115px; max-height: 70px; object-fit: contain;">'
            : ($showLogo ? '<div style="display:inline-block;padding:8px 12px;border:1px dashed #9ca3af;font-size:10px;color:#6b7280;font-weight:700;">LOGO</div>' : '');

        $watermarkHtml = ($showWatermark && $watermarkUrl !== '')
            ? '<img src="'.e($watermarkUrl).'" alt="Watermark" style="max-width: 280px; max-height: 280px; object-fit: contain;">'
            : '';

        $sampleRows = [
            [
                'no' => '1',
                'description' => '<div style="font-weight: 600; color: #111827;">Sample Motorcycle Accessory</div><div style="font-size: 9.5px; color: #6b7280;">Model / Spec Detail</div>',
                'qty' => '2',
                'price' => '450.00',
                'amount' => '900.00',
            ],
            [
                'no' => '2',
                'description' => '<div style="font-weight: 600; color: #111827;">Sample Decoration Item</div>',
                'qty' => '1',
                'price' => '350.00',
                'amount' => '350.00',
            ],
        ];

        $cashMemoItemsHtml = self::renderCashMemoItemsTable(
            $sampleRows,
            $accentColor,
            $minRows,
            $showWatermark ? $watermarkUrl : ''
        );

        $cashMemoTotalsHtml = self::renderCashMemoTotalsTable(
            subtotal: 1250.00,
            lineItemDiscount: 0.0,
            orderDiscount: 0.0,
            couponDiscount: 0.0,
            couponCode: '',
            tax: 0.0,
            roundOff: 0.0,
            payableTotal: 1250.00,
            paid: 1250.00,
            due: 0.0,
            currency: $currency !== '' ? $currency : 'BDT',
            inWords: 'One Thousand Two Hundred Fifty '.(strtoupper($currency) === 'BDT' ? 'Taka' : strtoupper($currency)).' Only'
        );

        return [
            '{{store_name}}' => e($storeName !== '' ? $storeName : 'Your Store Name'),
            '{{store_brand}}' => e($storeBrand !== '' ? $storeBrand : 'YOUR STORE TAGLINE'),
            '{{store_address}}' => e($storeAddress !== '' ? $storeAddress : 'Store Street Address, City'),
            '{{store_phone}}' => e($storePhone !== '' ? $storePhone : '+880 1XXX-XXXXXX'),
            '{{store_whatsapp}}' => e($storeWhatsapp !== '' ? $storeWhatsapp : '+880 1XXX-XXXXXX'),
            '{{store_email}}' => e($storeEmail !== '' ? $storeEmail : 'info@example.com'),
            '{{store_website}}' => e($storeWebsite !== '' ? $storeWebsite : 'www.example.com'),
            '{{store_facebook}}' => e($storeFacebook !== '' ? $storeFacebook : 'Your Facebook Page'),
            '{{store_footer_tagline}}' => e($storeFooterTagline !== '' ? $storeFooterTagline : 'Your business description and product categories'),
            '{{store_logo}}' => $storeLogoHtml,
            '{{store_watermark}}' => $watermarkHtml,
            '{{corner_accent}}' => self::cornerAccentSvg($accentColor, $darkColor, $showCornerAccent),
            '{{accent_color}}' => e($accentColor),
            '{{dark_color}}' => e($darkColor),
            '{{signature_left_label}}' => e((string) $settings['signature_left_label']),
            '{{signature_right_label}}' => e((string) $settings['signature_right_label']),
            '{{branch_name}}' => 'Main Branch / Outlet',
            '{{branch_address}}' => e($storeAddress !== '' ? $storeAddress : 'Branch Address'),
            '{{branch_phone}}' => e($storePhone !== '' ? $storePhone : '+880 1XXX-XXXXXX'),
            '{{branch_email}}' => e($storeEmail !== '' ? $storeEmail : 'branch@example.com'),
            '{{branch_website}}' => e($storeWebsite !== '' ? $storeWebsite : 'www.example.com'),
            '{{order_number}}' => '3477',
            '{{order_date}}' => '2026-12-31 10:30:00',
            '{{order_date_short}}' => '31 Dec 2026',
            '{{order_time}}' => '10:30:00',
            '{{customer_name}}' => 'Walk-in Customer',
            '{{customer_phone}}' => '+880 17XX-XXXXXX',
            '{{customer_email}}' => 'customer@example.com',
            '{{customer_address}}' => 'Customer Address, City',
            '{{salesperson}}' => 'Sales Staff',
            '{{salesperson_name}}' => 'Sales Staff',
            '{{cashier}}' => 'Sales Staff',
            '{{cashier_name}}' => 'Sales Staff',
            '{{served_by}}' => 'Sales Staff',
            '{{billed_by}}' => 'Sales Staff',
            '{{subtotal}}' => '1,250.00',
            '{{discount_block}}' => '<div style="display: flex; justify-content: space-between; margin: 4px 0; font-size: 11px; color: #dc2626;"><span>Item Discount:</span><span>-0.00 '.e($currency).'</span></div>',
            '{{item_discount}}' => '0.00',
            '{{order_discount}}' => '0.00',
            '{{coupon_discount}}' => '0.00',
            '{{coupon_code}}' => '',
            '{{total_discount}}' => '0.00',
            '{{discount}}' => '0.00',
            '{{tax}}' => '0.00',
            '{{round_off}}' => '0.00',
            '{{round_off_amount}}' => '0.00',
            '{{gross_total}}' => '1,250.00',
            '{{total}}' => '1,250.00',
            '{{paid}}' => '1,250.00',
            '{{due}}' => '0.00',
            '{{due_amount}}' => '0.00',
            '{{change}}' => '0.00',
            '{{payment_method}}' => 'Cash',
            '{{payment_status}}' => 'Paid',
            '{{currency}}' => e($currency !== '' ? $currency : 'BDT'),
            '{{total_in_words}}' => 'One Thousand Two Hundred Fifty '.(strtoupper($currency) === 'BDT' ? 'Taka' : strtoupper($currency)).' Only',
            '{{qr_code}}' => '<div style="text-align:center;margin:6px 0;"><span style="display:inline-block;padding:12px;background:#f3f4f6;border:1px dashed #9ca3af;font-size:10px;font-family:monospace;">[ QR CODE ]</span></div>',
            '{{cash_memo_items}}' => $cashMemoItemsHtml,
            '{{cash_memo_totals}}' => $cashMemoTotalsHtml,
            '{{items}}' => '<table style="width: 100%; border-collapse: collapse; font-size: 11px; margin: 8px 0;"><thead><tr style="border-bottom: 1px solid #000;"><th style="text-align: left; padding: 4px 0;">Item</th><th style="text-align: right; padding: 4px 0;">Qty</th><th style="text-align: right; padding: 4px 0;">Price</th><th style="text-align: right; padding: 4px 0;">Total</th></tr></thead><tbody><tr style="border-bottom: 1px solid #eee;"><td style="padding: 4px 0;">Sample Item A</td><td style="text-align: right; padding: 4px 0;">2</td><td style="text-align: right; padding: 4px 0;">450.00</td><td style="text-align: right; padding: 4px 0; font-weight: 600;">900.00</td></tr><tr style="border-bottom: 1px solid #eee;"><td style="padding: 4px 0;">Sample Item B</td><td style="text-align: right; padding: 4px 0;">1</td><td style="text-align: right; padding: 4px 0;">350.00</td><td style="text-align: right; padding: 4px 0; font-weight: 600;">350.00</td></tr></tbody></table>',
            '{{refund_details}}' => '',
            '{{total_refunded}}' => '0.00',
            '{{loyalty_points_used}}' => '0.00',
            '{{loyalty_points_earned}}' => '0',
            '{{emi_plan}}' => '',
            '{{down_payment}}' => '',
            '{{emi_monthly_amount}}' => '',
            '{{emi_next_due_date}}' => '',
            '{{emi_remaining_balance}}' => '',
        ];
    }

    /**
     * Render the DomPDF- and browser-safe geometric diamond corner accent as a base64 SVG image.
     * Uses explicit polygon coordinates (no rotate transform) for identical Chrome and DomPDF output.
     */
    public static function cornerAccentSvg(string $accentColor, string $darkColor, bool $enabled = true): string
    {
        if (! $enabled) {
            return '';
        }

        $accent = ReceiptTemplate::sanitizeHexColor($accentColor, ReceiptTemplate::DEFAULT_ACCENT_COLOR);
        $dark = ReceiptTemplate::sanitizeHexColor($darkColor, ReceiptTemplate::DEFAULT_DARK_COLOR);

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="196" height="140" viewBox="0 0 196 140">'
            // Background top-left thin crimson outlined diamond
            .'<polygon points="72,2 104,34 72,66 40,34" fill="none" stroke="'.$accent.'" stroke-width="1.6"/>'
            // Top-left solid crimson diamond
            .'<polygon points="68,0 100,24 72,56 44,28" fill="'.$accent.'" fill-opacity="0.92"/>'
            // Top-right large dark charcoal diamond flush to corner
            .'<polygon points="108,0 196,0 196,82 142,30" fill="'.$dark.'"/>'
            // Small overlapping top-left pale crimson diamond accent
            .'<polygon points="28,0 50,0 38,16 20,0" fill="'.$accent.'" fill-opacity="0.22"/>'
            .'<polygon points="12,18 28,34 12,50 0,34" fill="'.$accent.'" fill-opacity="0.18"/>'
            // Lower-left outlined frame + inner solid crimson diamond
            .'<polygon points="72,54 102,84 72,114 42,84" fill="none" stroke="'.$accent.'" stroke-width="1.5"/>'
            .'<polygon points="72,60 96,84 72,108 48,84" fill="'.$accent.'"/>'
            // Small crisp white gap diamond between clusters
            .'<polygon points="99,52 110,63 99,74 88,63" fill="#ffffff"/>'
            // Main large lower-right crimson diamond + double outline
            .'<polygon points="136,48 186,98 136,138 86,98" fill="none" stroke="'.$accent.'" stroke-width="1.5"/>'
            .'<polygon points="136,56 178,98 136,134 94,98" fill="'.$accent.'"/>'
            // Far-right soft charcoal bevel triangle
            .'<polygon points="196,28 196,104 166,74" fill="'.$dark.'" fill-opacity="0.18"/>'
            // Subtle white inner notch diamond
            .'<polygon points="132,38 142,48 132,58 122,48" fill="#ffffff"/>'
            .'</svg>';

        return '<img src="data:image/svg+xml;base64,'.base64_encode($svg).'" width="196" height="140" alt="" style="display:block;">';
    }

    /**
     * Render contact icon as a DomPDF- and offline-safe base64 SVG image.
     */
    public static function contactIconSvg(string $type, string $accentColor = ReceiptTemplate::DEFAULT_ACCENT_COLOR): string
    {
        $accent = ReceiptTemplate::sanitizeHexColor($accentColor, ReceiptTemplate::DEFAULT_ACCENT_COLOR);

        $svg = match ($type) {
            'location' => '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="'.$accent.'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>',
            'phone' => '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#1f2937" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.9.33 1.79.62 2.65a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.43-1.19a2 2 0 0 1 2.11-.45c.86.29 1.75.5 2.65.62A2 2 0 0 1 22 16.92z"/></svg>',
            'whatsapp' => '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="#16a34a"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.25-1.38a9.87 9.87 0 0 0 4.79 1.22h.01c5.46 0 9.91-4.45 9.91-9.91C21.96 6.45 17.5 2 12.04 2zm5.77 14.01c-.24.68-1.42 1.3-1.96 1.38-.5.07-1.13.1-1.82-.12-.42-.13-.96-.31-1.65-.61-2.9-1.25-4.79-4.18-4.93-4.38-.14-.2-1.18-1.57-1.18-2.99 0-1.42.74-2.12 1.01-2.41.26-.29.58-.36.77-.36h.55c.18 0 .42-.07.65.5.24.58.82 2 .89 2.14.07.14.12.31.02.5-.1.2-.14.31-.29.48-.14.17-.3.38-.43.5-.14.14-.29.3-.12.58.17.29.74 1.22 1.59 1.97 1.09.97 2.01 1.28 2.3 1.42.29.14.46.12.62-.07.17-.19.72-.84.91-1.13.19-.29.38-.24.65-.14.26.1 1.68.79 1.97.94.29.14.48.22.55.34.07.12.07.69-.17 1.37z"/></svg>',
            'email' => '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#1f2937" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg>',
            'website' => '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#1f2937" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>',
            'facebook' => '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#1f2937" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M15 8h-1.8a1.7 1.7 0 0 0-1.7 1.7V18"/><path d="M9.5 12.5H15"/></svg>',
            default => '',
        };

        return $svg !== ''
            ? '<img src="data:image/svg+xml;base64,'.base64_encode($svg).'" width="13" height="13" alt="" style="vertical-align:middle;">'
            : '';
    }

    /**
     * Shared Cash Memo dotted-grid items table renderer (used by both live preview and ReceiptService).
     *
     * @param  list<array{no: string, description: string, qty: string, price: string, amount: string}>  $rows
     */
    public static function renderCashMemoItemsTable(
        array $rows,
        string $accentColor,
        int $minRows,
        string $watermarkSrc = ''
    ): string {
        $accent = self::sanitizeHexColor($accentColor, ReceiptTemplate::DEFAULT_ACCENT_COLOR);
        $boundedMinRows = max(0, min(30, $minRows));

        $html = '<div class="cm-items-wrap" style="position: relative; width: 100%; margin-top: 4px;">';

        if ($watermarkSrc !== '') {
            // DomPDF-safe centering without CSS transform: translate()
            $html .= '<div class="cm-watermark-layer" style="position: absolute; top: 18%; left: 15%; width: 70%; text-align: center; opacity: 0.14; z-index: 0; pointer-events: none;">'
                .'<img src="'.e($watermarkSrc).'" alt="Watermark" style="max-width: 340px; max-height: 340px; object-fit: contain; display: inline-block;">'
                .'</div>';
        }

        $html .= '<table class="cm-items-table" style="position: relative; z-index: 1; width: 100%; border-collapse: collapse; background: transparent; font-size: 12.5px;">';
        $html .= '<thead><tr style="background: '.$accent.'; color: #ffffff;">'
            .'<th style="width: 7%; text-align: center; padding: 8px 5px; font-weight: 700; font-size: 13.5px; border: none;">No</th>'
            .'<th style="width: 48%; text-align: center; padding: 8px 8px; font-weight: 700; font-size: 13.5px; border: none;">Description</th>'
            .'<th style="width: 11%; text-align: center; padding: 8px 5px; font-weight: 700; font-size: 13.5px; border: none;">QTY</th>'
            .'<th style="width: 14%; text-align: center; padding: 8px 6px; font-weight: 700; font-size: 13.5px; border: none;">Price</th>'
            .'<th style="width: 20%; text-align: center; padding: 8px 8px; font-weight: 700; font-size: 13.5px; border: none;">Amount</th>'
            .'</tr></thead><tbody>';

        $cellBorder = 'border-bottom: 1px dotted #4b5563; border-right: 1px dotted #4b5563;';
        $lastCellBorder = 'border-bottom: 1px dotted #4b5563; border-right: none;';

        foreach ($rows as $row) {
            $html .= '<tr style="background: transparent;">'
                .'<td style="text-align: center; padding: 6px 5px; height: 30px; vertical-align: middle; '.$cellBorder.'">'.$row['no'].'</td>'
                .'<td style="text-align: left; padding: 6px 8px; height: 30px; vertical-align: middle; '.$cellBorder.'">'.$row['description'].'</td>'
                .'<td style="text-align: center; padding: 6px 5px; height: 30px; vertical-align: middle; '.$cellBorder.'">'.$row['qty'].'</td>'
                .'<td style="text-align: right; padding: 6px 6px; height: 30px; vertical-align: middle; '.$cellBorder.'">'.$row['price'].'</td>'
                .'<td style="text-align: right; padding: 6px 8px; height: 30px; vertical-align: middle; font-weight: 600; '.$lastCellBorder.'">'.$row['amount'].'</td>'
                .'</tr>';
        }

        $remainingRows = max(0, $boundedMinRows - count($rows));
        for ($i = 0; $i < $remainingRows; $i++) {
            $html .= '<tr style="background: transparent;">'
                .'<td style="padding: 4px 5px; height: 30px; '.$cellBorder.'">&nbsp;</td>'
                .'<td style="padding: 4px 8px; height: 30px; '.$cellBorder.'">&nbsp;</td>'
                .'<td style="padding: 4px 5px; height: 30px; '.$cellBorder.'">&nbsp;</td>'
                .'<td style="padding: 4px 6px; height: 30px; '.$cellBorder.'">&nbsp;</td>'
                .'<td style="padding: 4px 8px; height: 30px; '.$lastCellBorder.'">&nbsp;</td>'
                .'</tr>';
        }

        $html .= '</tbody></table></div>';

        return $html;
    }

    /**
     * Shared Cash Memo totals table renderer (matches TOTAL = dotted box with conditional accounting breakdown).
     */
    public static function renderCashMemoTotalsTable(
        float $subtotal,
        float $lineItemDiscount,
        float $orderDiscount,
        float $couponDiscount,
        string $couponCode,
        float $tax,
        float $roundOff,
        float $payableTotal,
        float $paid,
        float $due,
        string $currency,
        string $inWords
    ): string {
        $hasAdjustments = $lineItemDiscount > 0 || $orderDiscount > 0 || $couponDiscount > 0 || $tax > 0 || abs($roundOff) > 0.0001;
        $safeCurrency = e($currency);

        $html = '<table class="cm-totals-table" style="width: 100%; border-collapse: collapse; margin-top: 0; font-size: 12.5px; page-break-inside: avoid;">';

        if ($hasAdjustments) {
            $html .= '<tr>'
                .'<td style="width: 80%; text-align: right; padding: 4px 10px 4px 0; color: #4b5563;">Subtotal :</td>'
                .'<td style="width: 20%; text-align: right; padding: 4px 8px; border-left: 1px dotted #4b5563; border-bottom: 1px dotted #4b5563;">'.number_format($subtotal, 2).'</td>'
                .'</tr>';

            if ($lineItemDiscount > 0) {
                $html .= '<tr style="color: #b91c1c;">'
                    .'<td style="width: 80%; text-align: right; padding: 4px 10px 4px 0;">Item Discount :</td>'
                    .'<td style="width: 20%; text-align: right; padding: 4px 8px; border-left: 1px dotted #4b5563; border-bottom: 1px dotted #4b5563;">-'.number_format($lineItemDiscount, 2).'</td>'
                    .'</tr>';
            }
            if ($orderDiscount > 0) {
                $html .= '<tr style="color: #b91c1c;">'
                    .'<td style="width: 80%; text-align: right; padding: 4px 10px 4px 0;">Order Discount :</td>'
                    .'<td style="width: 20%; text-align: right; padding: 4px 8px; border-left: 1px dotted #4b5563; border-bottom: 1px dotted #4b5563;">-'.number_format($orderDiscount, 2).'</td>'
                    .'</tr>';
            }
            if ($couponDiscount > 0) {
                $codeSuffix = $couponCode !== '' ? ' ('.e($couponCode).')' : '';
                $html .= '<tr style="color: #b91c1c;">'
                    .'<td style="width: 80%; text-align: right; padding: 4px 10px 4px 0;">Coupon'.$codeSuffix.' :</td>'
                    .'<td style="width: 20%; text-align: right; padding: 4px 8px; border-left: 1px dotted #4b5563; border-bottom: 1px dotted #4b5563;">-'.number_format($couponDiscount, 2).'</td>'
                    .'</tr>';
            }
            if ($tax > 0) {
                $html .= '<tr>'
                    .'<td style="width: 80%; text-align: right; padding: 4px 10px 4px 0; color: #4b5563;">Tax / VAT :</td>'
                    .'<td style="width: 20%; text-align: right; padding: 4px 8px; border-left: 1px dotted #4b5563; border-bottom: 1px dotted #4b5563;">'.number_format($tax, 2).'</td>'
                    .'</tr>';
            }
            if (abs($roundOff) > 0.0001) {
                $html .= '<tr>'
                    .'<td style="width: 80%; text-align: right; padding: 4px 10px 4px 0; color: #4b5563;">Round Off :</td>'
                    .'<td style="width: 20%; text-align: right; padding: 4px 8px; border-left: 1px dotted #4b5563; border-bottom: 1px dotted #4b5563;">'.number_format($roundOff, 2).'</td>'
                    .'</tr>';
            }
        }

        $html .= '<tr>'
            .'<td style="width: 62%; text-align: left; vertical-align: middle; padding: 8px 8px 8px 0; font-size: 10.5px; color: #4b5563; border: none;">'
            .'<strong>In Words:</strong> '.e($inWords)
            .'</td>'
            .'<td style="width: 18%; text-align: right; vertical-align: middle; padding: 8px 10px 8px 0; font-weight: 800; font-size: 14px; color: #111827; letter-spacing: 0.4px; border: none;">TOTAL =</td>'
            .'<td style="width: 20%; text-align: right; vertical-align: middle; padding: 8px 8px; font-weight: 800; font-size: 13.5px; color: #111827; border-left: 1px dotted #4b5563; border-bottom: 1px dotted #4b5563;">'.number_format($payableTotal, 2).' '.$safeCurrency.'</td>'
            .'</tr>';

        $html .= '</table>';

        $paymentParts = [];
        if ($paid > 0) {
            $paymentParts[] = '<span style="color: #15803d; font-weight: 600;">Paid: '.number_format($paid, 2).' '.$safeCurrency.'</span>';
        }
        if ($due > 0) {
            $paymentParts[] = '<span style="color: #b91c1c; font-weight: 700;">Due: '.number_format($due, 2).' '.$safeCurrency.'</span>';
        }

        if (! empty($paymentParts)) {
            $html .= '<div class="cm-meta-summary" style="width: 100%; text-align: right; margin-top: 6px; font-size: 11px; color: #374151;">'
                .implode(' &nbsp;|&nbsp; ', $paymentParts)
                .'</div>';
        }

        return $html;
    }

    /**
     * Sanitize hex color string strictly (delegates to ReceiptTemplate).
     */
    public static function sanitizeHexColor(string $color, string $fallback): string
    {
        return ReceiptTemplate::sanitizeHexColor($color, $fallback);
    }

    /**
     * Resolve public URL for a tenant-stored branding image path.
     */
    private function resolveSettingImageUrl(string $path): string
    {
        $trimmed = trim($path);
        if ($trimmed === '') {
            return '';
        }

        try {
            if (app()->bound(TenantStorageInterface::class) && app(TenantStorageInterface::class)->exists($trimmed)) {
                return (string) tenant_storage_url($trimmed);
            }
            if (Storage::disk('public')->exists($trimmed)) {
                return (string) tenant_storage_url($trimmed);
            }
        } catch (\Throwable) {
            return '';
        }

        return '';
    }

    /**
     * Build Standard 80mm Thermal preset definition.
     *
     * @return array<string, mixed>
     */
    private function thermalPreset(): array
    {
        return [
            'key' => ReceiptTemplate::LAYOUT_THERMAL,
            'label' => 'Standard 80mm Thermal',
            'description' => 'Compact POS thermal roll slip with discount breakdown and QR code',
            'name' => 'Standard 80mm Receipt',
            'width' => 80,
            'font_family' => 'Arial',
            'font_size' => 12,
            'show_logo' => true,
            'show_qr_code' => true,
            'settings' => [
                'layout_type' => ReceiptTemplate::LAYOUT_THERMAL,
                'paper_size' => 'thermal',
                'accent_color' => ReceiptTemplate::DEFAULT_ACCENT_COLOR,
                'dark_color' => ReceiptTemplate::DEFAULT_DARK_COLOR,
                'min_rows' => ReceiptTemplate::DEFAULT_CASH_MEMO_MIN_ROWS,
                'show_watermark' => false,
                'show_corner_accent' => false,
                'signature_left_label' => ReceiptTemplate::DEFAULT_SIGNATURE_LEFT_LABEL,
                'signature_right_label' => ReceiptTemplate::DEFAULT_SIGNATURE_RIGHT_LABEL,
            ],
            'header_template' => <<<'HTML'
<div style="text-align: center; border-bottom: 2px solid #000; padding-bottom: 8px; margin-bottom: 12px;">
    <h1 style="margin: 0; font-size: 18px; font-weight: 800; text-transform: uppercase;">{{store_name}}</h1>
    <div style="font-size: 11px; margin-top: 2px; color: #333;">{{store_address}}</div>
    <div style="font-size: 11px; margin-top: 2px;">Tel: {{store_phone}}</div>
</div>
HTML,
            'body_template' => <<<'HTML'
<div style="margin-bottom: 12px; font-size: 11px; line-height: 1.4;">
    <div style="display: flex; justify-content: space-between;">
        <span><strong>Order:</strong> {{order_number}}</span>
        <span><strong>Date:</strong> {{order_date_short}}</span>
    </div>
    <div style="display: flex; justify-content: space-between; margin-top: 2px;">
        <span><strong>Customer:</strong> {{customer_name}}</span>
        <span><strong>Phone:</strong> {{customer_phone}}</span>
    </div>
    <div style="margin-top: 2px;"><strong>Cashier:</strong> {{salesperson}}</div>
</div>

{{items}}

<div style="border-top: 2px solid #000; padding-top: 8px; margin-top: 12px;">
    <div style="display: flex; justify-content: space-between; margin: 4px 0; font-size: 11px;">
        <span>Subtotal:</span>
        <span>{{subtotal}} {{currency}}</span>
    </div>
    {{discount_block}}
    <div style="display: flex; justify-content: space-between; margin: 4px 0; font-size: 11px;">
        <span>Tax:</span>
        <span>{{tax}} {{currency}}</span>
    </div>
    <div style="display: flex; justify-content: space-between; margin: 8px 0 4px 0; font-size: 14px; font-weight: bold; border-top: 1px solid #000; padding-top: 4px;">
        <span>Total:</span>
        <span>{{total}} {{currency}}</span>
    </div>
</div>

<div style="margin-top: 10px; padding-top: 6px; border-top: 1px dashed #bbb; font-size: 11px;">
    <div style="display: flex; justify-content: space-between;">
        <span>Paid ({{payment_method}}):</span>
        <span>{{paid}} {{currency}}</span>
    </div>
    <div style="display: flex; justify-content: space-between; margin-top: 2px;">
        <span>Due / Balance:</span>
        <span>{{due}} {{currency}}</span>
    </div>
</div>
HTML,
            'footer_template' => <<<'HTML'
<div style="text-align: center; margin-top: 16px; padding-top: 8px; border-top: 1px dashed #bbb; font-size: 10px; color: #555;">
    {{qr_code}}
    <p style="margin: 6px 0 0 0; font-weight: 600;">Thank you for shopping with us!</p>
    <p style="margin: 2px 0 0 0;">Please keep this receipt for warranty and returns.</p>
</div>
HTML,
        ];
    }

    /**
     * Build Classic Cash Memo (A4) preset definition matching the branded memo pad layout.
     *
     * @return array<string, mixed>
     */
    private function cashMemoPreset(): array
    {
        $locationIcon = self::contactIconSvg('location', ReceiptTemplate::DEFAULT_ACCENT_COLOR);
        $phoneIcon = self::contactIconSvg('phone');
        $whatsappIcon = self::contactIconSvg('whatsapp');
        $emailIcon = self::contactIconSvg('email');
        $websiteIcon = self::contactIconSvg('website');
        $facebookIcon = self::contactIconSvg('facebook');

        $header = <<<'HTML'
<div class="cm-header-wrap" style="position: relative; width: 100%; padding-top: 16px; min-height: 112px;">
    <div class="cm-corner-accent" style="position: absolute; top: -18px; right: -28px; z-index: 1; pointer-events: none;">
        {{corner_accent}}
    </div>
    <table class="cm-brand-table" style="position: relative; z-index: 2; width: 78%; border-collapse: collapse; margin-bottom: 12px;">
        <tr>
            <td style="width: 118px; vertical-align: middle; text-align: center; padding: 0 14px 0 2px; border: none;">
                {{store_logo}}
            </td>
            <td style="vertical-align: middle; text-align: left; padding: 4px 0 4px 16px; border: none; border-left: 1.5px solid #4b5563;">
                <div class="cm-store-name" style="color: {{accent_color}}; font-family: 'Impact', 'Arial Narrow', 'Haettenschweiler', 'Roboto Condensed', sans-serif; font-size: 38px; font-weight: 900; line-height: 1.0; letter-spacing: 0.8px; text-transform: uppercase;">{{store_name}}</div>
                <div class="cm-store-brand" style="color: #374151; font-size: 11px; font-weight: 600; letter-spacing: 3.6px; text-transform: uppercase; margin-top: 6px;">{{store_brand}}</div>
            </td>
        </tr>
    </table>
    <div class="cm-header-rule" style="position: relative; z-index: 2; border-bottom: 1.5px solid {{accent_color}}; width: 80%; margin-bottom: 14px;"></div>
</div>
HTML;

        $body = <<<'HTML'
<table class="cm-meta-table" style="width: 100%; border-collapse: collapse; font-size: 13.5px; color: #1f2937; margin-bottom: 12px;">
    <tr>
        <td style="width: 56%; padding: 4px 12px 4px 2px; border: none; vertical-align: bottom;">
            <span style="font-weight: 600;">Date:</span>
            <span style="margin-left: 6px; color: #111827;">{{order_date_short}}</span>
        </td>
        <td style="width: 44%; padding: 4px 2px 4px 12px; border: none; vertical-align: bottom;">
            <span style="font-weight: 600;">SL: No:</span>
            <span style="margin-left: 10px; font-family: 'Courier New', monospace; font-size: 19px; font-weight: 800; letter-spacing: 1px; color: #111827;">{{order_number}}</span>
        </td>
    </tr>
    <tr>
        <td style="width: 56%; padding: 6px 12px 4px 2px; border: none; vertical-align: bottom;">
            <span style="font-weight: 600;">Name:</span>
            <span style="margin-left: 6px; color: #111827;">{{customer_name}}</span>
        </td>
        <td style="width: 44%; padding: 6px 2px 4px 12px; border: none; vertical-align: bottom;">
            <span style="font-weight: 600;">Address:</span>
            <span style="margin-left: 6px; color: #111827;">{{customer_address}}</span>
        </td>
    </tr>
</table>

{{cash_memo_items}}

{{cash_memo_totals}}
HTML;

        $footer = <<<HTML
<div class="cm-footer-wrap" style="width: 100%; margin-top: 52px; page-break-inside: avoid;">
    <table class="cm-signature-table" style="width: 100%; border-collapse: collapse; font-size: 13px; color: #1f2937;">
        <tr>
            <td style="width: 34%; border: none; border-top: 1px solid #374151; padding: 6px 8px 0 8px; text-align: center; font-weight: 500;">
                {{signature_left_label}}
            </td>
            <td style="width: 32%; border: none;">&nbsp;</td>
            <td style="width: 34%; border: none; border-top: 1px solid #374151; padding: 6px 8px 0 8px; text-align: center; font-weight: 500;">
                {{signature_right_label}}
            </td>
        </tr>
    </table>

    <table class="cm-contact-table" style="width: 100%; border-collapse: collapse; margin-top: 22px; font-size: 11px; color: #1f2937;">
        <tr>
            <td style="width: 34%; vertical-align: top; padding: 2px 10px 2px 2px; border: none; border-right: 1px solid #6b7280; line-height: 1.85; white-space: nowrap;">
                <div>{$locationIcon} <span style="margin-left: 4px;">{{store_address}}</span></div>
                <div>{$phoneIcon} <span style="margin-left: 4px;">{{store_phone}}</span></div>
            </td>
            <td style="width: 32%; vertical-align: top; padding: 2px 10px; border: none; border-right: 1px solid #6b7280; line-height: 1.85; white-space: nowrap;">
                <div>{$whatsappIcon} <span style="margin-left: 4px;">{{store_whatsapp}}</span></div>
                <div>{$emailIcon} <span style="margin-left: 4px;">{{store_email}}</span></div>
            </td>
            <td style="width: 34%; vertical-align: top; padding: 2px 2px 2px 10px; border: none; line-height: 1.85; white-space: nowrap;">
                <div>{$websiteIcon} <span style="margin-left: 4px;">{{store_website}}</span></div>
                <div>{$facebookIcon} <span style="margin-left: 4px;">{{store_facebook}}</span></div>
            </td>
        </tr>
    </table>

    <div class="cm-footer-tagline" style="margin-top: 14px; text-align: center; font-size: 10.5px; font-weight: 700; letter-spacing: 0.7px; text-transform: uppercase; color: #1f2937;">
        {{store_footer_tagline}}
    </div>

    <table class="cm-bottom-bar" style="width: 100%; border-collapse: collapse; margin-top: 10px;">
        <tr>
            <td style="width: 30%; height: 12px; background: {{accent_color}}; border: none; padding: 0;">&nbsp;</td>
            <td style="width: 70%; height: 12px; background: {{dark_color}}; border: none; padding: 0;">&nbsp;</td>
        </tr>
    </table>
</div>
HTML;

        return [
            'key' => ReceiptTemplate::LAYOUT_CASH_MEMO,
            'label' => 'Classic Cash Memo (A4)',
            'description' => 'Branded A4/A5 invoice pad with geometric corner accent, crimson dotted item grid, centered watermark, signatures, and 3-column contact footer',
            'name' => 'Classic Cash Memo (A4)',
            'width' => 210,
            'font_family' => 'Arial',
            'font_size' => 12,
            'show_logo' => true,
            'show_qr_code' => false,
            'settings' => [
                'layout_type' => ReceiptTemplate::LAYOUT_CASH_MEMO,
                'paper_size' => 'a4',
                'accent_color' => ReceiptTemplate::DEFAULT_ACCENT_COLOR,
                'dark_color' => ReceiptTemplate::DEFAULT_DARK_COLOR,
                'min_rows' => ReceiptTemplate::DEFAULT_CASH_MEMO_MIN_ROWS,
                'show_watermark' => true,
                'show_corner_accent' => true,
                'signature_left_label' => ReceiptTemplate::DEFAULT_SIGNATURE_LEFT_LABEL,
                'signature_right_label' => ReceiptTemplate::DEFAULT_SIGNATURE_RIGHT_LABEL,
            ],
            'header_template' => $header,
            'body_template' => $body,
            'footer_template' => $footer,
        ];
    }
}
