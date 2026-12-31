<?php

namespace App\Modules\Sales\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReceiptTemplate extends Model
{
    use HasFactory, HasTenantScope, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'name',
        'slug',
        'header_template',
        'body_template',
        'footer_template',
        'show_logo',
        'show_qr_code',
        'qr_code_type',
        'qr_code_data',
        'width',
        'font_family',
        'font_size',
        'settings',
        'is_default',
        'is_active',
    ];

    protected $casts = [
        'show_logo' => 'boolean',
        'show_qr_code' => 'boolean',
        'is_default' => 'boolean',
        'is_active' => 'boolean',
        'settings' => 'array',
    ];

    /**
     * QR Code type constants.
     */
    public const string QR_TYPE_ORDER_NUMBER = 'order_number';

    public const string QR_TYPE_URL = 'url';

    public const string QR_TYPE_CUSTOM = 'custom';

    public const string LAYOUT_THERMAL = 'thermal';

    public const string LAYOUT_CASH_MEMO = 'cash_memo';

    public const int MIN_WIDTH_MM = 50;

    public const int MAX_WIDTH_MM = 210;

    public const int A5_MIN_WIDTH_MM = 135;

    public const int A4_MIN_WIDTH_MM = 190;

    public const int DEFAULT_CASH_MEMO_MIN_ROWS = 14;

    public const string HEX_COLOR_PATTERN = '/^#([0-9a-fA-F]{6})$/';

    public const string DEFAULT_ACCENT_COLOR = '#c42836';

    public const string DEFAULT_DARK_COLOR = '#333333';

    public const string DEFAULT_SIGNATURE_LEFT_LABEL = 'checked by';

    public const string DEFAULT_SIGNATURE_RIGHT_LABEL = 'signature';

    /**
     * Allowlisted print-safe font families.
     *
     * @var list<string>
     */
    public const array ALLOWED_FONT_FAMILIES = [
        'Arial',
        'Helvetica',
        'Courier New',
        'Times New Roman',
    ];

    /**
     * Allowed layout types for receipt templates.
     *
     * @return list<string>
     */
    public static function allowedLayoutTypes(): array
    {
        return [
            self::LAYOUT_THERMAL,
            self::LAYOUT_CASH_MEMO,
        ];
    }

    /**
     * Derive canonical paper size from width (mm).
     */
    public static function paperSizeForWidth(int $width): string
    {
        if ($width >= self::A4_MIN_WIDTH_MM) {
            return 'a4';
        }

        if ($width >= self::A5_MIN_WIDTH_MM) {
            return 'a5';
        }

        return 'thermal';
    }

    /**
     * Strictly sanitize a 6-digit hex color string.
     */
    public static function sanitizeHexColor(string $color, string $fallback): string
    {
        return preg_match(self::HEX_COLOR_PATTERN, $color) === 1 ? $color : $fallback;
    }

    /**
     * Strictly allowlist font family to prevent CSS/HTML injection.
     */
    public static function sanitizeFontFamily(?string $fontFamily): string
    {
        $trimmed = trim((string) $fontFamily);

        return in_array($trimmed, self::ALLOWED_FONT_FAMILIES, true)
            ? $trimmed
            : 'Arial';
    }

    /**
     * Strip dangerous executable HTML tags, event handlers, and javascript: URIs
     * from user-authored receipt templates while preserving print markup and inline SVGs.
     */
    public static function sanitizeTemplateHtml(?string $html): ?string
    {
        if ($html === null || $html === '') {
            return $html;
        }

        // Remove dangerous elements and their inner contents.
        $cleaned = preg_replace('/<\s*(script|iframe|object|embed|applet|form|meta|link|base)\b[^>]*>.*?<\s*\/\s*\1\s*>/is', '', $html) ?? $html;
        $cleaned = preg_replace('/<\s*(script|iframe|object|embed|applet|form|meta|link|base)\b[^>]*\/?>/is', '', $cleaned) ?? $cleaned;

        // Strip inline event handler attributes (e.g. onclick=, onerror=, onload=).
        $cleaned = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $cleaned) ?? $cleaned;

        // Neutralize javascript:/vbscript:/data:text/html URIs in href/src/xlink:href attributes.
        $cleaned = preg_replace('/(\s(?:href|src|xlink:href)\s*=\s*)(["\']?)\s*(?:javascript|vbscript|data\s*:\s*text\/html)\s*:[^"\'>\s]*\2/i', '$1$2#$2', $cleaned) ?? $cleaned;

        return $cleaned;
    }

    /**
     * Normalize structured JSON settings for persistence (shared by Web and API controllers).
     *
     * @param  array<string, mixed>  $incoming
     * @param  array<string, mixed>  $existing
     * @return array{
     *     layout_type: string,
     *     paper_size: string,
     *     accent_color: string,
     *     dark_color: string,
     *     min_rows: int,
     *     show_watermark: bool,
     *     show_corner_accent: bool,
     *     signature_left_label: string,
     *     signature_right_label: string
     * }
     */
    public static function normalizeSettings(
        array $incoming,
        int $width,
        array $existing = [],
        bool $preserveOmittedBooleans = false
    ): array {
        $merged = array_merge($existing, $incoming);

        $layoutType = (string) ($merged['layout_type'] ?? self::LAYOUT_THERMAL);
        if (! in_array($layoutType, self::allowedLayoutTypes(), true)) {
            $layoutType = self::LAYOUT_THERMAL;
        }

        $defaultPaperSize = self::paperSizeForWidth($width);
        $paperSize = (string) ($merged['paper_size'] ?? $defaultPaperSize);
        if (! in_array($paperSize, ['thermal', 'a5', 'a4'], true)) {
            $paperSize = $defaultPaperSize;
        }

        $showWatermark = array_key_exists('show_watermark', $incoming)
            ? filter_var($incoming['show_watermark'], FILTER_VALIDATE_BOOLEAN)
            : ($preserveOmittedBooleans ? (bool) ($existing['show_watermark'] ?? true) : false);

        $showCornerAccent = array_key_exists('show_corner_accent', $incoming)
            ? filter_var($incoming['show_corner_accent'], FILTER_VALIDATE_BOOLEAN)
            : ($preserveOmittedBooleans ? (bool) ($existing['show_corner_accent'] ?? true) : false);

        $sigLeft = trim((string) ($merged['signature_left_label'] ?? ''));
        $sigRight = trim((string) ($merged['signature_right_label'] ?? ''));

        return [
            'layout_type' => $layoutType,
            'paper_size' => $paperSize,
            'accent_color' => self::sanitizeHexColor((string) ($merged['accent_color'] ?? ''), self::DEFAULT_ACCENT_COLOR),
            'dark_color' => self::sanitizeHexColor((string) ($merged['dark_color'] ?? ''), self::DEFAULT_DARK_COLOR),
            'min_rows' => max(0, min(30, (int) ($merged['min_rows'] ?? self::DEFAULT_CASH_MEMO_MIN_ROWS))),
            'show_watermark' => $showWatermark,
            'show_corner_accent' => $showCornerAccent,
            'signature_left_label' => $sigLeft !== '' ? $sigLeft : self::DEFAULT_SIGNATURE_LEFT_LABEL,
            'signature_right_label' => $sigRight !== '' ? $sigRight : self::DEFAULT_SIGNATURE_RIGHT_LABEL,
        ];
    }

    /**
     * Resolve canonical paper size for this template.
     */
    public function resolvedPaperSize(): string
    {
        return $this->resolvedSettings()['paper_size'];
    }

    /**
     * Resolve template layout type.
     */
    public function layoutType(): string
    {
        $layout = (string) ($this->settings['layout_type'] ?? self::LAYOUT_THERMAL);

        return in_array($layout, self::allowedLayoutTypes(), true)
            ? $layout
            : self::LAYOUT_THERMAL;
    }

    /**
     * Determine whether this template uses the branded Cash Memo layout.
     */
    public function isCashMemoLayout(): bool
    {
        return $this->layoutType() === self::LAYOUT_CASH_MEMO;
    }

    /**
     * Resolve merged template settings with safe typed defaults.
     *
     * @return array{
     *     layout_type: string,
     *     paper_size: string,
     *     accent_color: string,
     *     dark_color: string,
     *     min_rows: int,
     *     show_watermark: bool,
     *     show_corner_accent: bool,
     *     signature_left_label: string,
     *     signature_right_label: string
     * }
     */
    public function resolvedSettings(): array
    {
        $raw = is_array($this->settings) ? $this->settings : [];

        return self::normalizeSettings($raw, (int) ($this->width ?? 80), [], true);
    }

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function (self $template): void {
            if (empty($template->slug)) {
                $baseSlug = \Str::slug((string) $template->name) ?: 'receipt-template';
                $slug = $baseSlug;
                $suffix = 2;
                $tenantId = $template->tenant_id ?? static::resolveCurrentTenantId();
                while (static::withoutGlobalScopes()
                    ->when($tenantId !== null && ! config('tenancy.standalone_mode', false), fn ($q) => $q->where('tenant_id', $tenantId))
                    ->where('slug', $slug)
                    ->exists()) {
                    $slug = $baseSlug.'-'.$suffix++;
                }
                $template->slug = $slug;
            }
        });

        static::saved(function (self $template): void {
            // Only unset sibling defaults AFTER save succeeds, and never perform an unscoped cross-tenant reset.
            if ($template->is_default && $template->is_active) {
                $tenantId = $template->tenant_id ?? static::resolveCurrentTenantId();
                if ($tenantId === null && ! config('tenancy.standalone_mode', false)) {
                    return;
                }

                $query = static::withoutGlobalScopes()
                    ->where('id', '!=', $template->id)
                    ->where('is_default', true);

                if ($tenantId !== null) {
                    $query->where('tenant_id', $tenantId);
                }

                $query->update(['is_default' => false]);
            }
        });
    }

    /**
     * Get default template for tenant.
     */
    public static function getDefault(): ?self
    {
        $instance = new static;
        if (! $instance->getConnection()->getSchemaBuilder()->hasTable($instance->getTable())) {
            return null;
        }

        return static::where('is_default', true)
            ->where('is_active', true)
            ->first() ?? static::where('is_active', true)->first();
    }

    /**
     * Generate QR code data for an order.
     */
    public function generateQrCodeData($salesOrder): ?string
    {
        if (! $this->show_qr_code) {
            return null;
        }

        switch ($this->qr_code_type) {
            case self::QR_TYPE_ORDER_NUMBER:
                return $salesOrder->order_number;

            case self::QR_TYPE_URL:
                $urlTemplate = $this->qr_code_data ?? '{{order_url}}';

                return str_replace(
                    ['{{order_url}}', '{{order_number}}'],
                    [
                        url("/sales-orders/{$salesOrder->id}"),
                        $salesOrder->order_number,
                    ],
                    $urlTemplate
                );

            case self::QR_TYPE_CUSTOM:
                $customTemplate = $this->qr_code_data ?? '{{order_number}}';

                return str_replace(
                    ['{{order_number}}', '{{order_date}}', '{{total_amount}}', '{{customer_name}}'],
                    [
                        $salesOrder->order_number,
                        $salesOrder->order_date->format('Y-m-d'),
                        $salesOrder->total_amount,
                        $salesOrder->customer->name ?? 'Walk-in',
                    ],
                    $customTemplate
                );

            default:
                return $salesOrder->order_number;
        }
    }
}
