<?php

declare(strict_types=1);

namespace App\Ship\Services\CentralPlatform\DTO;

use Carbon\Carbon;
use Illuminate\Support\Fluent;

class CentralTenantDto extends Fluent
{
    public function __construct(array|object $attributes = [])
    {
        parent::__construct($attributes);

        if (isset($this->attributes['domains'])) {
            $this->attributes['domains'] = collect((array) $this->attributes['domains'])->map(function ($domain) {
                return is_array($domain) ? new Fluent($domain) : $domain;
            });
        }

        if (isset($this->attributes['subscription_ends_at']) && is_string($this->attributes['subscription_ends_at'])) {
            try {
                $this->attributes['subscription_ends_at'] = Carbon::parse($this->attributes['subscription_ends_at']);
            } catch (\Throwable) {
                // Keep original value if parsing fails
            }
        }

        if (isset($this->attributes['trial_ends_at']) && is_string($this->attributes['trial_ends_at'])) {
            try {
                $this->attributes['trial_ends_at'] = Carbon::parse($this->attributes['trial_ends_at']);
            } catch (\Throwable) {
                // Keep original value
            }
        }

        if (isset($this->attributes['created_at']) && is_string($this->attributes['created_at'])) {
            try {
                $this->attributes['created_at'] = Carbon::parse($this->attributes['created_at']);
            } catch (\Throwable) {
                // Keep original value
            }
        }
    }

    public function isExpired(): bool
    {
        $endsAt = $this->attributes['subscription_ends_at'] ?? null;
        if (! $endsAt) {
            return false;
        }

        $date = $endsAt instanceof Carbon ? $endsAt : Carbon::parse((string) $endsAt);

        return $date->isPast();
    }

    public function isOnTrial(): bool
    {
        $trialEndsAt = $this->attributes['trial_ends_at'] ?? null;
        if (! $trialEndsAt) {
            return (bool) ($this->attributes['on_trial'] ?? false);
        }

        $date = $trialEndsAt instanceof Carbon ? $trialEndsAt : Carbon::parse((string) $trialEndsAt);

        return $date->isFuture();
    }

    public function onTrial(): bool
    {
        return $this->isOnTrial();
    }

    public function isTrial(): bool
    {
        return $this->isOnTrial();
    }

    public function getRemainingDays(): int
    {
        $endsAt = $this->attributes['subscription_ends_at'] ?? null;
        if (! $endsAt) {
            return 0;
        }

        $date = $endsAt instanceof Carbon ? $endsAt : Carbon::parse((string) $endsAt);

        return max(0, (int) ceil(now()->diffInDays($date, false)));
    }

    public function isInGracePeriod(): bool
    {
        if (! $this->isExpired()) {
            return false;
        }

        $endsAt = $this->attributes['subscription_ends_at'] ?? null;
        if (! $endsAt) {
            return false;
        }

        $date = $endsAt instanceof Carbon ? $endsAt : Carbon::parse((string) $endsAt);
        $graceDays = (int) ($this->attributes['grace_period_days'] ?? 7);

        return $date->copy()->addDays($graceDays)->isFuture();
    }

    public function hasAssignedPlan(): bool
    {
        return ! empty($this->attributes['plan']);
    }

    public function hasModule(string $moduleSlug): bool
    {
        $modules = $this->attributes['modules'] ?? [];
        if (is_string($modules)) {
            $modules = json_decode($modules, true) ?: [];
        }

        if (is_array($modules)) {
            return in_array($moduleSlug, $modules, true) || isset($modules[$moduleSlug]);
        }

        return false;
    }

    public function hasAnyModules(): bool
    {
        $modules = $this->attributes['modules'] ?? [];
        if (is_string($modules)) {
            $modules = json_decode($modules, true) ?: [];
        }

        return ! empty($modules);
    }
}
