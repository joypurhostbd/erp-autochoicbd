<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Models;

use Illuminate\Database\Eloquent\Model;

class SmsPackage extends Model
{
    protected $connection = 'central';

    protected $table = 'sms_packages';

    protected $fillable = [
        'name',
        'credits',
        'price',
        'cost_per_sms',
        'min_amount',
        'max_amount',
        'is_active',
        'sort_order',
        'features',
    ];

    protected $casts = [
        'credits' => 'integer',
        'price' => 'decimal:2',
        'cost_per_sms' => 'decimal:4',
        'min_amount' => 'decimal:2',
        'max_amount' => 'decimal:2',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'features' => 'array',
    ];

    /**
     * Match the qualified tier/package for a given recharge amount.
     */
    public static function matchTierForAmount(float $amount): ?self
    {
        $packages = self::on('central')
            ->where('is_active', true)
            ->orderByDesc('min_amount')
            ->orderBy('sort_order')
            ->get();

        if ($packages->isEmpty()) {
            return null;
        }

        // If amount meets or exceeds the highest tier's threshold, award top tier
        $highestTier = $packages->first();
        if ($highestTier && $amount >= (float) ($highestTier->min_amount ?? 0)) {
            return $highestTier;
        }

        foreach ($packages as $package) {
            $min = (float) ($package->min_amount ?? 0);
            $max = $package->max_amount !== null ? (float) $package->max_amount : null;

            if ($amount >= $min) {
                if ($max === null || $amount <= $max) {
                    return $package;
                }
            }
        }

        return $packages->last();
    }

    /**
     * Get the next upgrade tier/package relative to current recharge amount.
     */
    public static function getNextTierForAmount(float $amount): ?self
    {
        return self::on('central')
            ->where('is_active', true)
            ->where('min_amount', '>', $amount)
            ->orderBy('min_amount', 'asc')
            ->first();
    }
}
