<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Models;

use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Models\PartnerPackage;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Subscription model for managing tenant subscriptions.
 *
 * Tracks the full lifecycle: trial → active → renewal → cancellation/expiry.
 * Stored on the central database alongside plans and tenants.
 */
class Subscription extends Model
{
    protected $connection = 'central';

    protected $fillable = [
        'tenant_id',
        'plan_id',
        'partner_id',
        'partner_package_id',
        'status',
        'starts_at',
        'trial_ends_at',
        'ends_at',
        'cancelled_at',
        'cancel_reason',
        'billing_period',
        'amount',
        'currency',
        'auto_renew',
        'metadata',
        'entitlement_snapshot',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'trial_ends_at' => 'datetime',
        'ends_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'auto_renew' => 'boolean',
        'amount' => 'decimal:2',
        'metadata' => 'array',
        'entitlement_snapshot' => 'array',
    ];

    /* ── Status constants ──────────────────────────────── */

    public const STATUS_TRIAL = 'trial';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_PAST_DUE = 'past_due';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_EXPIRED = 'expired';

    /* ── Relationships ─────────────────────────────────── */

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'partner_id');
    }

    public function partnerPackage(): BelongsTo
    {
        return $this->belongsTo(PartnerPackage::class, 'partner_package_id');
    }

    /* ── Scopes ────────────────────────────────────────── */

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeTrial($query)
    {
        return $query->where('status', self::STATUS_TRIAL);
    }

    public function scopeExpiringSoon($query, int $days = 7)
    {
        return $query->whereIn('status', [self::STATUS_ACTIVE, self::STATUS_TRIAL])
            ->where('ends_at', '<=', now()->addDays($days))
            ->where('ends_at', '>', now());
    }

    public function scopeExpired($query)
    {
        return $query->where('status', self::STATUS_EXPIRED);
    }

    /* ── Helpers ───────────────────────────────────────── */

    public function isTrial(): bool
    {
        return $this->status === self::STATUS_TRIAL;
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function isExpired(): bool
    {
        return $this->status === self::STATUS_EXPIRED
            || ($this->ends_at !== null && $this->ends_at->isPast());
    }

    public function isOnTrial(): bool
    {
        return $this->status === self::STATUS_TRIAL
            && $this->trial_ends_at !== null
            && $this->trial_ends_at->isFuture();
    }

    public function daysRemaining(): int
    {
        if ($this->ends_at === null) {
            return 0;
        }

        return max(0, (int) now()->diffInDays($this->ends_at, false));
    }

    /**
     * Mark the subscription as active (end trial / reactivate).
     */
    public function activate(?Carbon $startsAt = null, ?Carbon $endsAt = null): void
    {
        $this->update([
            'status' => self::STATUS_ACTIVE,
            'starts_at' => $startsAt ?? now(),
            'ends_at' => $endsAt,
        ]);
    }

    /**
     * Cancel the subscription with an optional reason.
     */
    public function cancel(?string $reason = null): void
    {
        $this->update([
            'status' => self::STATUS_CANCELLED,
            'cancelled_at' => now(),
            'cancel_reason' => $reason,
        ]);
    }

    /**
     * Mark as past due (grace period).
     */
    public function markAsPastDue(): void
    {
        $this->update([
            'status' => self::STATUS_PAST_DUE,
        ]);
    }

    /**
     * Mark as expired.
     */
    public function expire(): void
    {
        $this->update([
            'status' => self::STATUS_EXPIRED,
            'ends_at' => $this->ends_at ?? now(),
        ]);
    }

    /**
     * Renew the subscription by extending the end date.
     */
    public function renew(?Carbon $newEndsAt = null): void
    {
        $billingPeriod = $this->billing_period ?? 'monthly';

        if ($newEndsAt === null) {
            $newEndsAt = match ($billingPeriod) {
                'yearly' => ($this->ends_at ?? now())->addYear(),
                'monthly' => ($this->ends_at ?? now())->addMonth(),
                default => ($this->ends_at ?? now())->addMonth(),
            };
        }

        $this->update([
            'status' => self::STATUS_ACTIVE,
            'ends_at' => $newEndsAt,
        ]);
    }
}
