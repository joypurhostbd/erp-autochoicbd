<?php

namespace App\Modules\SuperAdmin\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Plan extends Model
{
    /**
     * The connection name for the model.
     * Plans are stored in the central database, not tenant databases.
     */
    protected $connection = 'central';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price',
        'yearly_price',
        'billing_period',
        'trial_days',
        'max_users',
        'max_products',
        'max_warehouses',
        'max_orders_per_month',
        'storage_limit_mb',
        'default_sms_credits',
        'sms_package_id',
        'features',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'yearly_price' => 'decimal:2',
        'features' => 'array',
        'is_active' => 'boolean',
        'trial_days' => 'integer',
        'max_users' => 'integer',
        'max_products' => 'integer',
        'max_warehouses' => 'integer',
        'max_orders_per_month' => 'integer',
        'storage_limit_mb' => 'integer',
        'default_sms_credits' => 'integer',
        'sms_package_id' => 'integer',
        'sort_order' => 'integer',
    ];

    /**
     * Get monthly price for the plan.
     */
    public function getMonthlyPrice(): float
    {
        return (float) ($this->price ?? 0.0);
    }

    /**
     * Get yearly price for the plan.
     */
    public function getYearlyPrice(): float
    {
        if ($this->hasYearlyOption()) {
            return (float) $this->yearly_price;
        }

        return (float) (($this->price ?? 0.0) * 12);
    }

    /**
     * Check if plan has explicit yearly pricing configured.
     */
    public function hasYearlyOption(): bool
    {
        return ! is_null($this->yearly_price) && (float) $this->yearly_price > 0;
    }

    /**
     * Calculate yearly discount / savings percentage compared to 12 months.
     */
    public function getYearlySavingsPercent(): int
    {
        $monthlyTotal = $this->getMonthlyPrice() * 12;
        if ($monthlyTotal <= 0 || ! $this->hasYearlyOption()) {
            return 0;
        }

        $yearly = $this->getYearlyPrice();
        if ($yearly >= $monthlyTotal) {
            return 0;
        }

        return (int) round((1 - ($yearly / $monthlyTotal)) * 100);
    }

    /**
     * Get price based on selected billing period ('monthly' or 'yearly').
     */
    public function getPriceForPeriod(string $period = 'monthly'): float
    {
        return strtolower($period) === 'yearly' ? $this->getYearlyPrice() : $this->getMonthlyPrice();
    }

    /**
     * Optional linked SMS package from central sms_packages.
     */
    public function smsPackage(): BelongsTo
    {
        return $this->belongsTo(SmsPackage::class, 'sms_package_id');
    }

    /**
     * Modules associated with this plan.
     */
    public function modules(): BelongsToMany
    {
        return $this->belongsToMany(Module::class, 'plan_module')
            ->withTimestamps()
            ->orderBy('sort_order');
    }

    /**
     * Check if plan has a specific module.
     */
    public function hasModule(string $moduleSlug): bool
    {
        return $this->modules()
            ->where('slug', $moduleSlug)
            ->where('is_active', true)
            ->exists();
    }

    /**
     * Get active plans.
     */
    public static function active()
    {
        return static::where('is_active', true)->orderBy('sort_order');
    }
}
