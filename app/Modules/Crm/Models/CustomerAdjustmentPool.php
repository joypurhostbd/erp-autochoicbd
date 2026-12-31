<?php

declare(strict_types=1);

namespace App\Modules\Crm\Models;

use App\Modules\Sales\Models\PaymentDifference;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerAdjustmentPool extends Model
{
    use HasFactory, HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'customer_id',
        'total_amount',
        'consumed_amount',
        'available_amount',
        'status',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'consumed_amount' => 'decimal:2',
        'available_amount' => 'decimal:2',
    ];

    const STATUS_ACTIVE = 'active';

    const STATUS_CONSUMED = 'fully_consumed';

    const STATUS_REFUNDED = 'refunded';

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function paymentDifferences(): HasMany
    {
        return $this->hasMany(PaymentDifference::class, 'customer_id', 'customer_id');
    }
}
