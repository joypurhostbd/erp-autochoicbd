<?php

namespace App\Modules\Sales\Models;

use App\Modules\Crm\Models\Customer;
use App\Modules\Identity\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class StoreCreditTransaction extends Model
{
    use HasFactory, HasTenantScope;

    protected $table = 'customer_store_credit_transactions';

    protected $fillable = [
        'tenant_id',
        'customer_id',
        'type',
        'amount',
        'balance_before',
        'balance_after',
        'reference_type',
        'reference_id',
        'notes',
        'expires_at',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_before' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'expires_at' => 'date',
    ];

    /**
     * Transaction type constants.
     */
    const TYPE_CREDIT = 'credit';

    const TYPE_DEBIT = 'debit';

    const TYPE_EXPIRATION = 'expiration';

    const TYPE_ADJUSTMENT = 'adjustment';

    /**
     * Get the customer that owns this transaction.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Get the user who created this transaction.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the reference model (polymorphic).
     */
    public function reference(): MorphTo
    {
        return $this->morphTo('reference', 'reference_type', 'reference_id');
    }

    /**
     * Get transaction type label.
     */
    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            self::TYPE_CREDIT => 'Credit Added',
            self::TYPE_DEBIT => 'Credit Used',
            self::TYPE_EXPIRATION => 'Credit Expired',
            self::TYPE_ADJUSTMENT => 'Balance Adjustment',
            default => ucfirst($this->type),
        };
    }
}
