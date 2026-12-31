<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TenantImageWallet extends Model
{
    protected $connection = 'central';

    protected $table = 'tenant_image_wallets';

    protected $fillable = [
        'tenant_id',
        'balance_credits',
        'total_credited',
        'total_used',
        'cost_per_image',
        'low_balance_threshold',
        'is_auto_recharge',
    ];

    protected $casts = [
        'balance_credits' => 'integer',
        'total_credited' => 'integer',
        'total_used' => 'integer',
        'cost_per_image' => 'decimal:4',
        'low_balance_threshold' => 'integer',
        'is_auto_recharge' => 'boolean',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id', 'id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(TenantImageTransaction::class, 'tenant_id', 'tenant_id')->orderByDesc('id');
    }

    public function hasSufficientCredits(int $requiredCredits = 1): bool
    {
        return $this->balance_credits >= $requiredCredits;
    }

    /**
     * Get the active effective cost per image, falling back to active base package rate.
     */
    public function getEffectiveRate(): float
    {
        if ($this->cost_per_image && (float) $this->cost_per_image > 0) {
            return (float) $this->cost_per_image;
        }

        $basePackage = ImagePackage::on('central')->where('is_active', true)->orderBy('sort_order')->first();
        if ($basePackage) {
            return $basePackage->effective_rate;
        }

        return 5.0000;
    }
}
