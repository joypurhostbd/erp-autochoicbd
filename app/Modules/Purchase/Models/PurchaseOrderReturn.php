<?php

namespace App\Modules\Purchase\Models;

use App\Modules\Identity\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PurchaseOrderReturn extends Model
{
    protected $fillable = [
        'tenant_id',
        'purchase_order_id',
        'return_number',
        'return_date',
        'reason',
        'total_amount',
        'created_by',
        'idempotency_token',
    ];

    protected $casts = [
        'return_date' => 'date',
        'total_amount' => 'decimal:2',
    ];

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderReturnItem::class, 'purchase_order_return_id');
    }

    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the supplier refund recorded for this return (if any).
     */
    public function refund(): HasOne
    {
        return $this->hasOne(PurchaseOrderRefund::class, 'purchase_order_return_id');
    }
}
