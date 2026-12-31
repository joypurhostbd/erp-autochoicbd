<?php

namespace App\Modules\Sales\Models;

use App\Modules\Accounting\Models\CashRegisterSession;
use App\Modules\Accounting\Models\Voucher;
use App\Modules\Banking\Models\Bank;
use App\Modules\Identity\Models\User;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesReturnRefund extends Model
{
    use HasFactory, HasTenantScope;

    protected $fillable = [
        'tenant_id',
        'cash_register_session_id',
        'sales_return_id',
        'original_payment_id',
        'payment_method',
        'bank_id',
        'amount',
        'reference_no',
        'status',
        'voucher_id',
        'reversal_reason',
        'reversed_by',
        'reversed_at',
        'reversal_voucher_id',
        'processed_by',
        'processed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'processed_at' => 'datetime',
        'reversed_at' => 'datetime',
    ];

    const METHOD_CASH = 'cash';

    const METHOD_BANK = 'bank';

    const METHOD_MOBILE_WALLET = 'mobile_wallet';

    const METHOD_STORE_CREDIT = 'store_credit';

    const METHOD_ADJUST_DUE = 'adjust_due';

    const METHOD_EXCHANGE = 'exchange';

    const STATUS_PENDING = 'pending';

    const STATUS_PROCESSING = 'processing';

    const STATUS_COMPLETED = 'completed';

    const STATUS_FAILED = 'failed';

    const STATUS_CANCELLED = 'cancelled';

    const STATUS_REVERSED = 'reversed';

    public function salesReturn(): BelongsTo
    {
        return $this->belongsTo(SalesReturn::class, 'sales_return_id');
    }

    public function originalPayment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'original_payment_id');
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class, 'bank_id');
    }

    public function processedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class, 'voucher_id');
    }

    public function reversalVoucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class, 'reversal_voucher_id');
    }

    public function reversedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reversed_by');
    }

    public function isReversed(): bool
    {
        return $this->status === self::STATUS_REVERSED;
    }

    public function cashRegisterSession(): BelongsTo
    {
        return $this->belongsTo(CashRegisterSession::class);
    }
}
