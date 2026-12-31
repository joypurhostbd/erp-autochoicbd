<?php

declare(strict_types=1);

namespace App\Modules\Hr\Services;

use App\Modules\Accounting\Services\ExpenseAccountingService;
use App\Modules\Crm\Models\Customer;
use App\Modules\Hr\Models\Employee;
use App\Modules\Hr\Models\EmployeeActivityLog;
use App\Modules\Hr\Models\EmployeeCommission;
use App\Modules\Identity\Models\User;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Settings\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CommissionService
{
    /**
     * Default commission rate (percentage) when not set in settings.
     */
    public const DEFAULT_COMMISSION_RATE = 0.0;

    /**
     * Default one-time commission (BDT) when an employee adds a customer.
     */
    public const DEFAULT_CUSTOMER_ADDED_AMOUNT = 0.0;

    /** Minimum order amount (BDT) for sales commission; orders below this get no commission. */
    public const DEFAULT_MIN_ORDER_AMOUNT = 0;

    /** Maximum commission (BDT) per order; 0 = no cap. */
    public const DEFAULT_MAX_COMMISSION_PER_ORDER = 0;

    /**
     * Check whether commission system is globally enabled.
     */
    public function isEnabled(): bool
    {
        return (bool) Setting::getValue('employee_commission_enabled', true);
    }

    /**
     * Get commission calculation base (order_total, subtotal, or gross_profit).
     */
    public function getCalculationBase(): string
    {
        return (string) Setting::getValue('employee_commission_calculation_base', 'order_total');
    }

    /**
     * Get recipient strategy (assigned_customer_rep, cashier_salesperson, or hybrid).
     */
    public function getRecipientMode(): string
    {
        return (string) Setting::getValue('employee_commission_recipient_mode', 'assigned_customer_rep');
    }

    /**
     * Number of holding days before commission is eligible for disbursement.
     */
    public function getHoldingDays(): int
    {
        return (int) Setting::getValue('employee_commission_holding_days', 0);
    }

    /**
     * Category IDs excluded from percentage commission calculation base.
     *
     * @return array<int, int>
     */
    public function getExcludedCategoryIds(): array
    {
        $raw = Setting::getValue('employee_commission_excluded_categories', '[]');
        if (is_array($raw)) {
            $decoded = $raw;
        } elseif (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
        } else {
            $decoded = [];
        }
        if (! is_array($decoded)) {
            return [];
        }

        return array_values(array_filter(array_map('intval', $decoded), fn ($id) => $id > 0));
    }

    /**
     * Cashier percentage share (0-100) when hybrid recipient mode is active.
     */
    public function getHybridCashierShare(): float
    {
        $val = Setting::getValue('employee_commission_hybrid_cashier_share', 50.0);

        return max(0.0, min(100.0, (float) $val));
    }

    /**
     * Commission qualification trigger: order_completed or payment_collected.
     */
    public function getPayoutTrigger(): string
    {
        return (string) Setting::getValue('employee_commission_payout_trigger', 'order_completed');
    }

    /**
     * Fixed commission map keyed by product_id => amount per sold unit.
     *
     * @return array<int,float>
     */
    public function getFixedProductCommissions(): array
    {
        $raw = Setting::getValue('employee_commission_fixed_products', '[]');
        if (is_array($raw)) {
            $decoded = $raw;
        } elseif (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
        } else {
            $decoded = [];
        }
        if (! is_array($decoded)) {
            return [];
        }

        $map = [];
        foreach ($decoded as $row) {
            $productId = isset($row['product_id']) ? (int) $row['product_id'] : 0;
            $amount = isset($row['amount']) ? (float) $row['amount'] : 0;
            if ($productId > 0 && $amount >= 0) {
                $map[$productId] = $amount;
            }
        }

        return $map;
    }

    /**
     * Get the sales commission rate from settings (percentage, e.g. 5.0 for 5%).
     */
    public function getCommissionRate(): float
    {
        $rate = Setting::getValue('employee_commission_rate', self::DEFAULT_COMMISSION_RATE);

        return (float) $rate;
    }

    /**
     * Get commission rate for a customer's group (retail, wholesale, vip). Returns default rate if no group rate set.
     */
    public function getCommissionRateForCustomer(Customer $customer): float
    {
        $group = $customer->customer_group ? strtolower(trim((string) $customer->customer_group)) : null;
        if ($group) {
            $key = 'employee_commission_rate_'.$group;
            $value = Setting::getValue($key, null);
            if ($value !== null && $value !== '' && (float) $value >= 0) {
                return (float) $value;
            }
        }

        return $this->getCommissionRate();
    }

    /**
     * Minimum order amount for sales commission. Orders below this do not get commission.
     */
    public function getMinOrderAmount(): float
    {
        $val = Setting::getValue('employee_commission_min_order_amount', self::DEFAULT_MIN_ORDER_AMOUNT);

        return (float) $val;
    }

    /**
     * Maximum commission per order. 0 means no cap.
     */
    public function getMaxCommissionPerOrder(): float
    {
        $val = Setting::getValue('employee_commission_max_per_order', self::DEFAULT_MAX_COMMISSION_PER_ORDER);

        return (float) $val;
    }

    /**
     * Get the one-time commission amount when an employee adds a customer.
     */
    public function getCustomerAddedAmount(): float
    {
        $amount = Setting::getValue('employee_commission_customer_added_amount', self::DEFAULT_CUSTOMER_ADDED_AMOUNT);

        return (float) $amount;
    }

    /**
     * Create one-time commission when an employee is assigned at customer creation ("adds" the customer).
     */
    public function createForCustomerAdded(Employee $employee, Customer $customer): ?EmployeeCommission
    {
        if (! $this->isEnabled()) {
            return null;
        }

        $amount = $this->getCustomerAddedAmount();
        if ($amount <= 0) {
            return null;
        }

        return EmployeeCommission::create([
            'tenant_id' => tenant('id'),
            'employee_id' => $employee->id,
            'sales_order_id' => null,
            'customer_id' => $customer->id,
            'type' => EmployeeCommission::TYPE_CUSTOMER_ADDED,
            'order_amount' => 0,
            'commission_rate' => 0,
            'amount' => round($amount, 2),
            'status' => EmployeeCommission::STATUS_PENDING,
            'notes' => 'Commission for adding customer: '.$customer->name,
        ]);
    }

    /**
     * Create commission for a completed sales order.
     * Call this when a normal (non-return) order is marked completed.
     */
    public function createForOrder(SalesOrder $salesOrder): ?EmployeeCommission
    {
        if (! $this->isEnabled()) {
            return null;
        }

        $customer = $salesOrder->customer;
        $orderGrandTotal = (float) ($salesOrder->total_amount ?? 0);
        if ($orderGrandTotal <= 0) {
            return null;
        }

        $salesOrder->loadMissing('items');
        $salesOrder->loadMissing('salesperson.employee');

        // Determine calculation base amount
        $calcBaseMode = $this->getCalculationBase();
        $orderCalculationAmount = match ($calcBaseMode) {
            'subtotal' => (float) ($salesOrder->subtotal ?? $salesOrder->total_amount ?? 0),
            'gross_profit' => $this->calculateOrderGrossProfit($salesOrder),
            default => $orderGrandTotal,
        };

        $fixedConfig = $this->getFixedProductCommissions();
        $fixedAmount = 0.0;
        $fixedCoveredAmount = 0.0;

        if (! empty($fixedConfig)) {
            foreach ($salesOrder->items as $item) {
                $productId = (int) ($item->product_id ?? 0);
                if ($productId <= 0 || ! array_key_exists($productId, $fixedConfig)) {
                    continue;
                }
                $qty = (float) ($item->quantity ?? 0);
                if ($qty <= 0) {
                    continue;
                }
                $perUnit = (float) $fixedConfig[$productId];
                $fixedAmount += ($perUnit * $qty);

                $lineAmount = (float) ($item->total_amount ?? $item->subtotal ?? 0);
                if ($lineAmount > 0) {
                    $fixedCoveredAmount += $lineAmount;
                }
            }
        }

        $excludedCategoryIds = $this->getExcludedCategoryIds();
        $excludedCategoryCoveredAmount = 0.0;

        if (! empty($excludedCategoryIds)) {
            $salesOrder->loadMissing('items.product');
            foreach ($salesOrder->items as $item) {
                $productId = (int) ($item->product_id ?? 0);
                if (array_key_exists($productId, $fixedConfig)) {
                    continue; // Already covered by fixed product commission
                }
                $catId = (int) ($item->product?->category_id ?? 0);
                if ($catId > 0 && in_array($catId, $excludedCategoryIds, true)) {
                    $lineAmount = (float) ($item->total_amount ?? $item->subtotal ?? 0);
                    if ($lineAmount > 0) {
                        $excludedCategoryCoveredAmount += $lineAmount;
                    }
                }
            }
        }

        $assignedEmployeeId = (int) ($customer?->assigned_employee_id ?? 0);
        $sellerEmployeeId = $this->resolveSellerEmployeeId($salesOrder);

        // Determine recipient employee for percentage rate
        $recipientMode = $this->getRecipientMode();
        $percentageRecipientEmployeeId = match ($recipientMode) {
            'cashier_salesperson' => $sellerEmployeeId,
            'hybrid' => $assignedEmployeeId ?: $sellerEmployeeId,
            default => $assignedEmployeeId, // 'assigned_customer_rep'
        };

        $rate = $customer ? $this->getCommissionRateForCustomer($customer) : $this->getCommissionRate();
        $percentBaseAmount = max(0.0, $orderCalculationAmount - $fixedCoveredAmount - $excludedCategoryCoveredAmount);
        $percentAmount = $rate > 0 ? ($percentBaseAmount * ($rate / 100)) : 0.0;

        $minOrder = $this->getMinOrderAmount();
        if ($minOrder > 0 && $orderGrandTotal < $minOrder) {
            $percentAmount = 0.0;
        }

        $fixedAmount = round($fixedAmount, 2);
        $percentAmount = round($percentAmount, 2);

        if ($fixedAmount <= 0 && $percentAmount <= 0) {
            return null;
        }

        $maxPerOrder = $this->getMaxCommissionPerOrder();
        if ($maxPerOrder > 0) {
            $total = $fixedAmount + $percentAmount;
            if ($total > $maxPerOrder) {
                // Fixed per-product commission has priority; cap the percentage remainder.
                $fixedAmount = min($fixedAmount, (float) $maxPerOrder);
                $percentAmount = max(0.0, (float) $maxPerOrder - $fixedAmount);
                $fixedAmount = round($fixedAmount, 2);
                $percentAmount = round($percentAmount, 2);
            }
        }

        $created = null;

        // 1. Post Fixed Commission (assigned to seller salesperson by default)
        if ($fixedAmount > 0 && $sellerEmployeeId > 0) {
            $created = EmployeeCommission::create([
                'tenant_id' => tenant('id'),
                'employee_id' => $sellerEmployeeId,
                'sales_order_id' => $salesOrder->id,
                'customer_id' => $customer?->id,
                'type' => EmployeeCommission::TYPE_SALE,
                'order_amount' => round($fixedCoveredAmount, 2),
                'commission_rate' => 0,
                'amount' => $fixedAmount,
                'status' => EmployeeCommission::STATUS_PENDING,
                'notes' => 'Fixed product commission for sale '.($salesOrder->order_number ?? '#'.$salesOrder->id),
            ]);
        } elseif ($fixedAmount > 0) {
            Log::warning('Fixed product commission skipped: seller employee not mapped', [
                'tenant_id' => (string) tenant('id'),
                'sales_order_id' => $salesOrder->id,
                'order_number' => $salesOrder->order_number,
                'salesperson_id' => $salesOrder->salesperson_id,
                'fixed_amount' => $fixedAmount,
            ]);
        }

        // 2. Post Percentage Commission (support hybrid cashier/rep split)
        if ($percentAmount > 0) {
            $isHybridSplit = ($recipientMode === 'hybrid'
                && $sellerEmployeeId > 0
                && $assignedEmployeeId > 0
                && $sellerEmployeeId !== $assignedEmployeeId);

            if ($isHybridSplit) {
                $cashierSharePercent = $this->getHybridCashierShare();
                $cashierPercentAmount = round($percentAmount * ($cashierSharePercent / 100), 2);
                $repPercentAmount = round($percentAmount - $cashierPercentAmount, 2);

                if ($cashierPercentAmount > 0) {
                    EmployeeCommission::create([
                        'tenant_id' => tenant('id'),
                        'employee_id' => $sellerEmployeeId,
                        'sales_order_id' => $salesOrder->id,
                        'customer_id' => $customer?->id,
                        'type' => EmployeeCommission::TYPE_SALE,
                        'order_amount' => round($percentBaseAmount, 2),
                        'commission_rate' => $rate,
                        'amount' => $cashierPercentAmount,
                        'status' => EmployeeCommission::STATUS_PENDING,
                        'notes' => 'Hybrid cashier commission ('.$cashierSharePercent.'%) for sale '.($salesOrder->order_number ?? '#'.$salesOrder->id),
                    ]);
                }

                if ($repPercentAmount > 0) {
                    $created = EmployeeCommission::create([
                        'tenant_id' => tenant('id'),
                        'employee_id' => $assignedEmployeeId,
                        'sales_order_id' => $salesOrder->id,
                        'customer_id' => $customer?->id,
                        'type' => EmployeeCommission::TYPE_SALE,
                        'order_amount' => round($percentBaseAmount, 2),
                        'commission_rate' => $rate,
                        'amount' => $repPercentAmount,
                        'status' => EmployeeCommission::STATUS_PENDING,
                        'notes' => 'Hybrid account manager commission ('.(100 - $cashierSharePercent).'%) for sale '.($salesOrder->order_number ?? '#'.$salesOrder->id),
                    ]);
                }
            } elseif ($percentageRecipientEmployeeId > 0) {
                $created = EmployeeCommission::create([
                    'tenant_id' => tenant('id'),
                    'employee_id' => $percentageRecipientEmployeeId,
                    'sales_order_id' => $salesOrder->id,
                    'customer_id' => $customer?->id,
                    'type' => EmployeeCommission::TYPE_SALE,
                    'order_amount' => round($percentBaseAmount, 2),
                    'commission_rate' => $rate,
                    'amount' => $percentAmount,
                    'status' => EmployeeCommission::STATUS_PENDING,
                    'notes' => 'Commission for sale '.($salesOrder->order_number ?? '#'.$salesOrder->id),
                ]);
            }
        }

        return $created;
    }

    /**
     * Calculate order gross profit (Revenue - Cost).
     */
    protected function calculateOrderGrossProfit(SalesOrder $salesOrder): float
    {
        $revenue = (float) ($salesOrder->subtotal ?? $salesOrder->total_amount ?? 0);
        $cost = 0.0;

        foreach ($salesOrder->items as $item) {
            $qty = (float) ($item->quantity ?? 0);
            $unitCost = (float) ($item->cost_price ?? $item->purchase_price ?? $item->cost ?? 0.0);
            $cost += ($unitCost * $qty);
        }

        return max(0.0, round($revenue - $cost, 2));
    }

    /**
     * Resolve salesperson to employee id for commission posting.
     */
    protected function resolveSellerEmployeeId(SalesOrder $salesOrder): int
    {
        if ($salesOrder->relationLoaded('salesperson') && $salesOrder->salesperson?->relationLoaded('employee') && $salesOrder->salesperson?->employee?->id) {
            return (int) $salesOrder->salesperson->employee->id;
        }

        $salesperson = $salesOrder->salesperson;
        if (! $salesperson instanceof User) {
            return 0;
        }

        $employee = null;
        if (! empty($salesperson->email)) {
            $employee = Employee::withTrashed()
                ->where('email', $salesperson->email)
                ->first();
        }

        if (! $employee) {
            $employee = Employee::withTrashed()
                ->where('employee_id', $this->employeeCodeForUser($salesperson))
                ->first();
        }

        if ($employee && method_exists($employee, 'trashed') && $employee->trashed()) {
            $employee->restore();
        }

        if (! $employee) {
            $employee = $this->createEmployeeFromUser($salesperson);
        }

        return (int) ($employee?->id ?? 0);
    }

    protected function createEmployeeFromUser(User $user): ?Employee
    {
        $name = trim((string) $user->name);
        $parts = preg_split('/\s+/', $name) ?: [];
        $firstName = $parts[0] ?? ('User '.$user->id);
        $lastName = count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : 'Staff';

        try {
            return Employee::create([
                'tenant_id' => (string) tenant('id'),
                'employee_id' => $this->employeeCodeForUser($user),
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $user->email ?: null,
                'status' => Employee::STATUS_ACTIVE,
                'employment_type' => Employee::TYPE_FULL_TIME,
                'position' => 'Sales Staff',
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to auto-create employee from user for commission', [
                'tenant_id' => (string) tenant('id'),
                'user_id' => $user->id,
                'user_email' => $user->email,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    protected function employeeCodeForUser(User $user): string
    {
        return 'USR-'.str_pad((string) $user->id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Reverse commission when a return order is completed (marks original commission as reversed).
     */
    public function reverseForReturnOrder(SalesOrder $returnOrder): void
    {
        if (! $returnOrder->return_sales_order_id) {
            return;
        }

        EmployeeCommission::where('sales_order_id', $returnOrder->return_sales_order_id)
            ->where('type', EmployeeCommission::TYPE_SALE)
            ->where('status', EmployeeCommission::STATUS_PENDING)
            ->update(['status' => EmployeeCommission::STATUS_REVERSED]);
    }

    /**
     * Reverse commissions when a sales order is voided.
     */
    public function reverseForVoidedOrder(SalesOrder $salesOrder): void
    {
        $commissions = EmployeeCommission::where('sales_order_id', $salesOrder->id)
            ->where('type', EmployeeCommission::TYPE_SALE)
            ->whereIn('status', [
                EmployeeCommission::STATUS_PENDING,
                EmployeeCommission::STATUS_PAID,
            ])
            ->get();

        foreach ($commissions as $commission) {
            $wasPaid = ($commission->status === EmployeeCommission::STATUS_PAID);
            $commission->update(['status' => EmployeeCommission::STATUS_REVERSED]);

            if ($wasPaid) {
                app(ExpenseAccountingService::class)->cancelHrCommissionExpense($commission);
            }
        }
    }

    /**
     * Mark a commission as paid. Payment method is required for reconciliation.
     *
     * @param  string  $paymentMethod  e.g. cash, bank, bkash (normalized: bank_<id> becomes payment_method=bank, payment_bank_id=<id>)
     * @param  int|null  $paymentBankId  Set when payment_method is 'bank'
     * @param  int|null  $paidBy  User ID who executed payout
     * @param  string|null  $paymentReference  Optional transaction slip / TrxID / cheque reference
     */
    public function markAsPaid(
        EmployeeCommission $commission,
        string $paymentMethod,
        ?int $paymentBankId = null,
        ?int $paidBy = null,
        ?string $paymentReference = null
    ): void {
        DB::transaction(function () use ($commission, $paymentMethod, $paymentBankId, $paidBy, $paymentReference) {
            $commission->update([
                'status' => EmployeeCommission::STATUS_PAID,
                'paid_at' => now(),
                'paid_by' => $paidBy ?? auth()->id(),
                'payment_method' => $paymentMethod,
                'payment_bank_id' => $paymentBankId,
                'payment_reference' => $paymentReference,
            ]);

            // Post accounting payment voucher (debit Staff Commission Expense, credit resolved Cash/Bank)
            app(ExpenseAccountingService::class)->postHrCommissionPayment($commission->fresh());

            // Log activity in employee history
            $refText = $paymentReference ? " [Ref: {$paymentReference}]" : '';
            EmployeeActivityLog::log(
                $commission->employee_id,
                'commission_paid',
                'Commission payout of '.number_format((float) $commission->amount, 2).' BDT via '.strtoupper($paymentMethod)." completed{$refText}.",
                ['commission_id' => $commission->id, 'amount' => $commission->amount, 'payment_reference' => $paymentReference]
            );
        });
    }

    /**
     * Cancel an erroneous or disputed pending commission.
     */
    public function cancelCommission(
        EmployeeCommission $commission,
        string $reason,
        ?int $cancelledBy = null
    ): void {
        if ($commission->status !== EmployeeCommission::STATUS_PENDING) {
            throw new \DomainException('Only pending commissions can be cancelled.');
        }

        DB::transaction(function () use ($commission, $reason, $cancelledBy) {
            $commission->update([
                'status' => EmployeeCommission::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancelled_by' => $cancelledBy ?? auth()->id(),
                'cancellation_reason' => $reason,
            ]);

            EmployeeActivityLog::log(
                $commission->employee_id,
                'commission_cancelled',
                'Commission of '.number_format((float) $commission->amount, 2).' BDT cancelled. Reason: '.$reason,
                ['commission_id' => $commission->id, 'reason' => $reason]
            );
        });
    }

    /**
     * Disburse all pending commissions for a specific employee.
     */
    public function disburseEmployeePending(
        Employee $employee,
        string $paymentMethod,
        ?int $paymentBankId = null,
        ?int $paidBy = null,
        ?string $paymentReference = null,
        bool $onlyMatured = false
    ): int {
        $holdingDays = $this->getHoldingDays();
        $query = EmployeeCommission::where('employee_id', $employee->id)
            ->where('status', EmployeeCommission::STATUS_PENDING);

        if ($onlyMatured && $holdingDays > 0) {
            $maturedCutoff = now()->subDays($holdingDays);
            $query->where(function ($q) use ($maturedCutoff) {
                $q->where('type', '!=', EmployeeCommission::TYPE_SALE)
                    ->orWhere('created_at', '<=', $maturedCutoff);
            });
        }

        $commissions = $query->get();
        $count = 0;

        foreach ($commissions as $commission) {
            $this->markAsPaid($commission, $paymentMethod, $paymentBankId, $paidBy, $paymentReference);
            $count++;
        }

        return $count;
    }
}
