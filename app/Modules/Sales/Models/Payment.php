<?php

namespace App\Modules\Sales\Models;

use App\Modules\Accounting\Models\CashRegisterSession;
use App\Modules\Accounting\Services\CashRegisterSessionService;
use App\Modules\Banking\Models\Bank;
use App\Modules\Crm\Models\CustomerAdjustmentPool;
use App\Modules\Identity\Models\User;
use App\Traits\Auditable;
use App\Traits\HasTenantScope;
use App\Traits\OptimisticLock;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Payment extends Model
{
    use Auditable, HasFactory, HasTenantScope, OptimisticLock;

    protected $fillable = [
        'tenant_id',
        'cash_register_session_id',
        'sales_order_id',
        'emi_installment_id',
        'bank_id',
        'payment_number',
        'payment_method',
        'amount',
        'settlement_adjustment',
        'settlement_type',
        'customer_adjustment_id',
        'status',
        'transaction_id',
        'gateway_response',
        'notes',
        'reference_number',
        'paid_at',
        'processed_by',
        'version',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'settlement_adjustment' => 'decimal:2',
        'gateway_response' => 'array',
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

    const METHOD_SSLCOMMERZ = 'sslcommerz';

    const METHOD_CREDIT = 'credit';

    const METHOD_STORE_CREDIT = 'store_credit';

    const METHOD_BANK = 'bank';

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
     * Settlement type constants.
     */
    const SETTLEMENT_TYPE_UNDER_PAID = 'under_paid';

    const SETTLEMENT_TYPE_OVER_PAID = 'over_paid';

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
            if (empty($payment->processed_by)) {
                $payment->processed_by = auth()->id();
            }
            if (empty($payment->cash_register_session_id) && $payment->payment_method === self::METHOD_CASH) {
                $whId = $payment->salesOrder?->warehouse_id;
                $sessionId = CashRegisterSessionService::resolveActiveSessionId($whId, auth()->id());
                if ($sessionId) {
                    $payment->cash_register_session_id = $sessionId;
                }
            }
        });

        static::saving(function ($payment) {
            // Auto-set paid_at when status becomes completed
            if ($payment->status === static::STATUS_COMPLETED && ! $payment->paid_at) {
                $payment->paid_at = now();
            }
        });
    }

    /**
     * Generate unique payment number.
     */
    public static function generatePaymentNumber(): string
    {
        $year = date('Y');
        $month = date('m');
        $day = date('d');
        $prefix = "PAY-{$year}{$month}{$day}-";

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
     * Get the sales order that owns the payment.
     */
    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    /**
     * Get the bank (when payment was made via a specific bank in POS).
     */
    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    /**
     * Get the EMI installment this payment is for (if any).
     */
    public function emiInstallment(): BelongsTo
    {
        return $this->belongsTo(EmiInstallment::class, 'emi_installment_id');
    }

    /**
     * Get the user who processed the payment.
     */
    public function processedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    /**
     * Alias for processedByUser.
     */
    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    /**
     * Get the customer adjustment pool this payment contributed to (if any).
     */
    public function customerAdjustmentPool(): BelongsTo
    {
        return $this->belongsTo(CustomerAdjustmentPool::class, 'customer_adjustment_id');
    }

    /**
     * Get the payment difference audit record for this payment (if any).
     */
    public function paymentDifference(): HasOne
    {
        return $this->hasOne(PaymentDifference::class);
    }

    /**
     * Get the cash register session this payment was recorded in (if any).
     */
    public function cashRegisterSession(): BelongsTo
    {
        return $this->belongsTo(CashRegisterSession::class);
    }
}
