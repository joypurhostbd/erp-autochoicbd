<?php

namespace App\Modules\Sales\Models;

use App\Modules\Banking\Models\Bank;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmiPlan extends Model
{
    use HasFactory, HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'name',
        'months',
        'interest_rate',
        'is_active',
    ];

    protected $casts = [
        'interest_rate' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function salesOrders(): HasMany
    {
        return $this->hasMany(SalesOrder::class, 'emi_plan_id');
    }

    /**
     * Bank-wise interest rates for this plan (overrides plan default when bank is selected).
     */
    public function bankRates(): HasMany
    {
        return $this->hasMany(EmiPlanBankRate::class);
    }

    /**
     * Get effective interest rate for a bank (bank-specific rate or plan default).
     */
    public function getInterestRateForBank(?int $bankId): float
    {
        if ($bankId) {
            $bankRate = $this->bankRates()->where('bank_id', $bankId)->first();
            if ($bankRate !== null) {
                return (float) $bankRate->interest_rate;
            }
        }

        return (float) $this->interest_rate;
    }

    /**
     * Calculate monthly EMI amount. Uses bank-specific interest rate when $bankId provided.
     * principal = total - down_payment
     */
    public function monthlyAmount(float $principal, ?int $bankId = null): float
    {
        if ($this->months <= 0) {
            return 0;
        }
        $rate = $this->getInterestRateForBank($bankId) / 100;
        if ($rate <= 0) {
            return round($principal / $this->months, 2);
        }
        // EMI = P * r * (1+r)^n / ((1+r)^n - 1)
        $r = $rate / 12;
        $n = $this->months;
        $emi = $principal * $r * pow(1 + $r, $n) / (pow(1 + $r, $n) - 1);

        return round($emi, 2);
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->name ?: "{$this->months} Months";
    }
}
