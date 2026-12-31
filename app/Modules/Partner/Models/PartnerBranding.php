<?php

declare(strict_types=1);

namespace App\Modules\Partner\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Reseller White-Label Branding configuration.
 *
 * Controls partner portal appearance, email headers, colors, and client-facing branding.
 */
class PartnerBranding extends Model
{
    protected $connection = 'central';

    protected $table = 'partner_branding';

    protected $fillable = [
        'partner_id',
        'brand_name',
        'tagline',
        'logo_path',
        'favicon_path',
        'primary_color',
        'secondary_color',
        'support_email',
        'support_phone',
        'copyright_text',
        'custom_css',
        'login_banner_path',
        'email_header_logo_path',
    ];

    /* ── Relationships ──────────────────────────────────── */

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'partner_id');
    }

    /* ── Helpers ────────────────────────────────────────── */

    public function getEffectiveLogoUrl(): ?string
    {
        if (! empty($this->logo_path)) {
            return Storage::disk('public')->url($this->logo_path);
        }

        return null;
    }

    public function getEffectiveFaviconUrl(): ?string
    {
        if (! empty($this->favicon_path)) {
            return Storage::disk('public')->url($this->favicon_path);
        }

        return null;
    }

    public function getCssVariables(): string
    {
        $primary = $this->primary_color ?: '#ec4899';
        $secondary = $this->secondary_color ?: '#8b5cf6';

        return sprintf(
            ':root { --brand-primary: %s; --brand-secondary: %s; }',
            htmlspecialchars($primary, ENT_QUOTES),
            htmlspecialchars($secondary, ENT_QUOTES)
        );
    }
}
