<?php

declare(strict_types=1);

namespace App\Modules\Partner\Models;

use App\Modules\Partner\Enums\PartnerSupportSessionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Immutable/Audited support session record for a partner accessing a tenant store.
 *
 * Stored on the central database to maintain absolute isolation between the
 * partner control plane and tenant ERP databases.
 */
class PartnerSupportSession extends Model
{
    protected $connection = 'central';

    protected $table = 'partner_support_sessions';

    protected $fillable = [
        'partner_id',
        'partner_user_id',
        'tenant_id',
        'session_token_id',
        'role_scope',
        'purpose',
        'support_ticket_id',
        'permissions_snapshot',
        'status',
        'ip_address',
        'user_agent',
        'started_at',
        'expires_at',
        'revoked_at',
        'revoked_by_user_id',
        'revocation_reason',
        'metadata',
    ];

    protected $casts = [
        'status' => PartnerSupportSessionStatus::class,
        'permissions_snapshot' => 'array',
        'metadata' => 'array',
        'started_at' => 'datetime',
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    /* ── Relationships ──────────────────────────────────── */

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'partner_id');
    }

    public function partnerUser(): BelongsTo
    {
        return $this->belongsTo(PartnerUser::class, 'partner_user_id');
    }

    public function revokedBy(): BelongsTo
    {
        return $this->belongsTo(PartnerUser::class, 'revoked_by_user_id');
    }

    /* ── Status and Lifecycle Helpers ────────────────────── */

    public function isActive(): bool
    {
        return $this->status === PartnerSupportSessionStatus::ACTIVE
            && $this->revoked_at === null
            && $this->expires_at->isFuture();
    }

    public function isRevoked(): bool
    {
        return $this->status === PartnerSupportSessionStatus::REVOKED || $this->revoked_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->status === PartnerSupportSessionStatus::EXPIRED || $this->expires_at->isPast();
    }

    /* ── Scopes ─────────────────────────────────────────── */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', PartnerSupportSessionStatus::ACTIVE->value)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now());
    }

    public function scopeForPartner(Builder $query, int $partnerId): Builder
    {
        return $query->where('partner_id', $partnerId);
    }

    public function scopeForTenant(Builder $query, string $tenantId): Builder
    {
        return $query->where('tenant_id', $tenantId);
    }
}
