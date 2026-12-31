<?php

namespace App\Modules\Sales\Models;

use App\Modules\Accounting\Models\CashRegisterSession;
use App\Modules\Banking\Models\Bank;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Models\CustomerDueTransaction;
use App\Modules\Crm\Services\CustomerService;
use App\Modules\Hr\Models\Employee;
use App\Modules\Hr\Models\EmployeeCommission;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Sales\Services\SalesAccountingService;
use App\Ship\Storage\Traits\HasArchivedDocuments;
use App\Traits\Auditable;
use App\Traits\HasTenantScope;
use App\Traits\OptimisticLock;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;

class SalesOrder extends Model
{
    use Auditable, HasArchivedDocuments, HasFactory, HasTenantScope, OptimisticLock, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'cash_register_session_id',
        'customer_id',
        'warehouse_id',
        'order_number',
        'order_date',
        'order_type',
        'status',
        'fulfillment_status',
        'subtotal',
        'discount_type',
        'discount_rate',
        'discount_amount',
        'tax_rate',
        'tax_amount',
        'shipping_cost',
        'loyalty_points_used',
        'loyalty_points_earned',
        'coupon_id',
        'coupon_discount',
        'round_off_amount',
        'coupon_code',
        'total_amount',
        'paid_amount',
        'due_amount',
        'payment_status',
        'payment_method',
        'bank_id',
        'salesperson',
        'notes',
        'customer_notes',
        'is_loyalty_eligible',
        'created_by',
        'manager_pin',
        'completed_at',
        'void_reason',
        'voided_at',
        'voided_by',
        'suspended_at',
        'suspended_by',
        'salesperson_id',
        'return_sales_order_id',
        'ledger_posted_at',
        'ledger_posted_by',
        'payment_type',
        'emi_plan_id',
        'version',
        'emi_bank_id',
        'down_payment',
        'emi_monthly_amount',
        'emi_next_due_date',
        'emi_remaining_balance',
    ];

    protected $casts = [
        'order_date' => 'date',
        'subtotal' => 'decimal:2',
        'discount_rate' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'loyalty_points_used' => 'decimal:2',
        'loyalty_points_earned' => 'decimal:2',
        'coupon_discount' => 'decimal:2',
        'round_off_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_amount' => 'decimal:2',
        'is_loyalty_eligible' => 'boolean',
        'completed_at' => 'datetime',
        'voided_at' => 'datetime',
        'suspended_at' => 'datetime',
        'ledger_posted_at' => 'datetime',
        'down_payment' => 'decimal:2',
        'emi_monthly_amount' => 'decimal:2',
        'emi_next_due_date' => 'date',
        'emi_remaining_balance' => 'decimal:2',
    ];

    /**
     * Status constants.
     */
    const STATUS_DRAFT = 'draft';

    const STATUS_PENDING = 'pending';

    const STATUS_CONFIRMED = 'confirmed';

    const STATUS_PROCESSING = 'processing';

    const STATUS_COMPLETED = 'completed';

    const STATUS_CANCELLED = 'cancelled';

    const STATUS_REFUNDED = 'refunded';

    const STATUS_VOIDED = 'voided';

    const STATUS_SUSPENDED = 'suspended';

    /**
     * Fulfillment status constants.
     */
    const FULFILLMENT_UNFULFILLED = 'unfulfilled';

    const FULFILLMENT_PARTIAL = 'partial';

    const FULFILLMENT_FULFILLED = 'fulfilled';

    /**
     * Order type constants.
     */
    const TYPE_POS = 'pos';

    const TYPE_ONLINE = 'online';

    const TYPE_WHOLESALE = 'wholesale';

    const TYPE_RETAIL = 'retail';

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($order) {
            if (empty($order->order_number)) {
                $order->order_number = static::generateOrderNumber($order->order_type ?? 'pos');
            }
            if (empty($order->order_date)) {
                $order->order_date = now();
            }
            if (empty($order->created_by) && auth()->check()) {
                if (Schema::hasColumn('sales_orders', 'created_by')) {
                    $order->created_by = auth()->id();
                }
            }
        });
    }

    /**
     * Generate unique order number.
     */
    public static function generateOrderNumber(string $type = 'pos'): string
    {
        $prefixes = [
            'pos' => 'POS',
            'online' => 'ONL',
            'wholesale' => 'WHO',
            'retail' => 'RTL',
        ];

        $prefix = $prefixes[$type] ?? 'ORD';
        $year = date('Y');
        $month = date('m');
        $day = date('d');
        $fullPrefix = "{$prefix}-{$year}{$month}{$day}-";

        $lastOrder = static::withTrashed()
            ->where('order_number', 'like', "{$fullPrefix}%")
            ->orderBy('order_number', 'desc')
            ->first();

        $lastNumber = $lastOrder ? (int) substr($lastOrder->order_number, -4) : 0;
        $counter = $lastNumber + 1;

        do {
            $candidate = $fullPrefix.str_pad($counter, 4, '0', STR_PAD_LEFT);
            $counter++;
        } while (static::withTrashed()->where('order_number', $candidate)->exists());

        return $candidate;
    }

    /**
     * For full-payment orders, sync paid_amount to the final total only when payment is collected.
     * Credit/due sales and orders with zero paid amount must stay unpaid.
     */
    public function applyFullPaymentSettlement(): void
    {
        if ($this->payment_type !== self::PAYMENT_TYPE_FULL) {
            return;
        }

        $method = (string) ($this->payment_method ?? '');
        $paid = (float) $this->paid_amount;

        if ($method !== '' && $method !== 'credit' && $paid > 0) {
            $this->paid_amount = (float) $this->total_amount;
        }
    }

    /**
     * Calculate totals based on items.
     */
    public function calculateTotals(): void
    {
        $this->subtotal = (float) $this->items->sum('subtotal');
        $lineItemDiscount = (float) $this->items->sum('discount_amount');

        // Apply order-level discount based on discount_type
        if ($this->discount_type === 'percentage') {
            if ((float) $this->discount_rate > 0) {
                $this->discount_amount = round(($this->subtotal * (float) $this->discount_rate) / 100, 2);
            }
        } elseif ($this->discount_type === 'flat') {
            // Keep exact flat discount_amount, calculate discount_rate only for reporting
            $this->discount_amount = round(max(0, (float) $this->discount_amount), 2);
            $this->discount_rate = $this->subtotal > 0 ? round(($this->discount_amount / $this->subtotal) * 100, 2) : 0.0;
        } else {
            // Fallback legacy calculation
            if ((float) $this->discount_rate > 0 && (float) $this->discount_amount <= 0) {
                $this->discount_amount = round(($this->subtotal * (float) $this->discount_rate) / 100, 2);
            }
        }

        $discountedSubtotal = $this->subtotal - $lineItemDiscount - (float) $this->discount_amount - (float) $this->coupon_discount;
        $discountedSubtotal = max(0, $discountedSubtotal);

        // Calculate tax on discounted amount
        if ($this->tax_rate > 0) {
            $this->tax_amount = ($discountedSubtotal * $this->tax_rate) / 100;
        }

        // Calculate points value if points are used
        $pointsValue = 0;
        if ($this->loyalty_points_used > 0) {
            $customerService = app(CustomerService::class);
            $pointsValue = $customerService->calculateAmountFromPoints($this->loyalty_points_used);
        }

        // Calculate gross total before round-off (fractions rounded down to whole currency).
        $grossTotal = max(0, $discountedSubtotal + (float) $this->tax_amount + (float) $this->shipping_cost - $pointsValue);

        $breakdown = self::resolveRoundOffBreakdown($grossTotal);
        $this->round_off_amount = $breakdown['round_off_amount'];
        $this->total_amount = $breakdown['payable_total'];
        $this->save();

        $this->recalculateDueAndPaymentStatus();
    }

    /**
     * Recalculate and persist the order's due amount and payment status based on
     * current total_amount, paid_amount, completed sales return due adjustments, and settlement adjustments.
     */
    public function recalculateDueAndPaymentStatus(): void
    {
        // Calculate any due adjustments from completed sales return refunds (adjust_due)
        $adjustDueRefunds = 0.0;
        if (Schema::hasTable('sales_returns') && Schema::hasTable('sales_return_refunds')) {
            $adjustDueRefunds = (float) SalesReturnRefund::whereHas('salesReturn', function ($q) {
                $q->where('sales_order_id', $this->id);
            })->where('payment_method', 'adjust_due')->where('status', 'completed')->sum('amount');
        }

        // Total settlement adjustment (payment difference) from completed payments.
        $totalSettlementAdjustment = 0.0;
        if (Schema::hasColumn('payments', 'settlement_adjustment')) {
            $totalSettlementAdjustment = (float) ($this->relationLoaded('payments')
                ? $this->payments->sum('settlement_adjustment')
                : $this->payments()->sum('settlement_adjustment'));
        }

        // Due is based on payable total minus paid_amount, adjust_due refunds and settlement adjustment.
        $this->due_amount = max(0, round((float) $this->total_amount - (float) $this->paid_amount - $adjustDueRefunds - $totalSettlementAdjustment, 2));

        // Update payment status automatically based on due amount
        if ($this->due_amount <= 0) {
            // Zero-total orders can be paid without a payment record; otherwise require collected payment or due adjustment
            if ((float) $this->total_amount <= 0 || (float) $this->paid_amount > 0) {
                $this->payment_status = 'paid';
            } elseif ($adjustDueRefunds > 0) {
                $this->payment_status = 'refunded';
            } else {
                $this->payment_status = 'pending';
            }
        } elseif ((float) $this->paid_amount > 0) {
            // Partially paid (some payment made but still has due amount)
            $this->payment_status = 'partial';
        } else {
            // Not paid yet (no payment made, even if partially reduced by return adjustment)
            $this->payment_status = 'pending';
        }

        $this->save();
    }

    /**
     * Break down a gross total into payable (floor) and positive round-off waiver.
     *
     * @return array{gross_total: float, round_off_amount: float, payable_total: float}
     */
    public static function resolveRoundOffBreakdown(float $grossTotal): array
    {
        $gross = round(max(0, $grossTotal), 2);
        $payable = (float) floor($gross);
        $roundOff = round($gross - $payable, 2);

        return [
            'gross_total' => $gross,
            'round_off_amount' => $roundOff,
            'payable_total' => $payable,
        ];
    }

    /**
     * Total before POS round-off adjustment (from line items, discounts, tax, shipping, points).
     */
    public function computedTotalBeforeRoundOff(): float
    {
        $this->loadMissing('items');

        $lineItemDiscount = (float) $this->items->sum('discount_amount');
        $discountedSubtotal = (float) $this->subtotal
            - $lineItemDiscount
            - (float) $this->discount_amount
            - (float) $this->coupon_discount;
        $discountedSubtotal = max(0, $discountedSubtotal);

        $pointsValue = 0.0;
        if ((float) $this->loyalty_points_used > 0) {
            $pointsValue = app(CustomerService::class)
                ->calculateAmountFromPoints((float) $this->loyalty_points_used);
        }

        return max(
            0,
            round(
                $discountedSubtotal
                    + (float) $this->tax_amount
                    + (float) $this->shipping_cost
                    - $pointsValue,
                2
            )
        );
    }

    /**
     * POS round-off waiver (positive amount deducted to reach whole-number payable).
     */
    public function roundOffAmount(): float
    {
        $stored = round((float) ($this->round_off_amount ?? 0), 2);
        if ($stored > 0) {
            return $stored;
        }

        if ($this->order_type !== self::TYPE_POS) {
            return 0.0;
        }

        $breakdown = self::resolveRoundOffBreakdown($this->computedTotalBeforeRoundOff());
        if ($breakdown['round_off_amount'] <= 0) {
            return 0.0;
        }

        if (abs((float) $this->total_amount - $breakdown['payable_total']) <= 0.01) {
            return $breakdown['round_off_amount'];
        }

        return 0.0;
    }

    public function grossTotalBeforeRoundOff(): float
    {
        $roundOff = $this->roundOffAmount();
        if ($roundOff > 0) {
            return round((float) $this->total_amount + $roundOff, 2);
        }

        return round((float) $this->total_amount, 2);
    }

    public function payableTotal(): float
    {
        return round((float) $this->total_amount, 2);
    }

    public function hasRoundOff(): bool
    {
        return $this->roundOffAmount() > 0;
    }

    /**
     * Total discount across all order line items.
     */
    public function totalLineItemDiscount(): float
    {
        $this->loadMissing('items');

        return round((float) $this->items->sum('discount_amount'), 2);
    }

    /**
     * Exact order-level discount amount.
     */
    public function totalOrderDiscount(): float
    {
        return round((float) $this->discount_amount, 2);
    }

    /**
     * Coupon discount amount.
     */
    public function totalCouponDiscount(): float
    {
        return round((float) $this->coupon_discount, 2);
    }

    /**
     * Cumulative total of all discounts applied (Line items + Order-level + Coupon).
     */
    public function totalAllDiscounts(): float
    {
        return round($this->totalLineItemDiscount() + $this->totalOrderDiscount() + $this->totalCouponDiscount(), 2);
    }

    /**
     * Whether this order has any form of discount applied.
     */
    public function hasAnyDiscount(): bool
    {
        return $this->totalAllDiscounts() > 0.001;
    }

    /**
     * Get the customer that owns the sales order.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Determine whether this sales order is for a Walk-in Customer.
     */
    public function isWalkIn(): bool
    {
        if (empty($this->customer_id)) {
            return true;
        }

        if ($this->relationLoaded('customer') && $this->customer) {
            return $this->customer->isWalkIn();
        }

        return Customer::isWalkInCustomerId((int) $this->customer_id);
    }

    /**
     * Get the warehouse that owns the sales order.
     */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * Get the cash register session this order was completed in (if any).
     */
    public function cashRegisterSession(): BelongsTo
    {
        return $this->belongsTo(CashRegisterSession::class);
    }

    /**
     * Get the items for the sales order.
     */
    public function items(): HasMany
    {
        return $this->hasMany(SalesOrderItem::class);
    }

    /**
     * Get the payments for the sales order.
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Get the refund/return records for the sales order.
     */
    public function refunds(): HasMany
    {
        return $this->hasMany(SalesOrderRefund::class);
    }

    /**
     * Get product returns for the sales order.
     */
    public function returns(): HasMany
    {
        return $this->hasMany(SalesReturn::class, 'sales_order_id');
    }

    /**
     * Total refunded amount across all refunds and returns for this order.
     */
    public function totalRefundedAmount(): float
    {
        $refundsSum = (float) ($this->refunds ? $this->refunds->sum('amount') : 0);
        $returnsSum = (float) ($this->returns ? $this->returns->whereIn('status', ['completed', 'refunded', 'inspected', 'received', 'approved'])->sum('net_return_amount') : 0);

        return round($refundsSum + $returnsSum, 2);
    }

    /**
     * Get a human-readable summary of methods used for refunds & returns on this order.
     * e.g., "Adjust Due", "Cash", "Adjust Due, Cash"
     */
    public function refundMethodsSummary(): string
    {
        $methods = [];

        // Check direct SalesOrderRefund records
        if ($this->relationLoaded('refunds') ? $this->refunds->isNotEmpty() : $this->refunds()->exists()) {
            $refunds = $this->relationLoaded('refunds') ? $this->refunds : $this->refunds()->get();
            foreach ($refunds as $rf) {
                if (! empty($rf->payment_method)) {
                    $methods[] = (string) $rf->payment_method;
                }
            }
        }

        // Check SalesReturn records and their child SalesReturnRefund records
        if ($this->relationLoaded('returns') ? $this->returns->isNotEmpty() : $this->returns()->exists()) {
            $returns = $this->relationLoaded('returns') ? $this->returns : $this->returns()->get();
            foreach ($returns as $ret) {
                if (in_array($ret->status, ['completed', 'refunded', 'inspected', 'received', 'approved'], true)) {
                    $retRefunds = $ret->relationLoaded('refunds') ? $ret->refunds : $ret->refunds()->get();
                    if ($retRefunds->isNotEmpty()) {
                        foreach ($retRefunds as $srrf) {
                            if (! empty($srrf->payment_method)) {
                                $methods[] = (string) $srrf->payment_method;
                            }
                        }
                    } elseif (! empty($ret->return_mode)) {
                        $methods[] = (string) $ret->return_mode;
                    }
                }
            }
        }

        if (empty($methods)) {
            return '';
        }

        $formatted = array_map(function ($m) {
            return match (strtolower(trim($m))) {
                'adjust_due', 'due_adjustment', 'adjust_against_due' => 'Adjust Due',
                'store_credit' => 'Store Credit',
                'cash' => 'Cash',
                'bank', 'bank_transfer' => 'Bank',
                'card', 'credit_card' => 'Card',
                'bkash' => 'bKash',
                'nagad' => 'Nagad',
                'rocket' => 'Rocket',
                'mobile_wallet' => 'Mobile Wallet',
                'refund' => 'Cash',
                'exchange' => 'Exchange',
                default => ucfirst(str_replace('_', ' ', $m)),
            };
        }, array_unique($methods));

        return implode(', ', array_unique($formatted));
    }

    /**
     * Net total amount after deducting refunds/returns from order payable total.
     */
    public function netTotalAmount(): float
    {
        return max(0, round($this->payableTotal() - $this->totalRefundedAmount(), 2));
    }

    /**
     * Net paid amount after deducting refunds/returns from collected paid_amount.
     */
    public function netPaidAmount(): float
    {
        return max(0, round((float) $this->paid_amount - $this->totalRefundedAmount(), 2));
    }

    /**
     * Total original items quantity ordered.
     */
    public function totalOriginalQuantity(): float
    {
        return (float) ($this->items ? $this->items->sum('quantity') : 0);
    }

    /**
     * Total returned item quantity across all returns and refunds.
     */
    public function totalReturnedQuantity(): float
    {
        $sum = 0.0;
        if ($this->items) {
            foreach ($this->items as $item) {
                $sum += (float) $item->returned_quantity;
            }
        }

        return round($sum, 2);
    }

    /**
     * Resolve Return Status: 'none', 'partially_returned', or 'fully_returned'.
     */
    public function returnStatus(): string
    {
        $origQty = $this->totalOriginalQuantity();
        $retQty = $this->totalReturnedQuantity();

        if ($retQty <= 0) {
            return 'none';
        }
        if ($origQty > 0 && $retQty >= $origQty) {
            return 'fully_returned';
        }

        return 'partially_returned';
    }

    /**
     * Human-readable label for Return Status.
     */
    public function returnStatusLabel(): string
    {
        return match ($this->returnStatus()) {
            'fully_returned' => 'Fully Returned',
            'partially_returned' => 'Partially Returned',
            default => 'No Return',
        };
    }

    /**
     * Resolve Refund Status: 'none', 'partially_refunded', or 'fully_refunded'.
     */
    public function refundStatus(): string
    {
        $refunded = $this->totalRefundedAmount();
        $paid = (float) $this->paid_amount;
        $total = $this->payableTotal();
        $target = $paid > 0 ? $paid : $total;

        if ($refunded <= 0) {
            return 'none';
        }
        if ($target > 0 && $refunded >= $target) {
            return 'fully_refunded';
        }

        return 'partially_refunded';
    }

    /**
     * Human-readable label for Refund Status.
     */
    public function refundStatusLabel(): string
    {
        return match ($this->refundStatus()) {
            'fully_refunded' => 'Fully Refunded',
            'partially_refunded' => 'Partially Refunded',
            default => 'No Refund',
        };
    }

    /**
     * Resolve Effective Payment Status taking refunds into account.
     */
    public function effectivePaymentStatus(): string
    {
        $refunded = $this->totalRefundedAmount();
        $paid = (float) $this->paid_amount;

        if ($refunded > 0 && $paid > 0) {
            if ($refunded >= $paid) {
                return 'refunded';
            }

            return 'partially_refunded';
        }

        return (string) $this->payment_status;
    }

    /**
     * Human-readable label for Effective Payment Status.
     */
    public function effectivePaymentStatusLabel(): string
    {
        return match ($this->effectivePaymentStatus()) {
            'refunded' => 'Refunded',
            'partially_refunded' => 'Partially Refunded',
            'paid' => 'Paid',
            'partial' => 'Partially Paid',
            'pending' => 'Pending',
            default => ucfirst((string) $this->payment_status),
        };
    }

    /**
     * Get the coupon used for the sales order.
     */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /**
     * Payment type constants (how the order is paid: full, partial/credit, or EMI).
     */
    const PAYMENT_TYPE_FULL = 'full';

    const PAYMENT_TYPE_PARTIAL = 'partial';

    const PAYMENT_TYPE_EMI = 'emi';

    /**
     * Get the EMI plan when order is on EMI.
     */
    public function emiPlan(): BelongsTo
    {
        return $this->belongsTo(EmiPlan::class, 'emi_plan_id');
    }

    /**
     * Get the bank when payment method is bank.
     */
    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class, 'bank_id');
    }

    /**
     * Get the bank for EMI (when customer finances through a specific bank; used for bank-wise interest).
     */
    public function emiBank(): BelongsTo
    {
        return $this->belongsTo(Bank::class, 'emi_bank_id');
    }

    /**
     * Get EMI installments for this order.
     */
    public function emiInstallments(): HasMany
    {
        return $this->hasMany(EmiInstallment::class);
    }

    /**
     * Check if this order is an EMI order.
     */
    public function isEmi(): bool
    {
        return $this->payment_type === self::PAYMENT_TYPE_EMI && $this->emi_plan_id;
    }

    /**
     * Create EMI installments for this order. Call after order total is final.
     * Principal = total_amount - down_payment. Monthly = principal / months (or from plan with interest).
     */
    public function createEmiInstallments(): void
    {
        if (! $this->emi_plan_id || $this->emiInstallments()->exists()) {
            return;
        }
        $plan = $this->emiPlan;
        if (! $plan) {
            return;
        }
        $principal = (float) $this->total_amount - (float) $this->down_payment;
        if ($principal <= 0) {
            return;
        }
        $monthly = $plan->monthlyAmount($principal, $this->emi_bank_id);
        $this->emi_monthly_amount = $monthly;
        $dueDate = $this->order_date ? $this->order_date->copy()->addMonth() : now()->addMonth();

        $totalRepayable = round($monthly * (int) $plan->months, 2);
        if ($totalRepayable < $principal) {
            $totalRepayable = $principal;
        }

        $remaining = $totalRepayable;
        $installments = [];
        for ($n = 1; $n <= $plan->months; $n++) {
            $amount = ($n === (int) $plan->months)
                ? round($remaining, 2) // last installment: use remaining to avoid rounding gap
                : $monthly;
            $remaining -= $amount;
            $installments[] = [
                'tenant_id' => $this->tenant_id,
                'sales_order_id' => $this->id,
                'customer_id' => $this->customer_id,
                'installment_number' => $n,
                'due_date' => $dueDate->format('Y-m-d'),
                'amount' => $amount,
                'paid_amount' => 0.00,
                'status' => EmiInstallment::STATUS_PENDING,
            ];
            $dueDate->addMonth();
        }
        foreach ($installments as $row) {
            $this->emiInstallments()->create($row);
        }
        $firstDue = $this->emiInstallments()->orderBy('installment_number')->first();
        $this->emi_next_due_date = $firstDue ? $firstDue->due_date : null;
        $this->emi_remaining_balance = $totalRepayable;
        $this->saveQuietly();
    }

    /**
     * Original order when this order is a return order.
     */
    public function originalOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class, 'return_sales_order_id');
    }

    /**
     * Return orders created against this order.
     */
    public function returnOrders(): HasMany
    {
        return $this->hasMany(SalesOrder::class, 'return_sales_order_id');
    }

    /**
     * Employee commissions linked to this sales order.
     */
    public function employeeCommissions(): HasMany
    {
        return $this->hasMany(EmployeeCommission::class, 'sales_order_id');
    }

    /**
     * Get the salesperson who made the sale.
     */
    public function salesperson(): BelongsTo
    {
        return $this->belongsTo(User::class, 'salesperson_id');
    }

    /**
     * Get the user who created the order.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get resolved staff/cashier/salesperson display name.
     */
    public function getStaffOrSalespersonNameAttribute(): string
    {
        if ($this->salesperson && ! empty($this->salesperson->name)) {
            return (string) $this->salesperson->name;
        }

        if ($this->creator && ! empty($this->creator->name)) {
            return (string) $this->creator->name;
        }

        if ($this->user && ! empty($this->user->name)) {
            return (string) $this->user->name;
        }

        if (is_string($this->salesperson) && trim($this->salesperson) !== '') {
            return trim($this->salesperson);
        }

        return 'N/A';
    }

    /**
     * Get the user who posted to ledger.
     */
    public function ledgerPoster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ledger_posted_by');
    }

    /**
     * Post sales order to ledger accounts.
     */
    public function postToLedger(): void
    {
        $service = app(SalesAccountingService::class);
        $service->postSalesOrder($this);
    }

    /**
     * Reverse ledger entries for this sales order.
     */
    public function reverseLedger(): void
    {
        $service = app(SalesAccountingService::class);
        $service->reverseSalesOrder($this);
    }

    /**
     * Check if this sales order has any pending backordered items.
     */
    public function hasBackorders(): bool
    {
        return $this->items->contains(function ($item) {
            return (float) ($item->backorder_quantity ?? 0) > 0;
        });
    }

    /**
     * Check if this sales order is partially fulfilled.
     */
    public function isPartiallyFulfilled(): bool
    {
        return $this->fulfillment_status === self::FULFILLMENT_PARTIAL || $this->hasBackorders();
    }

    /**
     * Get excess payments collected at this order and allocated to other orders or opening due via FIFO.
     */
    public function getExcessPaymentAllocations(): array
    {
        $orderNumber = $this->order_number ?: (string) $this->id;

        // 1. Other orders settled via FIFO from this order's collection
        $excessPayments = Payment::where('sales_order_id', '!=', $this->id)
            ->where(function ($q) use ($orderNumber) {
                $q->where('notes', 'like', "%Excess payment from Order #{$orderNumber}%")
                    ->orWhere('notes', 'like', "%Excess payment from Order #{$this->id}%")
                    ->orWhere('reference_number', 'like', "FIFO-{$orderNumber}-%")
                    ->orWhere('reference_number', 'like', "FIFO-{$this->id}-%");
            })
            ->with('salesOrder')
            ->orderBy('id', 'asc')
            ->get();

        $allocatedOrders = [];
        $totalOtherOrders = 0.0;
        foreach ($excessPayments as $ep) {
            $allocatedOrders[] = [
                'payment_id' => $ep->id,
                'order_id' => $ep->sales_order_id,
                'order_number' => $ep->salesOrder?->order_number ?? ('#'.$ep->sales_order_id),
                'amount' => (float) $ep->amount,
                'payment_method' => $ep->payment_method,
                'paid_at' => $ep->paid_at ?? $ep->created_at,
            ];
            $totalOtherOrders += (float) $ep->amount;
        }

        // 2. Opening due settled from this order's collection
        $excessDueTrx = CustomerDueTransaction::where(function ($q) use ($orderNumber) {
            $q->where('note', 'like', "%Excess payment from Order #{$orderNumber}%")
                ->orWhere('note', 'like', "%Excess payment from Order #{$this->id}%");
        })
            ->orderBy('id', 'asc')
            ->get();

        $allocatedOpening = [];
        $totalOpening = 0.0;
        foreach ($excessDueTrx as $dt) {
            $allocatedOpening[] = [
                'transaction_id' => $dt->id,
                'amount' => (float) $dt->amount,
                'created_at' => $dt->created_at,
            ];
            $totalOpening += (float) $dt->amount;
        }

        $totalExcess = round($totalOtherOrders + $totalOpening, 2);
        $totalCollectedAtOrder = round((float) $this->paid_amount + $totalExcess, 2);

        return [
            'has_excess' => $totalExcess > 0.005,
            'total_collected' => $totalCollectedAtOrder,
            'this_order_paid' => (float) $this->paid_amount,
            'total_excess' => $totalExcess,
            'other_orders' => $allocatedOrders,
            'other_orders_total' => $totalOtherOrders,
            'opening_due' => $allocatedOpening,
            'opening_due_total' => $totalOpening,
        ];
    }
}
