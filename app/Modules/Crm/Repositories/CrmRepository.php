<?php

declare(strict_types=1);

namespace App\Modules\Crm\Repositories;

use App\Modules\Accounting\Models\CashRegisterSession;
use App\Modules\Banking\Models\Bank;
use App\Modules\Crm\Contracts\CrmRepositoryInterface;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Models\CustomerDueTransaction;
use App\Modules\Crm\Models\CustomerLoyaltyPoint;
use App\Modules\Crm\Services\CustomerService;
use App\Modules\Sales\Models\PaymentGateway;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Models\StoreCreditTransaction;
use App\Modules\Sales\Services\SalesAccountingService;
use App\Modules\Settings\Models\Setting;
use App\Services\QuerySearchService;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class CrmRepository implements CrmRepositoryInterface
{
    public function findById(int|string $id): ?Customer
    {
        return Customer::with(['salesOrders', 'storeCreditTransactions', 'dueTransactions'])->find($id);
    }

    public function findByPhone(string $phone): ?Customer
    {
        return Customer::with(['salesOrders', 'payments'])->where('phone', $phone)->first();
    }

    public function search(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = Customer::query();

        if (auth()->check() && method_exists(auth()->user(), 'canViewOwnCustomersOnly') && auth()->user()->canViewOwnCustomersOnly()) {
            $query->where('assigned_user_id', auth()->id());
        }

        if (! empty($filters['search'])) {
            app(QuerySearchService::class)->applyCustomerSearch($query, (string) $filters['search']);
        }

        if (isset($filters['has_due']) && $filters['has_due']) {
            $query->where('due_balance', '>', 0);
        }

        if (! empty($filters['assigned_employee_id'])) {
            $query->where('assigned_employee_id', (int) $filters['assigned_employee_id']);
        }

        return $query->with(['salesOrders', 'assignedEmployee', 'assignedUser'])->orderBy('name')->paginate($perPage);
    }

    public function create(array $data): Customer
    {
        $initialCredit = isset($data['store_credit_balance']) ? (float) $data['store_credit_balance'] : 0.0;
        $initialDue = isset($data['initial_due_balance'])
            ? (float) $data['initial_due_balance']
            : (isset($data['due_balance']) ? (float) $data['due_balance'] : 0.0);
        $dueNote = ! empty($data['initial_due_note']) ? (string) $data['initial_due_note'] : null;

        $data['store_credit_balance'] = $initialCredit;
        $data['due_balance'] = $initialDue;
        unset($data['initial_due_balance'], $data['initial_due_note']);

        $customer = Customer::create($data);

        if ($initialCredit > 0) {
            StoreCreditTransaction::create([
                'tenant_id' => tenant('id'),
                'customer_id' => $customer->id,
                'type' => StoreCreditTransaction::TYPE_CREDIT,
                'amount' => $initialCredit,
                'balance_before' => 0.0,
                'balance_after' => $initialCredit,
                'reference_type' => 'customer_initial',
                'reference_id' => $customer->id,
                'notes' => 'Opening / Initial store credit balance',
                'created_by' => auth()->id(),
            ]);
        }

        if ($initialDue > 0) {
            CustomerDueTransaction::create([
                'tenant_id' => tenant('id'),
                'customer_id' => $customer->id,
                'amount' => $initialDue,
                'type' => CustomerDueTransaction::TYPE_DEBIT,
                'note' => $dueNote ?: 'Opening / Initial due balance',
                'created_by' => auth()->id(),
            ]);

            if (class_exists(SalesAccountingService::class)) {
                try {
                    app(SalesAccountingService::class)->postCustomerOpeningBalance(
                        $customer,
                        $initialDue,
                        $dueNote ?: 'Opening / Initial due balance',
                        now(),
                        'CUST-OP-'.$customer->id
                    );
                } catch (\Throwable $e) {
                    Log::warning('Failed to post customer opening balance to ledger: '.$e->getMessage());
                }
            }
        }

        return $customer->fresh();
    }

    public function update(Customer $customer, array $data): Customer
    {
        $oldCredit = (float) $customer->store_credit_balance;
        $newCredit = isset($data['store_credit_balance']) ? (float) $data['store_credit_balance'] : null;

        $addDueAmount = isset($data['add_due_amount']) ? (float) $data['add_due_amount'] : 0.0;
        $addDueNote = ! empty($data['add_due_note']) ? (string) $data['add_due_note'] : null;
        unset($data['add_due_amount'], $data['add_due_note']);

        if ($addDueAmount > 0) {
            $currentDue = (float) ($data['due_balance'] ?? $customer->due_balance ?? 0.0);
            $data['due_balance'] = $currentDue + $addDueAmount;

            CustomerDueTransaction::create([
                'tenant_id' => tenant('id'),
                'customer_id' => $customer->id,
                'amount' => $addDueAmount,
                'type' => CustomerDueTransaction::TYPE_DEBIT,
                'note' => $addDueNote ?: 'Due amount added from customer edit',
                'created_by' => auth()->id(),
            ]);

            if (class_exists(SalesAccountingService::class)) {
                try {
                    app(SalesAccountingService::class)->postCustomerOpeningBalance(
                        $customer,
                        $addDueAmount,
                        $addDueNote ?: 'Due amount added from customer edit',
                        now(),
                        'CUST-OP-'.$customer->id.'-'.date('YmdHis')
                    );
                } catch (\Throwable $e) {
                    Log::warning('Failed to post customer direct due addition to ledger: '.$e->getMessage());
                }
            }
        }

        $customer->update($data);

        if ($newCredit !== null && $newCredit !== $oldCredit) {
            $diff = $newCredit - $oldCredit;
            StoreCreditTransaction::create([
                'tenant_id' => tenant('id'),
                'customer_id' => $customer->id,
                'type' => $diff > 0 ? StoreCreditTransaction::TYPE_CREDIT : StoreCreditTransaction::TYPE_ADJUSTMENT,
                'amount' => abs($diff),
                'balance_before' => $oldCredit,
                'balance_after' => $newCredit,
                'reference_type' => 'customer_adjustment',
                'reference_id' => $customer->id,
                'notes' => 'Store credit balance adjusted via customer edit',
                'created_by' => auth()->id(),
            ]);
        }

        return $customer->fresh();
    }

    public function delete(Customer $customer): bool
    {
        return (bool) $customer->delete();
    }

    public function getLoyaltyHistory(int|string $customerId, int $perPage = 20): LengthAwarePaginator
    {
        return CustomerLoyaltyPoint::where('customer_id', $customerId)
            ->orderBy('id', 'desc')
            ->paginate($perPage);
    }

    public function recordLoyaltyPoints(array $data): CustomerLoyaltyPoint
    {
        return CustomerLoyaltyPoint::create($data);
    }

    public function recordStoreCredit(array $data): StoreCreditTransaction
    {
        return StoreCreditTransaction::create($data);
    }

    public function adjustCustomerDue(int|string $customerId, float $amount): bool
    {
        $customer = Customer::find($customerId);
        if (! $customer) {
            return false;
        }

        if ($amount > 0) {
            return (bool) $customer->increment('due_balance', $amount);
        } elseif ($amount < 0) {
            return (bool) $customer->decrement('due_balance', abs($amount));
        }

        return true;
    }

    public function adjustCustomerDueWithTransaction(int|string $customerId, float $amount, ?string $note = null, ?int $userId = null): bool
    {
        $customer = Customer::find($customerId);
        if (! $customer) {
            return false;
        }

        if (abs($amount) <= 0.0001) {
            return true;
        }

        if ($amount > 0) {
            $customer->increment('due_balance', $amount);
        } else {
            $customer->decrement('due_balance', abs($amount));
        }

        CustomerDueTransaction::create([
            'tenant_id' => $customer->tenant_id ?? (function_exists('tenant') ? tenant('id') : null),
            'customer_id' => $customer->id,
            'amount' => abs($amount),
            'type' => $amount < 0 ? CustomerDueTransaction::TYPE_ADJUSTMENT : CustomerDueTransaction::TYPE_DEBIT,
            'note' => $note ?? 'Due balance adjustment',
            'created_by' => $userId ?? (auth()->check() ? auth()->id() : null),
        ]);

        return true;
    }

    public function saveCustomer(Customer $customer): Customer
    {
        $customer->save();

        return $customer->fresh();
    }

    public function createDueTransaction(array $data): CustomerDueTransaction
    {
        return CustomerDueTransaction::create($data);
    }

    public function getCustomerIndexTotals(array $customerIds): array
    {
        $actualTotalSpent = (float) (SalesOrder::where('status', 'completed')->sum('total_amount') ?? 0);

        $actualTotalReturns = 0.0;
        if (Schema::hasTable('sales_returns')) {
            $actualTotalReturns = (float) (SalesReturn::whereIn('status', ['completed', 'refunded', 'approved', 'inspected', 'received'])
                ->sum('net_return_amount') ?? 0);
        }

        $actualTotalNetSpent = max(0.0, round($actualTotalSpent - $actualTotalReturns, 2));

        $pointsEarned = (float) (SalesOrder::where('status', 'completed')
            ->where('is_loyalty_eligible', true)
            ->sum('loyalty_points_earned') ?? 0);
        $pointsUsed = (float) (SalesOrder::where('status', 'completed')
            ->sum('loyalty_points_used') ?? 0);
        $actualTotalLoyaltyPoints = max(0, $pointsEarned - $pointsUsed);

        $totalDirectDues = (float) (Customer::sum('due_balance') ?? 0);
        $totalOrdersDue = (float) (SalesOrder::where('status', 'completed')
            ->where('payment_status', '!=', 'paid')
            ->sum('due_amount') ?? 0);
        $actualTotalDues = round($totalDirectDues + $totalOrdersDue, 2);

        $customerTotals = collect();
        if (! empty($customerIds)) {
            $customerTotals = SalesOrder::whereIn('customer_id', $customerIds)
                ->where('status', 'completed')
                ->selectRaw('customer_id, 
                    COUNT(*) as total_orders,
                    COALESCE(SUM(total_amount), 0) as total_spent,
                    COALESCE(SUM(paid_amount), 0) as total_paid,
                    COALESCE(SUM(due_amount), 0) as orders_due,
                    COALESCE(SUM(CASE WHEN is_loyalty_eligible = true THEN loyalty_points_earned ELSE 0 END), 0) as points_earned,
                    COALESCE(SUM(loyalty_points_used), 0) as points_used')
                ->groupBy('customer_id')
                ->get()
                ->keyBy('customer_id');
        }

        $customerReturns = collect();
        if (! empty($customerIds) && Schema::hasTable('sales_returns')) {
            $customerReturns = SalesReturn::whereIn('customer_id', $customerIds)
                ->whereIn('status', ['completed', 'refunded', 'approved', 'inspected', 'received'])
                ->selectRaw('customer_id, COUNT(*) as return_count, COALESCE(SUM(net_return_amount), 0) as total_returns')
                ->groupBy('customer_id')
                ->get()
                ->keyBy('customer_id');
        }

        return [
            'actualTotalSpent' => $actualTotalSpent,
            'actualTotalReturns' => $actualTotalReturns,
            'actualTotalNetSpent' => $actualTotalNetSpent,
            'actualTotalDues' => $actualTotalDues,
            'actualTotalLoyaltyPoints' => $actualTotalLoyaltyPoints,
            'customerTotals' => $customerTotals,
            'customerReturns' => $customerReturns,
        ];
    }

    public function getCustomerDetailsData(Customer $customer): array
    {
        $loyaltyHistory = SalesOrder::where('customer_id', $customer->id)
            ->where(function ($q) {
                $q->where('loyalty_points_earned', '>', 0)
                    ->orWhere('loyalty_points_used', '>', 0);
            })
            ->orderBy('order_date', 'desc')
            ->get();

        $dueOrders = SalesOrder::where('customer_id', $customer->id)
            ->where('status', 'completed')
            ->where('payment_status', '!=', 'paid')
            ->where('due_amount', '>', 0)
            ->with(['salesperson', 'warehouse'])
            ->orderBy('order_date', 'desc')
            ->get();

        $actualTotalOrders = SalesOrder::where('customer_id', $customer->id)
            ->where('status', 'completed')
            ->count();

        $actualTotalSpent = SalesOrder::where('customer_id', $customer->id)
            ->where('status', 'completed')
            ->sum('total_amount') ?? 0;

        $pointsEarned = (float) (SalesOrder::where('customer_id', $customer->id)
            ->where('status', 'completed')
            ->where('is_loyalty_eligible', true)
            ->sum('loyalty_points_earned') ?? 0);

        $pointsUsed = (float) (SalesOrder::where('customer_id', $customer->id)
            ->where('status', 'completed')
            ->sum('loyalty_points_used') ?? 0);

        $actualLoyaltyPoints = max(0, $pointsEarned - $pointsUsed);

        $banks = Bank::where('is_active', true)->orderBy('name')->get();
        $paymentGateways = PaymentGateway::where('is_active', true)->orderBy('display_name')->get();

        $allDue = SalesOrder::where('customer_id', $customer->id)
            ->where('status', 'completed')
            ->where('due_amount', '>', 0)
            ->get();

        $current = 0;
        $days30 = 0;
        $days60 = 0;
        $days90 = 0;
        $over90 = 0;
        foreach ($allDue as $order) {
            $orderDate = Carbon::parse($order->order_date ?? $order->created_at);
            $days = (int) $orderDate->diffInDays(now());
            $due = (float) $order->due_amount;
            if ($days <= 30) {
                $current += $due;
            } elseif ($days <= 60) {
                $days30 += $due;
            } elseif ($days <= 90) {
                $days60 += $due;
            } elseif ($days <= 120) {
                $days90 += $due;
            } else {
                $over90 += $due;
            }
        }

        $ageing = [
            'current' => $current,
            'days30' => $days30,
            'days60' => $days60,
            'days90' => $days90,
            'over90' => $over90,
            '30_days' => $days30,
            '60_days' => $days60,
            '90_days' => $days90,
            'over_90' => $over90,
            'total' => $current + $days30 + $days60 + $days90 + $over90,
        ];

        $storeCurrency = Setting::getValue('currency', 'BDT');
        $customerService = app(CustomerService::class);
        $financialSummary = $customerService->getCustomerFinancialSummary($customer);

        $calcInvoiceDue = (float) $dueOrders->sum('due_amount');
        $calcOpeningDue = (float) ($customer->due_balance ?? 0.0);
        $calcTotalDue = round($calcInvoiceDue + $calcOpeningDue, 2);

        $openCashSession = null;
        $currentDrawerCash = 0.0;
        if (class_exists(CashRegisterSession::class)) {
            $openCashSession = CashRegisterSession::where('status', CashRegisterSession::STATUS_OPEN)
                ->orderByDesc('opened_at')
                ->first();
            $currentDrawerCash = $openCashSession
                ? (float) $openCashSession->calculateExpectedCash()
                : (float) Setting::getValue('store_cash_balance', 0);
        } else {
            $currentDrawerCash = (float) Setting::getValue('store_cash_balance', 0);
        }

        if ((float) $customer->total_spent !== (float) $actualTotalSpent || (int) $customer->total_orders !== (int) $actualTotalOrders) {
            $customer->update([
                'total_spent' => $actualTotalSpent,
                'total_orders' => $actualTotalOrders,
            ]);
            $customer->refresh();
        }

        return compact(
            'customer', 'loyaltyHistory', 'dueOrders',
            'actualTotalOrders', 'actualTotalSpent', 'actualLoyaltyPoints',
            'banks', 'paymentGateways', 'ageing', 'financialSummary', 'storeCurrency',
            'openCashSession', 'currentDrawerCash', 'calcInvoiceDue', 'calcOpeningDue', 'calcTotalDue'
        );
    }
}
