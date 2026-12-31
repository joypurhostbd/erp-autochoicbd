<?php

declare(strict_types=1);

namespace App\Ship\Services\CentralPlatform\DTO;

use Illuminate\Support\Fluent;

class CentralPlanDto extends Fluent
{
    public function getMonthlyPrice(): float
    {
        return (float) ($this->attributes['price_monthly'] ?? $this->attributes['price'] ?? 0);
    }

    public function getYearlyPrice(): float
    {
        if (isset($this->attributes['price_yearly']) && (float) $this->attributes['price_yearly'] > 0) {
            return (float) $this->attributes['price_yearly'];
        }

        $monthly = $this->getMonthlyPrice();

        return round($monthly * 12 * 0.8, 2);
    }

    public function hasYearlyOption(): bool
    {
        return $this->getMonthlyPrice() > 0;
    }

    public function getYearlySavingsPercent(): int
    {
        $monthly = $this->getMonthlyPrice();
        if ($monthly <= 0) {
            return 0;
        }

        $fullYear = $monthly * 12;
        $yearly = $this->getYearlyPrice();
        if ($fullYear <= 0 || $yearly >= $fullYear) {
            return 0;
        }

        return (int) round((($fullYear - $yearly) / $fullYear) * 100);
    }

    public function getPriceForPeriod(string $period = 'monthly'): float
    {
        return $period === 'yearly' ? $this->getYearlyPrice() : $this->getMonthlyPrice();
    }

    public function isCurrent(?string $currentPlanSlug = null): bool
    {
        $targetSlug = $currentPlanSlug ?: ($this->attributes['current_plan_slug'] ?? null);

        return $targetSlug !== null && ($this->attributes['slug'] ?? '') === $targetSlug;
    }

    public function hasModule(string $moduleSlug): bool
    {
        $modules = $this->attributes['modules'] ?? [];
        if (is_string($modules)) {
            $modules = json_decode($modules, true) ?: [];
        }

        if (is_array($modules)) {
            foreach ($modules as $mod) {
                if (is_array($mod) && ($mod['slug'] ?? '') === $moduleSlug) {
                    return true;
                }
                if (is_string($mod) && $mod === $moduleSlug) {
                    return true;
                }
            }
        }

        return false;
    }

    public function hasFeature(string $feature): bool
    {
        $features = $this->attributes['features'] ?? [];
        if (is_string($features)) {
            $features = json_decode($features, true) ?: [];
        }

        if (is_array($features)) {
            return in_array($feature, $features, true) || isset($features[$feature]);
        }

        return false;
    }
}
