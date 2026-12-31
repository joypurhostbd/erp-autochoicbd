<?php

declare(strict_types=1);

namespace App\Modules\Partner\Models;

use App\Modules\Partner\Casts\PartnerTierCast;
use App\Modules\Partner\Enums\PartnerContractStatus;
use App\Modules\Partner\Enums\PartnerStatus;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Central control plane entity representing a B2B Partner / Reseller.
 *
 * Stored strictly on the central database (connection = 'central').
 * Never acts as an ERP tenant itself.
 */
class Partner extends Model
{
    use SoftDeletes;

    protected $connection = 'central';

    protected $table = 'partners';

    protected $fillable = [
        'name',
        'slug',
        'status',
        'tier',
        'contact_name',
        'contact_email',
        'contact_phone',
        'max_tenants_quota',
        'notes',
        'metadata',
    ];

    protected $casts = [
        'status' => PartnerStatus::class,
        'tier' => PartnerTierCast::class,
        'max_tenants_quota' => 'integer',
        'metadata' => 'array',
    ];

    /* ── Relationships ──────────────────────────────────── */

    public function commercialTier(): BelongsTo
    {
        return $this->belongsTo(PartnerCommercialTier::class, 'tier', 'slug');
    }

    public function users(): HasMany
    {
        return $this->hasMany(PartnerUser::class, 'partner_id');
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(PartnerContract::class, 'partner_id');
    }

    public function activeContract(): HasOne
    {
        return $this->hasOne(PartnerContract::class, 'partner_id')
            ->where('status', PartnerContractStatus::ACTIVE->value)
            ->latestOfMany();
    }

    public function packages(): HasMany
    {
        return $this->hasMany(PartnerPackage::class, 'partner_id');
    }

    public function billingAccount(): HasOne
    {
        return $this->hasOne(PartnerBillingAccount::class, 'partner_id');
    }

    public function branding(): HasOne
    {
        return $this->hasOne(PartnerBranding::class, 'partner_id');
    }

    public function domains(): HasMany
    {
        return $this->hasMany(PartnerDomain::class, 'partner_id');
    }

    public function primaryDomain(): HasOne
    {
        return $this->hasOne(PartnerDomain::class, 'partner_id')->where('is_primary', true);
    }

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class, 'partner_id');
    }

    public function supportSessions(): HasMany
    {
        return $this->hasMany(PartnerSupportSession::class, 'partner_id');
    }

    public function walletTransactions(): HasMany
    {
        return $this->hasMany(PartnerWalletTransaction::class, 'partner_id');
    }

    /* ── Lifecycle & Business Helpers ───────────────────── */

    public function isActive(): bool
    {
        return $this->status === PartnerStatus::ACTIVE;
    }

    public function isSuspended(): bool
    {
        return $this->status === PartnerStatus::SUSPENDED;
    }

    public function canProvision(): bool
    {
        if (! $this->isActive()) {
            return false;
        }

        if (! $this->hasAvailableTenantQuota()) {
            return false;
        }

        $activeContract = $this->activeContract;
        if (! $activeContract || ! $activeContract->isOperable()) {
            return false;
        }

        $billingAccount = $this->billingAccount;
        if (! $billingAccount || ! $billingAccount->isOperable()) {
            return false;
        }

        return true;
    }

    public function getProvisionedTenantsCount(): int
    {
        return $this->tenants()->where('is_active', true)->count();
    }

    public function hasAvailableTenantQuota(): bool
    {
        return $this->getProvisionedTenantsCount() < $this->max_tenants_quota;
    }

    /* ── Scopes ─────────────────────────────────────────── */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', PartnerStatus::ACTIVE->value);
    }

    public function scopeOperable(Builder $query): Builder
    {
        return $query->whereIn('status', [
            PartnerStatus::APPROVED->value,
            PartnerStatus::ACTIVE->value,
        ]);
    }
}
