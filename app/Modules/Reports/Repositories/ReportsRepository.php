<?php

declare(strict_types=1);

namespace App\Modules\Reports\Repositories;

use App\Modules\Accounting\Models\Expense;
use App\Modules\Product\Models\Product;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Reports\Contracts\ReportsRepositoryInterface;
use App\Modules\Reports\Models\ScheduledReport;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesReturnRefund;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportsRepository implements ReportsRepositoryInterface
{
    public function getSalesSummary(array $filters = []): array
    {
        $query = SalesOrder::where('status', SalesOrder::STATUS_COMPLETED);

        if (! empty($filters['date_from'])) {
            $query->whereDate('order_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('order_date', '<=', $filters['date_to']);
        }

        if (! empty($filters['warehouse_id'])) {
            $query->where('warehouse_id', $filters['warehouse_id']);
        }

        return [
            'total_sales' => (float) $query->sum('total_amount'),
            'total_orders' => (int) $query->count(),
            'total_paid' => (float) $query->sum('paid_amount'),
            'total_due' => (float) $query->sum('due_amount'),
            'total_tax' => (float) $query->sum('tax_amount'),
            'total_discount' => (float) $query->sum('discount_amount'),
        ];
    }

    public function getPurchaseSummary(array $filters = []): array
    {
        $query = PurchaseOrder::whereIn('status', ['received', 'completed', 'ordered']);

        if (! empty($filters['date_from'])) {
            $query->whereDate('order_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('order_date', '<=', $filters['date_to']);
        }

        if (! empty($filters['warehouse_id'])) {
            $query->where('warehouse_id', $filters['warehouse_id']);
        }

        return [
            'total_purchases' => (float) $query->sum('total_amount'),
            'total_orders' => (int) $query->count(),
            'total_paid' => (float) $query->sum('paid_amount'),
            'total_due' => (float) $query->sum('due_amount'),
        ];
    }

    public function getInventoryValuation(?int $warehouseId = null): array
    {
        $query = Product::where('is_active', true);

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        $totalItems = (int) $query->count();
        $totalStock = (float) $query->sum('stock_quantity');
        $totalRetailValue = (float) $query->select(DB::raw('SUM(stock_quantity * selling_price) as val'))->value('val');
        $totalWholesaleValue = (float) $query->select(DB::raw('SUM(stock_quantity * COALESCE(wholesale_selling_price, selling_price)) as val'))->value('val');
        $totalCostValue = (float) $query->select(DB::raw('SUM(stock_quantity * purchase_price) as val'))->value('val');

        return [
            'total_products' => $totalItems,
            'total_stock_quantity' => $totalStock,
            'total_retail_value' => $totalRetailValue,
            'total_wholesale_value' => $totalWholesaleValue,
            'total_cost_value' => $totalCostValue,
            'potential_profit' => max(0, $totalRetailValue - $totalCostValue),
        ];
    }

    public function getInventoryReport(array $filters = []): array
    {
        // Aggregate totals via SQL to avoid loading all products into memory
        $baseQuery = Product::query()->where('is_active', true);

        $totals = (clone $baseQuery)
            ->select(
                DB::raw('COALESCE(SUM(stock_quantity * COALESCE(cost_price, purchase_price, 0)), 0) as total_valuation'),
                DB::raw('COALESCE(SUM(stock_quantity), 0) as total_items'),
                DB::raw('COUNT(CASE WHEN stock_quantity <= COALESCE(alert_quantity, min_stock_level, 0) THEN 1 END) as low_stock_count'),
            )
            ->first();

        return [
            'total_valuation' => (float) ($totals->total_valuation ?? 0),
            'total_items' => (float) ($totals->total_items ?? 0),
            'low_stock_count' => (int) ($totals->low_stock_count ?? 0),
            'products' => Product::query()
                ->with(['category', 'warehouse'])
                ->where('is_active', true)
                ->paginate($filters['per_page'] ?? 25),
        ];
    }

    public function getProfitLossSummary(array $filters = []): array
    {
        $sales = $this->getSalesSummary($filters);
        $totalRevenue = $sales['total_sales'];

        $expenseQuery = Expense::query();
        if (! empty($filters['date_from'])) {
            $expenseQuery->whereDate('expense_date', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $expenseQuery->whereDate('expense_date', '<=', $filters['date_to']);
        }
        $totalExpenses = (float) $expenseQuery->sum('amount');

        $refundsQuery = SalesReturnRefund::where('status', 'completed');
        if (! empty($filters['date_from'])) {
            $refundsQuery->whereDate('created_at', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $refundsQuery->whereDate('created_at', '<=', $filters['date_to']);
        }
        $totalRefunds = (float) $refundsQuery->sum('amount');

        $netRevenue = max(0, $totalRevenue - $totalRefunds);
        $netProfit = $netRevenue - $totalExpenses;

        return [
            'gross_revenue' => $totalRevenue,
            'refunds' => $totalRefunds,
            'net_revenue' => $netRevenue,
            'total_expenses' => $totalExpenses,
            'net_profit' => $netProfit,
        ];
    }

    public function listScheduledReports(bool $activeOnly = false): Collection
    {
        $query = ScheduledReport::query();
        if ($activeOnly) {
            $query->where('is_active', true);
        }

        return $query->orderBy('name')->get();
    }

    public function findScheduledReportById(int|string $id): ?ScheduledReport
    {
        return ScheduledReport::find($id);
    }

    public function searchScheduledReports(array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        return ScheduledReport::query()->latest()->paginate(min($perPage, 100));
    }

    public function getPurchaseReportData(Request $request): array
    {
        $startDate = $request->get('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->get('end_date', now()->endOfMonth()->toDateString());

        $query = PurchaseOrder::query()
            ->with(['supplier'])
            ->whereBetween('order_date', [$startDate, $endDate]);

        $totalPurchases = (float) (clone $query)->sum('total_amount');
        $totalPaid = (float) (clone $query)->sum('paid_amount');
        $totalDue = (float) (clone $query)->sum('due_amount');
        $orders = $query->latest('order_date')->paginate(25);

        return [
            'total_purchases' => $totalPurchases,
            'total_paid' => $totalPaid,
            'total_due' => $totalDue,
            'orders' => $orders,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ];
    }

    public function getSalesReportData(Request $request): array
    {
        $startDate = $request->get('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->get('end_date', now()->endOfMonth()->toDateString());
        $warehouseId = $request->get('warehouse_id');

        $query = SalesOrder::query()
            ->with(['customer'])
            ->whereBetween('order_date', [$startDate, $endDate])
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId));

        $totalSales = (float) (clone $query)->where('status', 'completed')->sum('total_amount');
        $totalOrders = (clone $query)->count();
        $totalTax = (float) (clone $query)->where('status', 'completed')->sum('tax_amount');
        $totalDiscount = (float) (clone $query)->where('status', 'completed')->sum('discount_amount');
        $orders = $query->latest('order_date')->paginate(25);

        return [
            'total_sales' => $totalSales,
            'total_orders' => $totalOrders,
            'total_tax' => $totalTax,
            'total_discount' => $totalDiscount,
            'orders' => $orders,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ];
    }

    public function createScheduledReport(array $data): ScheduledReport
    {
        return ScheduledReport::create($data);
    }

    public function updateScheduledReport(ScheduledReport $report, array $data): ScheduledReport
    {
        $report->update($data);

        return $report->fresh();
    }

    public function deleteScheduledReport(ScheduledReport $report): bool
    {
        return (bool) $report->delete();
    }
}
