<?php

namespace App\Modules\Accounting\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\CapitalAmount;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Models\ManagerPinOverride;
use App\Modules\Crm\Models\Customer;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Services\SalesRevenueService;
use App\Modules\Settings\Models\Setting;
use App\Modules\Settings\Services\ManagerPinService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IncomeController extends Controller
{
    public function index(Request $request)
    {
        // Date filters
        $dateFrom = $request->date_from ?: now()->startOfMonth()->toDateString();
        $dateTo = $request->date_to ?: now()->endOfMonth()->toDateString();

        // Base query for completed sales orders
        $salesQuery = SalesOrder::with(['customer', 'warehouse', 'items', 'payments'])
            ->where('status', SalesOrder::STATUS_COMPLETED)
            ->when($request->search, function ($q, $search) {
                return $q->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            })
            ->when($request->warehouse_id, fn ($q, $id) => $q->where('warehouse_id', $id))
            ->when($request->customer_id, fn ($q, $id) => $q->where('customer_id', $id))
            ->whereBetween('order_date', [$dateFrom, $dateTo])
            ->orderBy('order_date', 'desc')
            ->orderBy('id', 'desc');

        $salesOrders = $salesQuery->paginate(20);

        // Build base query with same filters as paginated query
        $statsQuery = SalesOrder::query()->where('status', SalesOrder::STATUS_COMPLETED)
            ->when($request->warehouse_id, fn ($q, $id) => $q->where('warehouse_id', $id))
            ->when($request->customer_id, fn ($q, $id) => $q->where('customer_id', $id))
            ->whereBetween('order_date', [$dateFrom, $dateTo]);

        // Calculate income statistics from sales (with filters applied)
        $salesStats = (clone $statsQuery)
            ->select(
                app('db')->raw(SalesRevenueService::grossSalesRevenueSumSql().' as total_revenue'),
                app('db')->raw(SalesRevenueService::realizedRevenueSumSql().' as collected_revenue'),
                app('db')->raw('SUM(subtotal) as total_subtotal'),
                app('db')->raw('SUM(discount_amount) as total_discount'),
                app('db')->raw('SUM(tax_amount) as total_tax'),
                app('db')->raw('COUNT(*) as total_orders')
            )
            ->first();

        // Calculate profit (collected revenue - proportional COGS) with same filters
        $profitData = app('db')->table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->when($request->warehouse_id, function ($q, $id) {
                return $q->where('sales_orders.warehouse_id', $id);
            })
            ->when($request->customer_id, function ($q, $id) {
                return $q->where('sales_orders.customer_id', $id);
            })
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->select(
                app('db')->raw(SalesRevenueService::realizedCogsSumSql().' as total_cogs')
            )
            ->first();

        $totalRevenue = $salesStats->total_revenue ?? 0;
        $collectedRevenue = $salesStats->collected_revenue ?? 0;
        $totalCOGS = $profitData->total_cogs ?? 0;

        $totalProfit = $collectedRevenue - $totalCOGS;
        $profitMargin = $collectedRevenue > 0
            ? (($totalProfit / $collectedRevenue) * 100)
            : 0;

        // Get expenses for the same period (filter by warehouse if provided)
        $expensesQuery = Expense::whereBetween('expense_date', [$dateFrom, $dateTo]);
        if ($request->warehouse_id) {
            $expensesQuery->where('warehouse_id', $request->warehouse_id);
        }
        $expenses = $expensesQuery->sum('amount');

        $totalExpenses = Expense::sum('amount');

        // Query Payment Differences (Settlement shortfalls)
        $periodPaymentDiffQuery = Payment::query()
            ->where('status', 'completed')
            ->where('settlement_adjustment', '>', 0)
            ->whereBetween(DB::raw('DATE(COALESCE(paid_at, created_at))'), [$dateFrom, $dateTo]);
        if ($request->warehouse_id) {
            $periodPaymentDiffQuery->whereHas('salesOrder', fn ($q) => $q->where('warehouse_id', $request->warehouse_id));
        }
        if ($request->customer_id) {
            $periodPaymentDiffQuery->whereHas('salesOrder', fn ($q) => $q->where('customer_id', $request->customer_id));
        }
        $periodPaymentDiff = (float) $periodPaymentDiffQuery->sum('settlement_adjustment');

        $allTimePaymentDiff = (float) Payment::query()
            ->where('status', 'completed')
            ->where('settlement_adjustment', '>', 0)
            ->sum('settlement_adjustment');

        // Calculate net profit/loss
        $netProfit = round($totalProfit - $expenses - $periodPaymentDiff, 2);
        $netProfitMargin = $collectedRevenue > 0 ? (($netProfit / $collectedRevenue) * 100) : 0;

        // All-time statistics (no filters for all-time)
        $allTimeSales = SalesOrder::query()->where('status', SalesOrder::STATUS_COMPLETED)
            ->select(
                app('db')->raw(SalesRevenueService::grossSalesRevenueSumSql().' as total_revenue'),
                app('db')->raw(SalesRevenueService::realizedRevenueSumSql().' as collected_revenue'),
                app('db')->raw('COUNT(*) as total_orders')
            )
            ->first();

        $allTimeProfit = app('db')->table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->select(
                app('db')->raw(SalesRevenueService::realizedCogsSumSql().' as total_cogs')
            )
            ->first();

        $allTimeRevenue = $allTimeSales->total_revenue ?? 0;
        $allTimeCollectedRevenue = $allTimeSales->collected_revenue ?? 0;
        $allTimeCOGS = $allTimeProfit->total_cogs ?? 0;
        $allTimeProfitAmount = $allTimeCollectedRevenue - $allTimeCOGS;
        $allTimeNetProfit = round($allTimeProfitAmount - $totalExpenses - $allTimePaymentDiff, 2);

        // This month statistics
        $thisMonthStart = now()->startOfMonth()->toDateString();
        $thisMonthEnd = now()->endOfMonth()->toDateString();

        $thisMonthSales = SalesOrder::query()->where('status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('order_date', [$thisMonthStart, $thisMonthEnd])
            ->select(
                app('db')->raw(SalesRevenueService::grossSalesRevenueSumSql().' as total_revenue'),
                app('db')->raw(SalesRevenueService::realizedRevenueSumSql().' as collected_revenue'),
                app('db')->raw('COUNT(*) as total_orders')
            )
            ->first();

        $thisMonthProfit = app('db')->table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('sales_orders.order_date', [$thisMonthStart, $thisMonthEnd])
            ->select(
                app('db')->raw(SalesRevenueService::realizedCogsSumSql().' as total_cogs')
            )
            ->first();

        $thisMonthRevenue = $thisMonthSales->total_revenue ?? 0;
        $thisMonthCollectedRevenue = $thisMonthSales->collected_revenue ?? 0;
        $thisMonthCOGS = $thisMonthProfit->total_cogs ?? 0;
        $thisMonthProfitAmount = $thisMonthCollectedRevenue - $thisMonthCOGS;
        $thisMonthExpensesQuery = Expense::whereBetween('expense_date', [$thisMonthStart, $thisMonthEnd]);
        if ($request->warehouse_id) {
            $thisMonthExpensesQuery->where('warehouse_id', $request->warehouse_id);
        }
        $thisMonthExpenses = $thisMonthExpensesQuery->sum('amount');

        $thisMonthPaymentDiffQuery = Payment::query()
            ->where('status', 'completed')
            ->where('settlement_adjustment', '>', 0)
            ->whereBetween(DB::raw('DATE(COALESCE(paid_at, created_at))'), [$thisMonthStart, $thisMonthEnd]);
        if ($request->warehouse_id) {
            $thisMonthPaymentDiffQuery->whereHas('salesOrder', fn ($q) => $q->where('warehouse_id', $request->warehouse_id));
        }
        if ($request->customer_id) {
            $thisMonthPaymentDiffQuery->whereHas('salesOrder', fn ($q) => $q->where('customer_id', $request->customer_id));
        }
        $thisMonthPaymentDiff = (float) $thisMonthPaymentDiffQuery->sum('settlement_adjustment');

        $thisMonthNetProfit = round($thisMonthProfitAmount - $thisMonthExpenses - $thisMonthPaymentDiff, 2);

        // Today statistics
        $todaySales = SalesOrder::query()->where('status', SalesOrder::STATUS_COMPLETED)
            ->whereDate('order_date', today())
            ->select(
                app('db')->raw(SalesRevenueService::grossSalesRevenueSumSql().' as total_revenue'),
                app('db')->raw(SalesRevenueService::realizedRevenueSumSql().' as collected_revenue'),
                app('db')->raw('COUNT(*) as total_orders')
            )
            ->first();

        $todayProfit = app('db')->table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->whereDate('sales_orders.order_date', today())
            ->select(
                app('db')->raw(SalesRevenueService::realizedCogsSumSql().' as total_cogs')
            )
            ->first();

        $todayRevenue = $todaySales->total_revenue ?? 0;
        $todayCollectedRevenue = $todaySales->collected_revenue ?? 0;
        $todayCOGS = $todayProfit->total_cogs ?? 0;
        $todayProfitAmount = $todayCollectedRevenue - $todayCOGS;
        $todayExpensesQuery = Expense::whereDate('expense_date', today());
        if ($request->warehouse_id) {
            $todayExpensesQuery->where('warehouse_id', $request->warehouse_id);
        }
        $todayExpenses = $todayExpensesQuery->sum('amount');

        $todayPaymentDiffQuery = Payment::query()
            ->where('status', 'completed')
            ->where('settlement_adjustment', '>', 0)
            ->whereDate(DB::raw('COALESCE(paid_at, created_at)'), today());
        if ($request->warehouse_id) {
            $todayPaymentDiffQuery->whereHas('salesOrder', fn ($q) => $q->where('warehouse_id', $request->warehouse_id));
        }
        if ($request->customer_id) {
            $todayPaymentDiffQuery->whereHas('salesOrder', fn ($q) => $q->where('customer_id', $request->customer_id));
        }
        $todayPaymentDiff = (float) $todayPaymentDiffQuery->sum('settlement_adjustment');

        $todayNetProfit = round($todayProfitAmount - $todayExpenses - $todayPaymentDiff, 2);

        // Get capital amounts for the period
        $periodCapitalAmounts = CapitalAmount::whereBetween('capital_date', [$dateFrom, $dateTo])
            ->sum('amount');
        $allTimeCapitalAmounts = CapitalAmount::sum('amount');
        $thisMonthCapitalAmounts = CapitalAmount::whereBetween('capital_date', [$thisMonthStart, $thisMonthEnd])
            ->sum('amount');
        $todayCapitalAmounts = CapitalAmount::whereDate('capital_date', today())
            ->sum('amount');

        // Top performing warehouses
        $topWarehouses = app('db')->table('sales_orders')
            ->join('warehouses', 'sales_orders.warehouse_id', '=', 'warehouses.id')
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->select(
                'warehouses.id',
                'warehouses.name',
                app('db')->raw(SalesRevenueService::grossSalesRevenueSumSql('sales_orders').' as revenue'),
                app('db')->raw('COUNT(*) as orders')
            )
            ->groupBy('warehouses.id', 'warehouses.name')
            ->orderBy('revenue', 'desc')
            ->limit(5)
            ->get();

        // Top customers
        $topCustomers = app('db')->table('sales_orders')
            ->join('customers', 'sales_orders.customer_id', '=', 'customers.id')
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->select(
                'customers.id',
                'customers.name',
                app('db')->raw(SalesRevenueService::grossSalesRevenueSumSql('sales_orders').' as revenue'),
                app('db')->raw('COUNT(*) as orders')
            )
            ->groupBy('customers.id', 'customers.name')
            ->orderBy('revenue', 'desc')
            ->limit(5)
            ->get();

        $stats = [
            // Selected period
            'period_revenue' => $totalRevenue,
            'period_cogs' => $totalCOGS,
            'period_profit' => $totalProfit,
            'period_profit_margin' => $profitMargin,
            'period_expenses' => $expenses,
            'period_payment_diff' => $periodPaymentDiff,
            'period_net_profit' => $netProfit,
            'period_net_profit_margin' => $netProfitMargin,
            'period_orders' => $salesStats->total_orders ?? 0,

            // All time
            'all_time_revenue' => $allTimeRevenue,
            'all_time_cogs' => $allTimeCOGS,
            'all_time_profit' => $allTimeProfitAmount,
            'all_time_expenses' => $totalExpenses,
            'all_time_payment_diff' => $allTimePaymentDiff,
            'all_time_net_profit' => $allTimeNetProfit,
            'all_time_orders' => $allTimeSales->total_orders ?? 0,

            // This month
            'this_month_revenue' => $thisMonthRevenue,
            'this_month_cogs' => $thisMonthCOGS,
            'this_month_profit' => $thisMonthProfitAmount,
            'this_month_expenses' => $thisMonthExpenses,
            'this_month_payment_diff' => $thisMonthPaymentDiff,
            'this_month_net_profit' => $thisMonthNetProfit,
            'this_month_orders' => $thisMonthSales->total_orders ?? 0,

            // Today
            'today_revenue' => $todayRevenue,
            'today_cogs' => $todayCOGS,
            'today_profit' => $todayProfitAmount,
            'today_expenses' => $todayExpenses,
            'today_payment_diff' => $todayPaymentDiff,
            'today_net_profit' => $todayNetProfit,
            'today_orders' => $todaySales->total_orders ?? 0,

            // Capital amounts
            'period_capital_amounts' => $periodCapitalAmounts,
            'all_time_capital_amounts' => $allTimeCapitalAmounts,
            'this_month_capital_amounts' => $thisMonthCapitalAmounts,
            'today_capital_amounts' => $todayCapitalAmounts,

            'top_warehouses' => $topWarehouses,
            'top_customers' => $topCustomers,
        ];

        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $customers = Customer::query()->where('is_active', true)->orderBy('name')->get();

        $pinVerified = $this->resolvePinVerification($request);
        $managerPinLockTimeoutSeconds = (int) Setting::getValue('manager_pin_lock_timeout', 15);

        // If lock timeout is 0 (Until reload) and verified, clear session after resolving so next reload locks
        if ($pinVerified && $managerPinLockTimeoutSeconds === 0 && $request->hasSession()) {
            $request->session()->forget([
                'dashboard_pin_verified',
                'dashboard_pin_verified_at',
                'income_pin_verified',
                'income_pin_verified_at',
            ]);
        }

        $storeCurrency = Setting::getValue('store_currency', 'BDT');

        return view('accounting.income.index', compact(
            'salesOrders',
            'stats',
            'warehouses',
            'customers',
            'dateFrom',
            'dateTo',
            'pinVerified',
            'managerPinLockTimeoutSeconds',
            'storeCurrency'
        ));
    }

    /**
     * Verify manager PIN for income page.
     * Unlocks numbers on current page and persists session according to lock timeout settings.
     */
    public function verifyPin(Request $request)
    {
        $validated = $request->validate([
            'pin' => 'required|string|min:4|max:8',
        ]);

        $managerPinService = app(ManagerPinService::class);

        if ($managerPinService->verifyPin($validated['pin'])) {
            $managerPinService->logOverride(
                ManagerPinOverride::ACTION_VIEW_INCOME,
                null,
                null,
                null,
                null,
                $validated['pin'],
                'View income page financial data'
            );

            if ($request->hasSession()) {
                $now = now();
                $request->session()->put('dashboard_pin_verified', true);
                $request->session()->put('dashboard_pin_verified_at', $now);
                $request->session()->put('income_pin_verified', true);
                $request->session()->put('income_pin_verified_at', $now);
            }

            return response()->json([
                'success' => true,
                'message' => 'PIN verified successfully',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Invalid PIN',
        ], 403);
    }

    /**
     * Resolve manager PIN verification status for the income view & export.
     */
    protected function resolvePinVerification(Request $request): bool
    {
        // If manager PIN is not configured, no lock is required
        if (! Setting::getValue('manager_pin')) {
            return true;
        }

        $timeoutSeconds = (int) Setting::getValue('manager_pin_lock_timeout', 15);

        // -2 means "Always Show" - never lock financial numbers
        if ($timeoutSeconds === -2) {
            return true;
        }

        // Check if verified in session
        $isVerified = $request->hasSession() && (
            $request->session()->get('dashboard_pin_verified', false) ||
            $request->session()->get('income_pin_verified', false)
        );

        if (! $isVerified) {
            return false;
        }

        // -1: Until logout, 0: Until page reload
        if ($timeoutSeconds <= 0) {
            return true;
        }

        // Positive timeout in seconds (e.g. 15, 30, 60, etc.)
        $verifiedAt = $request->session()->get('dashboard_pin_verified_at')
            ?? $request->session()->get('income_pin_verified_at');

        if (! $verifiedAt) {
            $request->session()->put('dashboard_pin_verified_at', now());
            $request->session()->put('income_pin_verified_at', now());

            return true;
        }

        if (! $verifiedAt instanceof Carbon) {
            $verifiedAt = Carbon::parse($verifiedAt);
        }

        if (abs(now()->diffInSeconds($verifiedAt)) >= $timeoutSeconds) {
            $request->session()->forget([
                'dashboard_pin_verified',
                'dashboard_pin_verified_at',
                'income_pin_verified',
                'income_pin_verified_at',
            ]);

            return false;
        }

        return true;
    }

    /**
     * Export income & profit report as PDF.
     */
    public function export(Request $request)
    {
        // Date filters
        $dateFrom = $request->date_from ?: now()->startOfMonth()->toDateString();
        $dateTo = $request->date_to ?: now()->endOfMonth()->toDateString();

        // Get all sales orders for the period (no pagination)
        $salesQuery = SalesOrder::with(['customer', 'warehouse', 'items', 'payments'])
            ->where('status', SalesOrder::STATUS_COMPLETED)
            ->when($request->search, function ($q, $search) {
                return $q->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            })
            ->when($request->warehouse_id, fn ($q, $id) => $q->where('warehouse_id', $id))
            ->when($request->customer_id, fn ($q, $id) => $q->where('customer_id', $id))
            ->whereBetween('order_date', [$dateFrom, $dateTo])
            ->orderBy('order_date', 'desc')
            ->orderBy('id', 'desc');

        $salesOrders = $salesQuery->get();

        // Calculate statistics (same as index)
        $exportStatsQuery = SalesOrder::query()->where('status', SalesOrder::STATUS_COMPLETED)
            ->when($request->warehouse_id, fn ($q, $id) => $q->where('warehouse_id', $id))
            ->when($request->customer_id, fn ($q, $id) => $q->where('customer_id', $id))
            ->whereBetween('order_date', [$dateFrom, $dateTo]);

        $salesStats = (clone $exportStatsQuery)
            ->select(
                app('db')->raw(SalesRevenueService::grossSalesRevenueSumSql().' as total_revenue'),
                app('db')->raw(SalesRevenueService::realizedRevenueSumSql().' as collected_revenue'),
                app('db')->raw('COUNT(*) as total_orders')
            )
            ->first();

        $profitData = app('db')->table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->when($request->warehouse_id, function ($q, $id) {
                return $q->where('sales_orders.warehouse_id', $id);
            })
            ->when($request->customer_id, function ($q, $id) {
                return $q->where('sales_orders.customer_id', $id);
            })
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->select(
                app('db')->raw(SalesRevenueService::realizedCogsSumSql().' as total_cogs')
            )
            ->first();

        $totalRevenue = $salesStats->total_revenue ?? 0;
        $collectedRevenue = $salesStats->collected_revenue ?? 0;
        $totalCOGS = $profitData->total_cogs ?? 0;
        $totalProfit = $collectedRevenue - $totalCOGS;
        $profitMargin = $collectedRevenue > 0
            ? (($totalProfit / $collectedRevenue) * 100)
            : 0;

        // Get expenses for the same period (filter by warehouse if provided)
        $expensesQuery = Expense::whereBetween('expense_date', [$dateFrom, $dateTo]);
        if ($request->warehouse_id) {
            $expensesQuery->where('warehouse_id', $request->warehouse_id);
        }
        $expenses = $expensesQuery->sum('amount');

        // Query Payment Differences (Settlement shortfalls)
        $periodPaymentDiffQuery = Payment::query()
            ->where('status', 'completed')
            ->where('settlement_adjustment', '>', 0)
            ->whereBetween(DB::raw('DATE(COALESCE(paid_at, created_at))'), [$dateFrom, $dateTo]);
        if ($request->warehouse_id) {
            $periodPaymentDiffQuery->whereHas('salesOrder', fn ($q) => $q->where('warehouse_id', $request->warehouse_id));
        }
        if ($request->customer_id) {
            $periodPaymentDiffQuery->whereHas('salesOrder', fn ($q) => $q->where('customer_id', $request->customer_id));
        }
        $periodPaymentDiff = (float) $periodPaymentDiffQuery->sum('settlement_adjustment');

        $netProfit = round($totalProfit - $expenses - $periodPaymentDiff, 2);
        $netProfitMargin = $collectedRevenue > 0 ? (($netProfit / $collectedRevenue) * 100) : 0;

        // Get capital amounts for the period
        $capitalAmounts = CapitalAmount::whereBetween('capital_date', [$dateFrom, $dateTo])->sum('amount');

        // Get filter names
        $warehouseName = null;
        $customerName = null;
        if ($request->warehouse_id) {
            $warehouse = Warehouse::query()->find($request->warehouse_id);
            $warehouseName = $warehouse ? $warehouse->name : null;
        }
        if ($request->customer_id) {
            $customer = Customer::query()->find($request->customer_id);
            $customerName = $customer ? $customer->name : null;
        }

        $filters = [
            'search' => $request->search,
            'warehouse_id' => $request->warehouse_id,
            'warehouse_name' => $warehouseName,
            'customer_id' => $request->customer_id,
            'customer_name' => $customerName,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];

        $storeCurrency = Setting::getValue('store_currency', 'BDT');
        $fileName = 'Income_Profit_Report_'.date('Y-m-d').'.pdf';

        $pinVerified = $this->resolvePinVerification($request);

        $pdf = Pdf::loadView('accounting.income.export', compact(
            'salesOrders',
            'filters',
            'totalRevenue',
            'totalCOGS',
            'totalProfit',
            'profitMargin',
            'expenses',
            'periodPaymentDiff',
            'netProfit',
            'netProfitMargin',
            'capitalAmounts',
            'storeCurrency',
            'pinVerified'
        ));

        return $pdf->download($fileName);
    }
}
