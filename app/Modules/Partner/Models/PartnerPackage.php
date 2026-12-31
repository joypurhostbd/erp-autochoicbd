<?php

declare(strict_types=1);

namespace App\Modules\Partner\Models;

use App\Modules\Partner\Traits\HasPartnerScope;
use App\Modules\SuperAdmin\Models\Module;
use App\Modules\SuperAdmin\Models\Plan;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Retail Package customized and priced by a Partner for their customers.
 */
class PartnerPackage extends Model
{
    use HasPartnerScope, SoftDeletes;

    protected $connection = 'central';

    protected $table = 'partner_packages';

    protected $fillable = [
        'partner_id',
        'partner_contract_id',
        'platform_plan_id',
        'name',
        'slug',
        'description',
        'retail_price',
        'yearly_price',
        'billing_period',
        'trial_days',
        'max_users',
        'max_products',
        'max_warehouses',
        'max_orders_per_month',
        'storage_limit_mb',
        'default_sms_credits',
        'features',
        'is_active',
        'sort_order',
        'version',
    ];

    protected $casts = [
        'retail_price' => 'decimal:2',
        'yearly_price' => 'decimal:2',
        'trial_days' => 'integer',
        'max_users' => 'integer',
        'max_products' => 'integer',
        'max_warehouses' => 'integer',
        'max_orders_per_month' => 'integer',
        'storage_limit_mb' => 'integer',
        'default_sms_credits' => 'integer',
        'features' => 'array',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'version' => 'integer',
    ];

    /* ── Relationships ──────────────────────────────────── */

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'partner_id');
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(PartnerContract::class, 'partner_contract_id');
    }

    public function platformPlan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'platform_plan_id');
    }

    public function modules(): BelongsToMany
    {
        return $this->belongsToMany(
            Module::class,
            'partner_package_modules',
            'partner_package_id',
            'module_id'
        )->withTimestamps();
    }

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class, 'partner_package_id');
    }

    /* ── Entitlement & Boundary Logic ───────────────────── */

    /**
     * Build an immutable entitlement snapshot of this package for a tenant subscription.
     *
     * @return array<string, mixed>
     */
    public function buildEntitlementSnapshot(): array
    {
        $moduleSlugs = $this->modules()->pluck('slug')->all();

        return [
            'package_id' => $this->id,
            'package_version' => $this->version,
            'package_name' => $this->name,
            'package_slug' => $this->slug,
            'retail_price' => (float) $this->retail_price,
            'billing_period' => $this->billing_period,
            'max_users' => $this->max_users,
            'max_products' => $this->max_products,
            'max_warehouses' => $this->max_warehouses,
            'max_orders_per_month' => $this->max_orders_per_month,
            'storage_limit_mb' => $this->storage_limit_mb,
            'default_sms_credits' => $this->default_sms_credits,
            'allowed_modules' => $moduleSlugs,
            'features' => $this->features ?? [],
            'snapshotted_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Check if a module is included in this package.
     */
    public function hasModule(string $slug): bool
    {
        return $this->modules()->where('slug', $slug)->exists();
    }

    /**
     * Verify that all package limits and modules comply with the parent wholesale contract.
     */
    public function isWithinContractCeilings(): bool
    {
        $contract = $this->contract;
        if (! $contract) {
            return false;
        }

        // 1. Retail price ceiling / floor
        if (! $contract->isValidRetailPrice((float) $this->retail_price)) {
            return false;
        }

        // 2. Resource ceilings
        $maxUsersCeiling = $contract->getResourceCeiling('max_users');
        if ($maxUsersCeiling !== null && $this->max_users !== null && $this->max_users > (int) $maxUsersCeiling) {
            return false;
        }

        $maxProductsCeiling = $contract->getResourceCeiling('max_products');
        if ($maxProductsCeiling !== null && $this->max_products !== null && $this->max_products > (int) $maxProductsCeiling) {
            return false;
        }

        $storageCeiling = $contract->getResourceCeiling('storage_limit_mb');
        if ($storageCeiling !== null && $this->storage_limit_mb !== null && $this->storage_limit_mb > (int) $storageCeiling) {
            return false;
        }

        // 3. Module whitelist containment
        $packageModuleSlugs = $this->modules()->pluck('slug')->all();
        foreach ($packageModuleSlugs as $slug) {
            if (! $contract->allowsModule($slug)) {
                return false;
            }
        }

        return true;
    }

    /* ── Scopes ─────────────────────────────────────────── */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
