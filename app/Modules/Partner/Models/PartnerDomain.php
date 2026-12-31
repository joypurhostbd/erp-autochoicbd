<?php

declare(strict_types=1);

namespace App\Modules\Partner\Models;

use App\Modules\Partner\Enums\PartnerDomainStatus;
use App\Modules\Partner\Enums\PartnerDomainType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Reseller custom domain and branded subdomain routing entity.
 */
class PartnerDomain extends Model
{
    use SoftDeletes;

    protected $connection = 'central';

    protected $table = 'partner_domains';

    protected $fillable = [
        'partner_id',
        'domain',
        'type',
        'is_primary',
        'dns_verification_token',
        'dns_verified_at',
        'ssl_status',
        'status',
        'metadata',
    ];

    protected $casts = [
        'type' => PartnerDomainType::class,
        'status' => PartnerDomainStatus::class,
        'is_primary' => 'boolean',
        'dns_verified_at' => 'datetime',
        'metadata' => 'array',
    ];

    /* ── Relationships ──────────────────────────────────── */

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'partner_id');
    }

    /* ── Scopes ─────────────────────────────────────────── */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', PartnerDomainStatus::ACTIVE->value);
    }

    public function scopePrimary(Builder $query): Builder
    {
        return $query->where('is_primary', true);
    }

    /* ── Helpers ────────────────────────────────────────── */

    public function isVerified(): bool
    {
        return $this->dns_verified_at !== null;
    }

    public static function generateVerificationToken(): string
    {
        return 'maccpro-verify-'.Str::random(32);
    }
}
