<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TenantSmsWallet extends Model
{
    protected $connection = 'central';

    protected $table = 'tenant_sms_wallets';

    protected $fillable = [
        'tenant_id',
        'balance_credits',
        'total_credited',
        'total_used',
        'cost_per_sms',
        'low_balance_threshold',
        'is_auto_recharge',
    ];

    protected $casts = [
        'balance_credits' => 'integer',
        'total_credited' => 'integer',
        'total_used' => 'integer',
        'cost_per_sms' => 'decimal:4',
        'low_balance_threshold' => 'integer',
        'is_auto_recharge' => 'boolean',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id', 'id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(TenantSmsTransaction::class, 'tenant_id', 'tenant_id')->orderByDesc('id');
    }

    public function hasSufficientCredits(int $requiredCredits = 1): bool
    {
        return $this->balance_credits >= $requiredCredits;
    }

    /**
     * Get the active effective cost per SMS, dynamically falling back to active base package rate.
     */
    public function getEffectiveRate(): float
    {
        if ($this->cost_per_sms && (float) $this->cost_per_sms > 0) {
            return (float) $this->cost_per_sms;
        }

        $basePackage = SmsPackage::on('central')->where('is_active', true)->orderBy('sort_order')->first();

        return $basePackage && (float) $basePackage->cost_per_sms > 0
            ? (float) $basePackage->cost_per_sms
            : 1.00;
    }
}
