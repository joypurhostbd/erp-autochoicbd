<?php

declare(strict_types=1);

namespace App\Modules\Reports\Actions;

use App\Modules\Accounting\Models\Expense;
use App\Modules\Crm\Models\CustomerDueTransaction;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesReturn;
use App\Ship\Abstracts\Actions\Action;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class GetDailyBusinessSummaryAction extends Action
{
    /**
     * Compute comprehensive daily business financial telemetry for a given date.
     *
     * @param  Carbon|string|null  $date  Date to compute summary for (defaults to today)
     * @return array{
     *     date: string,
     *     formatted_date: string,
     *     purchase_amount: float,
     *     sales_amount: float,
     *     paid_sales_amount: float,
     *     due_sales_amount: float,
     *     returns_amount: float,
     *     expenses_amount: float,
     *     due_collection_amount: float,
     *     direct_due_collection: float,
     *     order_due_collection: float,
     *     orders_count: int,
     *     net_sales: float,
     *     total_customer_inflow: float
     * }
     */
    public function run($date = null): array
    {
        $targetDate = $date ? Carbon::parse($date)->toDateString() : now()->toDateString();
        $formattedDate = Carbon::parse($targetDate)->format('d M Y');

        // 1. Today's Product Purchase Amount (Excluding cancelled POs)
        $purchaseAmount = 0.0;
        if (class_exists(PurchaseOrder::class) && Schema::hasTable('purchase_orders')) {
            $purchaseAmount = (float) PurchaseOrder::query()
                ->where('status', '!=', PurchaseOrder::STATUS_CANCELLED)
                ->whereDate(DB::raw('COALESCE(order_date, created_at)'), $targetDate)
                ->sum('total_amount');
        }

        // 2, 3, 4. Sales Metrics: Total Sales, Paid Sales, Due Sales (Across all channels: POS, Retail, Wholesale, Online)
        $salesAmount = 0.0;
        $paidSalesAmount = 0.0;
        $dueSalesAmount = 0.0;
        $ordersCount = 0;

        if (class_exists(SalesOrder::class) && Schema::hasTable('sales_orders')) {
            $excludedStatuses = [
                SalesOrder::STATUS_CANCELLED,
                SalesOrder::STATUS_VOIDED,
                SalesOrder::STATUS_DRAFT,
            ];

            $salesAggregates = SalesOrder::query()
                ->whereNotIn('status', $excludedStatuses)
                ->whereDate(DB::raw('COALESCE(order_date, created_at)'), $targetDate)
                ->selectRaw('
                    COUNT(*) as total_orders,
                    COALESCE(SUM(total_amount), 0) as total_sales,
                    COALESCE(SUM(paid_amount), 0) as total_paid,
                    COALESCE(SUM(due_amount), 0) as total_due
                ')
                ->first();

            if ($salesAggregates) {
                $ordersCount = (int) $salesAggregates->total_orders;
                $salesAmount = (float) $salesAggregates->total_sales;
                $paidSalesAmount = (float) $salesAggregates->total_paid;
                $dueSalesAmount = (float) $salesAggregates->total_due;
            }
        }

        // 5. Today's Product Returns (Customer Sales Returns - excluding cancelled/rejected)
        $returnsAmount = 0.0;
        if (class_exists(SalesReturn::class) && Schema::hasTable('sales_returns')) {
            $returnsAmount = (float) SalesReturn::query()
                ->whereNotIn('status', [SalesReturn::STATUS_CANCELLED, SalesReturn::STATUS_REJECTED])
                ->whereDate(DB::raw('COALESCE(created_at, updated_at)'), $targetDate)
                ->sum('net_return_amount');
        }

        // 6. Today's Total Expenses (Excluding cancelled expenses)
        $expensesAmount = 0.0;
        if (class_exists(Expense::class) && Schema::hasTable('expenses')) {
            $expensesQuery = Expense::query();
            if (Schema::hasColumn('expenses', 'payment_status')) {
                $expensesQuery->where('payment_status', '!=', 'cancelled');
            } elseif (Schema::hasColumn('expenses', 'status')) {
                $expensesQuery->where('status', '!=', 'cancelled');
            }

            $expensesAmount = (float) $expensesQuery
                ->whereDate(DB::raw('COALESCE(expense_date, created_at)'), $targetDate)
                ->sum('amount');
        }

        // 7. Today's Customer Due Collections
        // Part A: Direct customer opening/counter due settlements
        $directDueCollection = 0.0;
        if (class_exists(CustomerDueTransaction::class) && Schema::hasTable('customer_due_transactions')) {
            $directDueCollection = (float) CustomerDueTransaction::query()
                ->whereIn('type', [CustomerDueTransaction::TYPE_PAYMENT, 'credit', 'payment'])
                ->whereDate('created_at', $targetDate)
                ->sum('amount');
        }

        // Part B: Due payments collected today for earlier sales orders
        $orderDueCollection = 0.0;
        if (class_exists(Payment::class) && Schema::hasTable('payments')) {
            $orderDueCollection = (float) Payment::query()
                ->where('status', Payment::STATUS_COMPLETED)
                ->whereDate(DB::raw('COALESCE(paid_at, created_at)'), $targetDate)
                ->whereHas('salesOrder', function ($q) use ($targetDate) {
                    $q->whereDate(DB::raw('COALESCE(order_date, created_at)'), '<', $targetDate)
                        ->whereNotIn('status', [SalesOrder::STATUS_CANCELLED, SalesOrder::STATUS_VOIDED]);
                })
                ->sum('amount');
        }

        $dueCollectionAmount = round($directDueCollection + $orderDueCollection, 2);
        $netSales = max(0.0, round($salesAmount - $returnsAmount, 2));
        $totalCustomerInflow = round($paidSalesAmount + $dueCollectionAmount, 2);

        return [
            'date' => $targetDate,
            'formatted_date' => $formattedDate,
            'purchase_amount' => round($purchaseAmount, 2),
            'sales_amount' => round($salesAmount, 2),
            'paid_sales_amount' => round($paidSalesAmount, 2),
            'due_sales_amount' => round($dueSalesAmount, 2),
            'returns_amount' => round($returnsAmount, 2),
            'expenses_amount' => round($expensesAmount, 2),
            'due_collection_amount' => $dueCollectionAmount,
            'direct_due_collection' => round($directDueCollection, 2),
            'order_due_collection' => round($orderDueCollection, 2),
            'orders_count' => $ordersCount,
            'net_sales' => $netSales,
            'total_customer_inflow' => $totalCustomerInflow,
        ];
    }
}
