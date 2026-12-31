<?php

declare(strict_types=1);

namespace App\Modules\Reports\UI\API\Controllers;

use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Product\Models\Product;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesReturnRefund;
use App\Modules\Sales\Services\SalesRevenueService;
use App\Ship\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReportsController extends BaseController
{
    protected $stockService;

    public function __construct(StockService $stockService)
    {
        $this->stockService = $stockService;
    }

    /**
     * Get sales summary report.
     */
    public function salesSummary(Request $request)
    {
        $validated = $request->validate([
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'order_type' => 'nullable|string',
        ]);

        $query = SalesOrder::where('status', SalesOrder::STATUS_COMPLETED)
            ->when($validated['date_from'] ?? null, fn ($q, $date) => $q->where('order_date', '>=', $date))
            ->when($validated['date_to'] ?? null, fn ($q, $date) => $q->where('order_date', '<=', $date))
            ->when($validated['warehouse_id'] ?? null, fn ($q, $id) => $q->where('warehouse_id', $id))
            ->when($validated['order_type'] ?? null, fn ($q, $type) => $q->where('order_type', $type));

        $totalSales = $query->sum('total_amount');
        $totalOrders = $query->count();
        $totalItems = $query->with('items')->get()->sum(fn ($order) => $order->items->sum('quantity'));
        $averageOrderValue = $totalOrders > 0 ? $totalSales / $totalOrders : 0;

        // Sales by order type
        $salesByType = SalesOrder::where('status', SalesOrder::STATUS_COMPLETED)
            ->when($validated['date_from'] ?? null, fn ($q, $date) => $q->where('order_date', '>=', $date))
            ->when($validated['date_to'] ?? null, fn ($q, $date) => $q->where('order_date', '<=', $date))
            ->when($validated['warehouse_id'] ?? null, fn ($q, $id) => $q->where('warehouse_id', $id))
            ->select('order_type', DB::raw('SUM(total_amount) as total'), DB::raw('COUNT(*) as count'))
            ->groupBy('order_type')
            ->get();

        // Top selling products
        $topProducts = DB::table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->when($validated['date_from'] ?? null, fn ($q, $date) => $q->where('sales_orders.order_date', '>=', $date))
            ->when($validated['date_to'] ?? null, fn ($q, $date) => $q->where('sales_orders.order_date', '<=', $date))
            ->when($validated['warehouse_id'] ?? null, fn ($q, $id) => $q->where('sales_orders.warehouse_id', $id))
            ->select(
                'products.id',
                'products.name',
                'products.sku',
                DB::raw('SUM(sales_order_items.quantity) as total_quantity'),
                DB::raw('SUM(sales_order_items.total_amount) as total_revenue')
            )
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->orderBy('total_quantity', 'desc')
            ->limit(10)
            ->get();

        return $this->sendResponse([
            'summary' => [
                'total_sales' => $totalSales,
                'total_orders' => $totalOrders,
                'total_items_sold' => $totalItems,
                'average_order_value' => round($averageOrderValue, 2),
            ],
            'sales_by_type' => $salesByType,
            'top_products' => $topProducts,
        ], 'Sales summary retrieved successfully');
    }

    /**
     * Get stock report.
     */
    public function stockReport(Request $request)
    {
        $validated = $request->validate([
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'category_id' => 'nullable|exists:categories,id',
            'low_stock_only' => 'nullable|boolean',
        ]);

        $query = Product::with(['category', 'stockLedgers' => function ($q) use ($validated) {
            if ($validated['warehouse_id'] ?? null) {
                $q->where('warehouse_id', $validated['warehouse_id']);
            }
        }])
            ->when($validated['category_id'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
            ->when($validated['low_stock_only'] ?? true, function ($q) {
                $q->whereColumn('stock_quantity', '<=', 'min_stock_level')
                    ->where('track_inventory', true);
            });

        $products = $query->get()->map(function ($product) use ($validated) {
            $warehouseId = $validated['warehouse_id'] ?? null;
            $currentStock = $warehouseId
                ? $this->stockService->getCurrentStock($product, Warehouse::find($warehouseId))
                : $product->stock_quantity;

            $averageCost = $warehouseId
                ? $this->stockService->getUnitCostForQuantity($product, Warehouse::find($warehouseId), 1)
                : (float) ($product->cost_price ?? 0);

            return [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'category' => $product->category->name ?? null,
                'current_stock' => $currentStock,
                'min_stock_level' => $product->min_stock_level,
                'is_low_stock' => $currentStock <= $product->min_stock_level,
                'average_cost' => $averageCost,
                'total_value' => $currentStock * $averageCost,
            ];
        });

        $totalValue = $products->sum('total_value');
        $lowStockCount = $products->where('is_low_stock', true)->count();

        return $this->sendResponse([
            'products' => $products,
            'summary' => [
                'total_products' => $products->count(),
                'low_stock_count' => $lowStockCount,
                'total_inventory_value' => $totalValue,
            ],
        ], 'Stock report retrieved successfully');
    }

    /**
     * Get purchase summary report.
     */
    public function purchaseSummary(Request $request)
    {
        $validated = $request->validate([
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'warehouse_id' => 'nullable|exists:warehouses,id',
        ]);

        $query = PurchaseOrder::whereIn('status', [
            PurchaseOrder::STATUS_APPROVED,
            PurchaseOrder::STATUS_PARTIALLY_RECEIVED,
            PurchaseOrder::STATUS_RECEIVED,
        ])
            ->when($validated['date_from'] ?? null, fn ($q, $date) => $q->where('order_date', '>=', $date))
            ->when($validated['date_to'] ?? null, fn ($q, $date) => $q->where('order_date', '<=', $date))
            ->when($validated['supplier_id'] ?? null, fn ($q, $id) => $q->where('supplier_id', $id))
            ->when($validated['warehouse_id'] ?? null, fn ($q, $id) => $q->where('warehouse_id', $id));

        $totalPurchases = $query->sum('total_amount');
        $totalOrders = $query->count();
        $averageOrderValue = $totalOrders > 0 ? $totalPurchases / $totalOrders : 0;

        // Purchases by supplier
        $purchasesBySupplier = PurchaseOrder::whereIn('status', [
            PurchaseOrder::STATUS_APPROVED,
            PurchaseOrder::STATUS_PARTIALLY_RECEIVED,
            PurchaseOrder::STATUS_RECEIVED,
        ])
            ->when($validated['date_from'] ?? null, fn ($q, $date) => $q->where('order_date', '>=', $date))
            ->when($validated['date_to'] ?? null, fn ($q, $date) => $q->where('order_date', '<=', $date))
            ->when($validated['warehouse_id'] ?? null, fn ($q, $id) => $q->where('warehouse_id', $id))
            ->with('supplier')
            ->select('supplier_id', DB::raw('SUM(total_amount) as total'), DB::raw('COUNT(*) as count'))
            ->groupBy('supplier_id')
            ->get()
            ->map(function ($item) {
                return [
                    'supplier' => $item->supplier->name ?? 'Unknown',
                    'total' => $item->total,
                    'count' => $item->count,
                ];
            });

        return $this->sendResponse([
            'summary' => [
                'total_purchases' => $totalPurchases,
                'total_orders' => $totalOrders,
                'average_order_value' => round($averageOrderValue, 2),
            ],
            'purchases_by_supplier' => $purchasesBySupplier,
        ], 'Purchase summary retrieved successfully');
    }

    /**
     * Get dashboard statistics.
     */
    public function dashboard(Request $request)
    {
        $validated = $request->validate([
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
        ]);

        $dateFrom = $validated['date_from'] ?? now()->startOfMonth()->toDateString();
        $dateTo = $validated['date_to'] ?? now()->endOfMonth()->toDateString();

        // Sales statistics
        $salesStats = SalesOrder::where('status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('order_date', [$dateFrom, $dateTo])
            ->select(
                DB::raw('SUM(total_amount) as total_sales'),
                DB::raw('COUNT(*) as total_orders'),
                DB::raw('SUM(paid_amount) as total_paid'),
                DB::raw('SUM(due_amount) as total_due')
            )
            ->first();

        $realizedRevenue = (float) ((clone SalesOrder::where('status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('order_date', [$dateFrom, $dateTo]))
            ->selectRaw(SalesRevenueService::realizedRevenueSumSql().' as total')
            ->value('total') ?? 0);

        // Calculate profit (collected revenue - proportional COGS)
        $profitData = DB::table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->select(
                DB::raw(SalesRevenueService::realizedCogsSumSql().' as total_cogs')
            )
            ->first();

        $totalProfit = $realizedRevenue - ($profitData->total_cogs ?? 0);
        $profitMargin = $realizedRevenue > 0
            ? (($totalProfit / $realizedRevenue) * 100)
            : 0;

        // Refunds count and amount (actual cash/bank payouts, excluding unpaid orders)
        if (Schema::hasTable('sales_return_refunds')) {
            $refundStats = SalesReturnRefund::where('status', 'completed')
                ->whereBetween('processed_at', [$dateFrom, $dateTo])
                ->whereIn('payment_method', ['cash', 'bank', 'mobile_wallet'])
                ->select(
                    DB::raw('COUNT(*) as refund_count'),
                    DB::raw('COALESCE(SUM(amount), 0) as refund_amount')
                )
                ->first();
        } else {
            $refundStats = SalesOrder::where('status', SalesOrder::STATUS_REFUNDED)
                ->whereBetween('order_date', [$dateFrom, $dateTo])
                ->select(
                    DB::raw('COUNT(*) as refund_count'),
                    DB::raw('COALESCE(SUM(LEAST(total_amount, paid_amount)), 0) as refund_amount')
                )
                ->first();
        }

        // Transactions count (completed orders)
        $transactionsCount = $salesStats->total_orders ?? 0;

        // Purchase statistics
        $purchaseStats = PurchaseOrder::whereIn('status', [
            PurchaseOrder::STATUS_APPROVED,
            PurchaseOrder::STATUS_PARTIALLY_RECEIVED,
            PurchaseOrder::STATUS_RECEIVED,
        ])
            ->whereBetween('order_date', [$dateFrom, $dateTo])
            ->select(
                DB::raw('SUM(total_amount) as total_purchases'),
                DB::raw('COUNT(*) as total_orders')
            )
            ->first();

        // Stock statistics
        $stockStats = Product::where('track_inventory', true)
            ->select(
                DB::raw('SUM(stock_quantity) as total_stock'),
                DB::raw('COUNT(*) as total_products'),
                DB::raw('SUM(CASE WHEN stock_quantity <= min_stock_level THEN 1 ELSE 0 END) as low_stock_count')
            )
            ->first();

        // Today's gross sales revenue
        $todaySales = SalesOrder::where('status', SalesOrder::STATUS_COMPLETED)
            ->whereDate('order_date', today())
            ->sum('total_amount');

        // Today's orders
        $todayOrders = SalesOrder::where('status', SalesOrder::STATUS_COMPLETED)
            ->whereDate('order_date', today())
            ->count();

        // Today's profit (collected payments minus proportional COGS)
        $todayProfitData = DB::table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->whereDate('sales_orders.order_date', today())
            ->select(
                DB::raw(SalesRevenueService::realizedRevenueSumSql().' as collected_revenue'),
                DB::raw(SalesRevenueService::realizedCogsSumSql().' as total_cogs')
            )
            ->first();

        $todayProfit = ((float) ($todayProfitData->collected_revenue ?? 0)) - ((float) ($todayProfitData->total_cogs ?? 0));

        // Top-selling items
        $topSellingItems = DB::table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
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
                $collectedRevenue = (float) ($item->collected_revenue ?? 0);
                $profit = (float) ($item->total_profit ?? 0);

                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'sku' => $item->sku,
                    'image' => $item->image,
                    'total_quantity' => (float) $item->total_quantity,
                    'total_revenue' => (float) $item->total_revenue,
                    'total_cogs' => round($collectedRevenue - $profit, 2),
                    'total_profit' => $profit,
                    'profit_margin' => $collectedRevenue > 0
                        ? round((($profit / $collectedRevenue) * 100), 2)
                        : 0,
                ];
            });

        // Multi-store performance comparison
        $storePerformance = Warehouse::where('is_active', true)
            ->get()
            ->map(function ($warehouse) use ($dateFrom, $dateTo) {
                $warehouseSales = SalesOrder::where('warehouse_id', $warehouse->id)
                    ->where('status', SalesOrder::STATUS_COMPLETED)
                    ->whereBetween('order_date', [$dateFrom, $dateTo])
                    ->select(
                        DB::raw(SalesRevenueService::grossSalesRevenueSumSql().' as total_sales'),
                        DB::raw('COUNT(*) as total_orders')
                    )
                    ->first();

                $warehouseProfit = DB::table('sales_order_items')
                    ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
                    ->where('sales_orders.warehouse_id', $warehouse->id)
                    ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
                    ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
                    ->select(
                        DB::raw(SalesRevenueService::realizedRevenueSumSql().' as collected_revenue'),
                        DB::raw(SalesRevenueService::realizedCogsSumSql().' as total_cogs')
                    )
                    ->first();

                $warehouseRevenue = (float) ($warehouseSales->total_sales ?? 0);
                $warehouseCollected = (float) ($warehouseProfit->collected_revenue ?? 0);
                $warehouseProfitAmount = $warehouseCollected - (float) ($warehouseProfit->total_cogs ?? 0);
                $warehouseProfitMargin = $warehouseCollected > 0
                    ? (($warehouseProfitAmount / $warehouseCollected) * 100)
                    : 0;

                $todayWarehouseSales = SalesOrder::where('warehouse_id', $warehouse->id)
                    ->where('status', SalesOrder::STATUS_COMPLETED)
                    ->whereDate('order_date', today())
                    ->sum('total_amount');

                $todayWarehouseOrders = SalesOrder::where('warehouse_id', $warehouse->id)
                    ->where('status', SalesOrder::STATUS_COMPLETED)
                    ->whereDate('order_date', today())
                    ->count();

                return [
                    'id' => $warehouse->id,
                    'name' => $warehouse->name,
                    'code' => $warehouse->code,
                    'sales' => round((float) ($warehouseSales->total_sales ?? 0), 2),
                    'orders' => $warehouseSales->total_orders ?? 0,
                    'profit' => round((float) $warehouseProfitAmount, 2),
                    'profit_margin' => round((float) $warehouseProfitMargin, 2),
                    'today_sales' => round((float) $todayWarehouseSales, 2),
                    'today_orders' => $todayWarehouseOrders,
                ];
            })
            ->sortByDesc('sales')
            ->values();

        // Live cash register status
        $cashRegisterStatus = [];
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

                    return [
                        'session_id' => $session->id,
                        'session_number' => $session->session_number,
                        'warehouse_id' => $session->warehouse_id,
                        'warehouse_name' => $session->warehouse_name,
                        'user_name' => $session->user_name,
                        'opening_cash' => round($openingCash, 2),
                        'cash_sales' => round($cashSales, 2),
                        'expected_cash' => round($expectedCash, 2),
                        'opened_at' => $session->opened_at,
                        'duration' => now()->diffInHours($session->opened_at).'h '.now()->diffInMinutes($session->opened_at) % 60 .'m',
                    ];
                });

            $cashRegisterStatus = [
                'open_sessions' => $openSessions,
                'total_open_sessions' => $openSessions->count(),
            ];
        }

        return $this->sendResponse([
            'sales' => [
                'total_sales' => $salesStats->total_sales ?? 0,
                'total_orders' => $salesStats->total_orders ?? 0,
                'total_paid' => $salesStats->total_paid ?? 0,
                'total_due' => $salesStats->total_due ?? 0,
            ],
            'profit' => [
                'total_profit' => round((float) $totalProfit, 2),
                'profit_margin' => round((float) $profitMargin, 2),
                'total_revenue' => round((float) ($salesStats->total_sales ?? 0), 2),
                'collected_revenue' => round((float) $realizedRevenue, 2),
                'total_cogs' => round((float) ($profitData->total_cogs ?? 0), 2),
            ],
            'refunds' => [
                'count' => $refundStats->refund_count ?? 0,
                'amount' => round((float) ($refundStats->refund_amount ?? 0), 2),
            ],
            'transactions' => [
                'count' => $transactionsCount,
            ],
            'purchases' => [
                'total_purchases' => $purchaseStats->total_purchases ?? 0,
                'total_orders' => $purchaseStats->total_orders ?? 0,
            ],
            'stock' => [
                'total_stock' => $stockStats->total_stock ?? 0,
                'total_products' => $stockStats->total_products ?? 0,
                'low_stock_count' => $stockStats->low_stock_count ?? 0,
            ],
            'today' => [
                'sales' => round($todaySales, 2),
                'orders' => $todayOrders,
                'profit' => round($todayProfit, 2),
            ],
            'top_selling_items' => $topSellingItems,
            'store_performance' => $storePerformance,
            'cash_register_status' => $cashRegisterStatus,
            'period' => [
                'from' => $dateFrom,
                'to' => $dateTo,
            ],
        ], 'Dashboard statistics retrieved successfully');
    }

    /**
     * Get product performance report.
     */
    public function productPerformance(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
        ]);

        $product = Product::findOrFail($validated['product_id']);

        $query = DB::table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->where('sales_order_items.product_id', $product->id)
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->when($validated['date_from'] ?? null, fn ($q, $date) => $q->where('sales_orders.order_date', '>=', $date))
            ->when($validated['date_to'] ?? null, fn ($q, $date) => $q->where('sales_orders.order_date', '<=', $date));

        $stats = $query->select(
            DB::raw('SUM(sales_order_items.quantity) as total_quantity_sold'),
            DB::raw('SUM(sales_order_items.total_amount) as total_revenue'),
            DB::raw('AVG(sales_order_items.unit_price) as average_selling_price'),
            DB::raw('COUNT(DISTINCT sales_orders.id) as times_sold')
        )->first();

        // Stock movements
        $stockMovements = StockLedger::where('product_id', $product->id)
            ->when($validated['date_from'] ?? null, fn ($q, $date) => $q->where('transaction_date', '>=', $date))
            ->when($validated['date_to'] ?? null, fn ($q, $date) => $q->where('transaction_date', '<=', $date))
            ->orderBy('transaction_date', 'desc')
            ->limit(20)
            ->get();

        return $this->sendResponse([
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'current_stock' => $product->stock_quantity,
            ],
            'performance' => [
                'total_quantity_sold' => $stats->total_quantity_sold ?? 0,
                'total_revenue' => $stats->total_revenue ?? 0,
                'average_selling_price' => round((float) ($stats->average_selling_price ?? 0), 2),
                'times_sold' => $stats->times_sold ?? 0,
            ],
            'recent_stock_movements' => $stockMovements,
        ], 'Product performance retrieved successfully');
    }
}
