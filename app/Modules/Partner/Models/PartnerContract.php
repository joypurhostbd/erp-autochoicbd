<?php

declare(strict_types=1);

namespace App\Modules\Partner\Models;

use App\Modules\Partner\Enums\PartnerContractStatus;
use App\Modules\SuperAdmin\Models\Plan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Wholesale Contract governing wholesale pricing, module whitelists,
 * and resource limits between MACCPRO Platform and a Partner.
 */
class PartnerContract extends Model
{
    use SoftDeletes;

    protected $connection = 'central';

    protected $table = 'partner_contracts';

    protected $fillable = [
        'partner_id',
        'platform_plan_id',
        'contract_number',
        'wholesale_price',
        'minimum_retail_price',
        'maximum_retail_discount_percent',
        'max_tenants',
        'allowed_modules',
        'resource_ceilings',
        'billing_frequency',
        'status',
        'starts_at',
        'ends_at',
        'terms_version',
    ];

    protected $casts = [
        'wholesale_price' => 'decimal:2',
        'minimum_retail_price' => 'decimal:2',
        'maximum_retail_discount_percent' => 'integer',
        'max_tenants' => 'integer',
        'allowed_modules' => 'array',
        'resource_ceilings' => 'array',
        'status' => PartnerContractStatus::class,
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    /* ── Relationships ──────────────────────────────────── */

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'partner_id');
    }

    public function platformPlan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'platform_plan_id');
    }

    public function packages(): HasMany
    {
        return $this->hasMany(PartnerPackage::class, 'partner_contract_id');
    }

    /* ── Wholesaling Capability & Boundary Checks ───────── */

    public function isOperable(): bool
    {
        if ($this->status !== PartnerContractStatus::ACTIVE) {
            return false;
        }

        $now = now();
        if ($this->starts_at && $now->lt($this->starts_at)) {
            return false;
        }
        if ($this->ends_at && $now->gt($this->ends_at)) {
            return false;
        }

        return true;
    }

    /**
     * Check if a specific module slug is permitted under this wholesale contract.
     */
    public function allowsModule(string $slug): bool
    {
        $allowed = $this->allowed_modules;
        if ($allowed === null) {
            // Null implies contract inherits all modules from platform plan
            return true;
        }

        return in_array($slug, $allowed, true);
    }

    /**
     * Retrieve a specific resource ceiling (e.g. max_users, max_products, storage_limit_mb).
     */
    public function getResourceCeiling(string $key, mixed $default = null): mixed
    {
        $ceilings = $this->resource_ceilings ?? [];

        return $ceilings[$key] ?? $default;
    }

    /**
     * Validate whether a proposed retail price complies with contract minimum retail price rules.
     */
    public function isValidRetailPrice(float $retailPrice): bool
    {
        $minPrice = (float) $this->minimum_retail_price;
        if ($minPrice > 0.0 && $retailPrice < $minPrice) {
            return false;
        }

        return true;
    }

    /* ── Scopes ─────────────────────────────────────────── */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', PartnerContractStatus::ACTIVE->value);
    }
}
