<?php

namespace App\Modules\Purchase\Models;

use App\Modules\Banking\Models\Bank;
use App\Modules\Identity\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderRefund extends Model
{
    protected $fillable = [
        'tenant_id',
        'purchase_order_id',
        'purchase_order_return_id',
        'refund_number',
        'amount',
        'refund_method',
        'bank_id',
        'refunded_at',
        'notes',
        'reference_number',
        'processed_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'refunded_at' => 'datetime',
    ];

    const METHOD_CASH = 'cash';

    const METHOD_CARD = 'card';

    const METHOD_BKASH = 'bkash';

    const METHOD_NAGAD = 'nagad';

    const METHOD_ROCKET = 'rocket';

    const METHOD_BANK_TRANSFER = 'bank_transfer';

    const METHOD_CHEQUE = 'cheque';

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($refund) {
            if (empty($refund->tenant_id)) {
                $refund->tenant_id = tenant('id');
            }
            if (empty($refund->refunded_at)) {
                $refund->refunded_at = now();
            }
            if (empty($refund->processed_by)) {
                $refund->processed_by = auth()->id();
            }
            if (empty($refund->refund_number)) {
                $refund->refund_number = static::generateRefundNumber();
            }
        });
    }

    public static function generateRefundNumber(): string
    {
        $date = now()->format('Ymd');
        $prefix = "PORF-{$date}-";

        $last = static::where('refund_number', 'like', $prefix.'%')
            ->orderBy('refund_number', 'desc')
            ->first();

        $newNumber = $last ? str_pad((int) substr($last->refund_number, -4) + 1, 4, '0', STR_PAD_LEFT) : '0001';

        return $prefix.$newNumber;
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function purchaseOrderReturn(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderReturn::class, 'purchase_order_return_id');
    }

    public function processedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    /** Display label for refund method (e.g. "Bank transfer (DBBL)") */
    public function getRefundMethodDisplayAttribute(): string
    {
        $method = ucfirst(str_replace('_', ' ', $this->refund_method));
        if ($this->bank_id && $this->bank) {
            return $method.' ('.$this->bank->name.')';
        }

        return $method;
    }
}
