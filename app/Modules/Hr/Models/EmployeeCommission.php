<?php

namespace App\Modules\Hr\Models;

use App\Modules\Accounting\Models\Voucher;
use App\Modules\Banking\Models\Bank;
use App\Modules\Crm\Models\Customer;
use App\Modules\Identity\Models\User;
use App\Modules\Sales\Models\SalesOrder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class EmployeeCommission extends Model
{
    const STATUS_PENDING = 'pending';

    const STATUS_PAID = 'paid';

    const STATUS_CANCELLED = 'cancelled';

    const STATUS_REVERSED = 'reversed';

    const TYPE_SALE = 'sale';

    const TYPE_CUSTOMER_ADDED = 'customer_added';

    protected $fillable = [
        'tenant_id',
        'employee_id',
        'sales_order_id',
        'customer_id',
        'type',
        'order_amount',
        'commission_rate',
        'amount',
        'status',
        'paid_at',
        'paid_by',
        'payment_method',
        'payment_bank_id',
        'payment_reference',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
        'notes',
        'reverses_commission_id',
    ];

    protected $casts = [
        'order_amount' => 'decimal:2',
        'commission_rate' => 'decimal:2',
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class, 'sales_order_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function reversedBy(): BelongsTo
    {
        return $this->belongsTo(EmployeeCommission::class, 'reverses_commission_id');
    }

    public function paymentBank(): BelongsTo
    {
        return $this->belongsTo(Bank::class, 'payment_bank_id');
    }

    public function paidByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function cancelledByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /**
     * Determine if commission is past holding period and eligible for disbursement.
     */
    public function isMatured(int $holdingDays = 0): bool
    {
        if ($holdingDays <= 0 || $this->type !== self::TYPE_SALE) {
            return true;
        }

        $createdAt = $this->created_at ?: now();

        return $createdAt->copy()->addDays($holdingDays)->lte(now());
    }

    /**
     * Remaining days under holding period. Returns 0 if already matured.
     */
    public function holdingDaysRemaining(int $holdingDays = 0): int
    {
        if ($holdingDays <= 0 || $this->type !== self::TYPE_SALE) {
            return 0;
        }

        $createdAt = $this->created_at ?: now();
        $maturesAt = $createdAt->copy()->addDays($holdingDays);
        if ($maturesAt->lte(now())) {
            return 0;
        }

        return (int) ceil(now()->diffInRealSeconds($maturesAt) / 86400);
    }

    /**
     * Carbon date when commission matures and becomes eligible for disbursement.
     */
    public function maturesAt(int $holdingDays = 0): ?Carbon
    {
        $createdAt = $this->created_at ?: now();
        if ($holdingDays <= 0 || $this->type !== self::TYPE_SALE) {
            return $createdAt;
        }

        return $createdAt->copy()->addDays($holdingDays);
    }

    /**
     * Get linked double-entry accounting payment voucher, if one was posted.
     */
    public function getAccountingVoucherAttribute(): ?Voucher
    {
        if (! $this->id || $this->status !== self::STATUS_PAID) {
            return null;
        }

        return Voucher::where('reference_number', 'COMM-'.$this->id)
            ->where('voucher_type', 'payment')
            ->first();
    }
}
