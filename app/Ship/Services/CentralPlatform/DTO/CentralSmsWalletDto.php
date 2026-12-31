<?php

declare(strict_types=1);

namespace App\Ship\Services\CentralPlatform\DTO;

use Illuminate\Support\Fluent;

class CentralSmsWalletDto extends Fluent
{
    public function getEffectiveRate(): float
    {
        return (float) ($this->attributes['cost_per_sms'] ?? $this->attributes['rate_per_sms'] ?? $this->attributes['effective_rate'] ?? 0.35);
    }

    public function isLowBalance(): bool
    {
        $balance = (int) ($this->attributes['balance_credits'] ?? 0);
        $threshold = (int) ($this->attributes['low_balance_threshold'] ?? 50);

        return $balance < $threshold;
    }
}
