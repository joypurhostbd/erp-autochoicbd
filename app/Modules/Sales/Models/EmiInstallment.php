<?php

namespace App\Modules\Sales\Models;

use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmiInstallment extends Model
{
    use HasFactory, HasTenantScope;

    const STATUS_PENDING = 'pending';

    const STATUS_PARTIALLY_PAID = 'partially_paid';

    const STATUS_PAID = 'paid';

    const STATUS_OVERDUE = 'overdue';

    const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'tenant_id',
        'sales_order_id',
        'customer_id',
        'installment_number',
        'due_date',
        'amount',
        'paid_amount',
        'status',
        'paid_at',
        'payment_id',
        'late_fee',
    ];

    protected $casts = [
        'due_date' => 'date',
        'amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'late_fee' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeOverdue($query)
    {
        return $query->where('status', self::STATUS_OVERDUE);
    }

    public function scopePaid($query)
    {
        return $query->where('status', self::STATUS_PAID);
    }

    public function scopeActiveDue($query)
    {
        return $query->whereIn('status', [self::STATUS_PENDING, self::STATUS_OVERDUE, self::STATUS_PARTIALLY_PAID]);
    }

    public function scopeDueUpTo($query, $date)
    {
        return $query->where('due_date', '<=', $date);
    }

    public function remainingAmount(): float
    {
        $total = (float) $this->amount + (float) $this->late_fee;

        return max(0.0, round($total - (float) $this->paid_amount, 2));
    }

    public function isFullyPaid(): bool
    {
        return $this->status === self::STATUS_PAID || $this->remainingAmount() <= 0.005;
    }

    public function isOverdue(): bool
    {
        return $this->status === self::STATUS_OVERDUE
            || (in_array($this->status, [self::STATUS_PENDING, self::STATUS_PARTIALLY_PAID], true) && $this->due_date->isPast() && ! $this->isFullyPaid());
    }
}
