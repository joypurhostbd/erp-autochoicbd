<?php

declare(strict_types=1);

namespace App\Modules\Banking\Models;

use App\Modules\Accounting\Models\CashBankMovement;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Accounting\Models\Voucher;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\Warehouse;
use App\Traits\Auditable;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Loan extends Model
{
    use Auditable, HasFactory, HasTenantScope, SoftDeletes;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_PARTIALLY_PAID = 'partially_paid';

    public const STATUS_PAID = 'paid';

    public const STATUS_OVERDUE = 'overdue';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'tenant_id',
        'loan_number',
        'lender_name',
        'lender_type',
        'principal_amount',
        'interest_rate',
        'interest_type',
        'total_interest',
        'total_payable',
        'total_paid',
        'outstanding_balance',
        'disbursed_date',
        'maturity_date',
        'repayment_frequency',
        'total_installments',
        'deposit_type',
        'deposit_bank_id',
        'warehouse_id',
        'loan_account_id',
        'interest_account_id',
        'voucher_id',
        'cashbank_movement_id',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'principal_amount' => 'decimal:2',
        'interest_rate' => 'decimal:2',
        'total_interest' => 'decimal:2',
        'total_payable' => 'decimal:2',
        'total_paid' => 'decimal:2',
        'outstanding_balance' => 'decimal:2',
        'disbursed_date' => 'date',
        'maturity_date' => 'date',
        'total_installments' => 'integer',
    ];

    public static function generateLoanNumber(): string
    {
        $yearMonth = now()->format('Ym');
        $prefix = "LN-{$yearMonth}-";
        $tenantId = function_exists('tenant') ? tenant('id') : null;

        $existingNumbers = static::withTrashed()
            ->where('tenant_id', $tenantId)
            ->where('loan_number', 'like', "{$prefix}%")
            ->pluck('loan_number')
            ->toArray();

        $maxNumber = 0;
        foreach ($existingNumbers as $number) {
            $numberPart = substr($number, strlen($prefix));
            $numberPart = preg_replace('/-[0-9]+$/', '', $numberPart);
            $num = (int) $numberPart;
            if ($num > $maxNumber) {
                $maxNumber = $num;
            }
        }

        return $prefix.str_pad((string) ($maxNumber + 1), 4, '0', STR_PAD_LEFT);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(LoanInstallment::class)->orderBy('installment_number');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(LoanPayment::class)->orderByDesc('payment_date');
    }

    public function depositBank(): BelongsTo
    {
        return $this->belongsTo(Bank::class, 'deposit_bank_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function loanAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class, 'loan_account_id');
    }

    public function interestAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class, 'interest_account_id');
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class, 'voucher_id');
    }

    public function cashbankMovement(): BelongsTo
    {
        return $this->belongsTo(CashBankMovement::class, 'cashbank_movement_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
