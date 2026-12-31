<?php

namespace App\Modules\Crm\Models;

use App\Modules\Identity\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerRefundPayout extends Model
{
    protected $table = 'customer_refund_payouts';

    protected $fillable = [
        'tenant_id',
        'customer_id',
        'amount',
        'type',
        'reference',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    const TYPE_PAYOUT = 'payout';

    const TYPE_ADJUSTMENT = 'adjustment';

    /**
     * Get the customer.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Get the user who created this payout.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
