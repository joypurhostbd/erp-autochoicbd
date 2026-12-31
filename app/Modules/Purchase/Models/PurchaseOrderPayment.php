<?php

namespace App\Modules\Purchase\Models;

use App\Modules\Accounting\Models\CashRegisterSession;
use App\Modules\Accounting\Services\CashRegisterSessionService;
use App\Modules\Banking\Models\Bank;
use App\Modules\Identity\Models\User;
use App\Modules\Sales\Models\Payment;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderPayment extends Model
{
    use HasFactory, HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'cash_register_session_id',
        'purchase_order_id',
        'payment_number',
        'payment_method',
        'bank_id',
        'amount',
        'status',
        'transaction_id',
        'notes',
        'reference_number',
        'paid_at',
        'processed_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    /**
     * Payment method constants.
     */
    const METHOD_CASH = 'cash';

    const METHOD_CARD = 'card';

    const METHOD_BKASH = 'bkash';

    const METHOD_NAGAD = 'nagad';

    const METHOD_ROCKET = 'rocket';

    const METHOD_BANK_TRANSFER = 'bank_transfer';

    const METHOD_CHEQUE = 'cheque';

    /**
     * Status constants.
     */
    const STATUS_PENDING = 'pending';

    const STATUS_PROCESSING = 'processing';

    const STATUS_COMPLETED = 'completed';

    const STATUS_FAILED = 'failed';

    const STATUS_REFUNDED = 'refunded';

    const STATUS_CANCELLED = 'cancelled';

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($payment) {
            if (empty($payment->payment_number)) {
                $payment->payment_number = static::generatePaymentNumber();
            }
            if (empty($payment->tenant_id)) {
                $payment->tenant_id = tenant('id');
            }
            if (empty($payment->paid_at)) {
                $payment->paid_at = now();
            }
            if (empty($payment->processed_by)) {
                $payment->processed_by = auth()->id();
            }
            if (empty($payment->cash_register_session_id) && $payment->payment_method === self::METHOD_CASH) {
                $whId = $payment->purchaseOrder?->warehouse_id;
                $sessionId = CashRegisterSessionService::resolveActiveSessionId($whId, auth()->id());
                if ($sessionId) {
                    $payment->cash_register_session_id = $sessionId;
                }
            }
        });
    }

    /**
     * Generate unique payment number.
     */
    public static function generatePaymentNumber(): string
    {
        $date = now()->format('Ymd');
        $prefix = "POP-{$date}-";

        $lastPayment = static::where('payment_number', 'like', "{$prefix}%")
            ->orderBy('payment_number', 'desc')
            ->first();

        if ($lastPayment) {
            $lastNumber = (int) substr($lastPayment->payment_number, -4);
            $newNumber = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '0001';
        }

        return $prefix.$newNumber;
    }

    /**
     * Get the purchase order that owns the payment.
     */
    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    /**
     * Get the bank account used for this payment.
     */
    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class, 'bank_id');
    }

    /**
     * Get the user who processed this payment.
     */
    public function processedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    /**
     * Get the cash register session this payment was made from (if any).
     */
    public function cashRegisterSession(): BelongsTo
    {
        return $this->belongsTo(CashRegisterSession::class);
    }
}
