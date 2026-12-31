<?php

declare(strict_types=1);

namespace App\Modules\Reports\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Actions\GetDueTransactionsAction;
use App\Modules\Accounting\Models\CashRegisterSession;
use App\Modules\Accounting\Models\ManagerPinOverride;
use App\Modules\Banking\Models\Bank;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Models\CustomerDueTransaction;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Product\Actions\DeleteProductAction;
use App\Modules\Product\Models\Category;
use App\Modules\Product\Models\Product;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\PurchaseOrderPayment;
use App\Modules\Purchase\Models\Supplier;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\PaymentGateway;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderRefund;
use App\Modules\Sales\Models\SalesReturnRefund;
use App\Modules\Sales\Services\ProfitCalculationService;
use App\Modules\Sales\Services\SalesRevenueService;
use App\Modules\Settings\Models\Setting;
use App\Modules\Settings\Services\ManagerPinService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class ViewController extends Controller
{
    /**
     * Dashboard view.
     */
    public function dashboard(Request $request, ProfitCalculationService $profitCalculationService)
    {
        $lockTimeout = (int) Setting::getValue('manager_pin_lock_timeout', 15);
        $pinVerified = $lockTimeout === -2 || $request->session()->get('dashboard_pin_verified', false);

        if ($pinVerified && $lockTimeout >= 0) {
            $request->session()->forget(['dashboard_pin_verified', 'dashboard_pin_verified_at']);
        }
        // Today's stats
        $today = now()->startOfDay();
        $thisMonth = now()->startOfMonth();

        // Basic counts (combining entity aggregates to minimize individual queries)
        $productCounts = Product::selectRaw('COUNT(*) as total, COUNT(CASE WHEN track_inventory = true AND min_stock_level IS NOT NULL AND stock_quantity <= min_stock_level THEN 1 END) as low_stock')->first();
        $salesOrderCounts = SalesOrder::selectRaw("COUNT(*) as total, COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending")->first();

        $stats = [
            'products' => (int) ($productCounts->total ?? 0),
            'customers' => Customer::count(),
            'suppliers' => Supplier::count(),
            'warehouses' => Warehouse::count(),
            'sales_orders' => (int) ($salesOrderCounts->total ?? 0),
            'purchase_orders' => PurchaseOrder::count(),
            'low_stock_products' => (int) ($productCounts->low_stock ?? 0),
            'pending_orders' => (int) ($salesOrderCounts->pending ?? 0),
        ];

        // Today's sales (single aggregate query to avoid model hydration)
        $todaySalesAgg = SalesOrder::whereDate('order_date', today())
            ->where('status', SalesOrder::STATUS_COMPLETED)
            ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(total_amount), 0) as total_revenue')
            ->first();

        $stats['today_sales'] = (int) ($todaySalesAgg->total_count ?? 0);
        $stats['today_revenue'] = (float) ($todaySalesAgg->total_revenue ?? 0);
        $stats['today_transactions'] = (int) ($todaySalesAgg->total_count ?? 0);

        // Today's profit (aligned with Today's Profit Report gross profit)
        $todayProfitSummary = $profitCalculationService->calculateSummary([
            'period' => 'daily',
            'date_from' => now()->format('Y-m-d'),
            'date_to' => now()->format('Y-m-d'),
            'only_gross_profit' => true,
        ]);

        $stats['today_profit'] = (float) $todayProfitSummary->grossProfit;

        // Today's refunds (actual cash/bank payouts, combined into single query)
        if (Schema::hasTable('sales_return_refunds')) {
            $todayRefundsAgg = SalesReturnRefund::where('status', 'completed')
                ->whereDate('processed_at', today())
                ->selectRaw("COUNT(*) as total_count, COALESCE(SUM(CASE WHEN payment_method IN ('cash', 'bank', 'mobile_wallet') THEN amount ELSE 0 END), 0) as total_amount")
                ->first();
            $stats['today_refunds_amount'] = (float) ($todayRefundsAgg->total_amount ?? 0);
            $stats['today_refunds_count'] = (int) ($todayRefundsAgg->total_count ?? 0);
        } else {
            $todayRefunds = SalesOrder::whereDate('order_date', today())
                ->where('status', 'refunded')
                ->get();
            $stats['today_refunds_count'] = $todayRefunds->count();
            $stats['today_refunds_amount'] = (float) $todayRefunds->sum(fn ($o) => min((float) $o->total_amount, (float) $o->paid_amount));
        }

        // This month's stats (single aggregate query to avoid model hydration)
        $monthSalesAgg = SalesOrder::where('status', SalesOrder::STATUS_COMPLETED)
            ->where('order_date', '>=', $thisMonth)
            ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(total_amount), 0) as total_revenue')
            ->first();

        $stats['month_revenue'] = (float) ($monthSalesAgg->total_revenue ?? 0);
        $stats['month_transactions'] = (int) ($monthSalesAgg->total_count ?? 0);

        // Month profit (collected payments minus proportional COGS)
        $monthProfitData = DB::table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->where('sales_orders.status', 'completed')
            ->where('sales_orders.order_date', '>=', $thisMonth)
            ->select(
                DB::raw(SalesRevenueService::realizedRevenueSumSql().' as collected_revenue'),
                DB::raw(SalesRevenueService::realizedCogsSumSql().' as total_cogs')
            )
            ->first();

        $stats['month_profit'] = ((float) ($monthProfitData->collected_revenue ?? 0)) - ((float) ($monthProfitData->total_cogs ?? 0));

        // Month refunds (actual cash/bank payouts, combined into single query)
        if (Schema::hasTable('sales_return_refunds')) {
            $monthRefundsAgg = SalesReturnRefund::where('status', 'completed')
                ->where('processed_at', '>=', $thisMonth)
                ->selectRaw("COUNT(*) as total_count, COALESCE(SUM(CASE WHEN payment_method IN ('cash', 'bank', 'mobile_wallet') THEN amount ELSE 0 END), 0) as total_amount")
                ->first();
            $stats['month_refunds_amount'] = (float) ($monthRefundsAgg->total_amount ?? 0);
            $stats['month_refunds_count'] = (int) ($monthRefundsAgg->total_count ?? 0);
        } else {
            $monthRefunds = SalesOrder::where('status', 'refunded')
                ->where('order_date', '>=', $thisMonth)
                ->get();
            $stats['month_refunds_count'] = $monthRefunds->count();
            $stats['month_refunds_amount'] = (float) $monthRefunds->sum(fn ($o) => min((float) $o->total_amount, (float) $o->paid_amount));
        }

        // Top-selling items (this month)
        $topSellingItems = DB::table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->where('sales_orders.status', 'completed')
            ->where('sales_orders.order_date', '>=', $thisMonth)
            ->select(
                'products.id',
                'products.name',
                'products.sku',
                'products.image',
                DB::raw('SUM(sales_order_items.quantity) as total_quantity'),
                DB::raw(SalesRevenueService::grossLineRevenueSumSql().' as total_revenue'),
                DB::raw(SalesRevenueService::realizedLineRevenueSumSql().' as collected_revenue'),
                DB::raw(SalesRevenueService::realizedLineProfitSumSql().' as total_profit')
            )
            ->groupBy('products.id', 'products.name', 'products.sku', 'products.image')
            ->orderBy('total_quantity', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($item) {
                $profit = (float) ($item->total_profit ?? 0);
                $collectedRevenue = (float) ($item->collected_revenue ?? 0);
                $margin = $collectedRevenue > 0
                    ? (($profit / $collectedRevenue) * 100)
                    : 0;

                return (object) [
                    'id' => $item->id,
                    'name' => $item->name,
                    'sku' => $item->sku,
                    'image' => $item->image,
                    'total_quantity' => (float) $item->total_quantity,
                    'total_revenue' => (float) $item->total_revenue,
                    'total_cogs' => (float) ($item->collected_revenue ?? 0) - $profit,
                    'total_profit' => round($profit, 2),
                    'profit_margin' => round($margin, 2),
                ];
            });

        // Multi-store performance comparison (pre-grouped queries to eliminate N+1)
        $warehousesSalesGrouped = SalesOrder::where('status', SalesOrder::STATUS_COMPLETED)
            ->where('order_date', '>=', $thisMonth)
            ->groupBy('warehouse_id')
            ->select(
                'warehouse_id',
                DB::raw(SalesRevenueService::grossSalesRevenueSumSql().' as total_sales'),
                DB::raw('COUNT(*) as total_orders')
            )
            ->get()
            ->keyBy('warehouse_id');

        $warehousesProfitGrouped = DB::table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->where('sales_orders.order_date', '>=', $thisMonth)
            ->groupBy('sales_orders.warehouse_id')
            ->select(
                'sales_orders.warehouse_id',
                DB::raw(SalesRevenueService::realizedRevenueSumSql().' as collected_revenue'),
                DB::raw(SalesRevenueService::realizedCogsSumSql().' as total_cogs')
            )
            ->get()
            ->keyBy('warehouse_id');

        $todayWarehouseSalesGrouped = SalesOrder::where('status', SalesOrder::STATUS_COMPLETED)
            ->whereDate('order_date', today())
            ->groupBy('warehouse_id')
            ->select('warehouse_id', DB::raw('COALESCE(SUM(total_amount), 0) as total_today_sales'))
            ->get()
            ->keyBy('warehouse_id');

        $storePerformance = Warehouse::where('is_active', true)
            ->get()
            ->map(function ($warehouse) use ($warehousesSalesGrouped, $warehousesProfitGrouped, $todayWarehouseSalesGrouped) {
                $warehouseSales = $warehousesSalesGrouped->get($warehouse->id);
                $warehouseProfit = $warehousesProfitGrouped->get($warehouse->id);
                $todayWarehouseSales = (float) ($todayWarehouseSalesGrouped->get($warehouse->id)->total_today_sales ?? 0);

                $warehouseRevenue = (float) ($warehouseSales->total_sales ?? 0);
                $collectedRevenue = (float) ($warehouseProfit->collected_revenue ?? 0);
                $totalCogs = (float) ($warehouseProfit->total_cogs ?? 0);
                $warehouseProfitAmount = $collectedRevenue - $totalCogs;
                $warehouseProfitMargin = $collectedRevenue > 0
                    ? (($warehouseProfitAmount / $collectedRevenue) * 100)
                    : 0;

                return (object) [
                    'id' => $warehouse->id,
                    'name' => $warehouse->name,
                    'code' => $warehouse->code,
                    'sales' => round($warehouseRevenue, 2),
                    'orders' => (int) ($warehouseSales->total_orders ?? 0),
                    'profit' => round($warehouseProfitAmount, 2),
                    'profit_margin' => round($warehouseProfitMargin, 2),
                    'today_sales' => round($todayWarehouseSales, 2),
                ];
            })
            ->sortByDesc('sales')
            ->values();

        // Live cash register status
        $cashRegisterStatus = ['open_sessions' => collect(), 'total_open_sessions' => 0];
        if (Schema::hasTable('cash_register_sessions')) {
            $openSessions = DB::table('cash_register_sessions')
                ->join('warehouses', 'cash_register_sessions.warehouse_id', '=', 'warehouses.id')
                ->join('users', 'cash_register_sessions.user_id', '=', 'users.id')
                ->where('cash_register_sessions.status', 'open')
                ->select(
                    'cash_register_sessions.id',
                    'cash_register_sessions.session_number',
                    'cash_register_sessions.opening_cash',
                    'cash_register_sessions.opened_at',
                    'warehouses.id as warehouse_id',
                    'warehouses.name as warehouse_name',
                    'users.name as user_name',
                    DB::raw("(SELECT COALESCE(SUM(paid_amount), 0) FROM sales_orders 
                        WHERE sales_orders.warehouse_id = warehouses.id 
                        AND sales_orders.payment_method = 'cash'
                        AND sales_orders.status = 'completed'
                        AND sales_orders.created_at >= cash_register_sessions.opened_at) as cash_sales")
                )
                ->get()
                ->map(function ($session) {
                    $openingCash = (float) ($session->opening_cash ?? 0);
                    $cashSales = (float) ($session->cash_sales ?? 0);
                    $expectedCash = $openingCash + $cashSales;
                    $openedAt = Carbon::parse($session->opened_at);

                    return (object) [
                        'session_id' => $session->id,
                        'session_number' => $session->session_number ?? 'N/A',
                        'warehouse_id' => $session->warehouse_id,
                        'warehouse_name' => $session->warehouse_name,
                        'user_name' => $session->user_name,
                        'opening_cash' => round($openingCash, 2),
                        'cash_sales' => round($cashSales, 2),
                        'expected_cash' => round($expectedCash, 2),
                        'opened_at' => $session->opened_at,
                        'duration' => $openedAt->diffForHumans(now(), true),
                    ];
                });

            $cashRegisterStatus = [
                'open_sessions' => $openSessions,
                'total_open_sessions' => $openSessions->count(),
            ];
        }

        $recentSales = SalesOrder::with(['customer:id,name', 'warehouse:id,name'])
            ->select(['id', 'order_number', 'customer_id', 'warehouse_id', 'total_amount', 'status', 'created_at'])
            ->latest('id')
            ->paginate(10, ['*'], 'sales_page')
            ->withQueryString()
            ->fragment('recent-sales-orders');

        $recentPurchases = PurchaseOrder::with(['supplier:id,name', 'warehouse:id,name'])
            ->select(['id', 'po_number', 'supplier_id', 'warehouse_id', 'total_amount', 'status', 'created_at'])
            ->latest('id')
            ->paginate(10, ['*'], 'purchases_page')
            ->withQueryString()
            ->fragment('recent-purchase-orders');

        // Low-stock products (track_inventory, stock_quantity <= min_stock_level)
        $lowStockProducts = Product::where('track_inventory', true)
            ->whereNotNull('min_stock_level')
            ->whereColumn('stock_quantity', '<=', 'min_stock_level')
            ->orderByRaw('(stock_quantity - min_stock_level) ASC') // Most critical first
            ->paginate(10, ['id', 'name', 'sku', 'stock_quantity', 'min_stock_level', 'unit'], 'low_stock_page')
            ->withQueryString()
            ->fragment('low-stock-alerts');

        $storeTimezone = tenant() ? Setting::getValue('timezone', config('app.timezone')) : config('app.timezone');
        $dashboardDate = Carbon::now($storeTimezone)->format('l, F j, Y');
        $dashboardTime = Carbon::now($storeTimezone)->format('h:i A');

        return view('dashboard', compact('stats', 'recentSales', 'recentPurchases', 'topSellingItems', 'lowStockProducts', 'storePerformance', 'cashRegisterStatus', 'pinVerified', 'dashboardDate', 'dashboardTime'));
    }

    /**
     * Verify PIN for dashboard financial data viewing.
     */
    public function verifyDashboardPin(Request $request)
    {
        $validated = $request->validate([
            'pin' => 'required|string|min:4|max:8',
        ]);

        $managerPinService = app(ManagerPinService::class);

        if ($managerPinService->verifyPin($validated['pin'])) {
            $request->session()->put('dashboard_pin_verified', true);
            $request->session()->put('dashboard_pin_verified_at', now());
            $managerPinService->logOverride(ManagerPinOverride::ACTION_VIEW_DASHBOARD, null, null, null, null, $validated['pin'], 'View dashboard financial data');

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

    public function clearDashboardPin(Request $request)
    {
        $request->session()->forget(['dashboard_pin_verified', 'dashboard_pin_verified_at']);

        return back();
    }

    /**
     * Due transactions page: outstanding dues plus collected/paid summary for the selected period.
     */
    public function dueTransactions(Request $request)
    {
        $action = app(GetDueTransactionsAction::class);
        $data = $action->run($request);

        return view('due-transactions.index', $data);
    }

    /**
     * @return array{0: ?string, 1: ?string, 2: string}
     */
    protected function resolveDueTransactionDateRange(Request $request): array
    {
        $period = $request->get('period', 'all');
        $timezone = Setting::getValue('timezone', config('app.timezone'));
        $now = Carbon::now($timezone);

        return match ($period) {
            'today' => [$now->toDateString(), $now->toDateString(), 'today'],
            'this_week' => [$now->copy()->startOfWeek()->toDateString(), $now->copy()->endOfWeek()->toDateString(), 'this_week'],
            'this_month' => [$now->copy()->startOfMonth()->toDateString(), $now->copy()->endOfMonth()->toDateString(), 'this_month'],
            'custom' => [
                $request->filled('date_from') ? $request->get('date_from') : null,
                $request->filled('date_to') ? $request->get('date_to') : null,
                'custom',
            ],
            default => [null, null, 'all'],
        };
    }

    protected function dueTransactionPeriodLabel(string $period, ?string $dateFrom, ?string $dateTo): string
    {
        return match ($period) {
            'today' => 'Today',
            'this_week' => 'This Week',
            'this_month' => 'This Month',
            'custom' => ($dateFrom && $dateTo)
                ? Carbon::parse($dateFrom)->format('M j, Y').' – '.Carbon::parse($dateTo)->format('M j, Y')
                : 'Custom Range',
            default => 'All Time',
        };
    }

    protected function storeTimezone(): string
    {
        return Setting::getValue('timezone', config('app.timezone'));
    }

    protected function applyDueTransactionDateFilter($query, string $column, ?string $dateFrom, ?string $dateTo): void
    {
        $tz = $this->storeTimezone();

        if ($dateFrom) {
            $query->where($column, '>=', Carbon::parse($dateFrom, $tz)->startOfDay());
        }
        if ($dateTo) {
            $query->where($column, '<=', Carbon::parse($dateTo, $tz)->endOfDay());
        }
    }

    protected function applyDueTransactionPaymentDateFilter($query, string $paidAtColumn, string $createdAtColumn, ?string $dateFrom, ?string $dateTo): void
    {
        $tz = $this->storeTimezone();

        if ($dateFrom) {
            $query->whereRaw(
                "COALESCE({$paidAtColumn}, {$createdAtColumn}) >= ?",
                [Carbon::parse($dateFrom, $tz)->startOfDay()->format('Y-m-d H:i:s')]
            );
        }
        if ($dateTo) {
            $query->whereRaw(
                "COALESCE({$paidAtColumn}, {$createdAtColumn}) <= ?",
                [Carbon::parse($dateTo, $tz)->endOfDay()->format('Y-m-d H:i:s')]
            );
        }
    }

    /**
     * Payments that represent collecting customer due (not the initial full cash checkout payment).
     */
    protected function applySalesDueCollectionPaymentScope($query, string $paymentsAlias = 'payments'): void
    {
        $query->where(function ($q) use ($paymentsAlias) {
            $p = $paymentsAlias;

            $q->whereRaw("(
                SELECT COUNT(*) FROM payments AS earlier
                WHERE earlier.sales_order_id = {$p}.sales_order_id
                AND earlier.id < {$p}.id
            ) > 0")
                ->orWhereRaw("{$p}.amount < (
                    SELECT total_amount FROM sales_orders
                    WHERE sales_orders.id = {$p}.sales_order_id
                )")
                ->orWhereExists(function ($sub) use ($p) {
                    $sub->select(DB::raw('1'))
                        ->from('sales_orders as so')
                        ->whereColumn('so.id', "{$p}.sales_order_id")
                        ->whereIn('so.payment_method', ['credit', 'due', 'mixed']);
                })
                ->orWhereRaw("EXISTS (
                    SELECT 1 FROM sales_orders so
                    WHERE so.id = {$p}.sales_order_id
                    AND {$p}.created_at > so.created_at + INTERVAL '5 seconds'
                )");
        });
    }

    protected function salesDueCollectionBaseQuery(?string $dateFrom, ?string $dateTo)
    {
        $query = Payment::query()
            ->where('status', Payment::STATUS_COMPLETED);

        $this->applySalesDueCollectionPaymentScope($query);

        $this->applyDueTransactionPaymentDateFilter($query, 'payments.paid_at', 'payments.created_at', $dateFrom, $dateTo);

        return $query;
    }

    protected function sumSalesDueCollections(?string $dateFrom, ?string $dateTo): float
    {
        $customerQuery = CustomerDueTransaction::query()
            ->where('type', CustomerDueTransaction::TYPE_PAYMENT);
        $this->applyDueTransactionDateFilter($customerQuery, 'created_at', $dateFrom, $dateTo);
        $customerDue = (float) $customerQuery->sum('amount');

        $orderDue = (float) $this->salesDueCollectionBaseQuery($dateFrom, $dateTo)->sum('amount');

        return $customerDue + $orderDue;
    }

    protected function countSalesDueCollections(?string $dateFrom, ?string $dateTo): int
    {
        $customerQuery = CustomerDueTransaction::query()
            ->where('type', CustomerDueTransaction::TYPE_PAYMENT);
        $this->applyDueTransactionDateFilter($customerQuery, 'created_at', $dateFrom, $dateTo);
        $customerCount = (int) $customerQuery->count();

        $orderCount = (int) $this->salesDueCollectionBaseQuery($dateFrom, $dateTo)->count();

        return $customerCount + $orderCount;
    }

    protected function purchaseDuePaymentBaseQuery(?string $dateFrom, ?string $dateTo)
    {
        $query = PurchaseOrderPayment::query()
            ->where('status', PurchaseOrderPayment::STATUS_COMPLETED);

        $this->applyDueTransactionPaymentDateFilter($query, 'paid_at', 'created_at', $dateFrom, $dateTo);

        return $query;
    }

    protected function sumPurchaseDuePayments(?string $dateFrom, ?string $dateTo): float
    {
        return (float) $this->purchaseDuePaymentBaseQuery($dateFrom, $dateTo)->sum('amount');
    }

    protected function countPurchaseDuePayments(?string $dateFrom, ?string $dateTo): int
    {
        return (int) $this->purchaseDuePaymentBaseQuery($dateFrom, $dateTo)->count();
    }

    protected function paginateSalesDueCollections(?string $dateFrom, ?string $dateTo): LengthAwarePaginator
    {
        $tenantId = tenant('id');
        $perPage = 25;
        $pageName = 'sales_col_page';
        $currentPage = max(1, (int) request()->input($pageName, 1));

        $payments = DB::table('payments as p')
            ->where('p.tenant_id', $tenantId)
            ->where('p.status', Payment::STATUS_COMPLETED);

        $this->applySalesDueCollectionPaymentScope($payments, 'p');

        $this->applyDueTransactionPaymentDateFilter($payments, 'p.paid_at', 'p.created_at', $dateFrom, $dateTo);

        $payments->selectRaw(
            "'order_payment' as source, p.id as record_id, COALESCE(p.paid_at, p.created_at) as trans_at, p.amount, p.sales_order_id, NULL as customer_id, COALESCE(p.payment_number, CONCAT('PAY-', p.id)) as reference"
        );

        $customerDue = DB::table('customer_due_transactions as cdt')
            ->where('cdt.tenant_id', $tenantId)
            ->where('cdt.type', CustomerDueTransaction::TYPE_PAYMENT);

        $this->applyDueTransactionDateFilter($customerDue, 'cdt.created_at', $dateFrom, $dateTo);

        $customerDue->selectRaw(
            "'customer_due' as source, cdt.id as record_id, cdt.created_at as trans_at, cdt.amount, NULL as sales_order_id, cdt.customer_id, CONCAT('DUE-PAY-', cdt.id) as reference"
        );

        $union = $payments->unionAll($customerDue);
        $total = (int) DB::query()->fromSub($union, 'due_collections')->count();

        $items = DB::query()->fromSub($union, 'due_collections')
            ->orderByDesc('trans_at')
            ->offset(($currentPage - 1) * $perPage)
            ->limit($perPage)
            ->get();

        $orderIds = $items->pluck('sales_order_id')->filter()->unique()->values();
        $customerIds = $items->pluck('customer_id')->filter()->unique()->values();

        $orders = $orderIds->isNotEmpty()
            ? SalesOrder::with('customer')->whereIn('id', $orderIds)->get()->keyBy('id')
            : collect();
        $customers = $customerIds->isNotEmpty()
            ? Customer::whereIn('id', $customerIds)->get()->keyBy('id')
            : collect();

        $rows = $items->map(function ($row) use ($orders, $customers) {
            if ($row->source === 'order_payment') {
                $order = $orders->get($row->sales_order_id);

                return (object) [
                    'reference' => $row->reference,
                    'party_name' => $order?->customer?->name ?? '—',
                    'date' => Carbon::parse($row->trans_at),
                    'total' => $order?->total_amount,
                    'amount' => (float) $row->amount,
                    'view_url' => $order ? route('sales-orders.show', $order) : null,
                ];
            }

            $customer = $customers->get($row->customer_id);

            return (object) [
                'reference' => $row->reference,
                'party_name' => $customer?->name ?? '—',
                'date' => Carbon::parse($row->trans_at),
                'total' => null,
                'amount' => (float) $row->amount,
                'view_url' => $customer ? route('customers.show', $customer) : null,
            ];
        });

        return new LengthAwarePaginator(
            $rows,
            $total,
            $perPage,
            $currentPage,
            ['pageName' => $pageName, 'path' => request()->url(), 'query' => request()->query()]
        );
    }

    /**
     * View all products.
     */
    public function products(Request $request)
    {
        $query = Product::with('category')
            ->when($request->search, function ($q, $search) {
                return $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%");
            })
            ->when($request->category_id, fn ($q, $id) => $q->where('category_id', $id))
            ->when($request->is_active !== null, fn ($q, $active) => $q->where('is_active', $active));

        $products = $query->paginate(20);
        $categories = Category::where('is_active', true)->get();

        return view('products.index', compact('products', 'categories'));
    }

    /**
     * Show the form for creating a new product.
     */
    public function createProduct()
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get();

        return view('products.create', compact('categories'));
    }

    /**
     * Store a newly created product.
     */
    public function storeProduct(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'nullable|exists:categories,id',
            'name' => 'required|string|max:255',
            'sku' => 'required|string|max:255|unique:products,sku',
            'barcode' => 'nullable|string|max:255|unique:products,barcode',
            'description' => 'nullable|string',
            'cost_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'unit' => 'nullable|string|max:50',
            'stock_quantity' => 'nullable|numeric|min:0|max:'.config('app.max_quantity_per_add', 1000),
            'min_stock_level' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
            'track_inventory' => 'boolean',
            'inventory_method' => ['nullable', Rule::in(['fifo', 'lifo', 'average'])],
        ]);

        Product::create($validated);

        return redirect()->route('products.index')->with('success', 'Product created successfully!');
    }

    /**
     * Show the form for editing a product.
     */
    public function editProduct($id)
    {
        $product = Product::findOrFail($id);
        $categories = Category::where('is_active', true)->orderBy('name')->get();

        return view('products.edit', compact('product', 'categories'));
    }

    /**
     * Update the specified product.
     */
    public function updateProduct(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'category_id' => 'nullable|exists:categories,id',
            'name' => 'required|string|max:255',
            'sku' => ['required', 'string', 'max:255', Rule::unique('products')->ignore($product->id)],
            'barcode' => ['nullable', 'string', 'max:255', Rule::unique('products')->ignore($product->id)],
            'description' => 'nullable|string',
            'cost_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'unit' => 'nullable|string|max:50',
            'stock_quantity' => 'nullable|numeric|min:0|max:'.config('app.max_quantity_per_add', 1000),
            'min_stock_level' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
            'track_inventory' => 'boolean',
            'inventory_method' => ['nullable', Rule::in(['fifo', 'lifo', 'average'])],
        ]);

        $product->update($validated);

        return redirect()->route('products.index')->with('success', 'Product updated successfully!');
    }

    /**
     * Remove the specified product.
     */
    public function destroyProduct($id)
    {
        $product = Product::findOrFail($id);
        $result = app(DeleteProductAction::class)->run($product);

        if (! $result['success']) {
            return redirect()->route('products.index')->with('error', $result['message']);
        }

        return redirect()->route('products.index')->with('success', $result['message']);
    }

    /**
     * View all categories.
     */
    public function categories(Request $request)
    {
        $query = Category::with('parent', 'children')
            ->when($request->search, fn ($q, $search) => $q->where('name', 'like', "%{$search}%"))
            ->when($request->parent_id !== null, fn ($q, $parentId) => $q->where('parent_id', $parentId))
            ->when($request->is_active !== null, fn ($q, $active) => $q->where('is_active', $active));

        $categories = $query->paginate(20);

        return view('categories.index', compact('categories'));
    }

    /**
     * View all customers.
     */
    public function customers(Request $request)
    {
        $query = Customer::when($request->search, function ($q, $search) {
            return $q->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%");
        })
            ->when($request->loyalty_level, fn ($q, $level) => $q->where('loyalty_level', $level))
            ->when($request->is_active !== null, fn ($q, $active) => $q->where('is_active', $active));

        $customers = $query->paginate(20);

        return view('customers.index', compact('customers'));
    }

    /**
     * View all suppliers.
     */
    public function suppliers(Request $request)
    {
        $query = Supplier::when($request->search, function ($q, $search) {
            return $q->where('name', 'like', "%{$search}%")
                ->orWhere('company_name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%");
        })
            ->when($request->is_active !== null, fn ($q, $active) => $q->where('is_active', $active));

        $suppliers = $query->paginate(20);

        return view('suppliers.index', compact('suppliers'));
    }

    /**
     * View all warehouses.
     */
    public function warehouses(Request $request)
    {
        $query = Warehouse::when($request->search, function ($q, $search) {
            return $q->where('name', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%")
                ->orWhere('address', 'like', "%{$search}%");
        })
            ->when($request->is_active !== null, fn ($q, $active) => $q->where('is_active', $active));

        $warehouses = $query->paginate(20);

        return view('warehouses.index', compact('warehouses'));
    }

    /**
     * View all sales orders.
     */
    public function salesOrders(Request $request)
    {
        $lockTimeout = (int) Setting::getValue('manager_pin_lock_timeout', 15);
        $pinVerified = $lockTimeout === -2 || $request->session()->get('sales_orders_pin_verified', false);

        // If timeout mode is reload/active timer, clear session flag after reading
        if ($pinVerified && $lockTimeout >= 0) {
            $request->session()->forget(['sales_orders_pin_verified', 'sales_orders_pin_verified_at']);
        }

        $query = SalesOrder::with(['customer', 'warehouse', 'salesperson', 'creator', 'items'])
            ->when(auth()->check() && method_exists(auth()->user(), 'canViewOwnSalesOrdersOnly') && auth()->user()->canViewOwnSalesOrdersOnly(), fn ($q) => $q->where('created_by', auth()->id()))
            ->when($request->search, function ($q, $search) {
                $term = '%'.str_replace(['%', '_'], ['\%', '\_'], mb_strtolower(trim($search), 'UTF-8')).'%';

                return $q->whereRaw('LOWER(order_number) LIKE ?', [$term])
                    ->orWhereHas('customer', fn ($sq) => $sq->whereRaw('LOWER(name) LIKE ?', [$term]));
            })
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->customer_id, fn ($q, $id) => $q->where('customer_id', $id))
            ->when($request->warehouse_id, fn ($q, $id) => $q->where('warehouse_id', $id))
            ->when($request->salesperson_id, fn ($q, $id) => $q->where('salesperson_id', $id))
            ->when($request->order_type, fn ($q, $type) => $q->where('order_type', $type))
            ->when($request->date_from, fn ($q, $date) => $q->where('order_date', '>=', $date))
            ->when($request->date_to, fn ($q, $date) => $q->where('order_date', '<=', $date))
            ->orderBy('order_date', 'desc')
            ->orderBy('id', 'desc');

        $statsQuery = SalesOrder::query()
            ->when(auth()->check() && method_exists(auth()->user(), 'canViewOwnSalesOrdersOnly') && auth()->user()->canViewOwnSalesOrdersOnly(), fn ($q) => $q->where('created_by', auth()->id()))
            ->when($request->search, function ($q, $search) {
                $term = '%'.str_replace(['%', '_'], ['\%', '\_'], mb_strtolower(trim($search), 'UTF-8')).'%';

                return $q->whereRaw('LOWER(order_number) LIKE ?', [$term])
                    ->orWhereHas('customer', fn ($sq) => $sq->whereRaw('LOWER(name) LIKE ?', [$term]));
            })
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->customer_id, fn ($q, $id) => $q->where('customer_id', $id))
            ->when($request->warehouse_id, fn ($q, $id) => $q->where('warehouse_id', $id))
            ->when($request->salesperson_id, fn ($q, $id) => $q->where('salesperson_id', $id))
            ->when($request->order_type, fn ($q, $type) => $q->where('order_type', $type))
            ->when($request->date_from, fn ($q, $date) => $q->where('order_date', '>=', $date))
            ->when($request->date_to, fn ($q, $date) => $q->where('order_date', '<=', $date));

        $stats = (clone $statsQuery)->selectRaw("
            COUNT(*) as total_orders,
            COALESCE(SUM(total_amount), 0) as total_revenue,
            COALESCE(SUM(paid_amount), 0) as total_paid,
            COALESCE(SUM(CASE WHEN status NOT IN ('voided', 'cancelled', 'refunded') THEN due_amount ELSE 0 END), 0) as total_due,
            COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_orders,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_orders,
            COUNT(CASE WHEN status = 'draft' THEN 1 END) as draft_orders,
            COUNT(CASE WHEN status = 'confirmed' THEN 1 END) as confirmed_orders,
            COUNT(CASE WHEN status = 'processing' THEN 1 END) as processing_orders,
            COUNT(CASE WHEN status = 'cancelled' THEN 1 END) as cancelled_orders,
            COUNT(CASE WHEN status = 'voided' THEN 1 END) as voided_orders,
            COUNT(CASE WHEN status = 'refunded' THEN 1 END) as refunded_orders,
            COUNT(CASE WHEN order_type = 'pos' THEN 1 END) as pos_orders,
            COUNT(CASE WHEN order_type = 'online' THEN 1 END) as online_orders,
            COUNT(CASE WHEN order_type = 'wholesale' THEN 1 END) as wholesale_orders,
            COUNT(CASE WHEN order_type = 'retail' THEN 1 END) as retail_orders
        ")->first();

        $salesOrders = $query->paginate(20);
        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();
        $salespersons = User::orderBy('name')->get();
        $banks = Bank::where('is_active', true)->orderBy('name')->get();
        $managerPinLockTimeoutSeconds = $lockTimeout;
        $storeCurrency = Setting::getValue('currency', 'BDT');

        $defaultWarehouseId = $warehouses->where('is_default', true)->first()?->id ?? $warehouses->first()?->id;
        $openCashSession = CashRegisterSession::where('status', CashRegisterSession::STATUS_OPEN)
            ->when($defaultWarehouseId, fn ($q) => $q->where('warehouse_id', $defaultWarehouseId))
            ->orderByDesc('opened_at')
            ->first();
        $currentDrawerCash = $openCashSession
            ? (float) $openCashSession->calculateExpectedCash()
            : (float) Setting::getValue('store_cash_balance', 0);

        if ($request->ajax() || $request->wantsJson()) {
            $html = view('sales-orders.partials.table', compact('salesOrders', 'pinVerified', 'storeCurrency'))->render();

            return response()->json(['html' => $html, 'url' => $request->fullUrl()]);
        }

        return view('sales-orders.index', compact('salesOrders', 'customers', 'warehouses', 'salespersons', 'banks', 'pinVerified', 'managerPinLockTimeoutSeconds', 'storeCurrency', 'stats', 'openCashSession', 'currentDrawerCash'));
    }

    /**
     * Preview sales orders list as PDF.
     */
    public function salesOrdersPreview(Request $request)
    {
        // Check if PIN is verified for preview/export
        $pinVerified = $request->session()->get('sales_orders_pdf_pin_verified', false);

        if (! $pinVerified) {
            // Store the current request parameters to redirect back after PIN verification
            $request->session()->put('sales_orders_pdf_redirect', [
                'action' => 'preview',
                'params' => $request->all(),
            ]);

            return view('sales-orders.verify-pin-pdf');
        }

        // Clear PIN verification immediately after checking (one-time use)
        $request->session()->forget(['sales_orders_pdf_pin_verified', 'sales_orders_pdf_pin_verified_at']);

        $query = SalesOrder::with(['customer', 'warehouse', 'salesperson', 'creator', 'items.product'])
            ->when(auth()->check() && method_exists(auth()->user(), 'canViewOwnSalesOrdersOnly') && auth()->user()->canViewOwnSalesOrdersOnly(), fn ($q) => $q->where('created_by', auth()->id()))
            ->when($request->search, function ($q, $search) {
                $term = '%'.str_replace(['%', '_'], ['\%', '\_'], mb_strtolower(trim($search), 'UTF-8')).'%';

                return $q->whereRaw('LOWER(order_number) LIKE ?', [$term])
                    ->orWhereHas('customer', fn ($sq) => $sq->whereRaw('LOWER(name) LIKE ?', [$term]));
            })
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->customer_id, fn ($q, $id) => $q->where('customer_id', $id))
            ->when($request->warehouse_id, fn ($q, $id) => $q->where('warehouse_id', $id))
            ->when($request->salesperson_id, fn ($q, $id) => $q->where('salesperson_id', $id))
            ->when($request->order_type, fn ($q, $type) => $q->where('order_type', $type))
            ->when($request->date_from, fn ($q, $date) => $q->where('order_date', '>=', $date))
            ->when($request->date_to, fn ($q, $date) => $q->where('order_date', '<=', $date))
            ->orderBy('order_date', 'desc')
            ->orderBy('id', 'desc');

        // Get all orders (no pagination for PDF)
        $salesOrders = $query->get();

        // Calculate summary statistics (Total Due excludes voided/cancelled/refunded — no collectible due)
        $totalOrders = $salesOrders->count();
        $totalRevenue = $salesOrders->sum('total_amount');
        $totalPaid = $salesOrders->sum('paid_amount');
        $totalDue = $salesOrders->whereNotIn('status', ['voided', 'cancelled', 'refunded'])->sum('due_amount');

        // Get customer, warehouse, and salesperson names for filters
        $customerName = null;
        $warehouseName = null;
        $salespersonName = null;
        if ($request->customer_id) {
            $customer = Customer::find($request->customer_id);
            $customerName = $customer ? $customer->name : null;
        }
        if ($request->warehouse_id) {
            $warehouse = Warehouse::find($request->warehouse_id);
            $warehouseName = $warehouse ? $warehouse->name : null;
        }
        if ($request->salesperson_id) {
            $salesperson = User::find($request->salesperson_id);
            $salespersonName = $salesperson ? $salesperson->name : null;
        }

        $filters = [
            'search' => $request->search,
            'status' => $request->status,
            'customer_id' => $request->customer_id,
            'customer_name' => $customerName,
            'warehouse_id' => $request->warehouse_id,
            'warehouse_name' => $warehouseName,
            'salesperson_id' => $request->salesperson_id,
            'salesperson_name' => $salespersonName,
            'order_type' => $request->order_type,
            'date_from' => $request->date_from,
            'date_to' => $request->date_to,
        ];

        return view('sales-orders.preview', compact('salesOrders', 'filters', 'totalOrders', 'totalRevenue', 'totalPaid', 'totalDue'));
    }

    /**
     * Export sales orders list as PDF.
     */
    public function salesOrdersExport(Request $request)
    {
        // Check if PIN is verified for preview/export
        $pinVerified = $request->session()->get('sales_orders_pdf_pin_verified', false);

        if (! $pinVerified) {
            // Store the current request parameters to redirect back after PIN verification
            $request->session()->put('sales_orders_pdf_redirect', [
                'action' => 'export',
                'params' => $request->all(),
            ]);

            return view('sales-orders.verify-pin-pdf');
        }

        // Clear PIN verification immediately after checking (one-time use)
        $request->session()->forget(['sales_orders_pdf_pin_verified', 'sales_orders_pdf_pin_verified_at']);

        $query = SalesOrder::with(['customer', 'warehouse', 'salesperson', 'creator', 'items.product'])
            ->when(auth()->check() && method_exists(auth()->user(), 'canViewOwnSalesOrdersOnly') && auth()->user()->canViewOwnSalesOrdersOnly(), fn ($q) => $q->where('created_by', auth()->id()))
            ->when($request->search, function ($q, $search) {
                $term = '%'.str_replace(['%', '_'], ['\%', '\_'], mb_strtolower(trim($search), 'UTF-8')).'%';

                return $q->whereRaw('LOWER(order_number) LIKE ?', [$term])
                    ->orWhereHas('customer', fn ($sq) => $sq->whereRaw('LOWER(name) LIKE ?', [$term]));
            })
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->customer_id, fn ($q, $id) => $q->where('customer_id', $id))
            ->when($request->warehouse_id, fn ($q, $id) => $q->where('warehouse_id', $id))
            ->when($request->salesperson_id, fn ($q, $id) => $q->where('salesperson_id', $id))
            ->when($request->order_type, fn ($q, $type) => $q->where('order_type', $type))
            ->when($request->date_from, fn ($q, $date) => $q->where('order_date', '>=', $date))
            ->when($request->date_to, fn ($q, $date) => $q->where('order_date', '<=', $date))
            ->orderBy('order_date', 'desc')
            ->orderBy('id', 'desc');

        // Get all orders (no pagination for PDF)
        $salesOrders = $query->get();

        // Calculate summary statistics (Total Due excludes voided/cancelled/refunded — no collectible due)
        $totalOrders = $salesOrders->count();
        $totalRevenue = $salesOrders->sum('total_amount');
        $totalPaid = $salesOrders->sum('paid_amount');
        $totalDue = $salesOrders->whereNotIn('status', ['voided', 'cancelled', 'refunded'])->sum('due_amount');

        // Get customer, warehouse, and salesperson names for filters
        $customerName = null;
        $warehouseName = null;
        $salespersonName = null;
        if ($request->customer_id) {
            $customer = Customer::find($request->customer_id);
            $customerName = $customer ? $customer->name : null;
        }
        if ($request->warehouse_id) {
            $warehouse = Warehouse::find($request->warehouse_id);
            $warehouseName = $warehouse ? $warehouse->name : null;
        }
        if ($request->salesperson_id) {
            $salesperson = User::find($request->salesperson_id);
            $salespersonName = $salesperson ? $salesperson->name : null;
        }

        $filters = [
            'search' => $request->search,
            'status' => $request->status,
            'customer_id' => $request->customer_id,
            'customer_name' => $customerName,
            'warehouse_id' => $request->warehouse_id,
            'warehouse_name' => $warehouseName,
            'salesperson_id' => $request->salesperson_id,
            'salesperson_name' => $salespersonName,
            'order_type' => $request->order_type,
            'date_from' => $request->date_from,
            'date_to' => $request->date_to,
        ];

        $fileName = 'Sales_Orders_'.date('Y-m-d').'.pdf';

        $pdf = Pdf::loadView('sales-orders.export', compact('salesOrders', 'filters', 'totalOrders', 'totalRevenue', 'totalPaid', 'totalDue'));

        return $pdf->download($fileName);
    }

    /**
     * Verify PIN for sales orders financial data viewing.
     */
    public function verifySalesOrdersPin(Request $request)
    {
        $validated = $request->validate([
            'pin' => 'required|string|min:4|max:8',
        ]);

        $managerPinService = app(ManagerPinService::class);

        if ($managerPinService->verifyPin($validated['pin'])) {
            $request->session()->put('sales_orders_pin_verified', true);
            $request->session()->put('sales_orders_pin_verified_at', now());
            $managerPinService->logOverride(ManagerPinOverride::ACTION_VIEW_SALES_ORDERS, null, null, null, null, $validated['pin'], 'View sales orders financial data');

            return response()->json([
                'success' => true,
                'message' => 'PIN verified successfully',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Invalid PIN',
        ], 422);
    }

    /**
     * Verify PIN for PDF preview/export.
     */
    public function verifySalesOrdersPdfPin(Request $request)
    {
        $validated = $request->validate([
            'pin' => 'required|string|min:4|max:8',
        ]);

        $managerPinService = app(ManagerPinService::class);

        if ($managerPinService->verifyPin($validated['pin'])) {
            $request->session()->put('sales_orders_pdf_pin_verified', true);
            $request->session()->put('sales_orders_pdf_pin_verified_at', now());
            $managerPinService->logOverride(ManagerPinOverride::ACTION_VIEW_PDF, null, null, null, null, $validated['pin'], 'View sales orders PDF');
            // Get redirect information
            $redirect = $request->session()->get('sales_orders_pdf_redirect', [
                'action' => 'preview',
                'params' => [],
            ]);

            // Clear redirect info
            $request->session()->forget('sales_orders_pdf_redirect');

            // Redirect to the appropriate action
            if ($redirect['action'] === 'export') {
                return redirect()->route('sales-orders.export', $redirect['params'])
                    ->with('success', 'PIN verified. Generating PDF...');
            } else {
                return redirect()->route('sales-orders.preview', $redirect['params'])
                    ->with('success', 'PIN verified.');
            }
        }

        return back()->withErrors(['pin' => 'Invalid PIN. Please try again.'])->withInput();
    }

    /**
     * View sales order details.
     */
    public function salesOrderShow($id)
    {
        $salesOrder = SalesOrder::with([
            'customer',
            'warehouse',
            'items.product',
            'coupon',
            'originalOrder',
            'returnOrders',
            'refunds.processedByUser',
            'returns.items.product',
            'returns.items.productVariant',
            'returns.refundedByUser',
            'returns.createdByUser',
            'returns.inspectedByUser',
            'payments.bank',
            'payments.processedByUser',
            'emiPlan',
            'emiInstallments.payment',
        ])->findOrFail($id);

        if (auth()->check() && ! auth()->user()->isSuperAdmin()) {
            $this->authorize('view', $salesOrder);
        }

        $banks = Bank::where('is_active', true)->orderBy('name')->get();
        $paymentGateways = PaymentGateway::where('is_active', true)->orderBy('display_name')->get();
        $hideSerialBatchField = (bool) Setting::getValue('sales_order_hide_serial_batch', false);

        $openCashSession = CashRegisterSession::where('status', CashRegisterSession::STATUS_OPEN)
            ->when($salesOrder->warehouse_id, fn ($q) => $q->where('warehouse_id', $salesOrder->warehouse_id))
            ->orderByDesc('opened_at')
            ->first();
        $currentDrawerCash = $openCashSession
            ? (float) $openCashSession->calculateExpectedCash()
            : (float) Setting::getValue('store_cash_balance', 0);

        // Compute returned serials/batches per order item (from refunds and sales returns) for display filtering
        $returnedSerialsPerItem = [];
        foreach ($salesOrder->refunds ?? [] as $refund) {
            if ($refund->refund_type !== SalesOrderRefund::TYPE_PRODUCT_RETURN || empty($refund->details)) {
                continue;
            }
            foreach ($refund->details as $line) {
                $itemId = (int) ($line['item_id'] ?? $line['sales_order_item_id'] ?? 0);
                if ($itemId > 0) {
                    $serialStr = trim((string) ($line['serial_imei'] ?? ''));
                    if ($serialStr !== '') {
                        $parts = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $serialStr))));
                        foreach ($parts as $p) {
                            $returnedSerialsPerItem[$itemId] = $returnedSerialsPerItem[$itemId] ?? [];
                            $returnedSerialsPerItem[$itemId][] = $p;
                        }
                    }
                }
            }
        }

        foreach ($salesOrder->returns ?? [] as $salesReturn) {
            foreach ($salesReturn->items ?? [] as $returnItem) {
                $itemId = (int) ($returnItem->sales_order_item_id ?? 0);
                if ($itemId > 0) {
                    $serialStr = trim((string) ($returnItem->serial_imei ?? ''));
                    if ($serialStr !== '') {
                        $parts = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $serialStr))));
                        foreach ($parts as $p) {
                            $returnedSerialsPerItem[$itemId] = $returnedSerialsPerItem[$itemId] ?? [];
                            $returnedSerialsPerItem[$itemId][] = $p;
                        }
                    }
                }
            }
        }

        return view('sales-orders.show', compact('salesOrder', 'banks', 'paymentGateways', 'hideSerialBatchField', 'returnedSerialsPerItem', 'openCashSession', 'currentDrawerCash'));
    }

    /**
     * View all purchase orders.
     */
    public function purchaseOrders(Request $request)
    {
        $query = PurchaseOrder::with(['supplier', 'warehouse'])
            ->when($request->search, function ($q, $search) {
                return $q->where('po_number', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            })
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->supplier_id, fn ($q, $id) => $q->where('supplier_id', $id))
            ->when($request->warehouse_id, fn ($q, $id) => $q->where('warehouse_id', $id))
            ->when($request->date_from, fn ($q, $date) => $q->where('order_date', '>=', $date))
            ->when($request->date_to, fn ($q, $date) => $q->where('order_date', '<=', $date))
            ->orderBy('order_date', 'desc');

        $purchaseOrders = $query->paginate(20);
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();

        return view('purchase-orders.index', compact('purchaseOrders', 'suppliers', 'warehouses'));
    }

    /**
     * View purchase order details.
     */
    public function purchaseOrderShow($id)
    {
        $purchaseOrder = PurchaseOrder::with(['supplier', 'warehouse', 'items.product'])->findOrFail($id);

        return view('purchase-orders.show', compact('purchaseOrder'));
    }

    /**
     * View stock ledger.
     */
    public function stockLedger(Request $request)
    {
        // Get ALL stock ledger entries - no filtering by order_type or reference_type
        // This includes: POS transactions, Sales Orders, Purchase Orders, Adjustments, Transfers, etc.
        $query = StockLedger::with(['product', 'warehouse', 'batch'])
            ->when($request->search, function ($q, $search) {
                $q->where(function ($query) use ($search) {
                    // Search in product name and SKU
                    $query->whereHas('product', function ($pq) use ($search) {
                        $pq->where('name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%");
                    })
                    // Search in warehouse name
                        ->orWhereHas('warehouse', function ($wq) use ($search) {
                            $wq->where('name', 'like', "%{$search}%");
                        })
                    // Search in batch number
                        ->orWhereHas('batch', function ($bq) use ($search) {
                            $bq->where('batch_number', 'like', "%{$search}%");
                        })
                    // Search in notes
                        ->orWhere('notes', 'like', "%{$search}%");

                    // Search in SalesOrder references
                    $salesOrderIds = SalesOrder::where('order_number', 'like', "%{$search}%")
                        ->orWhereHas('customer', function ($cq) use ($search) {
                            $cq->where('name', 'like', "%{$search}%");
                        })
                        ->pluck('id');

                    if ($salesOrderIds->isNotEmpty()) {
                        $query->orWhere(function ($q) use ($salesOrderIds) {
                            $q->where('reference_type', 'App\Modules\Sales\Models\SalesOrder')
                                ->whereIn('reference_id', $salesOrderIds);
                        });
                    }

                    // Search in PurchaseOrder references
                    $purchaseOrderIds = PurchaseOrder::where('po_number', 'like', "%{$search}%")
                        ->orWhereHas('supplier', function ($sq) use ($search) {
                            $sq->where('name', 'like', "%{$search}%");
                        })
                        ->pluck('id');

                    if ($purchaseOrderIds->isNotEmpty()) {
                        $query->orWhere(function ($q) use ($purchaseOrderIds) {
                            $q->where('reference_type', 'App\Modules\Purchase\Models\PurchaseOrder')
                                ->whereIn('reference_id', $purchaseOrderIds);
                        });
                    }
                });
            })
            ->when($request->product_id, fn ($q, $id) => $q->where('product_id', $id))
            ->when($request->warehouse_id, fn ($q, $id) => $q->where('warehouse_id', $id))
            ->when($request->transaction_type, fn ($q, $type) => $q->where('transaction_type', $type))
            ->when($request->date_from, fn ($q, $date) => $q->where('transaction_date', '>=', $date))
            ->when($request->date_to, fn ($q, $date) => $q->where('transaction_date', '<=', $date))
            ->when($request->reference_type, fn ($q, $type) => $q->where('reference_type', $type))
            ->orderBy('transaction_date', 'asc')
            ->orderBy('id', 'asc');

        // Get ALL stock ledger entries (no filtering by order type or reference type)
        $stockLedger = $query->paginate(20);

        // Manually load references with their relationships
        $salesOrderIds = [];
        $purchaseOrderIds = [];

        foreach ($stockLedger as $entry) {
            if ($entry->reference_type && $entry->reference_id) {
                // Handle both full namespace and short class name
                $refType = $entry->reference_type;
                // Normalize reference type for comparison
                $normalizedType = str_replace('App\\Models\\', '', $refType);

                if (str_contains($normalizedType, 'SalesOrder') || $normalizedType === 'SalesOrder') {
                    $salesOrderIds[] = $entry->reference_id;
                } elseif (str_contains($normalizedType, 'PurchaseOrder') || $normalizedType === 'PurchaseOrder') {
                    $purchaseOrderIds[] = $entry->reference_id;
                }
            }
        }

        // Load sales orders with customers (all types: POS, online, wholesale, retail)
        $salesOrders = [];
        if (! empty($salesOrderIds)) {
            try {
                $salesOrders = SalesOrder::with('customer')
                    ->whereIn('id', array_unique($salesOrderIds))
                    ->get()
                    ->keyBy('id');
            } catch (\Exception $e) {
                \Log::warning('Failed to load sales orders for stock ledger: '.$e->getMessage());
                $salesOrders = [];
            }
        }

        // Load purchase orders with suppliers
        $purchaseOrders = [];
        if (! empty($purchaseOrderIds)) {
            try {
                $purchaseOrders = PurchaseOrder::with('supplier')
                    ->whereIn('id', array_unique($purchaseOrderIds))
                    ->get()
                    ->keyBy('id');
            } catch (\Exception $e) {
                \Log::warning('Failed to load purchase orders for stock ledger: '.$e->getMessage());
                $purchaseOrders = [];
            }
        }

        // Attach references to entries
        foreach ($stockLedger as $entry) {
            if ($entry->reference_type && $entry->reference_id) {
                $refType = $entry->reference_type;
                $normalizedType = str_replace('App\\Models\\', '', $refType);

                if ((str_contains($normalizedType, 'SalesOrder') || $normalizedType === 'SalesOrder') && isset($salesOrders[$entry->reference_id])) {
                    $entry->setRelation('reference', $salesOrders[$entry->reference_id]);
                } elseif ((str_contains($normalizedType, 'PurchaseOrder') || $normalizedType === 'PurchaseOrder') && isset($purchaseOrders[$entry->reference_id])) {
                    $entry->setRelation('reference', $purchaseOrders[$entry->reference_id]);
                } elseif ($entry->reference_type === 'opening_stock' || $entry->transaction_type === 'opening_stock') {
                    $entry->setRelation('reference', $entry->product);
                }
            }
        }

        $products = Product::where('is_active', true)->orderBy('name')->get();
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();
        $hideLayoutAlerts = true; // Hide layout alerts to prevent duplicates

        return view('stock-ledger.index', compact('stockLedger', 'products', 'warehouses', 'hideLayoutAlerts'));
    }
}
