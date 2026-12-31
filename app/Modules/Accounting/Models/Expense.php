<?php

namespace App\Modules\Accounting\Models;

use App\Modules\Accounting\Services\CashRegisterSessionService;
use App\Modules\Banking\Models\Bank;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\Warehouse;
use App\Traits\Auditable;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends Model
{
    use Auditable, HasFactory, HasTenantScope, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'cash_register_session_id',
        'expense_number',
        'expense_title',
        'expense_date',
        'warehouse_id',
        'category',
        'user_id',
        'amount',
        'payment_method',
        'bank_id',
        'payment_account_id',
        'payment_reference',
        'payment_status',
        'paid_amount',
        'due_amount',
        'details',
        'attachment',
        'created_by',
    ];

    protected $casts = [
        'expense_date' => 'datetime',
        'amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_amount' => 'decimal:2',
        'bank_id' => 'integer',
        'payment_account_id' => 'integer',
    ];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($expense) {
            // Don't auto-generate expense_number here - let controller handle it with proper transaction
            // This prevents race conditions
            if (empty($expense->expense_date)) {
                $expense->expense_date = now();
            }
            if (empty($expense->created_by)) {
                $expense->created_by = auth()->id();
            }
            if (empty($expense->user_id) && auth()->check()) {
                $expense->user_id = auth()->id();
            }
            if (empty($expense->cash_register_session_id) && ($expense->payment_method === 'cash' || empty($expense->payment_method))) {
                $sessionId = CashRegisterSessionService::resolveActiveSessionId($expense->warehouse_id, auth()->id());
                if ($sessionId) {
                    $expense->cash_register_session_id = $sessionId;
                }
            }
        });
    }

    /**
     * Generate a unique expense number.
     * Must be called within a database transaction for proper locking.
     */
    public static function generateExpenseNumber(): string
    {
        $year = now()->year;
        $month = now()->format('m');
        $prefix = "EXP-{$year}{$month}-";
        $tenantId = tenant('id');

        // Get all expense numbers with this prefix for this tenant
        $existingNumbers = \DB::table('expenses')
            ->where('expense_number', 'like', "{$prefix}%")
            ->where('tenant_id', $tenantId)
            ->lockForUpdate()
            ->pluck('expense_number')
            ->toArray();

        // Find the highest number
        $maxNumber = 0;
        foreach ($existingNumbers as $number) {
            // Extract numeric part after prefix
            $numberPart = substr($number, strlen($prefix));
            // Handle formats: "0001" or "0001-123456"
            $numberPart = explode('-', $numberPart)[0];
            $num = (int) $numberPart;
            if ($num > $maxNumber) {
                $maxNumber = $num;
            }
        }

        $newNumber = $maxNumber + 1;
        $newExpenseNumber = $prefix.str_pad($newNumber, 4, '0', STR_PAD_LEFT);

        // Double-check uniqueness (in case of race condition)
        $maxAttempts = 100;
        $attempt = 0;
        while (\DB::table('expenses')->where('expense_number', $newExpenseNumber)->where('tenant_id', $tenantId)->exists() && $attempt < $maxAttempts) {
            $newNumber++;
            $newExpenseNumber = $prefix.str_pad($newNumber, 4, '0', STR_PAD_LEFT);
            $attempt++;
        }

        // If still not unique, add microtime suffix as fallback
        if ($attempt >= $maxAttempts || \DB::table('expenses')->where('expense_number', $newExpenseNumber)->where('tenant_id', $tenantId)->exists()) {
            $microtime = substr(str_replace('.', '', microtime(true)), -8);
            $newExpenseNumber = $prefix.str_pad($newNumber, 4, '0', STR_PAD_LEFT).'-'.$microtime;
        }

        return $newExpenseNumber;
    }

    /**
     * Get the warehouse.
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    /**
     * Get the user who made the expense.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the user who created the expense record.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the bank account used for payment.
     */
    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class, 'bank_id');
    }

    /**
     * Get the specific ledger account used for payment.
     */
    public function paymentAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class, 'payment_account_id');
    }

    /**
     * Get the linked expense category model.
     */
    public function categoryModel(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'category', 'name');
    }

    /**
     * Get the linked accounting journal voucher.
     */
    public function voucher(): HasOne
    {
        return $this->hasOne(Voucher::class, 'reference_number', 'expense_number');
    }

    /**
     * Get the cash register session this expense was paid from (if cash).
     */
    public function cashRegisterSession(): BelongsTo
    {
        return $this->belongsTo(CashRegisterSession::class);
    }
}
