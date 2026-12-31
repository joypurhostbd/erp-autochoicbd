<?php

namespace App\Modules\Crm\Models;

use App\Modules\Crm\Services\CustomerService;
use App\Modules\Hr\Models\Employee;
use App\Modules\Identity\Models\User;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderRefund;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Models\StoreCreditTransaction;
use App\Traits\Auditable;
use App\Traits\HasTenantScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;

class Customer extends Model
{
    use Auditable, HasFactory, HasTenantScope, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'name',
        'business_name',
        'email',
        'phone',
        'date_of_birth',
        'gender',
        'address',
        'city',
        'state',
        'zip_code',
        'country',
        'loyalty_points',
        'loyalty_level',
        'customer_group',
        'assigned_user_id',
        'assigned_employee_id',
        'store_credit_balance',
        'due_balance',
        'credit_limit',
        'payment_terms',
        'tax_id',
        'total_spent',
        'total_orders',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'loyalty_points' => 'decimal:2',
        'store_credit_balance' => 'decimal:2',
        'due_balance' => 'decimal:2',
        'credit_limit' => 'decimal:2',
        'total_spent' => 'decimal:2',
        'total_orders' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::creating(function ($customer) {
            $hasUserIdCol = Schema::hasColumn('customers', 'assigned_user_id');
            $hasEmpIdCol = Schema::hasColumn('customers', 'assigned_employee_id');

            if ($hasUserIdCol && empty($customer->assigned_user_id) && auth()->check()) {
                $customer->assigned_user_id = auth()->id();
            }

            if ($hasEmpIdCol && empty($customer->assigned_employee_id) && auth()->check()) {
                $customer->assigned_employee_id = auth()->user()->linked_employee?->id;
            }

            // Coherence: If assigned_employee_id is provided, derive assigned_user_id
            if ($hasUserIdCol && ! empty($customer->assigned_employee_id)) {
                $emp = Employee::find($customer->assigned_employee_id);
                if ($emp && ! empty($emp->user_id)) {
                    $customer->assigned_user_id = $emp->user_id;
                }
            } elseif ($hasEmpIdCol && ! empty($customer->assigned_user_id) && empty($customer->assigned_employee_id)) {
                $user = User::find($customer->assigned_user_id);
                if ($user && $user->linked_employee) {
                    $customer->assigned_employee_id = $user->linked_employee->id;
                }
            }
        });

        static::updating(function ($customer) {
            $hasUserIdCol = Schema::hasColumn('customers', 'assigned_user_id');
            $hasEmpIdCol = Schema::hasColumn('customers', 'assigned_employee_id');

            if ($hasUserIdCol && $customer->isDirty('assigned_employee_id')) {
                if (! empty($customer->assigned_employee_id)) {
                    $emp = Employee::find($customer->assigned_employee_id);
                    $customer->assigned_user_id = $emp?->user_id;
                } else {
                    $customer->assigned_user_id = null;
                }
            } elseif ($hasEmpIdCol && $customer->isDirty('assigned_user_id')) {
                if (! empty($customer->assigned_user_id)) {
                    $user = User::find($customer->assigned_user_id);
                    $customer->assigned_employee_id = $user?->linked_employee?->id;
                } else {
                    $customer->assigned_employee_id = null;
                }
            }
        });

        static::saving(function ($customer) {
            if (! empty($customer->phone)) {
                $customer->phone = static::normalizePhoneNumber($customer->phone);
            }
        });
    }

    /**
     * Update loyalty level based on total spent.
     */
    public function updateLoyaltyLevel(): void
    {
        $levels = [
            'bronze' => 0,
            'silver' => 5000,
            'gold' => 20000,
            'platinum' => 50000,
        ];

        $newLevel = 'bronze';
        foreach ($levels as $level => $threshold) {
            if ($this->total_spent >= $threshold) {
                $newLevel = $level;
            }
        }

        if ($this->loyalty_level !== $newLevel) {
            $this->loyalty_level = $newLevel;
            $this->save();
        }
    }

    /**
     * Get the assigned staff user for this customer.
     */
    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    /**
     * Get the assigned employee for this customer.
     */
    public function assignedEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'assigned_employee_id');
    }

    /**
     * Get the sales orders for the customer.
     */
    public function salesOrders()
    {
        return $this->hasMany(SalesOrder::class);
    }

    /**
     * Get product returns (SalesReturn) for the customer.
     */
    public function salesReturns()
    {
        return $this->hasMany(SalesReturn::class)->orderBy('created_at', 'desc');
    }

    /**
     * Get direct refunds (SalesOrderRefund) for the customer through sales orders.
     */
    public function salesOrderRefunds()
    {
        return $this->hasManyThrough(SalesOrderRefund::class, SalesOrder::class);
    }

    /**
     * Total refunded amount across all returns and refunds for this customer.
     */
    public function totalRefundedAmount(): float
    {
        $returnsSum = (float) $this->salesReturns()
            ->whereIn('status', ['completed', 'refunded', 'inspected', 'received', 'approved'])
            ->sum('net_return_amount');

        $orderIds = $this->salesOrders()->pluck('id');
        $refundsSum = 0.0;
        if ($orderIds->isNotEmpty()) {
            $refundsSum = (float) SalesOrderRefund::whereIn('sales_order_id', $orderIds)->sum('amount');
        }

        return round($returnsSum + $refundsSum, 2);
    }

    /**
     * Total count of return vouchers and refund transactions.
     */
    public function totalReturnsCount(): int
    {
        $returnsCount = $this->salesReturns()
            ->whereNotIn('status', ['cancelled', 'rejected'])
            ->count();

        $orderIds = $this->salesOrders()->pluck('id');
        $refundsCount = 0;
        if ($orderIds->isNotEmpty()) {
            $refundsCount = SalesOrderRefund::whereIn('sales_order_id', $orderIds)->count();
        }

        return $returnsCount + $refundsCount;
    }

    /**
     * Net revenue retained from customer (total_spent minus totalRefundedAmount).
     */
    public function netSpentAmount(): float
    {
        return max(0.0, round((float) $this->total_spent - $this->totalRefundedAmount(), 2));
    }

    /**
     * Get the store credit transactions for the customer.
     */
    public function storeCreditTransactions()
    {
        return $this->hasMany(StoreCreditTransaction::class);
    }

    /**
     * Get refund payouts / adjustments (amounts recorded as "refund paid" to reduce refund owed).
     */
    public function refundPayouts()
    {
        return $this->hasMany(CustomerRefundPayout::class)->orderBy('created_at', 'desc');
    }

    /**
     * Get due amount transactions (additions to amount due) for the customer.
     */
    public function dueTransactions()
    {
        return $this->hasMany(CustomerDueTransaction::class)->orderBy('created_at', 'desc');
    }

    /**
     * Get the customer-level adjustment pool (payment difference tracking).
     */
    public function adjustmentPool()
    {
        return $this->hasOne(CustomerAdjustmentPool::class);
    }

    /**
     * Get the communication log (SMS/email history) for the customer.
     */
    public function communicationLogs()
    {
        return $this->hasMany(CustomerCommunicationLog::class)->orderBy('created_at', 'desc');
    }

    /**
     * Add store credit to customer.
     */
    public function addStoreCredit(float $amount, string $type = 'credit', ?string $referenceType = null, ?int $referenceId = null, ?string $notes = null, ?\DateTime $expiresAt = null): StoreCreditTransaction
    {
        $balanceBefore = $this->store_credit_balance;
        $this->increment('store_credit_balance', $amount);
        $this->refresh();
        $balanceAfter = $this->store_credit_balance;

        return StoreCreditTransaction::create([
            'tenant_id' => tenant('id'),
            'customer_id' => $this->id,
            'type' => $type,
            'amount' => $amount,
            'balance_before' => $balanceBefore,
            'balance_after' => $balanceAfter,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'notes' => $notes,
            'expires_at' => $expiresAt,
            'created_by' => auth()->id(),
        ]);
    }

    /**
     * Deduct store credit from customer.
     */
    public function deductStoreCredit(float $amount, string $type = 'debit', ?string $referenceType = null, ?int $referenceId = null, ?string $notes = null): StoreCreditTransaction
    {
        if ($this->store_credit_balance < $amount) {
            throw new \Exception('Insufficient store credit balance.');
        }

        $balanceBefore = $this->store_credit_balance;
        $this->decrement('store_credit_balance', $amount);
        $this->refresh();
        $balanceAfter = $this->store_credit_balance;

        return StoreCreditTransaction::create([
            'tenant_id' => tenant('id'),
            'customer_id' => $this->id,
            'type' => $type,
            'amount' => $amount,
            'balance_before' => $balanceBefore,
            'balance_after' => $balanceAfter,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'notes' => $notes,
            'created_by' => auth()->id(),
        ]);
    }

    /**
     * Get total due amount from unpaid/partial sales orders.
     */
    public function getTotalDueAmount(): float
    {
        return (float) $this->salesOrders()
            ->whereIn('status', [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_PROCESSING, SalesOrder::STATUS_CONFIRMED])
            ->where('payment_status', '!=', 'paid')
            ->sum('due_amount');
    }

    /**
     * Get wallet balance (store credit - due amount).
     */
    public function getWalletBalance(): float
    {
        $service = app(CustomerService::class);

        return $service->getCustomerWalletBalance($this);
    }

    /**
     * Get points value in amount (convertible value).
     */
    public function getPointsValue(): float
    {
        $service = app(CustomerService::class);

        return $service->calculateAmountFromPoints((float) $this->loyalty_points);
    }

    /**
     * Get complete wallet summary.
     */
    public function getWalletSummary(): array
    {
        $service = app(CustomerService::class);

        return $service->getCustomerWalletSummary($this);
    }

    /**
     * Convert loyalty points to store credit.
     */
    public function convertPointsToCredit(float $points): float
    {
        $service = app(CustomerService::class);

        return $service->convertPointsToCredit($this, $points);
    }

    /**
     * Get complete financial intelligence & cash flow metrics.
     */
    public function getFinancialSummary(): array
    {
        $service = app(CustomerService::class);

        return $service->getCustomerFinancialSummary($this);
    }

    /**
     * Sync cached total spent and total orders with actual transactional records.
     */
    public function syncTotals(): self
    {
        $service = app(CustomerService::class);

        return $service->syncCustomerTotals($this);
    }

    /**
     * Mutator to normalize phone numbers upon assignment.
     */
    public function setPhoneAttribute(?string $value): void
    {
        $this->attributes['phone'] = static::normalizePhoneNumber($value);
    }

    /**
     * Normalize Bangladesh phone numbers to canonical 11-digit format (01XXXXXXXXX).
     */
    public static function normalizePhoneNumber(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $trimmed = trim($phone);
        if ($trimmed === '') {
            return null;
        }

        // Remove whitespace, dashes, dots, and parentheses
        $cleaned = preg_replace('/[\s\-\(\)\.]/', '', $trimmed);

        // Normalize BD country code prefixes (+880, 880, 00880) with 10 following digits
        if (preg_match('/^(?:\+880|880|00880)(1[3-9]\d{8})$/', $cleaned, $matches)) {
            return '0'.$matches[1];
        }

        // Normalize +88 followed by 01[3-9]...
        if (preg_match('/^(?:\+88)(01[3-9]\d{8})$/', $cleaned, $matches)) {
            return $matches[1];
        }

        // Canonical 11-digit BD mobile format: 013 to 019
        if (preg_match('/^(01[3-9]\d{8})$/', $cleaned, $matches)) {
            return $matches[1];
        }

        // 10 digits missing leading zero: 1[3-9]...
        if (preg_match('/^(1[3-9]\d{8})$/', $cleaned, $matches)) {
            return '0'.$matches[1];
        }

        return $cleaned;
    }

    /**
     * Determine whether the given customer ID belongs to a Walk-in Customer.
     */
    public static function isWalkInCustomerId(?int $customerId): bool
    {
        if (empty($customerId)) {
            return true;
        }

        try {
            $customer = static::query()->find($customerId);

            return $customer ? $customer->isWalkIn() : false;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Determine whether this customer model represents a Walk-in Customer.
     */
    public function isWalkIn(): bool
    {
        return str_contains(strtolower((string) $this->name), 'walk-in');
    }
}
