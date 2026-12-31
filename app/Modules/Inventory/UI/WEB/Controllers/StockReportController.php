<?php

namespace App\Modules\Inventory\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\Invoice;
use App\Modules\Accounting\Models\ManagerPinOverride;
use App\Modules\Crm\Models\Customer;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Product\Models\Category;
use App\Modules\Product\Models\Product;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\PurchaseOrderItem;
use App\Modules\Purchase\Models\Supplier;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderItem;
use App\Modules\Settings\Models\Setting;
use App\Modules\Settings\Services\ManagerPinService;
use App\Support\FlexibleSearch;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Query\Expression;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StockReportController extends Controller
{
    /**
     * Warehouse-wise stock report.
     */
    public function warehouseStock(Request $request)
    {
        $pinVerified = $this->resolveDashboardPinVerification($request);
        $warehouseId = $request->get('warehouse_id');
        $categoryId = $request->get('category_id');
        $productId = $request->get('product_id');
        $stockStatus = $request->get('stock_status', 'all'); // in_stock, low_stock, out_of_stock, all
        $search = $request->get('search');
        $sortBy = $request->get('sort_by', 'warehouse'); // warehouse, product, sku, stock, cost_value, retail_value, in, out
        $direction = strtolower($request->get('direction', 'asc')) === 'desc' ? 'desc' : 'asc';
        $perPage = (int) $request->get('per_page', 25);

        // Subquery 1: Latest ledger record per product & warehouse
        $latestLedgerSub = app('db')->table('stock_ledgers')
            ->select('product_id', 'warehouse_id', app('db')->raw('MAX(id) as max_ledger_id'))
            ->where('tenant_id', tenant('id'))
            ->groupBy('product_id', 'warehouse_id');

        // Subquery 2: Total in and out per product & warehouse
        $totalsSub = app('db')->table('stock_ledgers')
            ->select(
                'product_id',
                'warehouse_id',
                app('db')->raw("SUM(CASE WHEN transaction_type = 'in' THEN quantity ELSE 0 END) as total_in"),
                app('db')->raw("SUM(CASE WHEN transaction_type IN ('out', 'adjustment') THEN ABS(quantity) ELSE 0 END) as total_out")
            )
            ->where('tenant_id', tenant('id'))
            ->groupBy('product_id', 'warehouse_id');

        // Base Query joining latest subquery directly (1 row per product & warehouse)
        $baseQuery = app('db')->table('stock_ledgers as latest_sl')
            ->joinSub($latestLedgerSub, 'latest_sub', function ($join) {
                $join->on('latest_sl.id', '=', 'latest_sub.max_ledger_id');
            })
            ->join('products', 'latest_sub.product_id', '=', 'products.id')
            ->join('warehouses', 'latest_sub.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->leftJoinSub($totalsSub, 'totals_sub', function ($join) {
                $join->on('latest_sub.product_id', '=', 'totals_sub.product_id')
                    ->on('latest_sub.warehouse_id', '=', 'totals_sub.warehouse_id');
            })
            ->where('products.tenant_id', tenant('id'))
            ->whereNull('products.deleted_at')
            ->when($warehouseId, fn ($q) => $q->where('warehouses.id', $warehouseId))
            ->when($productId, fn ($q) => $q->where('products.id', $productId))
            ->when($categoryId, fn ($q) => $q->where('categories.id', $categoryId))
            ->when($stockStatus && $stockStatus !== 'all', function ($q) use ($stockStatus) {
                if ($stockStatus === 'in_stock') {
                    $q->where('latest_sl.balance_quantity', '>', 0);
                } elseif ($stockStatus === 'low_stock') {
                    $q->where('latest_sl.balance_quantity', '>', 0)
                        ->whereRaw('latest_sl.balance_quantity <= COALESCE(products.min_stock_level, 10)');
                } elseif ($stockStatus === 'out_of_stock') {
                    $q->where(function ($sub) {
                        $sub->whereNull('latest_sl.balance_quantity')
                            ->orWhere('latest_sl.balance_quantity', '<=', 0);
                    });
                }
            })
            ->when($search, function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('products.name', 'like', "%{$term}%")
                        ->orWhere('products.sku', 'like', "%{$term}%")
                        ->orWhere('products.barcode', 'like', "%{$term}%")
                        ->orWhere('warehouses.name', 'like', "%{$term}%");
                });
            });

        // Summary Calculations for full filtered dataset
        $summary = (clone $baseQuery)
            ->select(
                new Expression('COUNT(DISTINCT products.id) as total_products'),
                new Expression('COUNT(*) as total_combinations'),
                new Expression('COALESCE(SUM(latest_sl.balance_quantity), 0) as total_stock'),
                new Expression('COALESCE(SUM(totals_sub.total_in), 0) as total_inflow'),
                new Expression('COALESCE(SUM(totals_sub.total_out), 0) as total_outflow'),
                new Expression('COALESCE(SUM(COALESCE(NULLIF(latest_sl.balance_cost, 0), (latest_sl.balance_quantity * products.cost_price), 0)), 0) as total_cost_value'),
                new Expression('COALESCE(SUM(latest_sl.balance_quantity * products.selling_price), 0) as total_retail_value'),
                new Expression('SUM(CASE WHEN latest_sl.balance_quantity > 0 AND latest_sl.balance_quantity <= COALESCE(products.min_stock_level, 10) THEN 1 ELSE 0 END) as low_stock_count'),
                new Expression('SUM(CASE WHEN latest_sl.balance_quantity <= 0 OR latest_sl.balance_quantity IS NULL THEN 1 ELSE 0 END) as out_of_stock_count'),
                new Expression('SUM(CASE WHEN latest_sl.balance_quantity > 0 THEN 1 ELSE 0 END) as in_stock_count')
            )->first();

        $totalProducts = (int) ($summary->total_products ?? 0);
        $totalCombinations = (int) ($summary->total_combinations ?? 0);
        $totalStock = (float) ($summary->total_stock ?? 0);
        $totalInflow = (float) ($summary->total_inflow ?? 0);
        $totalOutflow = (float) ($summary->total_outflow ?? 0);
        $totalCostValue = (float) ($summary->total_cost_value ?? 0);
        $totalRetailValue = (float) ($summary->total_retail_value ?? 0);
        $potentialProfit = $totalRetailValue - $totalCostValue;
        $lowStockCount = (int) ($summary->low_stock_count ?? 0);
        $outOfStockCount = (int) ($summary->out_of_stock_count ?? 0);
        $inStockCount = (int) ($summary->in_stock_count ?? 0);
        $avgUnitCost = $totalStock > 0 ? ($totalCostValue / $totalStock) : 0;

        $orderCol = match ($sortBy) {
            'product' => 'products.name',
            'sku' => 'products.sku',
            'stock' => 'latest_sl.balance_quantity',
            'cost_value' => 'total_cost_value',
            'retail_value' => 'total_retail_value',
            'in' => 'totals_sub.total_in',
            'out' => 'totals_sub.total_out',
            default => 'warehouses.name',
        };

        $stockReport = (clone $baseQuery)
            ->select(
                'products.id as product_id',
                'products.name as product_name',
                'products.sku',
                'products.barcode',
                'products.cost_price',
                'products.selling_price',
                'products.min_stock_level',
                'categories.name as category_name',
                'warehouses.id as warehouse_id',
                'warehouses.name as warehouse_name',
                new Expression('COALESCE(totals_sub.total_in, 0) as total_in'),
                new Expression('COALESCE(totals_sub.total_out, 0) as total_out'),
                new Expression('COALESCE(latest_sl.balance_quantity, 0) as current_stock'),
                new Expression('COALESCE(NULLIF(latest_sl.balance_cost, 0), (COALESCE(latest_sl.balance_quantity, 0) * products.cost_price), 0) as total_cost_value'),
                new Expression('(COALESCE(latest_sl.balance_quantity, 0) * products.selling_price) as total_retail_value'),
                new Expression('CASE WHEN COALESCE(latest_sl.balance_quantity, 0) > 0 THEN (COALESCE(NULLIF(latest_sl.balance_cost, 0), (COALESCE(latest_sl.balance_quantity, 0) * products.cost_price)) / latest_sl.balance_quantity) ELSE products.cost_price END as avg_unit_cost')
            )
            ->orderBy($orderCol, $direction)
            ->orderBy('products.name', 'asc')
            ->paginate($perPage)
            ->withQueryString();

        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $categories = Category::query()->where('is_active', true)->orderBy('name')->get();
        $products = Product::query()->select('id', 'name', 'sku')->orderBy('name')->get();
        $currency = Setting::getValue('currency', 'BDT');

        return view('reports.warehouse-stock', compact(
            'stockReport',
            'warehouses',
            'categories',
            'products',
            'warehouseId',
            'categoryId',
            'productId',
            'stockStatus',
            'search',
            'sortBy',
            'direction',
            'totalProducts',
            'totalCombinations',
            'totalStock',
            'totalInflow',
            'totalOutflow',
            'totalCostValue',
            'totalRetailValue',
            'potentialProfit',
            'lowStockCount',
            'outOfStockCount',
            'inStockCount',
            'avgUnitCost',
            'currency',
            'pinVerified'
        ));
    }

    /**
     * Product report: list all products with stock, cost, selling price, valuation, and margin.
     */
    public function productReport(Request $request)
    {
        $pinVerified = $this->resolveDashboardPinVerification($request);
        $search = $request->get('search');
        $categoryId = $request->get('category_id');
        $stockStatus = $request->get('stock_status', 'all'); // in_stock, low_stock, out_of_stock, all
        $isActive = $request->get('is_active');
        $sortBy = $request->get('sort_by', 'name'); // name, sku, stock, cost, selling, cost_value, retail_value, margin
        $direction = strtolower($request->get('direction', 'asc')) === 'desc' ? 'desc' : 'asc';
        $perPage = (int) $request->get('per_page', 25);

        // Subquery: Latest stock ledger balance per product across all warehouses
        $latestLedgerSub = app('db')->table('stock_ledgers')
            ->select('product_id', 'warehouse_id', app('db')->raw('MAX(id) as max_ledger_id'))
            ->where('tenant_id', tenant('id'))
            ->groupBy('product_id', 'warehouse_id');

        $stockPerProductSub = app('db')->table('stock_ledgers as sl')
            ->joinSub($latestLedgerSub, 'latest', function ($join) {
                $join->on('sl.id', '=', 'latest.max_ledger_id');
            })
            ->select(
                'sl.product_id',
                app('db')->raw('COALESCE(SUM(sl.balance_quantity), 0) as ledger_stock'),
                app('db')->raw('COALESCE(SUM(sl.balance_cost), 0) as ledger_cost')
            )
            ->groupBy('sl.product_id');

        $baseQuery = app('db')->table('products')
            ->leftJoinSub($stockPerProductSub, 'stock_agg', function ($join) {
                $join->on('products.id', '=', 'stock_agg.product_id');
            })
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->where('products.tenant_id', tenant('id'))
            ->whereNull('products.deleted_at')
            ->when($search, function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('products.name', 'like', "%{$term}%")
                        ->orWhere('products.sku', 'like', "%{$term}%")
                        ->orWhere('products.barcode', 'like', "%{$term}%")
                        ->orWhere('categories.name', 'like', "%{$term}%");
                });
            })
            ->when($categoryId, fn ($q, $id) => $q->where('products.category_id', $id))
            ->when($isActive !== null && $isActive !== '', fn ($q) => $q->where('products.is_active', (bool) $isActive))
            ->when($stockStatus && $stockStatus !== 'all', function ($q) use ($stockStatus) {
                if ($stockStatus === 'in_stock') {
                    $q->whereRaw('COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) > 0');
                } elseif ($stockStatus === 'low_stock') {
                    $q->whereRaw('COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) > 0')
                        ->whereRaw('COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) <= COALESCE(products.min_stock_level, 10)');
                } elseif ($stockStatus === 'out_of_stock') {
                    $q->whereRaw('COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) <= 0');
                }
            });

        // Summary Calculations for full filtered set
        $summary = (clone $baseQuery)
            ->select(
                new Expression('COUNT(DISTINCT products.id) as total_products'),
                new Expression('COALESCE(SUM(COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0)), 0) as total_stock'),
                new Expression('COALESCE(SUM(COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) * products.cost_price), 0) as total_cost_value'),
                new Expression('COALESCE(SUM(COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) * products.selling_price), 0) as total_retail_value'),
                new Expression('SUM(CASE WHEN COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) > 0 AND COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) <= COALESCE(products.min_stock_level, 10) THEN 1 ELSE 0 END) as low_stock_count'),
                new Expression('SUM(CASE WHEN COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) <= 0 THEN 1 ELSE 0 END) as out_of_stock_count')
            )->first();

        $totalProducts = (int) ($summary->total_products ?? 0);
        $totalStock = (float) ($summary->total_stock ?? 0);
        $totalCostValue = (float) ($summary->total_cost_value ?? 0);
        $totalRetailValue = (float) ($summary->total_retail_value ?? 0);
        $potentialProfit = $totalRetailValue - $totalCostValue;
        $lowStockCount = (int) ($summary->low_stock_count ?? 0);
        $outOfStockCount = (int) ($summary->out_of_stock_count ?? 0);

        $orderCol = match ($sortBy) {
            'sku' => 'products.sku',
            'stock' => 'calculated_stock',
            'cost' => 'products.cost_price',
            'selling' => 'products.selling_price',
            'cost_value' => 'total_cost_value',
            'retail_value' => 'total_retail_value',
            'margin' => 'profit_margin',
            default => 'products.name',
        };

        $products = (clone $baseQuery)
            ->select(
                'products.id',
                'products.name',
                'products.sku',
                'products.barcode',
                'products.unit',
                'products.cost_price',
                'products.selling_price',
                'products.min_stock_level',
                'products.is_active',
                'products.track_inventory',
                'categories.name as category_name',
                new Expression('COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) as calculated_stock'),
                new Expression('(COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) * products.cost_price) as total_cost_value'),
                new Expression('(COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) * products.selling_price) as total_retail_value'),
                new Expression('CASE WHEN products.selling_price > 0 THEN (((products.selling_price - products.cost_price) / products.selling_price) * 100) ELSE 0 END as profit_margin')
            )
            ->orderBy($orderCol, $direction)
            ->paginate($perPage)
            ->withQueryString();

        $categories = Category::query()->where('is_active', true)->orderBy('name')->get();
        $currency = Setting::getValue('currency', 'BDT');

        return view('reports.product', compact(
            'products',
            'categories',
            'totalProducts',
            'totalStock',
            'totalCostValue',
            'totalRetailValue',
            'potentialProfit',
            'lowStockCount',
            'outOfStockCount',
            'search',
            'categoryId',
            'stockStatus',
            'isActive',
            'sortBy',
            'direction',
            'currency',
            'pinVerified'
        ));
    }

    /**
     * Single product report: sales (to whom, how many), purchases, stock movements.
     */
    public function productReportShow(Request $request, Product $product)
    {
        $product->load('category');
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');
        $search = $request->get('search');
        $movementType = $request->get('movement_type'); // in, out, adjustment, transfer, or empty for all

        // Normalize search: split into words so "john 2024" or "2024 john" both match records containing both.
        // Case-insensitive partial match: ILIKE on PostgreSQL (LIKE is case-sensitive there).
        $searchTerms = $search !== null && $search !== ''
            ? array_filter(preg_split('/\s+/', trim($search)), fn ($w) => $w !== '')
            : [];
        $driver = app('db')->connection()->getDriverName();
        $likeOp = ($driver === 'pgsql') ? 'ILIKE' : 'LIKE';

        // Current stock
        $stockService = app(StockService::class);
        $warehouses = Warehouse::query()->where('is_active', true)->get();
        $currentStock = 0;
        if ($product->track_inventory && $warehouses->isNotEmpty()) {
            foreach ($warehouses as $warehouse) {
                $currentStock += $stockService->getCurrentStock($product, $warehouse);
            }
        }
        $product->stock_quantity = $currentStock;

        // Sales: how many sold and to whom (exclude voided, cancelled, refunded), with filters
        $salesQuery = SalesOrderItem::query()->where('product_id', $product->id)
            ->with(['salesOrder.customer', 'salesOrder.warehouse'])
            ->whereHas('salesOrder', function ($q) use ($dateFrom, $dateTo, $searchTerms, $likeOp) {
                $q->whereNotIn('status', [SalesOrder::STATUS_VOIDED, SalesOrder::STATUS_CANCELLED, SalesOrder::STATUS_REFUNDED]);
                if ($dateFrom) {
                    $q->where('order_date', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $q->where('order_date', '<=', $dateTo);
                }
                foreach ($searchTerms as $word) {
                    $term = '%'.$word.'%';
                    $q->where(function ($q2) use ($term, $likeOp) {
                        $q2->whereRaw("order_number {$likeOp} ?", [$term])
                            ->orWhereRaw("notes {$likeOp} ?", [$term])
                            ->orWhereRaw("customer_notes {$likeOp} ?", [$term])
                            ->orWhereHas('customer', function ($cq) use ($term, $likeOp) {
                                $cq->whereRaw("name {$likeOp} ?", [$term])
                                    ->orWhereRaw("email {$likeOp} ?", [$term])
                                    ->orWhereRaw("phone {$likeOp} ?", [$term]);
                            })
                            ->orWhereHas('warehouse', function ($wq) use ($term, $likeOp) {
                                $wq->whereRaw("name {$likeOp} ?", [$term]);
                            });
                    });
                }
            });
        $salesItems = $salesQuery->get()
            ->sortByDesc(fn ($item) => $item->salesOrder->order_date?->format('Y-m-d H:i') ?? '')
            ->values();

        $totalSold = $salesItems->sum('quantity');
        $totalSalesValue = $salesItems->sum('total_amount');
        $salesByCustomer = $salesItems->groupBy('sales_order_id')->map(function ($items) {
            $order = $items->first()->salesOrder;

            return (object) [
                'customer' => $order->customer->name ?? 'Walk-in',
                'order_number' => $order->order_number ?? 'SO-'.$order->id,
                'order_date' => $order->order_date,
                'quantity' => $items->sum('quantity'),
                'total_amount' => $items->sum('total_amount'),
                'order_id' => $order->id,
            ];
        })->values();

        // Purchases: how many received and from whom (exclude cancelled), with filters
        $purchaseQuery = PurchaseOrderItem::query()->where('product_id', $product->id)
            ->with(['purchaseOrder.supplier', 'purchaseOrder.warehouse'])
            ->whereHas('purchaseOrder', function ($q) use ($dateFrom, $dateTo, $searchTerms, $likeOp) {
                $q->where('status', '!=', PurchaseOrder::STATUS_CANCELLED);
                if ($dateFrom) {
                    $q->where('order_date', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $q->where('order_date', '<=', $dateTo);
                }
                foreach ($searchTerms as $word) {
                    $term = '%'.$word.'%';
                    $q->where(function ($q2) use ($term, $likeOp) {
                        $q2->whereRaw("po_number {$likeOp} ?", [$term])
                            ->orWhereRaw("notes {$likeOp} ?", [$term])
                            ->orWhereHas('supplier', function ($sq) use ($term, $likeOp) {
                                $sq->whereRaw("name {$likeOp} ?", [$term])
                                    ->orWhereRaw("company_name {$likeOp} ?", [$term])
                                    ->orWhereRaw("email {$likeOp} ?", [$term])
                                    ->orWhereRaw("phone {$likeOp} ?", [$term]);
                            })
                            ->orWhereHas('warehouse', function ($wq) use ($term, $likeOp) {
                                $wq->whereRaw("name {$likeOp} ?", [$term]);
                            });
                    });
                }
            });
        $purchaseItems = $purchaseQuery->get()
            ->sortByDesc(fn ($item) => $item->purchaseOrder->order_date?->format('Y-m-d H:i') ?? '')
            ->values();

        $totalPurchased = $purchaseItems->sum('quantity');
        $totalReceived = $purchaseItems->sum('received_quantity');
        $totalPurchaseValue = $purchaseItems->sum('total_amount');
        $purchasesBySupplier = $purchaseItems->groupBy('purchase_order_id')->map(function ($items) {
            $order = $items->first()->purchaseOrder;

            return (object) [
                'supplier' => $order->supplier->name ?? '—',
                'po_number' => $order->po_number ?? 'PO-'.$order->id,
                'order_date' => $order->order_date,
                'quantity' => $items->sum('quantity'),
                'received_quantity' => $items->sum('received_quantity'),
                'total_amount' => $items->sum('total_amount'),
                'order_id' => $order->id,
            ];
        })->values();

        // Stock ledger: all movements, with date and type filters
        $ledgerQuery = StockLedger::query()->where('product_id', $product->id)
            ->with(['warehouse', 'batch']);
        if ($dateFrom) {
            $ledgerQuery->where('transaction_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $ledgerQuery->where('transaction_date', '<=', $dateTo);
        }
        if ($movementType !== null && $movementType !== '') {
            $ledgerQuery->where('transaction_type', $movementType);
        }
        foreach ($searchTerms as $word) {
            $term = '%'.$word.'%';
            $ledgerQuery->where(function ($q) use ($term, $likeOp) {
                $q->whereRaw("notes {$likeOp} ?", [$term])
                    ->orWhereHas('warehouse', function ($wq) use ($term, $likeOp) {
                        $wq->whereRaw("name {$likeOp} ?", [$term]);
                    });
            });
        }
        $stockMovements = $ledgerQuery->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->limit(200)
            ->get();

        $totalIn = $stockMovements->where('transaction_type', 'in')->sum('quantity');
        $totalOut = $stockMovements->whereIn('transaction_type', ['out', 'adjustment'])->sum(fn ($e) => abs((float) $e->quantity));

        $currency = Setting::getValue('currency', 'BDT');
        $pinVerified = $this->resolveDashboardPinVerification($request);

        $viewData = compact(
            'product',
            'salesItems',
            'totalSold',
            'totalSalesValue',
            'salesByCustomer',
            'purchaseItems',
            'totalPurchased',
            'totalReceived',
            'totalPurchaseValue',
            'purchasesBySupplier',
            'stockMovements',
            'totalIn',
            'totalOut',
            'dateFrom',
            'dateTo',
            'search',
            'movementType',
            'currency',
            'pinVerified'
        );

        if ($request->ajax()) {
            $html = view('reports.partials.product-show-content', $viewData)->render();

            return response()->json(['html' => $html]);
        }

        return view('reports.product-show', $viewData);
    }

    /**
     * Export product report as PDF.
     */
    public function exportProductReportPdf(Request $request)
    {
        $search = $request->get('search');
        $categoryId = $request->get('category_id');
        $stockStatus = $request->get('stock_status', 'all');
        $isActive = $request->get('is_active');
        $sortBy = $request->get('sort_by', 'name');
        $direction = strtolower($request->get('direction', 'asc')) === 'desc' ? 'desc' : 'asc';

        $latestLedgerSub = app('db')->table('stock_ledgers')
            ->select('product_id', 'warehouse_id', app('db')->raw('MAX(id) as max_ledger_id'))
            ->where('tenant_id', tenant('id'))
            ->groupBy('product_id', 'warehouse_id');

        $stockPerProductSub = app('db')->table('stock_ledgers as sl')
            ->joinSub($latestLedgerSub, 'latest', function ($join) {
                $join->on('sl.id', '=', 'latest.max_ledger_id');
            })
            ->select(
                'sl.product_id',
                app('db')->raw('COALESCE(SUM(sl.balance_quantity), 0) as ledger_stock'),
                app('db')->raw('COALESCE(SUM(sl.balance_cost), 0) as ledger_cost')
            )
            ->groupBy('sl.product_id');

        $baseQuery = app('db')->table('products')
            ->leftJoinSub($stockPerProductSub, 'stock_agg', function ($join) {
                $join->on('products.id', '=', 'stock_agg.product_id');
            })
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->where('products.tenant_id', tenant('id'))
            ->whereNull('products.deleted_at')
            ->when($search, function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('products.name', 'like', "%{$term}%")
                        ->orWhere('products.sku', 'like', "%{$term}%")
                        ->orWhere('products.barcode', 'like', "%{$term}%")
                        ->orWhere('categories.name', 'like', "%{$term}%");
                });
            })
            ->when($categoryId, fn ($q, $id) => $q->where('products.category_id', $id))
            ->when($isActive !== null && $isActive !== '', fn ($q) => $q->where('products.is_active', (bool) $isActive))
            ->when($stockStatus && $stockStatus !== 'all', function ($q) use ($stockStatus) {
                if ($stockStatus === 'in_stock') {
                    $q->whereRaw('COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) > 0');
                } elseif ($stockStatus === 'low_stock') {
                    $q->whereRaw('COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) > 0')
                        ->whereRaw('COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) <= COALESCE(products.min_stock_level, 10)');
                } elseif ($stockStatus === 'out_of_stock') {
                    $q->whereRaw('COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) <= 0');
                }
            });

        $summary = (clone $baseQuery)
            ->select(
                new Expression('COUNT(DISTINCT products.id) as total_products'),
                new Expression('COALESCE(SUM(COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0)), 0) as total_stock'),
                new Expression('COALESCE(SUM(COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) * products.cost_price), 0) as total_cost_value'),
                new Expression('COALESCE(SUM(COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) * products.selling_price), 0) as total_retail_value')
            )->first();

        $totalProducts = (int) ($summary->total_products ?? 0);
        $totalStock = (float) ($summary->total_stock ?? 0);
        $totalCostValue = (float) ($summary->total_cost_value ?? 0);
        $totalRetailValue = (float) ($summary->total_retail_value ?? 0);

        $orderCol = match ($sortBy) {
            'sku' => 'products.sku',
            'stock' => 'calculated_stock',
            'cost' => 'products.cost_price',
            'selling' => 'products.selling_price',
            'cost_value' => 'total_cost_value',
            'retail_value' => 'total_retail_value',
            default => 'products.name',
        };

        $products = (clone $baseQuery)
            ->select(
                'products.name',
                'products.sku',
                'products.cost_price',
                'products.selling_price',
                'products.is_active',
                'categories.name as category_name',
                new Expression('COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) as calculated_stock'),
                new Expression('(COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) * products.cost_price) as total_cost_value'),
                new Expression('(COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) * products.selling_price) as total_retail_value')
            )
            ->orderBy($orderCol, $direction)
            ->limit(5000)
            ->get();

        $currency = Setting::getValue('currency', 'BDT');
        $categoryName = $categoryId ? Category::find($categoryId)?->name : 'All Categories';

        $filters = [
            'category_name' => $categoryName,
            'stock_status' => ucfirst($stockStatus),
        ];

        $fileName = 'Product_Inventory_Report_'.date('Y-m-d_His').'.pdf';

        $pdf = Pdf::loadView('reports.product-export', compact(
            'products',
            'filters',
            'totalProducts',
            'totalStock',
            'totalCostValue',
            'totalRetailValue',
            'currency'
        ))->setPaper('a4', 'landscape');

        return $pdf->download($fileName);
    }

    /**
     * Export product report as CSV.
     */
    public function exportProductReportCsv(Request $request)
    {
        $search = $request->get('search');
        $categoryId = $request->get('category_id');
        $stockStatus = $request->get('stock_status', 'all');
        $isActive = $request->get('is_active');
        $sortBy = $request->get('sort_by', 'name');
        $direction = strtolower($request->get('direction', 'asc')) === 'desc' ? 'desc' : 'asc';

        $latestLedgerSub = app('db')->table('stock_ledgers')
            ->select('product_id', 'warehouse_id', app('db')->raw('MAX(id) as max_ledger_id'))
            ->where('tenant_id', tenant('id'))
            ->groupBy('product_id', 'warehouse_id');

        $stockPerProductSub = app('db')->table('stock_ledgers as sl')
            ->joinSub($latestLedgerSub, 'latest', function ($join) {
                $join->on('sl.id', '=', 'latest.max_ledger_id');
            })
            ->select(
                'sl.product_id',
                app('db')->raw('COALESCE(SUM(sl.balance_quantity), 0) as ledger_stock'),
                app('db')->raw('COALESCE(SUM(sl.balance_cost), 0) as ledger_cost')
            )
            ->groupBy('sl.product_id');

        $baseQuery = app('db')->table('products')
            ->leftJoinSub($stockPerProductSub, 'stock_agg', function ($join) {
                $join->on('products.id', '=', 'stock_agg.product_id');
            })
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->where('products.tenant_id', tenant('id'))
            ->whereNull('products.deleted_at')
            ->when($search, function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('products.name', 'like', "%{$term}%")
                        ->orWhere('products.sku', 'like', "%{$term}%")
                        ->orWhere('products.barcode', 'like', "%{$term}%")
                        ->orWhere('categories.name', 'like', "%{$term}%");
                });
            })
            ->when($categoryId, fn ($q, $id) => $q->where('products.category_id', $id))
            ->when($isActive !== null && $isActive !== '', fn ($q) => $q->where('products.is_active', (bool) $isActive))
            ->when($stockStatus && $stockStatus !== 'all', function ($q) use ($stockStatus) {
                if ($stockStatus === 'in_stock') {
                    $q->whereRaw('COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) > 0');
                } elseif ($stockStatus === 'low_stock') {
                    $q->whereRaw('COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) > 0')
                        ->whereRaw('COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) <= COALESCE(products.min_stock_level, 10)');
                } elseif ($stockStatus === 'out_of_stock') {
                    $q->whereRaw('COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) <= 0');
                }
            });

        $summary = (clone $baseQuery)
            ->select(
                new Expression('COUNT(DISTINCT products.id) as total_products'),
                new Expression('COALESCE(SUM(COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0)), 0) as total_stock'),
                new Expression('COALESCE(SUM(COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) * products.cost_price), 0) as total_cost_value'),
                new Expression('COALESCE(SUM(COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) * products.selling_price), 0) as total_retail_value')
            )->first();

        $totalProducts = (int) ($summary->total_products ?? 0);
        $totalStock = (float) ($summary->total_stock ?? 0);
        $totalCostValue = (float) ($summary->total_cost_value ?? 0);
        $totalRetailValue = (float) ($summary->total_retail_value ?? 0);

        $orderCol = match ($sortBy) {
            'sku' => 'products.sku',
            'stock' => 'calculated_stock',
            'cost' => 'products.cost_price',
            'selling' => 'products.selling_price',
            'cost_value' => 'total_cost_value',
            'retail_value' => 'total_retail_value',
            default => 'products.name',
        };

        $fileName = 'Product_Inventory_Report_'.date('Y-m-d_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        return response()->stream(function () use ($baseQuery, $orderCol, $direction, $totalProducts, $totalStock, $totalCostValue, $totalRetailValue) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['--- PRODUCT INVENTORY VALUATION SUMMARY ---']);
            fputcsv($handle, ['Total Unique Products', 'Total Stock Units', 'Total Cost Valuation', 'Total Retail Value', 'Potential Gross Margin']);
            fputcsv($handle, [
                $totalProducts,
                number_format($totalStock, 2),
                number_format($totalCostValue, 2),
                number_format($totalRetailValue, 2),
                number_format($totalRetailValue - $totalCostValue, 2),
            ]);
            fputcsv($handle, []);

            fputcsv($handle, ['Product Name', 'SKU', 'Category', 'Stock Qty', 'Unit Cost Price', 'Cost Valuation', 'Selling Price', 'Retail Valuation', 'Gross Margin %', 'Status']);

            $products = (clone $baseQuery)
                ->select(
                    'products.name',
                    'products.sku',
                    'products.cost_price',
                    'products.selling_price',
                    'products.is_active',
                    'categories.name as category_name',
                    new Expression('COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) as calculated_stock'),
                    new Expression('(COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) * products.cost_price) as total_cost_value'),
                    new Expression('(COALESCE(stock_agg.ledger_stock, products.stock_quantity, 0) * products.selling_price) as total_retail_value'),
                    new Expression('CASE WHEN products.selling_price > 0 THEN (((products.selling_price - products.cost_price) / products.selling_price) * 100) ELSE 0 END as profit_margin')
                )
                ->orderBy($orderCol, $direction)
                ->get();

            foreach ($products as $item) {
                fputcsv($handle, [
                    $item->name,
                    $item->sku,
                    $item->category_name ?? 'N/A',
                    $item->calculated_stock,
                    number_format((float) $item->cost_price, 2),
                    number_format((float) $item->total_cost_value, 2),
                    number_format((float) $item->selling_price, 2),
                    number_format((float) $item->total_retail_value, 2),
                    number_format((float) $item->profit_margin, 1).'%',
                    $item->is_active ? 'Active' : 'Inactive',
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Export single product 360-degree audit report as PDF.
     */
    public function exportProductReportShowPdf(Request $request, Product $product)
    {
        $product->load('category');
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');
        $search = $request->get('search');
        $movementType = $request->get('movement_type');

        $stockService = app(StockService::class);
        $warehouses = Warehouse::query()->where('is_active', true)->get();
        $currentStock = 0;
        if ($product->track_inventory && $warehouses->isNotEmpty()) {
            foreach ($warehouses as $warehouse) {
                $currentStock += $stockService->getCurrentStock($product, $warehouse);
            }
        }
        $product->stock_quantity = $currentStock;

        $salesQuery = SalesOrderItem::query()->where('product_id', $product->id)
            ->with(['salesOrder.customer', 'salesOrder.warehouse'])
            ->whereHas('salesOrder', function ($q) use ($dateFrom, $dateTo) {
                $q->whereNotIn('status', [SalesOrder::STATUS_VOIDED, SalesOrder::STATUS_CANCELLED, SalesOrder::STATUS_REFUNDED]);
                if ($dateFrom) {
                    $q->where('order_date', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $q->where('order_date', '<=', $dateTo);
                }
            });
        $salesItems = $salesQuery->get()->sortByDesc(fn ($item) => $item->salesOrder->order_date?->format('Y-m-d H:i') ?? '')->values();
        $totalSold = $salesItems->sum('quantity');
        $totalSalesValue = $salesItems->sum('total_amount');

        $purchaseQuery = PurchaseOrderItem::query()->where('product_id', $product->id)
            ->with(['purchaseOrder.supplier', 'purchaseOrder.warehouse'])
            ->whereHas('purchaseOrder', function ($q) use ($dateFrom, $dateTo) {
                $q->where('status', '!=', PurchaseOrder::STATUS_CANCELLED);
                if ($dateFrom) {
                    $q->where('order_date', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $q->where('order_date', '<=', $dateTo);
                }
            });
        $purchaseItems = $purchaseQuery->get()->sortByDesc(fn ($item) => $item->purchaseOrder->order_date?->format('Y-m-d H:i') ?? '')->values();
        $totalPurchased = $purchaseItems->sum('quantity');
        $totalReceived = $purchaseItems->sum('received_quantity');
        $totalPurchaseValue = $purchaseItems->sum('total_amount');

        $ledgerQuery = StockLedger::query()->where('product_id', $product->id)->with(['warehouse', 'batch']);
        if ($dateFrom) {
            $ledgerQuery->where('transaction_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $ledgerQuery->where('transaction_date', '<=', $dateTo);
        }
        if ($movementType) {
            $ledgerQuery->where('transaction_type', $movementType);
        }
        $stockMovements = $ledgerQuery->orderBy('transaction_date', 'desc')->orderBy('id', 'desc')->limit(500)->get();

        $currency = Setting::getValue('currency', 'BDT');
        $fileName = 'Product_Audit_'.Str::slug($product->name).'_'.date('Y-m-d_His').'.pdf';

        $pdf = Pdf::loadView('reports.product-show-export', compact(
            'product',
            'salesItems',
            'totalSold',
            'totalSalesValue',
            'purchaseItems',
            'totalPurchased',
            'totalReceived',
            'totalPurchaseValue',
            'stockMovements',
            'dateFrom',
            'dateTo',
            'currency'
        ))->setPaper('a4', 'landscape');

        return $pdf->download($fileName);
    }

    /**
     * Export single product 360-degree audit report as CSV.
     */
    public function exportProductReportShowCsv(Request $request, Product $product)
    {
        $product->load('category');
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');

        $stockService = app(StockService::class);
        $warehouses = Warehouse::query()->where('is_active', true)->get();
        $currentStock = 0;
        if ($product->track_inventory && $warehouses->isNotEmpty()) {
            foreach ($warehouses as $warehouse) {
                $currentStock += $stockService->getCurrentStock($product, $warehouse);
            }
        }

        $salesQuery = SalesOrderItem::query()->where('product_id', $product->id)
            ->with(['salesOrder.customer', 'salesOrder.warehouse'])
            ->whereHas('salesOrder', function ($q) use ($dateFrom, $dateTo) {
                $q->whereNotIn('status', [SalesOrder::STATUS_VOIDED, SalesOrder::STATUS_CANCELLED, SalesOrder::STATUS_REFUNDED]);
                if ($dateFrom) {
                    $q->where('order_date', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $q->where('order_date', '<=', $dateTo);
                }
            });
        $salesItems = $salesQuery->get()->sortByDesc(fn ($item) => $item->salesOrder->order_date?->format('Y-m-d H:i') ?? '')->values();

        $purchaseQuery = PurchaseOrderItem::query()->where('product_id', $product->id)
            ->with(['purchaseOrder.supplier', 'purchaseOrder.warehouse'])
            ->whereHas('purchaseOrder', function ($q) use ($dateFrom, $dateTo) {
                $q->where('status', '!=', PurchaseOrder::STATUS_CANCELLED);
                if ($dateFrom) {
                    $q->where('order_date', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $q->where('order_date', '<=', $dateTo);
                }
            });
        $purchaseItems = $purchaseQuery->get()->sortByDesc(fn ($item) => $item->purchaseOrder->order_date?->format('Y-m-d H:i') ?? '')->values();

        $ledgerQuery = StockLedger::query()->where('product_id', $product->id)->with(['warehouse']);
        if ($dateFrom) {
            $ledgerQuery->where('transaction_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $ledgerQuery->where('transaction_date', '<=', $dateTo);
        }
        $stockMovements = $ledgerQuery->orderBy('transaction_date', 'desc')->orderBy('id', 'desc')->get();

        $fileName = 'Product_Audit_'.Str::slug($product->name).'_'.date('Y-m-d_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        return response()->stream(function () use ($product, $currentStock, $salesItems, $purchaseItems, $stockMovements) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['--- PRODUCT 360 AUDIT REPORT ---']);
            fputcsv($handle, ['Product Name', $product->name]);
            fputcsv($handle, ['SKU', $product->sku]);
            fputcsv($handle, ['Category', $product->category->name ?? 'N/A']);
            fputcsv($handle, ['Current Stock', $currentStock]);
            fputcsv($handle, ['Cost Price', $product->cost_price]);
            fputcsv($handle, ['Selling Price', $product->selling_price]);
            fputcsv($handle, []);

            fputcsv($handle, ['--- SALES TRANSACTIONS ---']);
            fputcsv($handle, ['Invoice #', 'Date', 'Customer', 'Warehouse', 'Quantity Sold', 'Unit Price', 'Total Sales Amount']);
            foreach ($salesItems as $si) {
                $so = $si->salesOrder;
                fputcsv($handle, [
                    $so->order_number ?? 'SO-'.$so->id,
                    $so->order_date?->format('Y-m-d H:i') ?? 'N/A',
                    $so->customer->name ?? 'Walk-in',
                    $so->warehouse->name ?? 'N/A',
                    $si->quantity,
                    $si->unit_price,
                    $si->total_amount,
                ]);
            }
            fputcsv($handle, []);

            fputcsv($handle, ['--- PROCUREMENT / PURCHASE HISTORY ---']);
            fputcsv($handle, ['PO #', 'Date', 'Supplier', 'Warehouse', 'Ordered Qty', 'Received Qty', 'Unit Cost', 'Total Purchase Amount']);
            foreach ($purchaseItems as $pi) {
                $po = $pi->purchaseOrder;
                fputcsv($handle, [
                    $po->po_number ?? 'PO-'.$po->id,
                    $po->order_date?->format('Y-m-d H:i') ?? 'N/A',
                    $po->supplier->name ?? 'N/A',
                    $po->warehouse->name ?? 'N/A',
                    $pi->quantity,
                    $pi->received_quantity,
                    $pi->unit_cost,
                    $pi->total_amount,
                ]);
            }
            fputcsv($handle, []);

            fputcsv($handle, ['--- STOCK MOVEMENTS LEDGER ---']);
            fputcsv($handle, ['Date', 'Type', 'Warehouse', 'Quantity', 'Balance Qty', 'Balance Cost', 'Notes']);
            foreach ($stockMovements as $sm) {
                fputcsv($handle, [
                    $sm->transaction_date?->format('Y-m-d H:i') ?? 'N/A',
                    strtoupper($sm->transaction_type),
                    $sm->warehouse->name ?? 'N/A',
                    $sm->quantity,
                    $sm->balance_quantity,
                    $sm->balance_cost,
                    $sm->notes ?? '',
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Export warehouse stock report as PDF.
     */
    public function exportWarehouseStock(Request $request)
    {
        $warehouseId = $request->get('warehouse_id');
        $categoryId = $request->get('category_id');
        $productId = $request->get('product_id');
        $stockStatus = $request->get('stock_status', 'all');
        $search = $request->get('search');
        $sortBy = $request->get('sort_by', 'warehouse');
        $direction = strtolower($request->get('direction', 'asc')) === 'desc' ? 'desc' : 'asc';

        $latestLedgerSub = app('db')->table('stock_ledgers')
            ->select('product_id', 'warehouse_id', app('db')->raw('MAX(id) as max_ledger_id'))
            ->where('tenant_id', tenant('id'))
            ->groupBy('product_id', 'warehouse_id');

        $totalsSub = app('db')->table('stock_ledgers')
            ->select(
                'product_id',
                'warehouse_id',
                app('db')->raw("SUM(CASE WHEN transaction_type = 'in' THEN quantity ELSE 0 END) as total_in"),
                app('db')->raw("SUM(CASE WHEN transaction_type IN ('out', 'adjustment') THEN ABS(quantity) ELSE 0 END) as total_out")
            )
            ->where('tenant_id', tenant('id'))
            ->groupBy('product_id', 'warehouse_id');

        $baseQuery = app('db')->table('stock_ledgers as latest_sl')
            ->joinSub($latestLedgerSub, 'latest_sub', function ($join) {
                $join->on('latest_sl.id', '=', 'latest_sub.max_ledger_id');
            })
            ->join('products', 'latest_sub.product_id', '=', 'products.id')
            ->join('warehouses', 'latest_sub.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->leftJoinSub($totalsSub, 'totals_sub', function ($join) {
                $join->on('latest_sub.product_id', '=', 'totals_sub.product_id')
                    ->on('latest_sub.warehouse_id', '=', 'totals_sub.warehouse_id');
            })
            ->where('products.tenant_id', tenant('id'))
            ->whereNull('products.deleted_at')
            ->when($warehouseId, fn ($q) => $q->where('warehouses.id', $warehouseId))
            ->when($productId, fn ($q) => $q->where('products.id', $productId))
            ->when($categoryId, fn ($q) => $q->where('categories.id', $categoryId))
            ->when($stockStatus && $stockStatus !== 'all', function ($q) use ($stockStatus) {
                if ($stockStatus === 'in_stock') {
                    $q->where('latest_sl.balance_quantity', '>', 0);
                } elseif ($stockStatus === 'low_stock') {
                    $q->where('latest_sl.balance_quantity', '>', 0)
                        ->whereRaw('latest_sl.balance_quantity <= COALESCE(products.min_stock_level, 10)');
                } elseif ($stockStatus === 'out_of_stock') {
                    $q->where(function ($sub) {
                        $sub->whereNull('latest_sl.balance_quantity')
                            ->orWhere('latest_sl.balance_quantity', '<=', 0);
                    });
                }
            })
            ->when($search, function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('products.name', 'like', "%{$term}%")
                        ->orWhere('products.sku', 'like', "%{$term}%")
                        ->orWhere('products.barcode', 'like', "%{$term}%")
                        ->orWhere('warehouses.name', 'like', "%{$term}%");
                });
            });

        $summary = (clone $baseQuery)
            ->select(
                new Expression('COUNT(DISTINCT products.id) as total_products'),
                new Expression('COALESCE(SUM(latest_sl.balance_quantity), 0) as total_stock'),
                new Expression('COALESCE(SUM(totals_sub.total_in), 0) as total_inflow'),
                new Expression('COALESCE(SUM(totals_sub.total_out), 0) as total_outflow'),
                new Expression('COALESCE(SUM(COALESCE(NULLIF(latest_sl.balance_cost, 0), (latest_sl.balance_quantity * products.cost_price), 0)), 0) as total_cost_value'),
                new Expression('COALESCE(SUM(latest_sl.balance_quantity * products.selling_price), 0) as total_retail_value')
            )->first();

        $totalProducts = (int) ($summary->total_products ?? 0);
        $totalStock = (float) ($summary->total_stock ?? 0);
        $totalCostValue = (float) ($summary->total_cost_value ?? 0);
        $totalRetailValue = (float) ($summary->total_retail_value ?? 0);
        $avgUnitCost = $totalStock > 0 ? ($totalCostValue / $totalStock) : 0;

        $orderCol = match ($sortBy) {
            'product' => 'products.name',
            'sku' => 'products.sku',
            'stock' => 'latest_sl.balance_quantity',
            'cost_value' => 'total_cost_value',
            'retail_value' => 'total_retail_value',
            default => 'warehouses.name',
        };

        $stockReport = (clone $baseQuery)
            ->select(
                'products.name as product_name',
                'products.sku',
                'categories.name as category_name',
                'warehouses.name as warehouse_name',
                new Expression('COALESCE(totals_sub.total_in, 0) as total_in'),
                new Expression('COALESCE(totals_sub.total_out, 0) as total_out'),
                new Expression('COALESCE(latest_sl.balance_quantity, 0) as current_stock'),
                new Expression('COALESCE(NULLIF(latest_sl.balance_cost, 0), (COALESCE(latest_sl.balance_quantity, 0) * products.cost_price), 0) as total_cost_value'),
                new Expression('CASE WHEN COALESCE(latest_sl.balance_quantity, 0) > 0 THEN (COALESCE(NULLIF(latest_sl.balance_cost, 0), (COALESCE(latest_sl.balance_quantity, 0) * products.cost_price)) / latest_sl.balance_quantity) ELSE products.cost_price END as avg_unit_cost')
            )
            ->orderBy($orderCol, $direction)
            ->limit(5000)
            ->get();

        $warehouseName = $warehouseId ? Warehouse::find($warehouseId)?->name : 'All Warehouses';
        $categoryName = $categoryId ? Category::find($categoryId)?->name : 'All Categories';
        $currency = Setting::getValue('currency', 'BDT');

        $filters = [
            'warehouse_name' => $warehouseName,
            'category_name' => $categoryName,
            'stock_status' => ucfirst($stockStatus),
        ];

        $fileName = 'Warehouse_Stock_Report_'.date('Y-m-d_His').'.pdf';

        $pdf = Pdf::loadView('reports.warehouse-stock-export', compact(
            'stockReport',
            'filters',
            'totalValue',
            'totalCostValue',
            'totalRetailValue',
            'totalProducts',
            'totalStock',
            'avgUnitCost',
            'currency'
        ))->setPaper('a4', 'landscape');

        return $pdf->download($fileName);
    }

    /**
     * Export warehouse stock report as CSV.
     */
    public function exportWarehouseStockCsv(Request $request)
    {
        $warehouseId = $request->get('warehouse_id');
        $categoryId = $request->get('category_id');
        $productId = $request->get('product_id');
        $stockStatus = $request->get('stock_status', 'all');
        $search = $request->get('search');
        $sortBy = $request->get('sort_by', 'warehouse');
        $direction = strtolower($request->get('direction', 'asc')) === 'desc' ? 'desc' : 'asc';

        $latestLedgerSub = app('db')->table('stock_ledgers')
            ->select('product_id', 'warehouse_id', app('db')->raw('MAX(id) as max_ledger_id'))
            ->where('tenant_id', tenant('id'))
            ->groupBy('product_id', 'warehouse_id');

        $totalsSub = app('db')->table('stock_ledgers')
            ->select(
                'product_id',
                'warehouse_id',
                app('db')->raw("SUM(CASE WHEN transaction_type = 'in' THEN quantity ELSE 0 END) as total_in"),
                app('db')->raw("SUM(CASE WHEN transaction_type IN ('out', 'adjustment') THEN ABS(quantity) ELSE 0 END) as total_out")
            )
            ->where('tenant_id', tenant('id'))
            ->groupBy('product_id', 'warehouse_id');

        $baseQuery = app('db')->table('stock_ledgers as latest_sl')
            ->joinSub($latestLedgerSub, 'latest_sub', function ($join) {
                $join->on('latest_sl.id', '=', 'latest_sub.max_ledger_id');
            })
            ->join('products', 'latest_sub.product_id', '=', 'products.id')
            ->join('warehouses', 'latest_sub.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->leftJoinSub($totalsSub, 'totals_sub', function ($join) {
                $join->on('latest_sub.product_id', '=', 'totals_sub.product_id')
                    ->on('latest_sub.warehouse_id', '=', 'totals_sub.warehouse_id');
            })
            ->where('products.tenant_id', tenant('id'))
            ->whereNull('products.deleted_at')
            ->when($warehouseId, fn ($q) => $q->where('warehouses.id', $warehouseId))
            ->when($productId, fn ($q) => $q->where('products.id', $productId))
            ->when($categoryId, fn ($q) => $q->where('categories.id', $categoryId))
            ->when($stockStatus && $stockStatus !== 'all', function ($q) use ($stockStatus) {
                if ($stockStatus === 'in_stock') {
                    $q->where('latest_sl.balance_quantity', '>', 0);
                } elseif ($stockStatus === 'low_stock') {
                    $q->where('latest_sl.balance_quantity', '>', 0)
                        ->whereRaw('latest_sl.balance_quantity <= COALESCE(products.min_stock_level, 10)');
                } elseif ($stockStatus === 'out_of_stock') {
                    $q->where(function ($sub) {
                        $sub->whereNull('latest_sl.balance_quantity')
                            ->orWhere('latest_sl.balance_quantity', '<=', 0);
                    });
                }
            })
            ->when($search, function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('products.name', 'like', "%{$term}%")
                        ->orWhere('products.sku', 'like', "%{$term}%")
                        ->orWhere('products.barcode', 'like', "%{$term}%")
                        ->orWhere('warehouses.name', 'like', "%{$term}%");
                });
            });

        $summary = (clone $baseQuery)
            ->select(
                new Expression('COUNT(DISTINCT products.id) as total_products'),
                new Expression('COALESCE(SUM(latest_sl.balance_quantity), 0) as total_stock'),
                new Expression('COALESCE(SUM(COALESCE(NULLIF(latest_sl.balance_cost, 0), (latest_sl.balance_quantity * products.cost_price), 0)), 0) as total_cost_value'),
                new Expression('COALESCE(SUM(latest_sl.balance_quantity * products.selling_price), 0) as total_retail_value')
            )->first();

        $totalProducts = (int) ($summary->total_products ?? 0);
        $totalStock = (float) ($summary->total_stock ?? 0);
        $totalCostValue = (float) ($summary->total_cost_value ?? 0);
        $totalRetailValue = (float) ($summary->total_retail_value ?? 0);

        $orderCol = match ($sortBy) {
            'product' => 'products.name',
            'sku' => 'products.sku',
            'stock' => 'latest_sl.balance_quantity',
            'cost_value' => 'total_cost_value',
            'retail_value' => 'total_retail_value',
            default => 'warehouses.name',
        };

        $fileName = 'Warehouse_Stock_Report_'.date('Y-m-d_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        return response()->stream(function () use ($baseQuery, $orderCol, $direction, $totalProducts, $totalStock, $totalCostValue, $totalRetailValue) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['--- WAREHOUSE STOCK AUDIT SUMMARY ---']);
            fputcsv($handle, ['Unique Products', 'Total Units in Stock', 'Total Valuation at Cost', 'Total Retail Value', 'Potential Gross Profit']);
            fputcsv($handle, [
                $totalProducts,
                number_format($totalStock, 2),
                number_format($totalCostValue, 2),
                number_format($totalRetailValue, 2),
                number_format($totalRetailValue - $totalCostValue, 2),
            ]);
            fputcsv($handle, []);

            fputcsv($handle, ['Warehouse', 'Product Name', 'SKU', 'Category', 'Total In', 'Total Out', 'Current Stock', 'Unit Cost', 'Stock Valuation (Cost)', 'Selling Price', 'Retail Value']);

            $stockReport = (clone $baseQuery)
                ->select(
                    'products.name as product_name',
                    'products.sku',
                    'products.selling_price',
                    'categories.name as category_name',
                    'warehouses.name as warehouse_name',
                    new Expression('COALESCE(totals_sub.total_in, 0) as total_in'),
                    new Expression('COALESCE(totals_sub.total_out, 0) as total_out'),
                    new Expression('COALESCE(latest_sl.balance_quantity, 0) as current_stock'),
                    new Expression('COALESCE(NULLIF(latest_sl.balance_cost, 0), (COALESCE(latest_sl.balance_quantity, 0) * products.cost_price), 0) as total_cost_value'),
                    new Expression('CASE WHEN COALESCE(latest_sl.balance_quantity, 0) > 0 THEN (COALESCE(NULLIF(latest_sl.balance_cost, 0), (COALESCE(latest_sl.balance_quantity, 0) * products.cost_price)) / latest_sl.balance_quantity) ELSE products.cost_price END as avg_unit_cost')
                )
                ->orderBy($orderCol, $direction)
                ->get();

            foreach ($stockReport as $item) {
                $retailVal = (float) $item->current_stock * (float) $item->selling_price;
                fputcsv($handle, [
                    $item->warehouse_name,
                    $item->product_name,
                    $item->sku,
                    $item->category_name ?? 'N/A',
                    $item->total_in,
                    $item->total_out,
                    $item->current_stock,
                    number_format((float) $item->avg_unit_cost, 2),
                    number_format((float) $item->total_cost_value, 2),
                    number_format((float) $item->selling_price, 2),
                    number_format($retailVal, 2),
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * COGS (Cost of Goods Sold) Report.
     * Triple analytical modes:
     * - 'per_product': Product-level COGS, revenue, gross profit, margin %
     * - 'per_category': Category-level COGS summary & margin breakdown
     * - 'timeline': Daily / Date-wise COGS and sales flow
     */
    public function cogsReport(Request $request)
    {
        $pinVerified = $this->resolveDashboardPinVerification($request);

        $reportType = $request->get('report_type', 'per_product'); // per_product, per_category, timeline
        $period = $request->get('period', 'this_month');
        $warehouseId = $request->get('warehouse_id');
        $categoryId = $request->get('category_id');
        $productId = $request->get('product_id');
        $search = $request->get('search');
        $sortBy = $request->get('sort_by', 'cogs'); // cogs, revenue, profit, margin, qty, name
        $direction = strtolower($request->get('direction', 'desc')) === 'asc' ? 'asc' : 'desc';
        $perPage = (int) $request->get('per_page', 25);

        // Date range normalization
        $dateRange = $this->resolveDateRange($period, $request->get('date_from'), $request->get('date_to'));
        $dateFrom = $dateRange['from'];
        $dateTo = $dateRange['to'];

        // Base Query joining sales_order_items, sales_orders, products, warehouses, categories
        $baseQuery = app('db')->table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->leftJoin('warehouses', 'sales_orders.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->where('sales_order_items.tenant_id', tenant('id'))
            ->whereNull('sales_orders.deleted_at')
            ->whereNotIn('sales_orders.status', [SalesOrder::STATUS_VOIDED, SalesOrder::STATUS_CANCELLED, SalesOrder::STATUS_REFUNDED])
            ->whereBetween(app('db')->raw('DATE(COALESCE(sales_orders.order_date, sales_orders.created_at))'), [$dateFrom, $dateTo])
            ->when($warehouseId, fn ($q) => $q->where('sales_orders.warehouse_id', $warehouseId))
            ->when($productId, fn ($q) => $q->where('products.id', $productId))
            ->when($categoryId, fn ($q) => $q->where('products.category_id', $categoryId))
            ->when($search, function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('products.name', 'like', "%{$term}%")
                        ->orWhere('products.sku', 'like', "%{$term}%")
                        ->orWhere('categories.name', 'like', "%{$term}%");
                });
            });

        // Global Summary Calculations
        $summary = (clone $baseQuery)
            ->select(
                new Expression('COALESCE(SUM(sales_order_items.quantity), 0) as total_quantity_sold'),
                new Expression('COALESCE(SUM(sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0)), 0) as total_cogs'),
                new Expression('COALESCE(SUM(sales_order_items.total_amount), 0) as total_revenue'),
                new Expression('COUNT(DISTINCT products.id) as total_products_sold'),
                new Expression('COUNT(DISTINCT sales_orders.id) as total_orders_count')
            )->first();

        $totalQuantitySold = (float) ($summary->total_quantity_sold ?? 0);
        $totalCOGS = (float) ($summary->total_cogs ?? 0);
        $totalRevenue = (float) ($summary->total_revenue ?? 0);
        $totalProfit = $totalRevenue - $totalCOGS;
        $profitMargin = $totalRevenue > 0 ? ($totalProfit / $totalRevenue) * 100 : 0;
        $totalProductsSold = (int) ($summary->total_products_sold ?? 0);
        $totalOrdersCount = (int) ($summary->total_orders_count ?? 0);

        if ($reportType === 'per_category') {
            $orderCol = match ($sortBy) {
                'revenue' => 'total_revenue',
                'profit' => 'total_profit',
                'qty' => 'total_quantity_sold',
                'name' => 'category_name',
                default => 'total_cogs',
            };

            $cogsReport = (clone $baseQuery)
                ->select(
                    new Expression('COALESCE(categories.id, 0) as category_id'),
                    new Expression('COALESCE(categories.name, "Uncategorized") as category_name'),
                    new Expression('COUNT(DISTINCT products.id) as product_count'),
                    new Expression('SUM(sales_order_items.quantity) as total_quantity_sold'),
                    new Expression('SUM(sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0)) as total_cogs'),
                    new Expression('SUM(sales_order_items.total_amount) as total_revenue'),
                    new Expression('SUM(sales_order_items.total_amount - (sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0))) as total_profit')
                )
                ->groupBy('categories.id', 'categories.name')
                ->orderBy($orderCol, $direction)
                ->paginate($perPage)
                ->withQueryString();
        } elseif ($reportType === 'timeline') {
            $orderCol = match ($sortBy) {
                'cogs' => 'total_cogs',
                'revenue' => 'total_revenue',
                'profit' => 'total_profit',
                'qty' => 'total_quantity_sold',
                default => 'sale_date',
            };

            $cogsReport = (clone $baseQuery)
                ->select(
                    new Expression('DATE(COALESCE(sales_orders.order_date, sales_orders.created_at)) as sale_date'),
                    new Expression('COUNT(DISTINCT sales_orders.id) as order_count'),
                    new Expression('SUM(sales_order_items.quantity) as total_quantity_sold'),
                    new Expression('SUM(sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0)) as total_cogs'),
                    new Expression('SUM(sales_order_items.total_amount) as total_revenue'),
                    new Expression('SUM(sales_order_items.total_amount - (sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0))) as total_profit')
                )
                ->groupBy(app('db')->raw('DATE(COALESCE(sales_orders.order_date, sales_orders.created_at))'))
                ->orderBy($orderCol, $direction)
                ->paginate($perPage)
                ->withQueryString();
        } else {
            // Default: per_product
            $orderCol = match ($sortBy) {
                'revenue' => 'total_revenue',
                'profit' => 'total_profit',
                'margin' => 'profit_margin',
                'qty' => 'total_quantity_sold',
                'name' => 'products.name',
                'sku' => 'products.sku',
                default => 'total_cogs',
            };

            $cogsReport = (clone $baseQuery)
                ->select(
                    'products.id as product_id',
                    'products.name as product_name',
                    'products.sku',
                    'products.barcode',
                    'categories.name as category_name',
                    'warehouses.id as warehouse_id',
                    'warehouses.name as warehouse_name',
                    new Expression('SUM(sales_order_items.quantity) as total_quantity_sold'),
                    new Expression('AVG(COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0)) as avg_unit_cost'),
                    new Expression('SUM(sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0)) as total_cogs'),
                    new Expression('SUM(sales_order_items.total_amount) as total_revenue'),
                    new Expression('SUM(sales_order_items.total_amount - (sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0))) as total_profit'),
                    new Expression('CASE WHEN SUM(sales_order_items.total_amount) > 0 THEN ((SUM(sales_order_items.total_amount - (sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0))) / SUM(sales_order_items.total_amount)) * 100) ELSE 0 END as profit_margin')
                )
                ->groupBy('products.id', 'products.name', 'products.sku', 'products.barcode', 'categories.name', 'warehouses.id', 'warehouses.name')
                ->orderBy($orderCol, $direction)
                ->paginate($perPage)
                ->withQueryString();
        }

        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $categories = Category::query()->where('is_active', true)->orderBy('name')->get();
        $products = Product::query()->select('id', 'name', 'sku')->orderBy('name')->get();
        $currency = Setting::getValue('currency', 'BDT');

        return view('reports.cogs', compact(
            'cogsReport',
            'warehouses',
            'categories',
            'products',
            'reportType',
            'period',
            'dateFrom',
            'dateTo',
            'warehouseId',
            'categoryId',
            'productId',
            'search',
            'sortBy',
            'direction',
            'totalQuantitySold',
            'totalCOGS',
            'totalRevenue',
            'totalProfit',
            'profitMargin',
            'totalProductsSold',
            'totalOrdersCount',
            'currency',
            'pinVerified'
        ));
    }

    /**
     * Export COGS Report as PDF.
     */
    public function exportCogsReportPdf(Request $request)
    {
        $reportType = $request->get('report_type', 'per_product');
        $period = $request->get('period', 'this_month');
        $warehouseId = $request->get('warehouse_id');
        $categoryId = $request->get('category_id');
        $productId = $request->get('product_id');
        $search = $request->get('search');
        $sortBy = $request->get('sort_by', 'cogs');
        $direction = strtolower($request->get('direction', 'desc')) === 'asc' ? 'asc' : 'desc';

        $dateRange = $this->resolveDateRange($period, $request->get('date_from'), $request->get('date_to'));
        $dateFrom = $dateRange['from'];
        $dateTo = $dateRange['to'];

        $baseQuery = app('db')->table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->leftJoin('warehouses', 'sales_orders.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->where('sales_order_items.tenant_id', tenant('id'))
            ->whereNull('sales_orders.deleted_at')
            ->whereNotIn('sales_orders.status', [SalesOrder::STATUS_VOIDED, SalesOrder::STATUS_CANCELLED, SalesOrder::STATUS_REFUNDED])
            ->whereBetween(app('db')->raw('DATE(COALESCE(sales_orders.order_date, sales_orders.created_at))'), [$dateFrom, $dateTo])
            ->when($warehouseId, fn ($q) => $q->where('sales_orders.warehouse_id', $warehouseId))
            ->when($productId, fn ($q) => $q->where('products.id', $productId))
            ->when($categoryId, fn ($q) => $q->where('products.category_id', $categoryId))
            ->when($search, function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('products.name', 'like', "%{$term}%")
                        ->orWhere('products.sku', 'like', "%{$term}%")
                        ->orWhere('categories.name', 'like', "%{$term}%");
                });
            });

        $summary = (clone $baseQuery)
            ->select(
                new Expression('COALESCE(SUM(sales_order_items.quantity), 0) as total_quantity_sold'),
                new Expression('COALESCE(SUM(sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0)), 0) as total_cogs'),
                new Expression('COALESCE(SUM(sales_order_items.total_amount), 0) as total_revenue')
            )->first();

        $totalQuantitySold = (float) ($summary->total_quantity_sold ?? 0);
        $totalCOGS = (float) ($summary->total_cogs ?? 0);
        $totalRevenue = (float) ($summary->total_revenue ?? 0);
        $totalProfit = $totalRevenue - $totalCOGS;
        $profitMargin = $totalRevenue > 0 ? ($totalProfit / $totalRevenue) * 100 : 0;

        $cogsReport = (clone $baseQuery)
            ->select(
                'products.name as product_name',
                'products.sku',
                'categories.name as category_name',
                'warehouses.name as warehouse_name',
                new Expression('SUM(sales_order_items.quantity) as total_quantity_sold'),
                new Expression('AVG(COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0)) as avg_unit_cost'),
                new Expression('SUM(sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0)) as total_cogs'),
                new Expression('SUM(sales_order_items.total_amount) as total_revenue'),
                new Expression('SUM(sales_order_items.total_amount - (sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0))) as total_profit'),
                new Expression('CASE WHEN SUM(sales_order_items.total_amount) > 0 THEN ((SUM(sales_order_items.total_amount - (sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0))) / SUM(sales_order_items.total_amount)) * 100) ELSE 0 END as profit_margin')
            )
            ->groupBy('products.id', 'products.name', 'products.sku', 'categories.name', 'warehouses.name')
            ->orderBy('total_cogs', 'desc')
            ->limit(5000)
            ->get();

        $currency = Setting::getValue('currency', 'BDT');
        $fileName = 'COGS_Report_'.date('Y-m-d_His').'.pdf';

        $filters = [
            'period' => ucwords(str_replace('_', ' ', $period)),
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'warehouse_name' => $warehouseId ? Warehouse::find($warehouseId)?->name : 'All Warehouses',
            'category_name' => $categoryId ? Category::find($categoryId)?->name : 'All Categories',
        ];

        $pdf = Pdf::loadView('reports.cogs-export', compact(
            'cogsReport',
            'filters',
            'totalQuantitySold',
            'totalCOGS',
            'totalRevenue',
            'totalProfit',
            'profitMargin',
            'currency'
        ))->setPaper('a4', 'landscape');

        return $pdf->download($fileName);
    }

    /**
     * Export COGS Report as CSV.
     */
    public function exportCogsReportCsv(Request $request)
    {
        $period = $request->get('period', 'this_month');
        $warehouseId = $request->get('warehouse_id');
        $categoryId = $request->get('category_id');
        $productId = $request->get('product_id');
        $search = $request->get('search');
        $sortBy = $request->get('sort_by', 'cogs');
        $direction = strtolower($request->get('direction', 'desc')) === 'asc' ? 'asc' : 'desc';

        $dateRange = $this->resolveDateRange($period, $request->get('date_from'), $request->get('date_to'));
        $dateFrom = $dateRange['from'];
        $dateTo = $dateRange['to'];

        $baseQuery = app('db')->table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->leftJoin('warehouses', 'sales_orders.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->where('sales_order_items.tenant_id', tenant('id'))
            ->whereNull('sales_orders.deleted_at')
            ->whereNotIn('sales_orders.status', [SalesOrder::STATUS_VOIDED, SalesOrder::STATUS_CANCELLED, SalesOrder::STATUS_REFUNDED])
            ->whereBetween(app('db')->raw('DATE(COALESCE(sales_orders.order_date, sales_orders.created_at))'), [$dateFrom, $dateTo])
            ->when($warehouseId, fn ($q) => $q->where('sales_orders.warehouse_id', $warehouseId))
            ->when($productId, fn ($q) => $q->where('products.id', $productId))
            ->when($categoryId, fn ($q) => $q->where('products.category_id', $categoryId))
            ->when($search, function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('products.name', 'like', "%{$term}%")
                        ->orWhere('products.sku', 'like', "%{$term}%")
                        ->orWhere('categories.name', 'like', "%{$term}%");
                });
            });

        $summary = (clone $baseQuery)
            ->select(
                new Expression('COALESCE(SUM(sales_order_items.quantity), 0) as total_quantity_sold'),
                new Expression('COALESCE(SUM(sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0)), 0) as total_cogs'),
                new Expression('COALESCE(SUM(sales_order_items.total_amount), 0) as total_revenue')
            )->first();

        $totalQuantitySold = (float) ($summary->total_quantity_sold ?? 0);
        $totalCOGS = (float) ($summary->total_cogs ?? 0);
        $totalRevenue = (float) ($summary->total_revenue ?? 0);
        $totalProfit = $totalRevenue - $totalCOGS;
        $profitMargin = $totalRevenue > 0 ? ($totalProfit / $totalRevenue) * 100 : 0;

        $fileName = 'COGS_Report_'.date('Y-m-d_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        return response()->stream(function () use ($baseQuery, $dateFrom, $dateTo, $totalQuantitySold, $totalCOGS, $totalRevenue, $totalProfit, $profitMargin) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['--- COST OF GOODS SOLD (COGS) AUDIT REPORT ---']);
            fputcsv($handle, ['Date Range', $dateFrom.' to '.$dateTo]);
            fputcsv($handle, ['Total Units Sold', 'Total Revenue', 'Total COGS', 'Gross Profit', 'Gross Margin %']);
            fputcsv($handle, [
                number_format($totalQuantitySold, 2),
                number_format($totalRevenue, 2),
                number_format($totalCOGS, 2),
                number_format($totalProfit, 2),
                number_format($profitMargin, 2).'%',
            ]);
            fputcsv($handle, []);

            fputcsv($handle, ['Product Name', 'SKU', 'Category', 'Warehouse', 'Units Sold', 'Avg Unit Cost', 'Total COGS', 'Total Revenue', 'Gross Profit', 'Gross Margin %']);

            $cogsReport = (clone $baseQuery)
                ->select(
                    'products.name as product_name',
                    'products.sku',
                    'categories.name as category_name',
                    'warehouses.name as warehouse_name',
                    new Expression('SUM(sales_order_items.quantity) as total_quantity_sold'),
                    new Expression('AVG(COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0)) as avg_unit_cost'),
                    new Expression('SUM(sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0)) as total_cogs'),
                    new Expression('SUM(sales_order_items.total_amount) as total_revenue'),
                    new Expression('SUM(sales_order_items.total_amount - (sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0))) as total_profit'),
                    new Expression('CASE WHEN SUM(sales_order_items.total_amount) > 0 THEN ((SUM(sales_order_items.total_amount - (sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0))) / SUM(sales_order_items.total_amount)) * 100) ELSE 0 END as profit_margin')
                )
                ->groupBy('products.id', 'products.name', 'products.sku', 'categories.name', 'warehouses.name')
                ->orderBy('total_cogs', 'desc')
                ->get();

            foreach ($cogsReport as $item) {
                fputcsv($handle, [
                    $item->product_name,
                    $item->sku,
                    $item->category_name ?? 'N/A',
                    $item->warehouse_name ?? 'N/A',
                    $item->total_quantity_sold,
                    number_format((float) $item->avg_unit_cost, 2),
                    number_format((float) $item->total_cogs, 2),
                    number_format((float) $item->total_revenue, 2),
                    number_format((float) $item->total_profit, 2),
                    number_format((float) $item->profit_margin, 2).'%',
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Sales Report - Daily, Weekly, Monthly, Yearly or Custom Date Range
     * Modes: All Products Summary, Per Product Breakdown, Per Invoice Ledger
     */
    public function salesReport(Request $request)
    {
        // Check if PIN is verified for viewing financial data
        $pinVerified = $request->session()->get('dashboard_pin_verified', false);

        if ($pinVerified) {
            $request->session()->forget(['dashboard_pin_verified', 'dashboard_pin_verified_at']);
        }

        $reportType = $request->get('report_type', 'all_products'); // all_products, per_product, per_invoice
        $period = $request->get('period', 'monthly');
        $warehouseId = $request->get('warehouse_id');
        $salespersonId = $request->get('salesperson_id');
        $customerId = $request->get('customer_id');
        $categoryId = $request->get('category_id');
        $orderType = $request->get('order_type');
        $paymentStatus = $request->get('payment_status');
        $paymentMethod = $request->get('payment_method');
        $orderStatus = $request->get('order_status', 'active'); // active (completed, processing, confirmed) or specific
        $search = $request->get('search');

        // Calculate date range based on period
        switch ($period) {
            case 'daily':
                $dateFrom = now()->format('Y-m-d');
                $dateTo = now()->format('Y-m-d');
                break;
            case 'weekly':
                $dateFrom = now()->startOfWeek()->format('Y-m-d');
                $dateTo = now()->endOfWeek()->format('Y-m-d');
                break;
            case 'monthly':
                $dateFrom = now()->startOfMonth()->format('Y-m-d');
                $dateTo = now()->endOfMonth()->format('Y-m-d');
                break;
            case 'yearly':
                $dateFrom = now()->startOfYear()->format('Y-m-d');
                $dateTo = now()->endOfYear()->format('Y-m-d');
                break;
            case 'custom':
            default:
                $dateFrom = $request->get('date_from', now()->startOfMonth()->format('Y-m-d'));
                $dateTo = $request->get('date_to', now()->format('Y-m-d'));
                break;
        }

        // Base Orders Query (with soft delete safety and multi-tenancy)
        $ordersBaseQuery = app('db')->table('sales_orders')
            ->leftJoin('customers', 'sales_orders.customer_id', '=', 'customers.id')
            ->leftJoin('warehouses', 'sales_orders.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('users', 'sales_orders.salesperson_id', '=', 'users.id')
            ->whereNull('sales_orders.deleted_at')
            ->where('sales_orders.tenant_id', tenant('id'))
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->when($warehouseId, fn ($q) => $q->where('sales_orders.warehouse_id', $warehouseId))
            ->when($salespersonId, fn ($q) => $q->where('sales_orders.salesperson_id', $salespersonId))
            ->when($customerId, fn ($q) => $q->where('sales_orders.customer_id', $customerId))
            ->when($orderType, fn ($q) => $q->where('sales_orders.order_type', $orderType))
            ->when($paymentStatus, fn ($q) => $q->where('sales_orders.payment_status', $paymentStatus))
            ->when($paymentMethod, fn ($q) => $q->where('sales_orders.payment_method', $paymentMethod))
            ->when($orderStatus === 'active', function ($q) {
                $q->whereIn('sales_orders.status', [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_PROCESSING, SalesOrder::STATUS_CONFIRMED]);
            }, function ($q) use ($orderStatus) {
                if ($orderStatus && $orderStatus !== 'all') {
                    $q->where('sales_orders.status', $orderStatus);
                }
            });

        // Base Items Query
        $itemsBaseQuery = app('db')->table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->leftJoin('warehouses', 'sales_orders.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('customers', 'sales_orders.customer_id', '=', 'customers.id')
            ->whereNull('sales_orders.deleted_at')
            ->where('sales_orders.tenant_id', tenant('id'))
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->when($warehouseId, fn ($q) => $q->where('sales_orders.warehouse_id', $warehouseId))
            ->when($salespersonId, fn ($q) => $q->where('sales_orders.salesperson_id', $salespersonId))
            ->when($customerId, fn ($q) => $q->where('sales_orders.customer_id', $customerId))
            ->when($categoryId, fn ($q) => $q->where('products.category_id', $categoryId))
            ->when($orderType, fn ($q) => $q->where('sales_orders.order_type', $orderType))
            ->when($paymentStatus, fn ($q) => $q->where('sales_orders.payment_status', $paymentStatus))
            ->when($paymentMethod, fn ($q) => $q->where('sales_orders.payment_method', $paymentMethod))
            ->when($orderStatus === 'active', function ($q) {
                $q->whereIn('sales_orders.status', [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_PROCESSING, SalesOrder::STATUS_CONFIRMED]);
            }, function ($q) use ($orderStatus) {
                if ($orderStatus && $orderStatus !== 'all') {
                    $q->where('sales_orders.status', $orderStatus);
                }
            })
            ->when($search, function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('products.name', 'like', "%{$term}%")
                        ->orWhere('products.sku', 'like', "%{$term}%")
                        ->orWhere('sales_orders.order_number', 'like', "%{$term}%")
                        ->orWhere('customers.name', 'like', "%{$term}%")
                        ->orWhere('customers.phone', 'like', "%{$term}%");
                });
            });

        // 1. Financial Order Totals from sales_orders
        $orderFinancials = (clone $ordersBaseQuery)
            ->select(
                new Expression('COALESCE(SUM(sales_orders.subtotal), 0) as total_subtotal'),
                new Expression('COALESCE(SUM(sales_orders.discount_amount + sales_orders.coupon_discount), 0) as total_discount'),
                new Expression('COALESCE(SUM(sales_orders.tax_amount), 0) as total_tax'),
                new Expression('COALESCE(SUM(sales_orders.shipping_cost), 0) as total_shipping'),
                new Expression('COALESCE(SUM(sales_orders.total_amount), 0) as total_revenue'),
                new Expression('COALESCE(SUM(sales_orders.paid_amount), 0) as total_paid'),
                new Expression('COALESCE(SUM(sales_orders.due_amount), 0) as total_due'),
                new Expression('COUNT(DISTINCT sales_orders.id) as total_orders')
            )->first();

        // 2. Line Items Totals from sales_order_items (with COGS fallback to product cost price)
        $itemFinancials = (clone $itemsBaseQuery)
            ->select(
                new Expression('COALESCE(SUM(sales_order_items.quantity), 0) as total_quantity_sold'),
                new Expression('COALESCE(SUM(sales_order_items.total_amount), 0) as item_revenue'),
                new Expression('COALESCE(SUM(sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0)), 0) as total_cogs'),
                new Expression('COUNT(DISTINCT products.id) as total_products')
            )->first();

        $totalSubtotal = (float) ($orderFinancials->total_subtotal ?? 0);
        $totalDiscount = (float) ($orderFinancials->total_discount ?? 0);
        $totalTax = (float) ($orderFinancials->total_tax ?? 0);
        $totalShipping = (float) ($orderFinancials->total_shipping ?? 0);
        $totalRevenue = (float) ($orderFinancials->total_revenue ?? 0);
        $totalPaid = (float) ($orderFinancials->total_paid ?? 0);
        $totalDue = (float) ($orderFinancials->total_due ?? 0);
        $totalOrders = (int) ($orderFinancials->total_orders ?? 0);

        $totalQuantity = (float) ($itemFinancials->total_quantity_sold ?? 0);
        $totalCOGS = (float) ($itemFinancials->total_cogs ?? 0);
        $totalProducts = (int) ($itemFinancials->total_products ?? 0);

        $totalProfit = $totalRevenue - $totalCOGS;
        $profitMargin = $totalRevenue > 0 ? (($totalProfit / $totalRevenue) * 100) : 0;
        $averageOrderValue = $totalOrders > 0 ? ($totalRevenue / $totalOrders) : 0;

        // Payment Method Breakdown
        $paymentMethodsBreakdown = (clone $ordersBaseQuery)
            ->select(
                'sales_orders.payment_method',
                new Expression('COUNT(sales_orders.id) as count'),
                new Expression('SUM(sales_orders.paid_amount) as total_collected')
            )
            ->whereNotNull('sales_orders.payment_method')
            ->groupBy('sales_orders.payment_method')
            ->get();

        // Data based on Report Type
        if ($reportType === 'per_product') {
            $salesData = (clone $itemsBaseQuery)
                ->select(
                    'products.id as product_id',
                    'products.name as product_name',
                    'products.sku',
                    'categories.name as category_name',
                    new Expression('SUM(sales_order_items.quantity) as total_quantity_sold'),
                    new Expression('SUM(sales_order_items.total_amount) as total_revenue'),
                    new Expression('SUM(sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0)) as total_cogs'),
                    new Expression('SUM(sales_order_items.total_amount - (sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0))) as total_profit'),
                    new Expression('COUNT(DISTINCT sales_orders.id) as total_orders')
                )
                ->groupBy('products.id', 'products.name', 'products.sku', 'categories.name')
                ->orderBy('total_revenue', 'desc')
                ->paginate((int) $request->get('per_page', 25))
                ->withQueryString();
        } elseif ($reportType === 'per_invoice') {
            $salesData = (clone $ordersBaseQuery)
                ->when($search, function ($q, $term) {
                    $q->where(function ($sub) use ($term) {
                        $sub->where('sales_orders.order_number', 'like', "%{$term}%")
                            ->orWhere('customers.name', 'like', "%{$term}%")
                            ->orWhere('customers.phone', 'like', "%{$term}%");
                    });
                })
                ->select(
                    'sales_orders.id',
                    'sales_orders.order_number',
                    'sales_orders.order_date',
                    'sales_orders.order_type',
                    'sales_orders.status',
                    'sales_orders.payment_status',
                    'sales_orders.payment_method',
                    'sales_orders.subtotal',
                    'sales_orders.discount_amount',
                    'sales_orders.coupon_discount',
                    'sales_orders.tax_amount',
                    'sales_orders.total_amount',
                    'sales_orders.paid_amount',
                    'sales_orders.due_amount',
                    'customers.name as customer_name',
                    'customers.phone as customer_phone',
                    'warehouses.name as warehouse_name',
                    'users.name as salesperson_name',
                    new Expression('(SELECT COUNT(*) FROM sales_order_items WHERE sales_order_items.sales_order_id = sales_orders.id) as items_count')
                )
                ->orderBy('sales_orders.order_date', 'desc')
                ->orderBy('sales_orders.id', 'desc')
                ->paginate((int) $request->get('per_page', 25))
                ->withQueryString();
        } else {
            $salesData = $orderFinancials;
        }

        // Dropdowns data
        $warehouses = Warehouse::select('id', 'name')->where('is_active', true)->orderBy('name')->get();
        $salespersons = User::select('id', 'name')->orderBy('name')->get();
        $customers = Customer::select('id', 'name')->orderBy('name')->get();
        $categories = Category::select('id', 'name')->orderBy('name')->get();
        $currency = Setting::getValue('currency', 'BDT');
        $managerPinLockTimeoutSeconds = (int) Setting::getValue('manager_pin_lock_timeout', 15);

        return view('reports.sales', compact(
            'salesData',
            'reportType',
            'period',
            'dateFrom',
            'dateTo',
            'totalSubtotal',
            'totalDiscount',
            'totalTax',
            'totalShipping',
            'totalRevenue',
            'totalPaid',
            'totalDue',
            'totalQuantity',
            'totalCOGS',
            'totalProfit',
            'profitMargin',
            'totalOrders',
            'totalProducts',
            'averageOrderValue',
            'paymentMethodsBreakdown',
            'pinVerified',
            'warehouses',
            'salespersons',
            'customers',
            'categories',
            'currency',
            'managerPinLockTimeoutSeconds',
            'warehouseId',
            'salespersonId',
            'customerId',
            'categoryId',
            'orderType',
            'paymentStatus',
            'paymentMethod',
            'orderStatus',
            'search'
        ));
    }

    /**
     * Export Sales Report as PDF
     */
    public function exportSalesReport(Request $request)
    {
        $pinVerified = $request->session()->get('sales_report_pdf_pin_verified', false);

        if (! $pinVerified) {
            $request->session()->put('sales_report_pdf_redirect', [
                'params' => $request->all(),
            ]);

            return view('reports.verify-pin-pdf');
        }

        $request->session()->forget(['sales_report_pdf_pin_verified', 'sales_report_pdf_pin_verified_at']);

        $reportType = $request->get('report_type', 'all_products');
        $period = $request->get('period', 'monthly');
        $warehouseId = $request->get('warehouse_id');
        $salespersonId = $request->get('salesperson_id');
        $customerId = $request->get('customer_id');
        $categoryId = $request->get('category_id');
        $orderType = $request->get('order_type');
        $paymentStatus = $request->get('payment_status');
        $paymentMethod = $request->get('payment_method');
        $orderStatus = $request->get('order_status', 'active');
        $search = $request->get('search');

        switch ($period) {
            case 'daily':
                $dateFrom = now()->format('Y-m-d');
                $dateTo = now()->format('Y-m-d');
                break;
            case 'weekly':
                $dateFrom = now()->startOfWeek()->format('Y-m-d');
                $dateTo = now()->endOfWeek()->format('Y-m-d');
                break;
            case 'monthly':
                $dateFrom = now()->startOfMonth()->format('Y-m-d');
                $dateTo = now()->endOfMonth()->format('Y-m-d');
                break;
            case 'yearly':
                $dateFrom = now()->startOfYear()->format('Y-m-d');
                $dateTo = now()->endOfYear()->format('Y-m-d');
                break;
            case 'custom':
            default:
                $dateFrom = $request->get('date_from', now()->startOfMonth()->format('Y-m-d'));
                $dateTo = $request->get('date_to', now()->format('Y-m-d'));
                break;
        }

        $ordersBaseQuery = app('db')->table('sales_orders')
            ->leftJoin('customers', 'sales_orders.customer_id', '=', 'customers.id')
            ->leftJoin('warehouses', 'sales_orders.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('users', 'sales_orders.salesperson_id', '=', 'users.id')
            ->whereNull('sales_orders.deleted_at')
            ->where('sales_orders.tenant_id', tenant('id'))
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->when($warehouseId, fn ($q) => $q->where('sales_orders.warehouse_id', $warehouseId))
            ->when($salespersonId, fn ($q) => $q->where('sales_orders.salesperson_id', $salespersonId))
            ->when($customerId, fn ($q) => $q->where('sales_orders.customer_id', $customerId))
            ->when($orderType, fn ($q) => $q->where('sales_orders.order_type', $orderType))
            ->when($paymentStatus, fn ($q) => $q->where('sales_orders.payment_status', $paymentStatus))
            ->when($paymentMethod, fn ($q) => $q->where('sales_orders.payment_method', $paymentMethod))
            ->when($orderStatus === 'active', function ($q) {
                $q->whereIn('sales_orders.status', [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_PROCESSING, SalesOrder::STATUS_CONFIRMED]);
            }, function ($q) use ($orderStatus) {
                if ($orderStatus && $orderStatus !== 'all') {
                    $q->where('sales_orders.status', $orderStatus);
                }
            });

        $itemsBaseQuery = app('db')->table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->whereNull('sales_orders.deleted_at')
            ->where('sales_orders.tenant_id', tenant('id'))
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->when($warehouseId, fn ($q) => $q->where('sales_orders.warehouse_id', $warehouseId))
            ->when($salespersonId, fn ($q) => $q->where('sales_orders.salesperson_id', $salespersonId))
            ->when($customerId, fn ($q) => $q->where('sales_orders.customer_id', $customerId))
            ->when($categoryId, fn ($q) => $q->where('products.category_id', $categoryId))
            ->when($orderType, fn ($q) => $q->where('sales_orders.order_type', $orderType))
            ->when($paymentStatus, fn ($q) => $q->where('sales_orders.payment_status', $paymentStatus))
            ->when($paymentMethod, fn ($q) => $q->where('sales_orders.payment_method', $paymentMethod))
            ->when($orderStatus === 'active', function ($q) {
                $q->whereIn('sales_orders.status', [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_PROCESSING, SalesOrder::STATUS_CONFIRMED]);
            }, function ($q) use ($orderStatus) {
                if ($orderStatus && $orderStatus !== 'all') {
                    $q->where('sales_orders.status', $orderStatus);
                }
            });

        $orderFinancials = (clone $ordersBaseQuery)
            ->select(
                new Expression('COALESCE(SUM(sales_orders.subtotal), 0) as total_subtotal'),
                new Expression('COALESCE(SUM(sales_orders.discount_amount + sales_orders.coupon_discount), 0) as total_discount'),
                new Expression('COALESCE(SUM(sales_orders.tax_amount), 0) as total_tax'),
                new Expression('COALESCE(SUM(sales_orders.total_amount), 0) as total_revenue'),
                new Expression('COALESCE(SUM(sales_orders.paid_amount), 0) as total_paid'),
                new Expression('COALESCE(SUM(sales_orders.due_amount), 0) as total_due'),
                new Expression('COUNT(DISTINCT sales_orders.id) as total_orders')
            )->first();

        $itemFinancials = (clone $itemsBaseQuery)
            ->select(
                new Expression('COALESCE(SUM(sales_order_items.quantity), 0) as total_quantity_sold'),
                new Expression('COALESCE(SUM(sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0)), 0) as total_cogs'),
                new Expression('COUNT(DISTINCT products.id) as total_products')
            )->first();

        $totalRevenue = (float) ($orderFinancials->total_revenue ?? 0);
        $totalPaid = (float) ($orderFinancials->total_paid ?? 0);
        $totalDue = (float) ($orderFinancials->total_due ?? 0);
        $totalDiscount = (float) ($orderFinancials->total_discount ?? 0);
        $totalTax = (float) ($orderFinancials->total_tax ?? 0);
        $totalOrders = (int) ($orderFinancials->total_orders ?? 0);
        $totalQuantity = (float) ($itemFinancials->total_quantity_sold ?? 0);
        $totalCOGS = (float) ($itemFinancials->total_cogs ?? 0);
        $totalProducts = (int) ($itemFinancials->total_products ?? 0);
        $totalProfit = $totalRevenue - $totalCOGS;
        $profitMargin = $totalRevenue > 0 ? (($totalProfit / $totalRevenue) * 100) : 0;
        $averageOrderValue = $totalOrders > 0 ? ($totalRevenue / $totalOrders) : 0;

        if ($reportType === 'per_product') {
            $salesData = (clone $itemsBaseQuery)
                ->select(
                    'products.id as product_id',
                    'products.name as product_name',
                    'products.sku',
                    'categories.name as category_name',
                    new Expression('SUM(sales_order_items.quantity) as total_quantity_sold'),
                    new Expression('SUM(sales_order_items.total_amount) as total_revenue'),
                    new Expression('SUM(sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0)) as total_cogs'),
                    new Expression('SUM(sales_order_items.total_amount - (sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0))) as total_profit'),
                    new Expression('COUNT(DISTINCT sales_orders.id) as total_orders')
                )
                ->groupBy('products.id', 'products.name', 'products.sku', 'categories.name')
                ->orderBy('total_revenue', 'desc')
                ->limit(5000)
                ->get();
        } elseif ($reportType === 'per_invoice') {
            $salesData = (clone $ordersBaseQuery)
                ->select(
                    'sales_orders.order_number',
                    'sales_orders.order_date',
                    'sales_orders.order_type',
                    'sales_orders.status',
                    'sales_orders.payment_status',
                    'sales_orders.payment_method',
                    'sales_orders.subtotal',
                    'sales_orders.discount_amount',
                    'sales_orders.tax_amount',
                    'sales_orders.total_amount',
                    'sales_orders.paid_amount',
                    'sales_orders.due_amount',
                    'customers.name as customer_name',
                    'warehouses.name as warehouse_name'
                )
                ->orderBy('sales_orders.order_date', 'desc')
                ->limit(5000)
                ->get();
        } else {
            $salesData = $orderFinancials;
        }

        $filters = [
            'report_type' => $reportType,
            'period' => $period,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];

        $currency = Setting::getValue('currency', 'BDT');
        $fileName = 'Sales_Report_'.$reportType.'_'.date('Y-m-d_His').'.pdf';

        $pdf = Pdf::loadView('reports.sales-export', compact(
            'salesData',
            'reportType',
            'filters',
            'totalRevenue',
            'totalPaid',
            'totalDue',
            'totalDiscount',
            'totalTax',
            'totalQuantity',
            'totalCOGS',
            'totalProfit',
            'profitMargin',
            'totalOrders',
            'totalProducts',
            'averageOrderValue',
            'currency'
        ))->setPaper('a4', $reportType === 'all_products' ? 'portrait' : 'landscape');

        return $pdf->download($fileName);
    }

    /**
     * Export Sales Report as CSV
     */
    public function exportSalesReportCsv(Request $request)
    {
        $reportType = $request->get('report_type', 'all_products');
        $period = $request->get('period', 'monthly');
        $warehouseId = $request->get('warehouse_id');
        $salespersonId = $request->get('salesperson_id');
        $customerId = $request->get('customer_id');
        $categoryId = $request->get('category_id');
        $orderType = $request->get('order_type');
        $paymentStatus = $request->get('payment_status');
        $paymentMethod = $request->get('payment_method');
        $orderStatus = $request->get('order_status', 'active');
        $search = $request->get('search');

        switch ($period) {
            case 'daily':
                $dateFrom = now()->format('Y-m-d');
                $dateTo = now()->format('Y-m-d');
                break;
            case 'weekly':
                $dateFrom = now()->startOfWeek()->format('Y-m-d');
                $dateTo = now()->endOfWeek()->format('Y-m-d');
                break;
            case 'monthly':
                $dateFrom = now()->startOfMonth()->format('Y-m-d');
                $dateTo = now()->endOfMonth()->format('Y-m-d');
                break;
            case 'yearly':
                $dateFrom = now()->startOfYear()->format('Y-m-d');
                $dateTo = now()->endOfYear()->format('Y-m-d');
                break;
            case 'custom':
            default:
                $dateFrom = $request->get('date_from', now()->startOfMonth()->format('Y-m-d'));
                $dateTo = $request->get('date_to', now()->format('Y-m-d'));
                break;
        }

        $ordersBaseQuery = app('db')->table('sales_orders')
            ->leftJoin('customers', 'sales_orders.customer_id', '=', 'customers.id')
            ->leftJoin('warehouses', 'sales_orders.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('users', 'sales_orders.salesperson_id', '=', 'users.id')
            ->whereNull('sales_orders.deleted_at')
            ->where('sales_orders.tenant_id', tenant('id'))
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->when($warehouseId, fn ($q) => $q->where('sales_orders.warehouse_id', $warehouseId))
            ->when($salespersonId, fn ($q) => $q->where('sales_orders.salesperson_id', $salespersonId))
            ->when($customerId, fn ($q) => $q->where('sales_orders.customer_id', $customerId))
            ->when($orderType, fn ($q) => $q->where('sales_orders.order_type', $orderType))
            ->when($paymentStatus, fn ($q) => $q->where('sales_orders.payment_status', $paymentStatus))
            ->when($paymentMethod, fn ($q) => $q->where('sales_orders.payment_method', $paymentMethod))
            ->when($orderStatus === 'active', function ($q) {
                $q->whereIn('sales_orders.status', [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_PROCESSING, SalesOrder::STATUS_CONFIRMED]);
            }, function ($q) use ($orderStatus) {
                if ($orderStatus && $orderStatus !== 'all') {
                    $q->where('sales_orders.status', $orderStatus);
                }
            });

        $itemsBaseQuery = app('db')->table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->whereNull('sales_orders.deleted_at')
            ->where('sales_orders.tenant_id', tenant('id'))
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->when($warehouseId, fn ($q) => $q->where('sales_orders.warehouse_id', $warehouseId))
            ->when($salespersonId, fn ($q) => $q->where('sales_orders.salesperson_id', $salespersonId))
            ->when($customerId, fn ($q) => $q->where('sales_orders.customer_id', $customerId))
            ->when($categoryId, fn ($q) => $q->where('products.category_id', $categoryId))
            ->when($orderType, fn ($q) => $q->where('sales_orders.order_type', $orderType))
            ->when($paymentStatus, fn ($q) => $q->where('sales_orders.payment_status', $paymentStatus))
            ->when($paymentMethod, fn ($q) => $q->where('sales_orders.payment_method', $paymentMethod))
            ->when($orderStatus === 'active', function ($q) {
                $q->whereIn('sales_orders.status', [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_PROCESSING, SalesOrder::STATUS_CONFIRMED]);
            }, function ($q) use ($orderStatus) {
                if ($orderStatus && $orderStatus !== 'all') {
                    $q->where('sales_orders.status', $orderStatus);
                }
            });

        $orderFinancials = (clone $ordersBaseQuery)
            ->select(
                new Expression('COALESCE(SUM(sales_orders.subtotal), 0) as total_subtotal'),
                new Expression('COALESCE(SUM(sales_orders.discount_amount + sales_orders.coupon_discount), 0) as total_discount'),
                new Expression('COALESCE(SUM(sales_orders.tax_amount), 0) as total_tax'),
                new Expression('COALESCE(SUM(sales_orders.shipping_cost), 0) as total_shipping'),
                new Expression('COALESCE(SUM(sales_orders.total_amount), 0) as total_revenue'),
                new Expression('COALESCE(SUM(sales_orders.paid_amount), 0) as total_paid'),
                new Expression('COALESCE(SUM(sales_orders.due_amount), 0) as total_due'),
                new Expression('COUNT(DISTINCT sales_orders.id) as total_orders')
            )->first();

        $itemFinancials = (clone $itemsBaseQuery)
            ->select(
                new Expression('COALESCE(SUM(sales_order_items.quantity), 0) as total_quantity_sold'),
                new Expression('COALESCE(SUM(sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0)), 0) as total_cogs'),
                new Expression('COUNT(DISTINCT products.id) as total_products')
            )->first();

        $totalRevenue = (float) ($orderFinancials->total_revenue ?? 0);
        $totalPaid = (float) ($orderFinancials->total_paid ?? 0);
        $totalDue = (float) ($orderFinancials->total_due ?? 0);
        $totalDiscount = (float) ($orderFinancials->total_discount ?? 0);
        $totalTax = (float) ($orderFinancials->total_tax ?? 0);
        $totalShipping = (float) ($orderFinancials->total_shipping ?? 0);
        $totalOrders = (int) ($orderFinancials->total_orders ?? 0);

        $totalQuantity = (float) ($itemFinancials->total_quantity_sold ?? 0);
        $totalCOGS = (float) ($itemFinancials->total_cogs ?? 0);
        $totalProducts = (int) ($itemFinancials->total_products ?? 0);
        $totalProfit = $totalRevenue - $totalCOGS;
        $profitMargin = $totalRevenue > 0 ? (($totalProfit / $totalRevenue) * 100) : 0;
        $averageOrderValue = $totalOrders > 0 ? ($totalRevenue / $totalOrders) : 0;

        $fileName = 'Sales_Report_'.$reportType.'_'.date('Y-m-d_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        return response()->stream(function () use ($itemsBaseQuery, $ordersBaseQuery, $reportType, $totalRevenue, $totalPaid, $totalDue, $totalDiscount, $totalTax, $totalShipping, $totalCOGS, $totalProfit, $profitMargin, $totalQuantity, $totalOrders) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['--- SALES ANALYSIS REPORT EXECUTIVE SUMMARY ---']);
            fputcsv($handle, ['Gross Revenue', 'Discounts Given', 'VAT / Taxes', 'Shipping Charges', 'Collected Cash/Digital', 'Receivable Due Balance', 'COGS', 'Gross Profit', 'Margin (%)', 'Invoices Count', 'Units Sold']);
            fputcsv($handle, [
                number_format($totalRevenue, 2),
                number_format($totalDiscount, 2),
                number_format($totalTax, 2),
                number_format($totalShipping, 2),
                number_format($totalPaid, 2),
                number_format($totalDue, 2),
                number_format($totalCOGS, 2),
                number_format($totalProfit, 2),
                number_format($profitMargin, 2).'%',
                $totalOrders,
                number_format($totalQuantity, 2),
            ]);
            fputcsv($handle, []);

            if ($reportType === 'per_product') {
                fputcsv($handle, ['Product Name', 'SKU', 'Category', 'Quantity Sold', 'Revenue', 'COGS', 'Gross Profit', 'Margin (%)', 'Total Orders']);

                $items = (clone $itemsBaseQuery)
                    ->select(
                        'products.name as product_name',
                        'products.sku',
                        'categories.name as category_name',
                        new Expression('SUM(sales_order_items.quantity) as total_quantity_sold'),
                        new Expression('SUM(sales_order_items.total_amount) as total_revenue'),
                        new Expression('SUM(sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0)) as total_cogs'),
                        new Expression('SUM(sales_order_items.total_amount - (sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0))) as total_profit'),
                        new Expression('COUNT(DISTINCT sales_orders.id) as total_orders')
                    )
                    ->groupBy('products.id', 'products.name', 'products.sku', 'categories.name')
                    ->orderBy('total_revenue', 'desc')
                    ->get();

                foreach ($items as $item) {
                    $margin = $item->total_revenue > 0 ? (($item->total_profit / $item->total_revenue) * 100) : 0;
                    fputcsv($handle, [
                        $item->product_name,
                        $item->sku,
                        $item->category_name ?? 'N/A',
                        $item->total_quantity_sold,
                        number_format((float) $item->total_revenue, 2),
                        number_format((float) $item->total_cogs, 2),
                        number_format((float) $item->total_profit, 2),
                        number_format((float) $margin, 2).'%',
                        $item->total_orders,
                    ]);
                }
            } elseif ($reportType === 'per_invoice') {
                fputcsv($handle, ['Invoice #', 'Date', 'Customer', 'Warehouse', 'Order Type', 'Payment Status', 'Payment Method', 'Subtotal', 'Discount', 'Tax', 'Total Amount', 'Paid Amount', 'Due Amount']);

                $invoices = (clone $ordersBaseQuery)
                    ->select(
                        'sales_orders.order_number',
                        'sales_orders.order_date',
                        'sales_orders.order_type',
                        'sales_orders.payment_status',
                        'sales_orders.payment_method',
                        'sales_orders.subtotal',
                        'sales_orders.discount_amount',
                        'sales_orders.tax_amount',
                        'sales_orders.total_amount',
                        'sales_orders.paid_amount',
                        'sales_orders.due_amount',
                        'customers.name as customer_name',
                        'warehouses.name as warehouse_name'
                    )
                    ->orderBy('sales_orders.order_date', 'desc')
                    ->get();

                foreach ($invoices as $inv) {
                    fputcsv($handle, [
                        $inv->order_number,
                        $inv->order_date,
                        $inv->customer_name ?? 'Walk-in Customer',
                        $inv->warehouse_name ?? 'Default',
                        strtoupper($inv->order_type),
                        ucfirst($inv->payment_status),
                        strtoupper($inv->payment_method ?? 'N/A'),
                        number_format((float) $inv->subtotal, 2),
                        number_format((float) $inv->discount_amount, 2),
                        number_format((float) $inv->tax_amount, 2),
                        number_format((float) $inv->total_amount, 2),
                        number_format((float) $inv->paid_amount, 2),
                        number_format((float) $inv->due_amount, 2),
                    ]);
                }
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Verify PIN for Sales Report PDF export.
     */
    public function verifySalesReportPdfPin(Request $request)
    {
        $validated = $request->validate([
            'pin' => 'required|string|min:4|max:8',
        ]);

        $managerPinService = app(ManagerPinService::class);

        if ($managerPinService->verifyPin($validated['pin'])) {
            $request->session()->put('sales_report_pdf_pin_verified', true);
            $request->session()->put('sales_report_pdf_pin_verified_at', now());
            $managerPinService->logOverride(ManagerPinOverride::ACTION_VIEW_PDF, null, null, null, null, $validated['pin'], 'View sales report PDF');
            // Get redirect information
            $redirect = $request->session()->get('sales_report_pdf_redirect', [
                'params' => [],
            ]);

            // Clear redirect info
            $request->session()->forget('sales_report_pdf_redirect');

            // Redirect to export with parameters
            return redirect()->route('reports.sales.export', $redirect['params'])
                ->with('success', 'PIN verified. Generating PDF...');
        }

        return back()->withErrors(['pin' => 'Invalid PIN. Please try again.'])->withInput();
    }

    /**
     * Purchase Report - Daily, Weekly, Monthly, or Custom Date Range
     * Three types: all_products (Financial statement), per_product (Velocity), per_order (Orders ledger)
     */
    public function purchaseReport(Request $request)
    {
        $pinVerified = $this->resolveDashboardPinVerification($request);
        [$period, $dateFrom, $dateTo] = $this->resolveReportDateRange($request);

        $reportType = $request->get('report_type', 'all_products');
        $supplierId = $request->get('supplier_id');
        $warehouseId = $request->get('warehouse_id');
        $categoryId = $request->get('category_id');
        $purchaseStatus = $request->get('purchase_status', 'active');
        $paymentStatus = $request->get('payment_status');
        $search = $request->get('search');
        $sortBy = $request->get('sort_by', 'date');
        $direction = strtolower($request->get('direction', 'desc')) === 'asc' ? 'asc' : 'desc';

        // Base Orders Query
        $ordersQuery = app('db')->table('purchase_orders')
            ->leftJoin('suppliers', 'purchase_orders.supplier_id', '=', 'suppliers.id')
            ->leftJoin('warehouses', 'purchase_orders.warehouse_id', '=', 'warehouses.id')
            ->whereNull('purchase_orders.deleted_at')
            ->where('purchase_orders.tenant_id', tenant('id'))
            ->whereBetween(app('db')->raw('COALESCE(purchase_orders.received_date, purchase_orders.order_date)'), [$dateFrom, $dateTo])
            ->when($supplierId, fn ($q) => $q->where('purchase_orders.supplier_id', $supplierId))
            ->when($warehouseId, fn ($q) => $q->where('purchase_orders.warehouse_id', $warehouseId))
            ->when($purchaseStatus && $purchaseStatus !== 'all', function ($q) use ($purchaseStatus) {
                if ($purchaseStatus === 'active') {
                    $q->whereIn('purchase_orders.status', [PurchaseOrder::STATUS_RECEIVED, 'approved', 'partially_received', 'pending']);
                } else {
                    $q->where('purchase_orders.status', $purchaseStatus);
                }
            })
            ->when($paymentStatus && $paymentStatus !== 'all', function ($q) use ($paymentStatus) {
                if ($paymentStatus === 'paid') {
                    $q->where('purchase_orders.due_amount', '<=', 0);
                } elseif ($paymentStatus === 'partial') {
                    $q->where('purchase_orders.paid_amount', '>', 0)->where('purchase_orders.due_amount', '>', 0);
                } elseif ($paymentStatus === 'due') {
                    $q->where('purchase_orders.paid_amount', '<=', 0)->where('purchase_orders.due_amount', '>', 0);
                }
            })
            ->when($search, function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('purchase_orders.po_number', 'like', "%{$term}%")
                        ->orWhere('suppliers.name', 'like', "%{$term}%")
                        ->orWhere('suppliers.phone', 'like', "%{$term}%");
                });
            });

        // Financial Totals for Executive Summary
        $summary = (clone $ordersQuery)
            ->select(
                new Expression('COALESCE(SUM(purchase_orders.subtotal), 0) as total_subtotal'),
                new Expression('COALESCE(SUM(purchase_orders.discount_amount), 0) as total_discount'),
                new Expression('COALESCE(SUM(purchase_orders.tax_amount), 0) as total_tax'),
                new Expression('COALESCE(SUM(purchase_orders.shipping_cost), 0) as total_shipping'),
                new Expression('COALESCE(SUM(purchase_orders.total_amount), 0) as total_net_invoiced'),
                new Expression('COALESCE(SUM(purchase_orders.paid_amount), 0) as total_paid'),
                new Expression('COALESCE(SUM(purchase_orders.due_amount), 0) as total_due'),
                new Expression('COUNT(purchase_orders.id) as total_orders')
            )->first();

        $totalSubtotal = (float) ($summary->total_subtotal ?? 0);
        $totalDiscount = (float) ($summary->total_discount ?? 0);
        $totalTax = (float) ($summary->total_tax ?? 0);
        $totalShipping = (float) ($summary->total_shipping ?? 0);
        $totalCost = (float) ($summary->total_net_invoiced ?? 0);
        $totalPaid = (float) ($summary->total_paid ?? 0);
        $totalDue = (float) ($summary->total_due ?? 0);
        $totalOrders = (int) ($summary->total_orders ?? 0);
        $averageOrderValue = $totalOrders > 0 ? ($totalCost / $totalOrders) : 0;

        // Base Items Query
        $itemsQuery = app('db')->table('purchase_order_items')
            ->join('purchase_orders', 'purchase_order_items.purchase_order_id', '=', 'purchase_orders.id')
            ->join('products', 'purchase_order_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->leftJoin('suppliers', 'purchase_orders.supplier_id', '=', 'suppliers.id')
            ->leftJoin('warehouses', 'purchase_orders.warehouse_id', '=', 'warehouses.id')
            ->whereNull('purchase_orders.deleted_at')
            ->where('purchase_orders.tenant_id', tenant('id'))
            ->whereBetween(app('db')->raw('COALESCE(purchase_orders.received_date, purchase_orders.order_date)'), [$dateFrom, $dateTo])
            ->when($supplierId, fn ($q) => $q->where('purchase_orders.supplier_id', $supplierId))
            ->when($warehouseId, fn ($q) => $q->where('purchase_orders.warehouse_id', $warehouseId))
            ->when($categoryId, fn ($q) => $q->where('products.category_id', $categoryId))
            ->when($purchaseStatus && $purchaseStatus !== 'all', function ($q) use ($purchaseStatus) {
                if ($purchaseStatus === 'active') {
                    $q->whereIn('purchase_orders.status', [PurchaseOrder::STATUS_RECEIVED, 'approved', 'partially_received', 'pending']);
                } else {
                    $q->where('purchase_orders.status', $purchaseStatus);
                }
            })
            ->when($search, function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('products.name', 'like', "%{$term}%")
                        ->orWhere('products.sku', 'like', "%{$term}%")
                        ->orWhere('purchase_orders.po_number', 'like', "%{$term}%")
                        ->orWhere('suppliers.name', 'like', "%{$term}%");
                });
            });

        $itemSummary = (clone $itemsQuery)
            ->select(
                new Expression('COALESCE(SUM(purchase_order_items.quantity), 0) as total_quantity_purchased'),
                new Expression('COUNT(DISTINCT products.id) as total_products')
            )->first();

        $totalQuantity = (float) ($itemSummary->total_quantity_purchased ?? 0);
        $totalProducts = (int) ($itemSummary->total_products ?? 0);
        $totalPurchaseCost = $totalCost;

        if ($reportType === 'per_product') {
            $orderCol = match ($sortBy) {
                'name' => 'products.name',
                'quantity' => 'total_quantity_purchased',
                'unit_cost' => 'avg_unit_cost',
                'orders' => 'total_orders',
                default => 'total_cost',
            };

            $purchaseData = (clone $itemsQuery)
                ->select(
                    'products.id as product_id',
                    'products.name as product_name',
                    'products.sku',
                    'products.stock_quantity as current_stock',
                    'categories.name as category_name',
                    new Expression('SUM(purchase_order_items.quantity) as total_quantity_purchased'),
                    new Expression('SUM(purchase_order_items.total_amount) as total_cost'),
                    new Expression('AVG(purchase_order_items.unit_cost) as avg_unit_cost'),
                    new Expression('COUNT(DISTINCT purchase_orders.id) as total_orders')
                )
                ->groupBy('products.id', 'products.name', 'products.sku', 'products.stock_quantity', 'categories.name')
                ->orderBy($orderCol, $direction)
                ->paginate((int) $request->get('per_page', 25))
                ->withQueryString();
        } elseif ($reportType === 'per_order') {
            $orderCol = match ($sortBy) {
                'po_number' => 'purchase_orders.po_number',
                'supplier' => 'suppliers.name',
                'total' => 'purchase_orders.total_amount',
                'due' => 'purchase_orders.due_amount',
                default => 'purchase_orders.order_date',
            };

            $purchaseData = (clone $ordersQuery)
                ->select(
                    'purchase_orders.id',
                    'purchase_orders.po_number',
                    'purchase_orders.order_date',
                    'purchase_orders.received_date',
                    'purchase_orders.status',
                    'purchase_orders.subtotal',
                    'purchase_orders.discount_amount',
                    'purchase_orders.tax_amount',
                    'purchase_orders.shipping_cost',
                    'purchase_orders.total_amount',
                    'purchase_orders.paid_amount',
                    'purchase_orders.due_amount',
                    'suppliers.name as supplier_name',
                    'suppliers.phone as supplier_phone',
                    'warehouses.name as warehouse_name'
                )
                ->orderBy($orderCol, $direction)
                ->paginate((int) $request->get('per_page', 25))
                ->withQueryString();
        } else {
            // all_products financial overview
            $topSuppliers = (clone $ordersQuery)
                ->select(
                    'suppliers.id',
                    'suppliers.name',
                    new Expression('COUNT(purchase_orders.id) as order_count'),
                    new Expression('SUM(purchase_orders.total_amount) as total_spend'),
                    new Expression('SUM(purchase_orders.paid_amount) as total_paid'),
                    new Expression('SUM(purchase_orders.due_amount) as total_due')
                )
                ->groupBy('suppliers.id', 'suppliers.name')
                ->orderByDesc('total_spend')
                ->limit(5)
                ->get();

            $topPurchasedProducts = (clone $itemsQuery)
                ->select(
                    'products.id',
                    'products.name',
                    'products.sku',
                    'categories.name as category_name',
                    new Expression('SUM(purchase_order_items.quantity) as total_qty'),
                    new Expression('SUM(purchase_order_items.total_amount) as total_cost')
                )
                ->groupBy('products.id', 'products.name', 'products.sku', 'categories.name')
                ->orderByDesc('total_cost')
                ->limit(5)
                ->get();

            $purchaseData = [
                'top_suppliers' => $topSuppliers,
                'top_products' => $topPurchasedProducts,
            ];
        }

        $suppliers = Supplier::select('id', 'name')->orderBy('name')->get();
        $warehouses = Warehouse::select('id', 'name')->where('is_active', true)->orderBy('name')->get();
        $categories = Category::select('id', 'name')->orderBy('name')->get();
        $currency = Setting::getValue('currency', 'BDT');

        return view('reports.purchase', compact(
            'purchaseData',
            'reportType',
            'period',
            'dateFrom',
            'dateTo',
            'totalSubtotal',
            'totalDiscount',
            'totalTax',
            'totalShipping',
            'totalCost',
            'totalPurchaseCost',
            'totalPaid',
            'totalDue',
            'totalQuantity',
            'totalOrders',
            'totalProducts',
            'averageOrderValue',
            'pinVerified',
            'suppliers',
            'warehouses',
            'categories',
            'supplierId',
            'warehouseId',
            'categoryId',
            'purchaseStatus',
            'paymentStatus',
            'search',
            'sortBy',
            'direction',
            'currency'
        ));
    }

    /**
     * Export Purchase Report as PDF
     */
    public function exportPurchaseReport(Request $request)
    {
        $reportType = $request->get('report_type', 'all_products');
        [$period, $dateFrom, $dateTo] = $this->resolveReportDateRange($request);
        $supplierId = $request->get('supplier_id');
        $warehouseId = $request->get('warehouse_id');
        $categoryId = $request->get('category_id');
        $purchaseStatus = $request->get('purchase_status', 'active');
        $paymentStatus = $request->get('payment_status');
        $search = $request->get('search');
        $sortBy = $request->get('sort_by', 'date');
        $direction = strtolower($request->get('direction', 'desc')) === 'asc' ? 'asc' : 'desc';

        // Base Orders Query
        $ordersQuery = app('db')->table('purchase_orders')
            ->leftJoin('suppliers', 'purchase_orders.supplier_id', '=', 'suppliers.id')
            ->leftJoin('warehouses', 'purchase_orders.warehouse_id', '=', 'warehouses.id')
            ->whereNull('purchase_orders.deleted_at')
            ->where('purchase_orders.tenant_id', tenant('id'))
            ->whereBetween(app('db')->raw('COALESCE(purchase_orders.received_date, purchase_orders.order_date)'), [$dateFrom, $dateTo])
            ->when($supplierId, fn ($q) => $q->where('purchase_orders.supplier_id', $supplierId))
            ->when($warehouseId, fn ($q) => $q->where('purchase_orders.warehouse_id', $warehouseId))
            ->when($purchaseStatus && $purchaseStatus !== 'all', function ($q) use ($purchaseStatus) {
                if ($purchaseStatus === 'active') {
                    $q->whereIn('purchase_orders.status', [PurchaseOrder::STATUS_RECEIVED, 'approved', 'partially_received', 'pending']);
                } else {
                    $q->where('purchase_orders.status', $purchaseStatus);
                }
            })
            ->when($search, function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('purchase_orders.po_number', 'like', "%{$term}%")
                        ->orWhere('suppliers.name', 'like', "%{$term}%");
                });
            });

        $summary = (clone $ordersQuery)
            ->select(
                new Expression('COALESCE(SUM(purchase_orders.subtotal), 0) as total_subtotal'),
                new Expression('COALESCE(SUM(purchase_orders.discount_amount), 0) as total_discount'),
                new Expression('COALESCE(SUM(purchase_orders.tax_amount), 0) as total_tax'),
                new Expression('COALESCE(SUM(purchase_orders.shipping_cost), 0) as total_shipping'),
                new Expression('COALESCE(SUM(purchase_orders.total_amount), 0) as total_net_invoiced'),
                new Expression('COALESCE(SUM(purchase_orders.paid_amount), 0) as total_paid'),
                new Expression('COALESCE(SUM(purchase_orders.due_amount), 0) as total_due'),
                new Expression('COUNT(purchase_orders.id) as total_orders')
            )->first();

        $totalSubtotal = (float) ($summary->total_subtotal ?? 0);
        $totalDiscount = (float) ($summary->total_discount ?? 0);
        $totalTax = (float) ($summary->total_tax ?? 0);
        $totalShipping = (float) ($summary->total_shipping ?? 0);
        $totalCost = (float) ($summary->total_net_invoiced ?? 0);
        $totalPaid = (float) ($summary->total_paid ?? 0);
        $totalDue = (float) ($summary->total_due ?? 0);
        $totalOrders = (int) ($summary->total_orders ?? 0);
        $averageOrderValue = $totalOrders > 0 ? ($totalCost / $totalOrders) : 0;

        // Base Items Query
        $itemsQuery = app('db')->table('purchase_order_items')
            ->join('purchase_orders', 'purchase_order_items.purchase_order_id', '=', 'purchase_orders.id')
            ->join('products', 'purchase_order_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->leftJoin('suppliers', 'purchase_orders.supplier_id', '=', 'suppliers.id')
            ->leftJoin('warehouses', 'purchase_orders.warehouse_id', '=', 'warehouses.id')
            ->whereNull('purchase_orders.deleted_at')
            ->where('purchase_orders.tenant_id', tenant('id'))
            ->whereBetween(app('db')->raw('COALESCE(purchase_orders.received_date, purchase_orders.order_date)'), [$dateFrom, $dateTo])
            ->when($supplierId, fn ($q) => $q->where('purchase_orders.supplier_id', $supplierId))
            ->when($warehouseId, fn ($q) => $q->where('purchase_orders.warehouse_id', $warehouseId))
            ->when($categoryId, fn ($q) => $q->where('products.category_id', $categoryId));

        $itemSummary = (clone $itemsQuery)
            ->select(
                new Expression('COALESCE(SUM(purchase_order_items.quantity), 0) as total_quantity_purchased'),
                new Expression('COUNT(DISTINCT products.id) as total_products')
            )->first();

        $totalQuantity = (float) ($itemSummary->total_quantity_purchased ?? 0);
        $totalProducts = (int) ($itemSummary->total_products ?? 0);

        if ($reportType === 'per_product') {
            $purchaseData = (clone $itemsQuery)
                ->select(
                    'products.name as product_name',
                    'products.sku',
                    'categories.name as category_name',
                    new Expression('SUM(purchase_order_items.quantity) as total_quantity_purchased'),
                    new Expression('SUM(purchase_order_items.total_amount) as total_cost'),
                    new Expression('AVG(purchase_order_items.unit_cost) as avg_unit_cost'),
                    new Expression('COUNT(DISTINCT purchase_orders.id) as total_orders')
                )
                ->groupBy('products.id', 'products.name', 'products.sku', 'categories.name')
                ->orderBy('total_cost', 'desc')
                ->limit(5000)
                ->get();
        } elseif ($reportType === 'per_order') {
            $purchaseData = (clone $ordersQuery)
                ->select(
                    'purchase_orders.po_number',
                    'purchase_orders.order_date',
                    'purchase_orders.status',
                    'purchase_orders.subtotal',
                    'purchase_orders.discount_amount',
                    'purchase_orders.tax_amount',
                    'purchase_orders.shipping_cost',
                    'purchase_orders.total_amount',
                    'purchase_orders.paid_amount',
                    'purchase_orders.due_amount',
                    'suppliers.name as supplier_name',
                    'warehouses.name as warehouse_name'
                )
                ->orderBy('purchase_orders.order_date', 'desc')
                ->limit(5000)
                ->get();
        } else {
            $purchaseData = [
                'top_suppliers' => (clone $ordersQuery)
                    ->select(
                        'suppliers.name',
                        new Expression('COUNT(purchase_orders.id) as order_count'),
                        new Expression('SUM(purchase_orders.total_amount) as total_spend'),
                        new Expression('SUM(purchase_orders.paid_amount) as total_paid'),
                        new Expression('SUM(purchase_orders.due_amount) as total_due')
                    )
                    ->groupBy('suppliers.id', 'suppliers.name')
                    ->orderByDesc('total_spend')
                    ->limit(10)
                    ->get(),
                'top_products' => (clone $itemsQuery)
                    ->select(
                        'products.name',
                        'products.sku',
                        'categories.name as category_name',
                        new Expression('SUM(purchase_order_items.quantity) as total_qty'),
                        new Expression('SUM(purchase_order_items.total_amount) as total_cost')
                    )
                    ->groupBy('products.id', 'products.name', 'products.sku', 'categories.name')
                    ->orderByDesc('total_cost')
                    ->limit(10)
                    ->get(),
            ];
        }

        $filters = [
            'report_type' => $reportType,
            'period' => $period,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];

        $currency = Setting::getValue('currency', 'BDT');
        $fileName = 'Purchase_Report_'.$reportType.'_'.date('Y-m-d_His').'.pdf';

        $pdf = Pdf::loadView('reports.purchase-export', compact(
            'purchaseData',
            'reportType',
            'filters',
            'totalSubtotal',
            'totalDiscount',
            'totalTax',
            'totalShipping',
            'totalCost',
            'totalPaid',
            'totalDue',
            'totalQuantity',
            'totalOrders',
            'totalProducts',
            'averageOrderValue',
            'currency'
        ))->setPaper('a4', 'landscape');

        return $pdf->download($fileName);
    }

    /**
     * Export Purchase Report as CSV
     */
    public function exportPurchaseReportCsv(Request $request)
    {
        $reportType = $request->get('report_type', 'all_products');
        [$period, $dateFrom, $dateTo] = $this->resolveReportDateRange($request);
        $supplierId = $request->get('supplier_id');
        $warehouseId = $request->get('warehouse_id');
        $categoryId = $request->get('category_id');
        $purchaseStatus = $request->get('purchase_status', 'active');
        $search = $request->get('search');

        // Base Orders Query
        $ordersQuery = app('db')->table('purchase_orders')
            ->leftJoin('suppliers', 'purchase_orders.supplier_id', '=', 'suppliers.id')
            ->leftJoin('warehouses', 'purchase_orders.warehouse_id', '=', 'warehouses.id')
            ->whereNull('purchase_orders.deleted_at')
            ->where('purchase_orders.tenant_id', tenant('id'))
            ->whereBetween(app('db')->raw('COALESCE(purchase_orders.received_date, purchase_orders.order_date)'), [$dateFrom, $dateTo])
            ->when($supplierId, fn ($q) => $q->where('purchase_orders.supplier_id', $supplierId))
            ->when($warehouseId, fn ($q) => $q->where('purchase_orders.warehouse_id', $warehouseId))
            ->when($purchaseStatus && $purchaseStatus !== 'all', function ($q) use ($purchaseStatus) {
                if ($purchaseStatus === 'active') {
                    $q->whereIn('purchase_orders.status', [PurchaseOrder::STATUS_RECEIVED, 'approved', 'partially_received', 'pending']);
                } else {
                    $q->where('purchase_orders.status', $purchaseStatus);
                }
            })
            ->when($search, function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('purchase_orders.po_number', 'like', "%{$term}%")
                        ->orWhere('suppliers.name', 'like', "%{$term}%");
                });
            });

        $summary = (clone $ordersQuery)
            ->select(
                new Expression('COALESCE(SUM(purchase_orders.subtotal), 0) as total_subtotal'),
                new Expression('COALESCE(SUM(purchase_orders.discount_amount), 0) as total_discount'),
                new Expression('COALESCE(SUM(purchase_orders.tax_amount), 0) as total_tax'),
                new Expression('COALESCE(SUM(purchase_orders.shipping_cost), 0) as total_shipping'),
                new Expression('COALESCE(SUM(purchase_orders.total_amount), 0) as total_net_invoiced'),
                new Expression('COALESCE(SUM(purchase_orders.paid_amount), 0) as total_paid'),
                new Expression('COALESCE(SUM(purchase_orders.due_amount), 0) as total_due'),
                new Expression('COUNT(purchase_orders.id) as total_orders')
            )->first();

        $totalSubtotal = (float) ($summary->total_subtotal ?? 0);
        $totalDiscount = (float) ($summary->total_discount ?? 0);
        $totalTax = (float) ($summary->total_tax ?? 0);
        $totalShipping = (float) ($summary->total_shipping ?? 0);
        $totalCost = (float) ($summary->total_net_invoiced ?? 0);
        $totalPaid = (float) ($summary->total_paid ?? 0);
        $totalDue = (float) ($summary->total_due ?? 0);
        $totalOrders = (int) ($summary->total_orders ?? 0);

        // Base Items Query
        $itemsQuery = app('db')->table('purchase_order_items')
            ->join('purchase_orders', 'purchase_order_items.purchase_order_id', '=', 'purchase_orders.id')
            ->join('products', 'purchase_order_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->leftJoin('suppliers', 'purchase_orders.supplier_id', '=', 'suppliers.id')
            ->leftJoin('warehouses', 'purchase_orders.warehouse_id', '=', 'warehouses.id')
            ->whereNull('purchase_orders.deleted_at')
            ->where('purchase_orders.tenant_id', tenant('id'))
            ->whereBetween(app('db')->raw('COALESCE(purchase_orders.received_date, purchase_orders.order_date)'), [$dateFrom, $dateTo])
            ->when($supplierId, fn ($q) => $q->where('purchase_orders.supplier_id', $supplierId))
            ->when($warehouseId, fn ($q) => $q->where('purchase_orders.warehouse_id', $warehouseId))
            ->when($categoryId, fn ($q) => $q->where('products.category_id', $categoryId));

        $itemSummary = (clone $itemsQuery)
            ->select(
                new Expression('COALESCE(SUM(purchase_order_items.quantity), 0) as total_quantity_purchased'),
                new Expression('COUNT(DISTINCT products.id) as total_products')
            )->first();

        $totalQuantity = (float) ($itemSummary->total_quantity_purchased ?? 0);
        $totalProducts = (int) ($itemSummary->total_products ?? 0);

        $fileName = 'Purchase_Report_'.$reportType.'_'.date('Y-m-d_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        return response()->stream(function () use ($reportType, $ordersQuery, $itemsQuery, $totalSubtotal, $totalDiscount, $totalTax, $totalShipping, $totalCost, $totalPaid, $totalDue, $totalQuantity, $totalOrders, $totalProducts) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['--- PURCHASE REPORT EXECUTIVE SUMMARY ---']);
            fputcsv($handle, ['Gross Subtotal', 'Discount Given', 'Tax / VAT Paid', 'Shipping Cost', 'Net Invoiced Spend', 'Paid to Vendors', 'Due / Payable to Vendors', 'Units Sourced', 'Purchase Orders', 'Unique Products']);
            fputcsv($handle, [
                number_format($totalSubtotal, 2),
                number_format($totalDiscount, 2),
                number_format($totalTax, 2),
                number_format($totalShipping, 2),
                number_format($totalCost, 2),
                number_format($totalPaid, 2),
                number_format($totalDue, 2),
                number_format($totalQuantity, 2),
                $totalOrders,
                $totalProducts,
            ]);
            fputcsv($handle, []);

            if ($reportType === 'per_product') {
                fputcsv($handle, ['Product Name', 'SKU', 'Category', 'Quantity Purchased', 'Total Cost', 'Average Unit Cost', 'Purchase Orders Count']);
                $items = (clone $itemsQuery)
                    ->select(
                        'products.name as product_name',
                        'products.sku',
                        'categories.name as category_name',
                        new Expression('SUM(purchase_order_items.quantity) as total_quantity_purchased'),
                        new Expression('SUM(purchase_order_items.total_amount) as total_cost'),
                        new Expression('AVG(purchase_order_items.unit_cost) as avg_unit_cost'),
                        new Expression('COUNT(DISTINCT purchase_orders.id) as total_orders')
                    )
                    ->groupBy('products.id', 'products.name', 'products.sku', 'categories.name')
                    ->orderBy('total_cost', 'desc')
                    ->get();

                foreach ($items as $item) {
                    fputcsv($handle, [
                        $item->product_name,
                        $item->sku,
                        $item->category_name ?? 'N/A',
                        $item->total_quantity_purchased,
                        number_format((float) $item->total_cost, 2),
                        number_format((float) $item->avg_unit_cost, 2),
                        $item->total_orders,
                    ]);
                }
            } elseif ($reportType === 'per_order') {
                fputcsv($handle, ['PO Number', 'Date', 'Supplier', 'Warehouse', 'Status', 'Subtotal', 'Discount', 'Tax', 'Shipping', 'Net Total', 'Paid Amount', 'Due Amount']);
                $orders = (clone $ordersQuery)
                    ->select(
                        'purchase_orders.po_number',
                        'purchase_orders.order_date',
                        'purchase_orders.status',
                        'purchase_orders.subtotal',
                        'purchase_orders.discount_amount',
                        'purchase_orders.tax_amount',
                        'purchase_orders.shipping_cost',
                        'purchase_orders.total_amount',
                        'purchase_orders.paid_amount',
                        'purchase_orders.due_amount',
                        'suppliers.name as supplier_name',
                        'warehouses.name as warehouse_name'
                    )
                    ->orderBy('purchase_orders.order_date', 'desc')
                    ->get();

                foreach ($orders as $order) {
                    fputcsv($handle, [
                        $order->po_number,
                        $order->order_date,
                        $order->supplier_name ?? 'N/A',
                        $order->warehouse_name ?? 'Default',
                        ucfirst($order->status),
                        number_format((float) $order->subtotal, 2),
                        number_format((float) $order->discount_amount, 2),
                        number_format((float) $order->tax_amount, 2),
                        number_format((float) $order->shipping_cost, 2),
                        number_format((float) $order->total_amount, 2),
                        number_format((float) $order->paid_amount, 2),
                        number_format((float) $order->due_amount, 2),
                    ]);
                }
            } else {
                // Top suppliers
                fputcsv($handle, ['--- TOP 10 SUPPLIERS BY SPEND ---']);
                fputcsv($handle, ['Supplier Name', 'Orders Count', 'Total Spend', 'Paid to Supplier', 'Due / Payable']);
                $suppliers = (clone $ordersQuery)
                    ->select(
                        'suppliers.name',
                        new Expression('COUNT(purchase_orders.id) as order_count'),
                        new Expression('SUM(purchase_orders.total_amount) as total_spend'),
                        new Expression('SUM(purchase_orders.paid_amount) as total_paid'),
                        new Expression('SUM(purchase_orders.due_amount) as total_due')
                    )
                    ->groupBy('suppliers.id', 'suppliers.name')
                    ->orderByDesc('total_spend')
                    ->limit(10)
                    ->get();

                foreach ($suppliers as $s) {
                    fputcsv($handle, [
                        $s->name ?? 'N/A',
                        $s->order_count,
                        number_format((float) $s->total_spend, 2),
                        number_format((float) $s->total_paid, 2),
                        number_format((float) $s->total_due, 2),
                    ]);
                }
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Verify PIN for Purchase Report PDF export.
     */
    public function verifyPurchaseReportPdfPin(Request $request)
    {
        $validated = $request->validate([
            'pin' => 'required|string|min:4|max:8',
        ]);

        $managerPinService = app(ManagerPinService::class);

        if ($managerPinService->verifyPin($validated['pin'])) {
            $request->session()->put('purchase_report_pdf_pin_verified', true);
            $request->session()->put('purchase_report_pdf_pin_verified_at', now());
            $managerPinService->logOverride(ManagerPinOverride::ACTION_VIEW_PDF, null, null, null, null, $validated['pin'], 'View purchase report PDF');
            // Get redirect information
            $redirect = $request->session()->get('purchase_report_pdf_redirect', [
                'params' => [],
            ]);

            // Clear redirect info
            $request->session()->forget('purchase_report_pdf_redirect');

            // Redirect to export with parameters
            return redirect()->route('reports.purchase.export', $redirect['params'])
                ->with('success', 'PIN verified. Generating PDF...');
        }

        return back()->withErrors(['pin' => 'Invalid PIN. Please try again.'])->withInput();
    }

    /**
     * Stock Ageing Report - shows inventory by age buckets (0-30, 31-60, 61-90, 91-180, 180+ days).
     * Modes:
     * - 'summary': Product-level stock ageing matrix across brackets
     * - 'detailed': Batch / Lot-level stock ageing breakdown
     */
    public function stockAgeingReport(Request $request)
    {
        $pinVerified = $this->resolveDashboardPinVerification($request);

        $reportType = $request->get('report_type', 'summary'); // summary, detailed
        $warehouseId = $request->get('warehouse_id');
        $categoryId = $request->get('category_id');
        $productId = $request->get('product_id');
        $ageBucket = $request->get('age_bucket', 'all'); // all, 0_30, 31_60, 61_90, 91_180, 180_plus, slow_moving, dead_stock
        $search = $request->get('search');
        $sortBy = $request->get('sort_by', 'days_old'); // days_old, value, stock, name, warehouse
        $direction = strtolower($request->get('direction', 'desc')) === 'asc' ? 'asc' : 'desc';
        $perPage = (int) $request->get('per_page', 25);

        $today = now()->startOfDay();

        // 1. Get Batches with quantity > 0
        $batchesQuery = app('db')->table('batches')
            ->join('products', 'batches.product_id', '=', 'products.id')
            ->join('warehouses', 'batches.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->where('batches.tenant_id', tenant('id'))
            ->where('batches.quantity', '>', 0)
            ->whereNull('products.deleted_at')
            ->when($warehouseId, fn ($q) => $q->where('batches.warehouse_id', $warehouseId))
            ->when($productId, fn ($q) => $q->where('batches.product_id', $productId))
            ->when($categoryId, fn ($q) => $q->where('products.category_id', $categoryId))
            ->when($search, function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('products.name', 'like', "%{$term}%")
                        ->orWhere('products.sku', 'like', "%{$term}%")
                        ->orWhere('batches.batch_number', 'like', "%{$term}%");
                });
            })
            ->select(
                'batches.id as batch_id',
                'batches.product_id',
                'batches.warehouse_id',
                'batches.batch_number',
                'batches.quantity',
                'batches.unit_cost',
                'batches.total_cost',
                'batches.received_date',
                'batches.manufacturing_date',
                'batches.created_at as batch_created_at',
                'products.name as product_name',
                'products.sku',
                'products.cost_price as default_cost_price',
                'categories.name as category_name',
                'warehouses.name as warehouse_name'
            );

        $batches = $batchesQuery->get();

        $allAgeingItems = collect();
        $coveredProductWarehouses = [];

        foreach ($batches as $batch) {
            $refDate = $batch->received_date
                ? Carbon::parse($batch->received_date)->startOfDay()
                : ($batch->manufacturing_date ? Carbon::parse($batch->manufacturing_date)->startOfDay() : Carbon::parse($batch->batch_created_at)->startOfDay());
            $daysOld = (int) max(0, $refDate->diffInDays($today, false));

            $bucket = match (true) {
                $daysOld <= 30 => '0-30 days',
                $daysOld <= 60 => '31-60 days',
                $daysOld <= 90 => '61-90 days',
                $daysOld <= 180 => '91-180 days',
                default => '180+ days',
            };

            $unitCost = (float) (($batch->unit_cost && $batch->unit_cost > 0) ? $batch->unit_cost : ($batch->default_cost_price ?? 0));
            $qty = (float) $batch->quantity;
            $val = (float) ($batch->total_cost ?: ($qty * $unitCost));

            $key = $batch->product_id.'_'.$batch->warehouse_id;
            $coveredProductWarehouses[$key] = ($coveredProductWarehouses[$key] ?? 0) + $qty;

            $allAgeingItems->push((object) [
                'type' => 'batch',
                'batch_id' => $batch->batch_id,
                'product_id' => $batch->product_id,
                'product_name' => $batch->product_name,
                'sku' => $batch->sku,
                'category_name' => $batch->category_name ?? 'Uncategorized',
                'warehouse_id' => $batch->warehouse_id,
                'warehouse_name' => $batch->warehouse_name,
                'batch_number' => $batch->batch_number ?: 'BATCH-'.$batch->batch_id,
                'sourcing_date' => $refDate->format('Y-m-d'),
                'days_old' => $daysOld,
                'age_bucket' => $bucket,
                'quantity' => $qty,
                'unit_cost' => $unitCost,
                'total_value' => $val,
            ]);
        }

        // 2. Also check stock_ledgers latest balance for products without batch records or with unbatched remainder
        $latestLedgerSub = app('db')->table('stock_ledgers')
            ->select('product_id', 'warehouse_id', app('db')->raw('MAX(id) as max_ledger_id'))
            ->where('tenant_id', tenant('id'))
            ->groupBy('product_id', 'warehouse_id');

        $ledgerBalances = app('db')->table('stock_ledgers as sl')
            ->joinSub($latestLedgerSub, 'latest', function ($join) {
                $join->on('sl.id', '=', 'latest.max_ledger_id');
            })
            ->join('products', 'sl.product_id', '=', 'products.id')
            ->join('warehouses', 'sl.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->where('sl.tenant_id', tenant('id'))
            ->where('sl.balance_quantity', '>', 0)
            ->whereNull('products.deleted_at')
            ->when($warehouseId, fn ($q) => $q->where('sl.warehouse_id', $warehouseId))
            ->when($productId, fn ($q) => $q->where('sl.product_id', $productId))
            ->when($categoryId, fn ($q) => $q->where('products.category_id', $categoryId))
            ->when($search, function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('products.name', 'like', "%{$term}%")
                        ->orWhere('products.sku', 'like', "%{$term}%")
                        ->orWhere('warehouses.name', 'like', "%{$term}%");
                });
            })
            ->select(
                'sl.product_id',
                'sl.warehouse_id',
                'sl.balance_quantity',
                'sl.balance_cost',
                'products.name as product_name',
                'products.sku',
                'products.cost_price',
                'products.created_at as product_created_at',
                'categories.name as category_name',
                'warehouses.name as warehouse_name'
            )
            ->get();

        foreach ($ledgerBalances as $ledger) {
            $key = $ledger->product_id.'_'.$ledger->warehouse_id;
            $batchedQty = $coveredProductWarehouses[$key] ?? 0;
            $unbatchedQty = (float) $ledger->balance_quantity - $batchedQty;

            if ($unbatchedQty > 0.0001) {
                // Find latest inbound transaction date
                $lastIn = app('db')->table('stock_ledgers')
                    ->where('tenant_id', tenant('id'))
                    ->where('product_id', $ledger->product_id)
                    ->where('warehouse_id', $ledger->warehouse_id)
                    ->where('transaction_type', 'in')
                    ->max('transaction_date');

                $refDate = $lastIn ? Carbon::parse($lastIn)->startOfDay() : Carbon::parse($ledger->product_created_at ?? now())->startOfDay();
                $daysOld = (int) max(0, $refDate->diffInDays($today, false));

                $bucket = match (true) {
                    $daysOld <= 30 => '0-30 days',
                    $daysOld <= 60 => '31-60 days',
                    $daysOld <= 90 => '61-90 days',
                    $daysOld <= 180 => '91-180 days',
                    default => '180+ days',
                };

                $unitCost = (float) ($ledger->cost_price ?: ($ledger->balance_cost > 0 ? $ledger->balance_cost / $ledger->balance_quantity : 0));
                $val = $unbatchedQty * $unitCost;

                $allAgeingItems->push((object) [
                    'type' => 'ledger',
                    'batch_id' => null,
                    'product_id' => $ledger->product_id,
                    'product_name' => $ledger->product_name,
                    'sku' => $ledger->sku,
                    'category_name' => $ledger->category_name ?? 'Uncategorized',
                    'warehouse_id' => $ledger->warehouse_id,
                    'warehouse_name' => $ledger->warehouse_name,
                    'batch_number' => 'Standard Stock',
                    'sourcing_date' => $refDate->format('Y-m-d'),
                    'days_old' => $daysOld,
                    'age_bucket' => $bucket,
                    'quantity' => $unbatchedQty,
                    'unit_cost' => $unitCost,
                    'total_value' => $val,
                ]);
            }
        }

        // Global KPIs from allAgeingItems
        $totalQuantity = (float) $allAgeingItems->sum('quantity');
        $totalValue = (float) $allAgeingItems->sum('total_value');
        $bucket0_30Qty = (float) $allAgeingItems->where('age_bucket', '0-30 days')->sum('quantity');
        $bucket0_30Val = (float) $allAgeingItems->where('age_bucket', '0-30 days')->sum('total_value');
        $bucket31_60Qty = (float) $allAgeingItems->where('age_bucket', '31-60 days')->sum('quantity');
        $bucket31_60Val = (float) $allAgeingItems->where('age_bucket', '31-60 days')->sum('total_value');
        $bucket61_90Qty = (float) $allAgeingItems->where('age_bucket', '61-90 days')->sum('quantity');
        $bucket61_90Val = (float) $allAgeingItems->where('age_bucket', '61-90 days')->sum('total_value');
        $bucket91_180Qty = (float) $allAgeingItems->where('age_bucket', '91-180 days')->sum('quantity');
        $bucket91_180Val = (float) $allAgeingItems->where('age_bucket', '91-180 days')->sum('total_value');
        $bucket180PlusQty = (float) $allAgeingItems->where('age_bucket', '180+ days')->sum('quantity');
        $bucket180PlusVal = (float) $allAgeingItems->where('age_bucket', '180+ days')->sum('total_value');

        $deadStockPercent = $totalValue > 0 ? ($bucket180PlusVal / $totalValue) * 100 : 0;
        $avgDaysHolding = $totalQuantity > 0 ? ($allAgeingItems->sum(fn ($i) => $i->quantity * $i->days_old) / $totalQuantity) : 0;

        // Apply age_bucket filter if specified
        $filteredItems = $allAgeingItems;
        if ($ageBucket && $ageBucket !== 'all') {
            $filteredItems = match ($ageBucket) {
                '0_30' => $filteredItems->where('age_bucket', '0-30 days'),
                '31_60' => $filteredItems->where('age_bucket', '31-60 days'),
                '61_90' => $filteredItems->where('age_bucket', '61-90 days'),
                '91_180' => $filteredItems->where('age_bucket', '91-180 days'),
                '180_plus' => $filteredItems->where('age_bucket', '180+ days'),
                'slow_moving' => $filteredItems->whereIn('age_bucket', ['61-90 days', '91-180 days']),
                'dead_stock' => $filteredItems->where('age_bucket', '180+ days'),
                default => $filteredItems,
            };
        }

        // View Mode Resolution
        if ($reportType === 'detailed') {
            // Sort detailed items
            $sortedItems = $filteredItems->sortBy(function ($item) use ($sortBy) {
                return match ($sortBy) {
                    'value' => $item->total_value,
                    'stock' => $item->quantity,
                    'name' => $item->product_name,
                    'warehouse' => $item->warehouse_name,
                    default => $item->days_old,
                };
            }, SORT_REGULAR, $direction === 'desc')->values();

            // Custom manual collection pagination
            $currentPage = LengthAwarePaginator::resolveCurrentPage();
            $currentItems = $sortedItems->slice(($currentPage - 1) * $perPage, $perPage)->all();
            $ageingData = new LengthAwarePaginator($currentItems, $sortedItems->count(), $perPage, $currentPage, [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'query' => $request->query(),
            ]);
        } else {
            // Product Summary Matrix Mode
            $grouped = $filteredItems->groupBy(fn ($i) => $i->product_id.'_'.$i->warehouse_id)->map(function ($items) {
                $first = $items->first();
                $totQty = $items->sum('quantity');
                $totVal = $items->sum('total_value');
                $weightedDays = $totQty > 0 ? ($items->sum(fn ($i) => $i->quantity * $i->days_old) / $totQty) : 0;

                return (object) [
                    'product_id' => $first->product_id,
                    'product_name' => $first->product_name,
                    'sku' => $first->sku,
                    'category_name' => $first->category_name,
                    'warehouse_id' => $first->warehouse_id,
                    'warehouse_name' => $first->warehouse_name,
                    'total_quantity' => $totQty,
                    'unit_cost' => $totQty > 0 ? ($totVal / $totQty) : 0,
                    'total_value' => $totVal,
                    'qty_0_30' => $items->where('age_bucket', '0-30 days')->sum('quantity'),
                    'qty_31_60' => $items->where('age_bucket', '31-60 days')->sum('quantity'),
                    'qty_61_90' => $items->where('age_bucket', '61-90 days')->sum('quantity'),
                    'qty_91_180' => $items->where('age_bucket', '91-180 days')->sum('quantity'),
                    'qty_180_plus' => $items->where('age_bucket', '180+ days')->sum('quantity'),
                    'avg_days_old' => round($weightedDays),
                    'risk_status' => match (true) {
                        $items->where('age_bucket', '180+ days')->sum('quantity') > 0 => 'Dead Stock',
                        $items->where('age_bucket', '91-180 days')->sum('quantity') > 0 => 'At Risk',
                        $items->where('age_bucket', '61-90 days')->sum('quantity') > 0 => 'Slow Moving',
                        default => 'Healthy',
                    },
                ];
            })->values();

            $sortedGrouped = $grouped->sortBy(function ($item) use ($sortBy) {
                return match ($sortBy) {
                    'value' => $item->total_value,
                    'stock' => $item->total_quantity,
                    'name' => $item->product_name,
                    'warehouse' => $item->warehouse_name,
                    default => $item->avg_days_old,
                };
            }, SORT_REGULAR, $direction === 'desc')->values();

            $currentPage = LengthAwarePaginator::resolveCurrentPage();
            $currentItems = $sortedGrouped->slice(($currentPage - 1) * $perPage, $perPage)->all();
            $ageingData = new LengthAwarePaginator($currentItems, $sortedGrouped->count(), $perPage, $currentPage, [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'query' => $request->query(),
            ]);
        }

        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $categories = Category::query()->where('is_active', true)->orderBy('name')->get();
        $products = Product::query()->select('id', 'name', 'sku')->orderBy('name')->get();
        $currency = Setting::getValue('currency', 'BDT');

        $summary = [
            'total_quantity' => $totalQuantity,
            'total_value' => $totalValue,
            'bucket_0_30' => $bucket0_30Qty,
            'bucket_0_30_val' => $bucket0_30Val,
            'bucket_31_60' => $bucket31_60Qty,
            'bucket_31_60_val' => $bucket31_60Val,
            'bucket_61_90' => $bucket61_90Qty,
            'bucket_61_90_val' => $bucket61_90Val,
            'bucket_91_180' => $bucket91_180Qty,
            'bucket_91_180_val' => $bucket91_180Val,
            'bucket_180_plus' => $bucket180PlusQty,
            'bucket_180_plus_val' => $bucket180PlusVal,
            'dead_stock_percent' => $deadStockPercent,
            'avg_days_holding' => round($avgDaysHolding),
        ];

        return view('reports.stock-ageing', compact(
            'ageingData',
            'summary',
            'warehouses',
            'categories',
            'products',
            'reportType',
            'warehouseId',
            'categoryId',
            'productId',
            'ageBucket',
            'search',
            'sortBy',
            'direction',
            'currency',
            'pinVerified'
        ));
    }

    /**
     * Export Stock Ageing Report as PDF.
     */
    public function exportStockAgeingReportPdf(Request $request)
    {
        $warehouseId = $request->get('warehouse_id');
        $categoryId = $request->get('category_id');
        $productId = $request->get('product_id');
        $ageBucket = $request->get('age_bucket', 'all');
        $search = $request->get('search');
        $reportType = $request->get('report_type', 'summary');

        // Reuse resolution logic
        $request->merge(['per_page' => 5000]);
        $viewData = $this->stockAgeingReport($request)->getData();

        $currency = Setting::getValue('currency', 'BDT');
        $fileName = 'Stock_Ageing_Report_'.date('Y-m-d_His').'.pdf';

        $pdf = Pdf::loadView('reports.stock-ageing-export', array_merge($viewData, [
            'currency' => $currency,
        ]))->setPaper('a4', 'landscape');

        return $pdf->download($fileName);
    }

    /**
     * Export Stock Ageing Report as CSV.
     */
    public function exportStockAgeingReportCsv(Request $request)
    {
        $warehouseId = $request->get('warehouse_id');
        $categoryId = $request->get('category_id');
        $productId = $request->get('product_id');
        $ageBucket = $request->get('age_bucket', 'all');
        $search = $request->get('search');
        $reportType = $request->get('report_type', 'summary');

        $request->merge(['per_page' => 10000]);
        $viewData = $this->stockAgeingReport($request)->getData();
        $ageingData = $viewData['ageingData'];
        $summary = $viewData['summary'];

        $fileName = 'Stock_Ageing_Report_'.date('Y-m-d_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        return response()->stream(function () use ($ageingData, $summary, $reportType) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['--- STOCK AGEING INVENTORY AUDIT SUMMARY ---']);
            fputcsv($handle, ['Total Quantity', 'Total Inventory Value', 'Fresh (< 30d)', 'Normal (31-60d)', 'Slow (61-90d)', 'At Risk (91-180d)', 'Dead Stock (180+d)', 'Dead Stock Risk %']);
            fputcsv($handle, [
                number_format($summary['total_quantity'], 2),
                number_format($summary['total_value'], 2),
                number_format($summary['bucket_0_30'], 2),
                number_format($summary['bucket_31_60'], 2),
                number_format($summary['bucket_61_90'], 2),
                number_format($summary['bucket_91_180'], 2),
                number_format($summary['bucket_180_plus'], 2),
                number_format($summary['dead_stock_percent'], 1).'%',
            ]);
            fputcsv($handle, []);

            if ($reportType === 'detailed') {
                fputcsv($handle, ['Product Name', 'SKU', 'Category', 'Warehouse', 'Batch / Lot #', 'Sourcing Date', 'Age (Days)', 'Age Bucket', 'Quantity', 'Unit Cost', 'Total Value']);
                foreach ($ageingData as $item) {
                    fputcsv($handle, [
                        $item->product_name,
                        $item->sku,
                        $item->category_name ?? 'N/A',
                        $item->warehouse_name,
                        $item->batch_number,
                        $item->sourcing_date,
                        $item->days_old,
                        $item->age_bucket,
                        number_format($item->quantity, 2),
                        number_format($item->unit_cost, 2),
                        number_format($item->total_value, 2),
                    ]);
                }
            } else {
                fputcsv($handle, ['Product Name', 'SKU', 'Category', 'Warehouse', 'Total Qty', 'Unit Cost', 'Valuation', '0-30d Qty', '31-60d Qty', '61-90d Qty', '91-180d Qty', '180+d Qty', 'Avg Age (Days)', 'Risk Status']);
                foreach ($ageingData as $item) {
                    fputcsv($handle, [
                        $item->product_name,
                        $item->sku,
                        $item->category_name ?? 'N/A',
                        $item->warehouse_name,
                        number_format($item->total_quantity, 2),
                        number_format($item->unit_cost, 2),
                        number_format($item->total_value, 2),
                        number_format($item->qty_0_30, 2),
                        number_format($item->qty_31_60, 2),
                        number_format($item->qty_61_90, 2),
                        number_format($item->qty_91_180, 2),
                        number_format($item->qty_180_plus, 2),
                        $item->avg_days_old,
                        $item->risk_status,
                    ]);
                }
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Purchase vs Sale Comparison Report.
     */
    public function purchaseVsSaleReport(Request $request)
    {
        $period = $request->get('period', 'monthly');
        ['from' => $dateFrom, 'to' => $dateTo] = $this->resolveDateRange($period, $request->get('date_from'), $request->get('date_to'));
        $search = $request->get('search');
        $currency = Setting::getValue('currency', 'BDT');

        $purchasesQuery = app('db')->table('purchase_order_items')
            ->join('purchase_orders', 'purchase_order_items.purchase_order_id', '=', 'purchase_orders.id')
            ->join('products', 'purchase_order_items.product_id', '=', 'products.id')
            ->whereIn('purchase_orders.status', [PurchaseOrder::STATUS_RECEIVED, 'partially_received', 'approved'])
            ->whereBetween('purchase_orders.order_date', [$dateFrom, $dateTo])
            ->where('purchase_order_items.tenant_id', tenant('id'));

        if ($search) {
            $purchasesQuery->where(function ($q) use ($search) {
                $q->where('products.name', 'like', "%{$search}%")
                    ->orWhere('products.sku', 'like', "%{$search}%");
            });
        }

        $purchases = $purchasesQuery
            ->select(
                'products.id as product_id',
                'products.name as product_name',
                'products.sku',
                app('db')->raw('SUM(purchase_order_items.quantity) as qty_purchased'),
                app('db')->raw('SUM(purchase_order_items.total_amount) as amount_purchased')
            )
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->get()
            ->keyBy('product_id');

        $salesQuery = app('db')->table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->where('sales_order_items.tenant_id', tenant('id'));

        if ($search) {
            $salesQuery->where(function ($q) use ($search) {
                $q->where('products.name', 'like', "%{$search}%")
                    ->orWhere('products.sku', 'like', "%{$search}%");
            });
        }

        $sales = $salesQuery
            ->select(
                'products.id as product_id',
                'products.name as product_name',
                'products.sku',
                app('db')->raw('SUM(sales_order_items.quantity) as qty_sold'),
                app('db')->raw('SUM(sales_order_items.total_amount) as amount_sold')
            )
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->get()
            ->keyBy('product_id');

        $productIds = $purchases->keys()->merge($sales->keys())->unique();
        $comparisonData = collect();

        foreach ($productIds as $pid) {
            $p = $purchases->get($pid);
            $s = $sales->get($pid);
            $qtyPurchased = $p ? (float) $p->qty_purchased : 0;
            $qtySold = $s ? (float) $s->qty_sold : 0;
            $amountPurchased = $p ? (float) $p->amount_purchased : 0;
            $amountSold = $s ? (float) $s->amount_sold : 0;
            $tradeMargin = $amountSold - $amountPurchased;
            $marginPct = $amountSold > 0 ? round(($tradeMargin / $amountSold) * 100, 2) : 0.0;

            $comparisonData->push((object) [
                'product_id' => $pid,
                'product_name' => $p->product_name ?? $s->product_name,
                'sku' => $p->sku ?? $s->sku,
                'qty_purchased' => $qtyPurchased,
                'qty_sold' => $qtySold,
                'qty_variance' => $qtyPurchased - $qtySold,
                'amount_purchased' => $amountPurchased,
                'amount_sold' => $amountSold,
                'trade_margin' => $tradeMargin,
                'margin_pct' => $marginPct,
            ]);
        }

        $comparisonData = $comparisonData->sortByDesc('amount_sold')->values();

        $totalQtyPurchased = (float) $comparisonData->sum('qty_purchased');
        $totalQtySold = (float) $comparisonData->sum('qty_sold');
        $totalAmountPurchased = (float) $comparisonData->sum('amount_purchased');
        $totalAmountSold = (float) $comparisonData->sum('amount_sold');
        $totalGrossTradeMargin = $totalAmountSold - $totalAmountPurchased;
        $totalGrossMarginPct = $totalAmountSold > 0 ? round(($totalGrossTradeMargin / $totalAmountSold) * 100, 2) : 0.0;

        $summary = [
            'total_qty_purchased' => $totalQtyPurchased,
            'total_qty_sold' => $totalQtySold,
            'total_amount_purchased' => $totalAmountPurchased,
            'total_amount_sold' => $totalAmountSold,
            'total_trade_margin' => $totalGrossTradeMargin,
            'total_margin_pct' => $totalGrossMarginPct,
            'total_products' => $comparisonData->count(),
        ];

        return view('reports.purchase-vs-sale', compact(
            'comparisonData',
            'summary',
            'period',
            'dateFrom',
            'dateTo',
            'currency',
            'search'
        ));
    }

    public function exportPurchaseVsSalePdf(Request $request)
    {
        $period = $request->get('period', 'monthly');
        ['from' => $dateFrom, 'to' => $dateTo] = $this->resolveDateRange($period, $request->get('date_from'), $request->get('date_to'));
        $search = $request->get('search');
        $currency = Setting::getValue('currency', 'BDT');

        $purchases = app('db')->table('purchase_order_items')
            ->join('purchase_orders', 'purchase_order_items.purchase_order_id', '=', 'purchase_orders.id')
            ->join('products', 'purchase_order_items.product_id', '=', 'products.id')
            ->whereIn('purchase_orders.status', [PurchaseOrder::STATUS_RECEIVED, 'partially_received', 'approved'])
            ->whereBetween('purchase_orders.order_date', [$dateFrom, $dateTo])
            ->where('purchase_order_items.tenant_id', tenant('id'))
            ->select(
                'products.id as product_id',
                'products.name as product_name',
                'products.sku',
                app('db')->raw('SUM(purchase_order_items.quantity) as qty_purchased'),
                app('db')->raw('SUM(purchase_order_items.total_amount) as amount_purchased')
            )
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->get()
            ->keyBy('product_id');

        $sales = app('db')->table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->where('sales_order_items.tenant_id', tenant('id'))
            ->select(
                'products.id as product_id',
                'products.name as product_name',
                'products.sku',
                app('db')->raw('SUM(sales_order_items.quantity) as qty_sold'),
                app('db')->raw('SUM(sales_order_items.total_amount) as amount_sold')
            )
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->get()
            ->keyBy('product_id');

        $productIds = $purchases->keys()->merge($sales->keys())->unique();
        $comparisonData = collect();

        foreach ($productIds as $pid) {
            $p = $purchases->get($pid);
            $s = $sales->get($pid);
            $qtyPurchased = $p ? (float) $p->qty_purchased : 0;
            $qtySold = $s ? (float) $s->qty_sold : 0;
            $amountPurchased = $p ? (float) $p->amount_purchased : 0;
            $amountSold = $s ? (float) $s->amount_sold : 0;
            $tradeMargin = $amountSold - $amountPurchased;
            $marginPct = $amountSold > 0 ? round(($tradeMargin / $amountSold) * 100, 2) : 0.0;

            $comparisonData->push((object) [
                'product_id' => $pid,
                'product_name' => $p->product_name ?? $s->product_name,
                'sku' => $p->sku ?? $s->sku,
                'qty_purchased' => $qtyPurchased,
                'qty_sold' => $qtySold,
                'qty_variance' => $qtyPurchased - $qtySold,
                'amount_purchased' => $amountPurchased,
                'amount_sold' => $amountSold,
                'trade_margin' => $tradeMargin,
                'margin_pct' => $marginPct,
            ]);
        }

        $comparisonData = $comparisonData->sortByDesc('amount_sold')->values();
        $pdf = Pdf::loadView('reports.purchase-vs-sale-export', compact('comparisonData', 'period', 'dateFrom', 'dateTo', 'currency'))
            ->setPaper('a4', 'landscape');

        return $pdf->download("purchase-vs-sale-{$dateFrom}-to-{$dateTo}.pdf");
    }

    public function exportPurchaseVsSaleCsv(Request $request): StreamedResponse
    {
        $period = $request->get('period', 'monthly');
        ['from' => $dateFrom, 'to' => $dateTo] = $this->resolveDateRange($period, $request->get('date_from'), $request->get('date_to'));
        $search = $request->get('search');
        $currency = Setting::getValue('currency', 'BDT');

        $purchases = app('db')->table('purchase_order_items')
            ->join('purchase_orders', 'purchase_order_items.purchase_order_id', '=', 'purchase_orders.id')
            ->join('products', 'purchase_order_items.product_id', '=', 'products.id')
            ->whereIn('purchase_orders.status', [PurchaseOrder::STATUS_RECEIVED, 'partially_received', 'approved'])
            ->whereBetween('purchase_orders.order_date', [$dateFrom, $dateTo])
            ->where('purchase_order_items.tenant_id', tenant('id'))
            ->select(
                'products.id as product_id',
                'products.name as product_name',
                'products.sku',
                app('db')->raw('SUM(purchase_order_items.quantity) as qty_purchased'),
                app('db')->raw('SUM(purchase_order_items.total_amount) as amount_purchased')
            )
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->get()
            ->keyBy('product_id');

        $sales = app('db')->table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->where('sales_order_items.tenant_id', tenant('id'))
            ->select(
                'products.id as product_id',
                'products.name as product_name',
                'products.sku',
                app('db')->raw('SUM(sales_order_items.quantity) as qty_sold'),
                app('db')->raw('SUM(sales_order_items.total_amount) as amount_sold')
            )
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->get()
            ->keyBy('product_id');

        $productIds = $purchases->keys()->merge($sales->keys())->unique();
        $comparisonData = collect();

        foreach ($productIds as $pid) {
            $p = $purchases->get($pid);
            $s = $sales->get($pid);
            $qtyPurchased = $p ? (float) $p->qty_purchased : 0;
            $qtySold = $s ? (float) $s->qty_sold : 0;
            $amountPurchased = $p ? (float) $p->amount_purchased : 0;
            $amountSold = $s ? (float) $s->amount_sold : 0;
            $tradeMargin = $amountSold - $amountPurchased;
            $marginPct = $amountSold > 0 ? round(($tradeMargin / $amountSold) * 100, 2) : 0.0;

            $comparisonData->push((object) [
                'product_name' => $p->product_name ?? $s->product_name,
                'sku' => $p->sku ?? $s->sku,
                'qty_purchased' => $qtyPurchased,
                'qty_sold' => $qtySold,
                'qty_variance' => $qtyPurchased - $qtySold,
                'amount_purchased' => $amountPurchased,
                'amount_sold' => $amountSold,
                'trade_margin' => $tradeMargin,
                'margin_pct' => $marginPct,
            ]);
        }

        $fileName = "purchase-vs-sale-{$dateFrom}-to-{$dateTo}.csv";

        return response()->streamDownload(function () use ($comparisonData, $dateFrom, $dateTo, $currency) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Purchase vs Sale Comparison Report']);
            fputcsv($handle, ['Period', "{$dateFrom} to {$dateTo}"]);
            fputcsv($handle, []);
            fputcsv($handle, ['Product Name', 'SKU', 'Qty Purchased', 'Qty Sold', 'Qty Variance', "Purchase Amount ({$currency})", "Sale Amount ({$currency})", "Trade Margin ({$currency})", 'Margin %']);

            foreach ($comparisonData as $row) {
                fputcsv($handle, [
                    $row->product_name,
                    $row->sku ?? '',
                    number_format((float) $row->qty_purchased, 2, '.', ''),
                    number_format((float) $row->qty_sold, 2, '.', ''),
                    number_format((float) $row->qty_variance, 2, '.', ''),
                    number_format((float) $row->amount_purchased, 2, '.', ''),
                    number_format((float) $row->amount_sold, 2, '.', ''),
                    number_format((float) $row->trade_margin, 2, '.', ''),
                    number_format((float) $row->margin_pct, 2, '.', '').'%',
                ]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    /**
     * Product Performance Report - Multi-dimensional best & worst selling analysis.
     */
    public function productPerformanceReport(Request $request)
    {
        $period = $request->get('period', 'monthly');
        $sortBy = $request->get('sort_by', 'revenue'); // revenue, quantity, profit, margin, orders, cogs
        $direction = strtolower($request->get('direction', 'desc')) === 'asc' ? 'asc' : 'desc';
        $warehouseId = $request->get('warehouse_id');
        $categoryId = $request->get('category_id');
        $performanceType = $request->get('performance_type', 'all'); // all, high_margin, low_stock
        $search = $request->get('search');

        switch ($period) {
            case 'daily':
                $dateFrom = now()->format('Y-m-d');
                $dateTo = now()->format('Y-m-d');
                break;
            case 'weekly':
                $dateFrom = now()->startOfWeek()->format('Y-m-d');
                $dateTo = now()->endOfWeek()->format('Y-m-d');
                break;
            case 'monthly':
                $dateFrom = now()->startOfMonth()->format('Y-m-d');
                $dateTo = now()->endOfMonth()->format('Y-m-d');
                break;
            case 'yearly':
                $dateFrom = now()->startOfYear()->format('Y-m-d');
                $dateTo = now()->endOfYear()->format('Y-m-d');
                break;
            case 'custom':
            default:
                $dateFrom = $request->get('date_from', now()->startOfMonth()->format('Y-m-d'));
                $dateTo = $request->get('date_to', now()->format('Y-m-d'));
                break;
        }

        $baseQuery = app('db')->table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->leftJoin('warehouses', 'sales_orders.warehouse_id', '=', 'warehouses.id')
            ->whereIn('sales_orders.status', [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_PROCESSING, SalesOrder::STATUS_CONFIRMED])
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->where('sales_orders.tenant_id', tenant('id'))
            ->when($warehouseId, fn ($q) => $q->where('sales_orders.warehouse_id', $warehouseId))
            ->when($categoryId, fn ($q) => $q->where('products.category_id', $categoryId))
            ->when($search, function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('products.name', 'like', "%{$term}%")
                        ->orWhere('products.sku', 'like', "%{$term}%");
                });
            });

        // Summary Calculations for all filtered products
        $summary = (clone $baseQuery)
            ->select(
                new Expression('COALESCE(SUM(sales_order_items.quantity), 0) as total_quantity'),
                new Expression('COALESCE(SUM(sales_order_items.total_amount), 0) as total_revenue'),
                new Expression('COALESCE(SUM(sales_order_items.unit_cost * sales_order_items.quantity), 0) as total_cogs'),
                new Expression('COALESCE(SUM(sales_order_items.total_amount - (sales_order_items.unit_cost * sales_order_items.quantity)), 0) as total_profit'),
                new Expression('COUNT(DISTINCT sales_orders.id) as total_orders'),
                new Expression('COUNT(DISTINCT products.id) as total_products')
            )->first();

        $totalRevenue = (float) ($summary->total_revenue ?? 0);
        $totalQuantity = (float) ($summary->total_quantity ?? 0);
        $totalCOGS = (float) ($summary->total_cogs ?? 0);
        $totalProfit = (float) ($summary->total_profit ?? 0);
        $totalOrders = (int) ($summary->total_orders ?? 0);
        $totalProducts = (int) ($summary->total_products ?? 0);
        $profitMargin = $totalRevenue > 0 ? (($totalProfit / $totalRevenue) * 100) : 0;

        // Top Grossing Product
        $topProduct = (clone $baseQuery)
            ->select('products.name', new Expression('SUM(sales_order_items.total_amount) as rev'))
            ->groupBy('products.id', 'products.name')
            ->orderBy('rev', 'desc')
            ->first();

        $orderColumn = match ($sortBy) {
            'quantity' => 'total_quantity_sold',
            'profit' => 'total_profit',
            'margin' => 'profit_margin',
            'orders' => 'times_sold',
            'cogs' => 'total_cogs',
            default => 'total_revenue',
        };

        $performanceQuery = (clone $baseQuery)
            ->select(
                'products.id as product_id',
                'products.name as product_name',
                'products.sku',
                'products.stock_quantity as current_stock',
                'products.min_stock_level',
                'products.unit',
                'categories.name as category_name',
                new Expression('SUM(sales_order_items.quantity) as total_quantity_sold'),
                new Expression('SUM(sales_order_items.total_amount) as total_revenue'),
                new Expression('SUM(sales_order_items.unit_cost * sales_order_items.quantity) as total_cogs'),
                new Expression('SUM(sales_order_items.total_amount - (sales_order_items.unit_cost * sales_order_items.quantity)) as total_profit'),
                new Expression('CASE WHEN SUM(sales_order_items.total_amount) > 0 THEN ((SUM(sales_order_items.total_amount - (sales_order_items.unit_cost * sales_order_items.quantity)) / SUM(sales_order_items.total_amount)) * 100) ELSE 0 END as profit_margin'),
                new Expression('COUNT(DISTINCT sales_orders.id) as times_sold'),
                new Expression('CASE WHEN SUM(sales_order_items.quantity) > 0 THEN (SUM(sales_order_items.total_amount) / SUM(sales_order_items.quantity)) ELSE 0 END as avg_selling_price')
            )
            ->groupBy(
                'products.id',
                'products.name',
                'products.sku',
                'products.stock_quantity',
                'products.min_stock_level',
                'products.unit',
                'categories.name'
            );

        if ($performanceType === 'low_stock') {
            $performanceQuery->havingRaw('products.stock_quantity <= COALESCE(products.min_stock_level, 5)');
        } elseif ($performanceType === 'high_margin') {
            $performanceQuery->havingRaw('profit_margin >= 30');
        }

        $performanceData = (clone $performanceQuery)
            ->orderBy($orderColumn, $direction)
            ->paginate((int) $request->get('per_page', 25))
            ->withQueryString();

        $warehouses = Warehouse::select('id', 'name')->where('is_active', true)->orderBy('name')->get();
        $categories = Category::select('id', 'name')->orderBy('name')->get();
        $currency = Setting::getValue('currency', 'BDT');

        return view('reports.product-performance', compact(
            'performanceData',
            'period',
            'dateFrom',
            'dateTo',
            'sortBy',
            'direction',
            'totalRevenue',
            'totalQuantity',
            'totalCOGS',
            'totalProfit',
            'totalOrders',
            'totalProducts',
            'profitMargin',
            'topProduct',
            'warehouses',
            'categories',
            'warehouseId',
            'categoryId',
            'performanceType',
            'search',
            'currency'
        ));
    }

    /**
     * Export Product Performance Report as PDF
     */
    public function exportProductPerformancePdf(Request $request)
    {
        $period = $request->get('period', 'monthly');
        $sortBy = $request->get('sort_by', 'revenue');
        $direction = strtolower($request->get('direction', 'desc')) === 'asc' ? 'asc' : 'desc';
        $warehouseId = $request->get('warehouse_id');
        $categoryId = $request->get('category_id');
        $performanceType = $request->get('performance_type', 'all');
        $search = $request->get('search');

        switch ($period) {
            case 'daily':
                $dateFrom = now()->format('Y-m-d');
                $dateTo = now()->format('Y-m-d');
                break;
            case 'weekly':
                $dateFrom = now()->startOfWeek()->format('Y-m-d');
                $dateTo = now()->endOfWeek()->format('Y-m-d');
                break;
            case 'monthly':
                $dateFrom = now()->startOfMonth()->format('Y-m-d');
                $dateTo = now()->endOfMonth()->format('Y-m-d');
                break;
            case 'yearly':
                $dateFrom = now()->startOfYear()->format('Y-m-d');
                $dateTo = now()->endOfYear()->format('Y-m-d');
                break;
            case 'custom':
            default:
                $dateFrom = $request->get('date_from', now()->startOfMonth()->format('Y-m-d'));
                $dateTo = $request->get('date_to', now()->format('Y-m-d'));
                break;
        }

        $baseQuery = app('db')->table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->leftJoin('warehouses', 'sales_orders.warehouse_id', '=', 'warehouses.id')
            ->whereIn('sales_orders.status', [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_PROCESSING, SalesOrder::STATUS_CONFIRMED])
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->where('sales_orders.tenant_id', tenant('id'))
            ->when($warehouseId, fn ($q) => $q->where('sales_orders.warehouse_id', $warehouseId))
            ->when($categoryId, fn ($q) => $q->where('products.category_id', $categoryId))
            ->when($search, function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('products.name', 'like', "%{$term}%")
                        ->orWhere('products.sku', 'like', "%{$term}%");
                });
            });

        $summary = (clone $baseQuery)
            ->select(
                new Expression('COALESCE(SUM(sales_order_items.quantity), 0) as total_quantity'),
                new Expression('COALESCE(SUM(sales_order_items.total_amount), 0) as total_revenue'),
                new Expression('COALESCE(SUM(sales_order_items.unit_cost * sales_order_items.quantity), 0) as total_cogs'),
                new Expression('COALESCE(SUM(sales_order_items.total_amount - (sales_order_items.unit_cost * sales_order_items.quantity)), 0) as total_profit'),
                new Expression('COUNT(DISTINCT sales_orders.id) as total_orders'),
                new Expression('COUNT(DISTINCT products.id) as total_products')
            )->first();

        $totalRevenue = (float) ($summary->total_revenue ?? 0);
        $totalQuantity = (float) ($summary->total_quantity ?? 0);
        $totalCOGS = (float) ($summary->total_cogs ?? 0);
        $totalProfit = (float) ($summary->total_profit ?? 0);
        $totalOrders = (int) ($summary->total_orders ?? 0);
        $totalProducts = (int) ($summary->total_products ?? 0);
        $profitMargin = $totalRevenue > 0 ? (($totalProfit / $totalRevenue) * 100) : 0;

        $orderColumn = match ($sortBy) {
            'quantity' => 'total_quantity_sold',
            'profit' => 'total_profit',
            'margin' => 'profit_margin',
            'orders' => 'times_sold',
            'cogs' => 'total_cogs',
            default => 'total_revenue',
        };

        $performanceQuery = (clone $baseQuery)
            ->select(
                'products.id as product_id',
                'products.name as product_name',
                'products.sku',
                'products.stock_quantity as current_stock',
                'products.min_stock_level',
                'products.unit',
                'categories.name as category_name',
                new Expression('SUM(sales_order_items.quantity) as total_quantity_sold'),
                new Expression('SUM(sales_order_items.total_amount) as total_revenue'),
                new Expression('SUM(sales_order_items.unit_cost * sales_order_items.quantity) as total_cogs'),
                new Expression('SUM(sales_order_items.total_amount - (sales_order_items.unit_cost * sales_order_items.quantity)) as total_profit'),
                new Expression('CASE WHEN SUM(sales_order_items.total_amount) > 0 THEN ((SUM(sales_order_items.total_amount - (sales_order_items.unit_cost * sales_order_items.quantity)) / SUM(sales_order_items.total_amount)) * 100) ELSE 0 END as profit_margin'),
                new Expression('COUNT(DISTINCT sales_orders.id) as times_sold'),
                new Expression('CASE WHEN SUM(sales_order_items.quantity) > 0 THEN (SUM(sales_order_items.total_amount) / SUM(sales_order_items.quantity)) ELSE 0 END as avg_selling_price')
            )
            ->groupBy(
                'products.id',
                'products.name',
                'products.sku',
                'products.stock_quantity',
                'products.min_stock_level',
                'products.unit',
                'categories.name'
            );

        if ($performanceType === 'low_stock') {
            $performanceQuery->havingRaw('products.stock_quantity <= COALESCE(products.min_stock_level, 5)');
        } elseif ($performanceType === 'high_margin') {
            $performanceQuery->havingRaw('profit_margin >= 30');
        }

        $items = (clone $performanceQuery)
            ->orderBy($orderColumn, $direction)
            ->limit(5000)
            ->get();

        $currency = Setting::getValue('currency', 'BDT');
        $fileName = 'Product_Performance_Report_'.date('Y-m-d_His').'.pdf';

        $pdf = Pdf::loadView('reports.product-performance-export', compact(
            'items',
            'period',
            'dateFrom',
            'dateTo',
            'sortBy',
            'direction',
            'totalRevenue',
            'totalQuantity',
            'totalCOGS',
            'totalProfit',
            'totalOrders',
            'totalProducts',
            'profitMargin',
            'currency'
        ))->setPaper('a4', 'landscape');

        return $pdf->download($fileName);
    }

    /**
     * Export Product Performance Report as CSV
     */
    public function exportProductPerformanceCsv(Request $request)
    {
        $period = $request->get('period', 'monthly');
        $sortBy = $request->get('sort_by', 'revenue');
        $direction = strtolower($request->get('direction', 'desc')) === 'asc' ? 'asc' : 'desc';
        $warehouseId = $request->get('warehouse_id');
        $categoryId = $request->get('category_id');
        $performanceType = $request->get('performance_type', 'all');
        $search = $request->get('search');

        switch ($period) {
            case 'daily':
                $dateFrom = now()->format('Y-m-d');
                $dateTo = now()->format('Y-m-d');
                break;
            case 'weekly':
                $dateFrom = now()->startOfWeek()->format('Y-m-d');
                $dateTo = now()->endOfWeek()->format('Y-m-d');
                break;
            case 'monthly':
                $dateFrom = now()->startOfMonth()->format('Y-m-d');
                $dateTo = now()->endOfMonth()->format('Y-m-d');
                break;
            case 'yearly':
                $dateFrom = now()->startOfYear()->format('Y-m-d');
                $dateTo = now()->endOfYear()->format('Y-m-d');
                break;
            case 'custom':
            default:
                $dateFrom = $request->get('date_from', now()->startOfMonth()->format('Y-m-d'));
                $dateTo = $request->get('date_to', now()->format('Y-m-d'));
                break;
        }

        $baseQuery = app('db')->table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->leftJoin('warehouses', 'sales_orders.warehouse_id', '=', 'warehouses.id')
            ->whereIn('sales_orders.status', [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_PROCESSING, SalesOrder::STATUS_CONFIRMED])
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->where('sales_orders.tenant_id', tenant('id'))
            ->when($warehouseId, fn ($q) => $q->where('sales_orders.warehouse_id', $warehouseId))
            ->when($categoryId, fn ($q) => $q->where('products.category_id', $categoryId))
            ->when($search, function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('products.name', 'like', "%{$term}%")
                        ->orWhere('products.sku', 'like', "%{$term}%");
                });
            });

        $summary = (clone $baseQuery)
            ->select(
                new Expression('COALESCE(SUM(sales_order_items.quantity), 0) as total_quantity'),
                new Expression('COALESCE(SUM(sales_order_items.total_amount), 0) as total_revenue'),
                new Expression('COALESCE(SUM(sales_order_items.unit_cost * sales_order_items.quantity), 0) as total_cogs'),
                new Expression('COALESCE(SUM(sales_order_items.total_amount - (sales_order_items.unit_cost * sales_order_items.quantity)), 0) as total_profit'),
                new Expression('COUNT(DISTINCT sales_orders.id) as total_orders'),
                new Expression('COUNT(DISTINCT products.id) as total_products')
            )->first();

        $totalRevenue = (float) ($summary->total_revenue ?? 0);
        $totalQuantity = (float) ($summary->total_quantity ?? 0);
        $totalCOGS = (float) ($summary->total_cogs ?? 0);
        $totalProfit = (float) ($summary->total_profit ?? 0);
        $totalOrders = (int) ($summary->total_orders ?? 0);
        $totalProducts = (int) ($summary->total_products ?? 0);
        $profitMargin = $totalRevenue > 0 ? (($totalProfit / $totalRevenue) * 100) : 0;

        $orderColumn = match ($sortBy) {
            'quantity' => 'total_quantity_sold',
            'profit' => 'total_profit',
            'margin' => 'profit_margin',
            'orders' => 'times_sold',
            'cogs' => 'total_cogs',
            default => 'total_revenue',
        };

        $performanceQuery = (clone $baseQuery)
            ->select(
                'products.id as product_id',
                'products.name as product_name',
                'products.sku',
                'products.stock_quantity as current_stock',
                'products.min_stock_level',
                'products.unit',
                'categories.name as category_name',
                new Expression('SUM(sales_order_items.quantity) as total_quantity_sold'),
                new Expression('SUM(sales_order_items.total_amount) as total_revenue'),
                new Expression('SUM(sales_order_items.unit_cost * sales_order_items.quantity) as total_cogs'),
                new Expression('SUM(sales_order_items.total_amount - (sales_order_items.unit_cost * sales_order_items.quantity)) as total_profit'),
                new Expression('CASE WHEN SUM(sales_order_items.total_amount) > 0 THEN ((SUM(sales_order_items.total_amount - (sales_order_items.unit_cost * sales_order_items.quantity)) / SUM(sales_order_items.total_amount)) * 100) ELSE 0 END as profit_margin'),
                new Expression('COUNT(DISTINCT sales_orders.id) as times_sold'),
                new Expression('CASE WHEN SUM(sales_order_items.quantity) > 0 THEN (SUM(sales_order_items.total_amount) / SUM(sales_order_items.quantity)) ELSE 0 END as avg_selling_price')
            )
            ->groupBy(
                'products.id',
                'products.name',
                'products.sku',
                'products.stock_quantity',
                'products.min_stock_level',
                'products.unit',
                'categories.name'
            );

        if ($performanceType === 'low_stock') {
            $performanceQuery->havingRaw('products.stock_quantity <= COALESCE(products.min_stock_level, 5)');
        } elseif ($performanceType === 'high_margin') {
            $performanceQuery->havingRaw('profit_margin >= 30');
        }

        $fileName = 'Product_Performance_Report_'.date('Y-m-d_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        return response()->stream(function () use ($performanceQuery, $orderColumn, $direction, $totalRevenue, $totalProfit, $totalCOGS, $totalQuantity, $totalOrders, $totalProducts, $profitMargin) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['--- PRODUCT PERFORMANCE REPORT SUMMARY ---']);
            fputcsv($handle, ['Total Revenue', 'Total COGS', 'Total Gross Profit', 'Average Margin (%)', 'Total Quantity Sold', 'Unique Products Sold', 'Total Orders']);
            fputcsv($handle, [
                number_format($totalRevenue, 2),
                number_format($totalCOGS, 2),
                number_format($totalProfit, 2),
                number_format($profitMargin, 2).'%',
                number_format($totalQuantity, 2),
                $totalProducts,
                $totalOrders,
            ]);
            fputcsv($handle, []);

            fputcsv($handle, ['Rank', 'Product Name', 'SKU', 'Category', 'Current Stock', 'Qty Sold', 'Revenue', 'COGS', 'Gross Profit', 'Margin (%)', 'Avg Selling Price', 'Times Sold / Orders']);

            $rank = 1;
            $items = (clone $performanceQuery)->orderBy($orderColumn, $direction)->get();

            foreach ($items as $item) {
                $margin = (float) ($item->profit_margin ?? 0);
                fputcsv($handle, [
                    $rank++,
                    $item->product_name,
                    $item->sku,
                    $item->category_name ?? 'Uncategorized',
                    $item->current_stock ?? 0,
                    $item->total_quantity_sold,
                    number_format((float) $item->total_revenue, 2),
                    number_format((float) $item->total_cogs, 2),
                    number_format((float) $item->total_profit, 2),
                    number_format($margin, 2).'%',
                    number_format((float) $item->avg_selling_price, 2),
                    $item->times_sold,
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Resolve date range from period or custom date parameters.
     */
    protected function resolveDateRange(?string $period = 'this_month', ?string $customFrom = null, ?string $customTo = null): array
    {
        $period = $period ?? 'this_month';

        switch ($period) {
            case 'today':
            case 'daily':
                $dateFrom = now()->format('Y-m-d');
                $dateTo = now()->format('Y-m-d');
                break;
            case 'yesterday':
                $dateFrom = now()->subDay()->format('Y-m-d');
                $dateTo = now()->subDay()->format('Y-m-d');
                break;
            case 'this_week':
            case 'weekly':
                $dateFrom = now()->startOfWeek()->format('Y-m-d');
                $dateTo = now()->endOfWeek()->format('Y-m-d');
                break;
            case 'this_month':
            case 'monthly':
                $dateFrom = now()->startOfMonth()->format('Y-m-d');
                $dateTo = now()->endOfMonth()->format('Y-m-d');
                break;
            case 'last_month':
                $dateFrom = now()->subMonth()->startOfMonth()->format('Y-m-d');
                $dateTo = now()->subMonth()->endOfMonth()->format('Y-m-d');
                break;
            case 'this_quarter':
                $dateFrom = now()->startOfQuarter()->format('Y-m-d');
                $dateTo = now()->endOfQuarter()->format('Y-m-d');
                break;
            case 'this_year':
            case 'yearly':
                $dateFrom = now()->startOfYear()->format('Y-m-d');
                $dateTo = now()->endOfYear()->format('Y-m-d');
                break;
            case 'custom':
            default:
                $dateFrom = $customFrom ?? now()->startOfMonth()->format('Y-m-d');
                $dateTo = $customTo ?? now()->format('Y-m-d');
                break;
        }

        return ['from' => $dateFrom, 'to' => $dateTo];
    }

    /**
     * Resolve report date range from request period filter.
     *
     * @return array{0: string, 1: string, 2: string}
     */
    protected function resolveReportDateRange(Request $request): array
    {
        $period = $request->period ?? 'custom';
        if ($period === 'today') {
            $period = 'daily';
        }

        switch ($period) {
            case 'daily':
                $dateFrom = now()->format('Y-m-d');
                $dateTo = now()->format('Y-m-d');
                break;
            case 'weekly':
                $dateFrom = now()->startOfWeek()->format('Y-m-d');
                $dateTo = now()->endOfWeek()->format('Y-m-d');
                break;
            case 'monthly':
                $dateFrom = now()->startOfMonth()->format('Y-m-d');
                $dateTo = now()->endOfMonth()->format('Y-m-d');
                break;
            case 'custom':
            default:
                $dateFrom = $request->date_from ?? now()->startOfMonth()->format('Y-m-d');
                $dateTo = $request->date_to ?? now()->format('Y-m-d');
                $period = 'custom';
                break;
        }

        return [$period, $dateFrom, $dateTo];
    }

    /**
     * One-time manager PIN unlock for dashboard flash view (clears session after read).
     */
    protected function consumeDashboardPinVerification(Request $request): bool
    {
        $pinVerified = $request->session()->get('dashboard_pin_verified', false);

        if ($pinVerified) {
            $request->session()->forget(['dashboard_pin_verified', 'dashboard_pin_verified_at']);
        }

        return (bool) $pinVerified;
    }

    /**
     * Manager PIN unlock for report pages — stays active until lock timeout so filters still work.
     */
    protected function resolveDashboardPinVerification(Request $request): bool
    {
        if ($request->attributes->has('todays_profit_pin_verified')) {
            return (bool) $request->attributes->get('todays_profit_pin_verified');
        }

        static $timeoutSeconds = null;
        if ($timeoutSeconds === null) {
            $timeoutSeconds = (int) Setting::getValue('manager_pin_lock_timeout', 15);
        }

        if ($timeoutSeconds === -2) {
            $request->attributes->set('todays_profit_pin_verified', true);

            return true;
        }

        if (! $request->hasSession() || ! $request->session()->get('dashboard_pin_verified', false)) {
            $request->attributes->set('todays_profit_pin_verified', false);

            return false;
        }

        if ($timeoutSeconds <= 0) {
            $request->attributes->set('todays_profit_pin_verified', true);

            return true;
        }

        $verifiedAt = $request->session()->get('dashboard_pin_verified_at');
        if (! $verifiedAt) {
            $request->session()->put('dashboard_pin_verified_at', now());
            $request->attributes->set('todays_profit_pin_verified', true);

            return true;
        }

        if (! $verifiedAt instanceof Carbon) {
            $verifiedAt = Carbon::parse($verifiedAt);
        }

        if (abs(now()->diffInSeconds($verifiedAt)) >= $timeoutSeconds) {
            $request->session()->forget(['dashboard_pin_verified', 'dashboard_pin_verified_at']);
            $request->attributes->set('todays_profit_pin_verified', false);

            return false;
        }

        $request->attributes->set('todays_profit_pin_verified', true);

        return true;
    }

    protected function renderTodaysProfitProductsResponse(array $payload, bool $pinVerified): array
    {
        $viewData = compact('payload', 'pinVerified');

        return [
            'tbody' => view('reports.partials.todays-profit.products-tbody', $viewData)->render(),
            'tfoot' => view('reports.partials.todays-profit.products-tfoot', $viewData)->render(),
            'kpi' => view('reports.partials.todays-profit.kpi-cards', $viewData)->render(),
            'kpi_summary' => $payload['kpi_summary'] ?? null,
            'pagination' => view('reports.partials.todays-profit.pagination', [
                'pagination' => $payload['pagination'] ?? [],
                'target' => 'products',
            ])->render(),
            'pin_verified' => $pinVerified,
        ];
    }

    protected function renderTodaysProfitInvoicesResponse(array $payload, bool $pinVerified, bool $includeSummary = true): array
    {
        $viewData = compact('payload', 'pinVerified');

        $response = [
            'tbody' => view('reports.partials.todays-profit.invoices-tbody', $viewData)->render(),
            'pagination' => view('reports.partials.todays-profit.pagination', [
                'pagination' => $payload['pagination'] ?? [],
                'target' => 'invoices',
            ])->render(),
            'pin_verified' => $pinVerified,
        ];

        if ($includeSummary) {
            $response['summary_tbody'] = view('reports.partials.todays-profit.invoice-status-summary', $viewData)->render();
            $response['summary_tfoot'] = view('reports.partials.todays-profit.invoice-status-summary-tfoot', $viewData)->render();
        }

        return $response;
    }

    /**
     * Single Product Profit — overview of profit per product.
     */
    /**
     * Single Product Profit — overview of profit per product.
     */
    public function singleProductProfitReport(Request $request)
    {
        $pinVerified = $this->resolveDashboardPinVerification($request);
        [$period, $dateFrom, $dateTo] = $this->resolveReportDateRange($request);
        $sortBy = $request->get('sort_by', 'profit'); // profit, revenue, quantity, margin, name
        $direction = strtolower($request->get('direction', 'desc')) === 'asc' ? 'asc' : 'desc';
        $warehouseId = $request->get('warehouse_id');
        $categoryId = $request->get('category_id');
        $search = $request->get('search');

        $baseQuery = app('db')->table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->leftJoin('warehouses', 'sales_orders.warehouse_id', '=', 'warehouses.id')
            ->whereNull('sales_orders.deleted_at')
            ->whereIn('sales_orders.status', [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_PROCESSING, SalesOrder::STATUS_CONFIRMED])
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->where('sales_orders.tenant_id', tenant('id'))
            ->when($warehouseId, fn ($q) => $q->where('sales_orders.warehouse_id', $warehouseId))
            ->when($categoryId, fn ($q) => $q->where('products.category_id', $categoryId))
            ->when($search, function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('products.name', 'like', "%{$term}%")
                        ->orWhere('products.sku', 'like', "%{$term}%");
                });
            });

        // Summary Calculations for full filtered set
        $summary = (clone $baseQuery)
            ->select(
                new Expression('COALESCE(SUM(sales_order_items.quantity), 0) as total_quantity_sold'),
                new Expression('COALESCE(SUM(sales_order_items.total_amount), 0) as total_revenue'),
                new Expression('COALESCE(SUM(sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0)), 0) as total_cogs'),
                new Expression('COALESCE(SUM(sales_order_items.total_amount - (sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0))), 0) as total_profit'),
                new Expression('COUNT(sales_order_items.id) as total_sale_lines'),
                new Expression('COUNT(DISTINCT products.id) as total_products')
            )->first();

        $totalRevenue = (float) ($summary->total_revenue ?? 0);
        $totalCogs = (float) ($summary->total_cogs ?? 0);
        $totalProfit = (float) ($summary->total_profit ?? 0);
        $totalQuantity = (float) ($summary->total_quantity_sold ?? 0);
        $totalSaleLines = (int) ($summary->total_sale_lines ?? 0);
        $totalProducts = (int) ($summary->total_products ?? 0);
        $profitMargin = $totalRevenue > 0 ? (($totalProfit / $totalRevenue) * 100) : 0;

        $orderColumn = match ($sortBy) {
            'name' => 'products.name',
            'quantity' => 'total_quantity_sold',
            'revenue' => 'total_revenue',
            'cogs' => 'total_cogs',
            'margin' => 'profit_margin',
            default => 'total_profit',
        };

        $productProfits = (clone $baseQuery)
            ->select(
                'products.id as product_id',
                'products.name as product_name',
                'products.sku',
                'products.stock_quantity as current_stock',
                'categories.name as category_name',
                new Expression('SUM(sales_order_items.quantity) as total_quantity_sold'),
                new Expression('SUM(sales_order_items.total_amount) as total_revenue'),
                new Expression('SUM(sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0)) as total_cogs'),
                new Expression('SUM(sales_order_items.total_amount - (sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0))) as total_profit'),
                new Expression('CASE WHEN SUM(sales_order_items.total_amount) > 0 THEN ((SUM(sales_order_items.total_amount - (sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0))) / SUM(sales_order_items.total_amount)) * 100) ELSE 0 END as profit_margin'),
                new Expression('COUNT(sales_order_items.id) as sale_count'),
                new Expression('AVG(sales_order_items.total_amount - (sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0))) as avg_profit_per_sale')
            )
            ->groupBy('products.id', 'products.name', 'products.sku', 'products.stock_quantity', 'categories.name')
            ->orderBy($orderColumn, $direction)
            ->paginate((int) $request->get('per_page', 25))
            ->withQueryString();

        $warehouses = Warehouse::select('id', 'name')->where('is_active', true)->orderBy('name')->get();
        $categories = Category::select('id', 'name')->orderBy('name')->get();
        $currency = Setting::getValue('currency', 'BDT');

        return view('reports.single-product-profit', compact(
            'productProfits',
            'period',
            'dateFrom',
            'dateTo',
            'sortBy',
            'direction',
            'totalRevenue',
            'totalCogs',
            'totalProfit',
            'totalQuantity',
            'totalSaleLines',
            'totalProducts',
            'profitMargin',
            'pinVerified',
            'warehouses',
            'categories',
            'warehouseId',
            'categoryId',
            'search',
            'currency'
        ));
    }

    /**
     * Single Product Profit — sale-by-sale breakdown for one product.
     */
    public function singleProductProfitShow(Request $request, Product $product)
    {
        $pinVerified = $this->resolveDashboardPinVerification($request);
        [$period, $dateFrom, $dateTo] = $this->resolveReportDateRange($request);
        $warehouseId = $request->get('warehouse_id');

        $baseQuery = app('db')->table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->leftJoin('customers', 'sales_orders.customer_id', '=', 'customers.id')
            ->leftJoin('warehouses', 'sales_orders.warehouse_id', '=', 'warehouses.id')
            ->whereNull('sales_orders.deleted_at')
            ->where('sales_order_items.product_id', $product->id)
            ->whereIn('sales_orders.status', [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_PROCESSING, SalesOrder::STATUS_CONFIRMED])
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->where('sales_orders.tenant_id', tenant('id'))
            ->when($warehouseId, fn ($q) => $q->where('sales_orders.warehouse_id', $warehouseId));

        $saleLines = (clone $baseQuery)
            ->select(
                'sales_order_items.id as line_id',
                'sales_orders.id as order_id',
                'sales_orders.order_number',
                'sales_orders.order_date',
                'sales_orders.order_type',
                'sales_orders.payment_status',
                'sales_order_items.product_name',
                'sales_order_items.quantity',
                'sales_order_items.unit_price',
                new Expression('COALESCE(NULLIF(sales_order_items.unit_cost, 0), '.(float) $product->cost_price.') as unit_cost'),
                'sales_order_items.total_amount as line_revenue',
                new Expression('(sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), '.(float) $product->cost_price.')) as line_cogs'),
                new Expression('(sales_order_items.total_amount - (sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), '.(float) $product->cost_price.'))) as line_profit'),
                'customers.name as customer_name',
                'warehouses.name as warehouse_name'
            )
            ->orderByDesc('sales_orders.order_date')
            ->orderByDesc('sales_orders.id')
            ->paginate(25)
            ->withQueryString();

        $summary = (clone $baseQuery)
            ->selectRaw('
                COALESCE(SUM(sales_order_items.quantity), 0) as total_quantity_sold,
                COALESCE(SUM(sales_order_items.total_amount), 0) as total_revenue,
                COALESCE(SUM(sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), '.(float) $product->cost_price.')), 0) as total_cogs,
                COALESCE(SUM(sales_order_items.total_amount - (sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), '.(float) $product->cost_price.'))), 0) as total_profit,
                COUNT(sales_order_items.id) as sale_count,
                AVG(sales_order_items.total_amount - (sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), '.(float) $product->cost_price.'))) as avg_profit_per_sale
            ')
            ->first();

        $totalRevenue = (float) ($summary->total_revenue ?? 0);
        $totalCogs = (float) ($summary->total_cogs ?? 0);
        $totalProfit = (float) ($summary->total_profit ?? 0);
        $profitMargin = $totalRevenue > 0 ? ($totalProfit / $totalRevenue) * 100 : 0;
        $currency = Setting::getValue('currency', 'BDT');
        $warehouses = Warehouse::select('id', 'name')->where('is_active', true)->orderBy('name')->get();

        return view('reports.single-product-profit-show', compact(
            'product',
            'saleLines',
            'period',
            'dateFrom',
            'dateTo',
            'summary',
            'totalRevenue',
            'totalCogs',
            'totalProfit',
            'profitMargin',
            'pinVerified',
            'currency',
            'warehouses',
            'warehouseId'
        ));
    }

    /**
     * Export Single Product Profit Overview as PDF
     */
    public function exportSingleProductProfitPdf(Request $request)
    {
        [$period, $dateFrom, $dateTo] = $this->resolveReportDateRange($request);
        $sortBy = $request->get('sort_by', 'profit');
        $direction = strtolower($request->get('direction', 'desc')) === 'asc' ? 'asc' : 'desc';
        $warehouseId = $request->get('warehouse_id');
        $categoryId = $request->get('category_id');
        $search = $request->get('search');

        $baseQuery = app('db')->table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->whereNull('sales_orders.deleted_at')
            ->whereIn('sales_orders.status', [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_PROCESSING, SalesOrder::STATUS_CONFIRMED])
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->where('sales_orders.tenant_id', tenant('id'))
            ->when($warehouseId, fn ($q) => $q->where('sales_orders.warehouse_id', $warehouseId))
            ->when($categoryId, fn ($q) => $q->where('products.category_id', $categoryId))
            ->when($search, function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('products.name', 'like', "%{$term}%")
                        ->orWhere('products.sku', 'like', "%{$term}%");
                });
            });

        $summary = (clone $baseQuery)
            ->select(
                new Expression('COALESCE(SUM(sales_order_items.quantity), 0) as total_quantity_sold'),
                new Expression('COALESCE(SUM(sales_order_items.total_amount), 0) as total_revenue'),
                new Expression('COALESCE(SUM(sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0)), 0) as total_cogs'),
                new Expression('COALESCE(SUM(sales_order_items.total_amount - (sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0))), 0) as total_profit'),
                new Expression('COUNT(sales_order_items.id) as total_sale_lines'),
                new Expression('COUNT(DISTINCT products.id) as total_products')
            )->first();

        $totalRevenue = (float) ($summary->total_revenue ?? 0);
        $totalCogs = (float) ($summary->total_cogs ?? 0);
        $totalProfit = (float) ($summary->total_profit ?? 0);
        $totalQuantity = (float) ($summary->total_quantity_sold ?? 0);
        $totalSaleLines = (int) ($summary->total_sale_lines ?? 0);
        $totalProducts = (int) ($summary->total_products ?? 0);
        $profitMargin = $totalRevenue > 0 ? (($totalProfit / $totalRevenue) * 100) : 0;

        $orderColumn = match ($sortBy) {
            'name' => 'products.name',
            'quantity' => 'total_quantity_sold',
            'revenue' => 'total_revenue',
            'cogs' => 'total_cogs',
            'margin' => 'profit_margin',
            default => 'total_profit',
        };

        $items = (clone $baseQuery)
            ->select(
                'products.id as product_id',
                'products.name as product_name',
                'products.sku',
                'categories.name as category_name',
                new Expression('SUM(sales_order_items.quantity) as total_quantity_sold'),
                new Expression('SUM(sales_order_items.total_amount) as total_revenue'),
                new Expression('SUM(sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0)) as total_cogs'),
                new Expression('SUM(sales_order_items.total_amount - (sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0))) as total_profit'),
                new Expression('CASE WHEN SUM(sales_order_items.total_amount) > 0 THEN ((SUM(sales_order_items.total_amount - (sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0))) / SUM(sales_order_items.total_amount)) * 100) ELSE 0 END as profit_margin'),
                new Expression('COUNT(sales_order_items.id) as sale_count'),
                new Expression('AVG(sales_order_items.total_amount - (sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0))) as avg_profit_per_sale')
            )
            ->groupBy('products.id', 'products.name', 'products.sku', 'categories.name')
            ->orderBy($orderColumn, $direction)
            ->limit(5000)
            ->get();

        $currency = Setting::getValue('currency', 'BDT');
        $fileName = 'Single_Product_Profit_Report_'.date('Y-m-d_His').'.pdf';

        $pdf = Pdf::loadView('reports.single-product-profit-export', compact(
            'items',
            'period',
            'dateFrom',
            'dateTo',
            'totalRevenue',
            'totalCogs',
            'totalProfit',
            'totalQuantity',
            'totalSaleLines',
            'totalProducts',
            'profitMargin',
            'currency'
        ))->setPaper('a4', 'landscape');

        return $pdf->download($fileName);
    }

    /**
     * Export Single Product Profit Overview as CSV
     */
    public function exportSingleProductProfitCsv(Request $request)
    {
        [$period, $dateFrom, $dateTo] = $this->resolveReportDateRange($request);
        $sortBy = $request->get('sort_by', 'profit');
        $direction = strtolower($request->get('direction', 'desc')) === 'asc' ? 'asc' : 'desc';
        $warehouseId = $request->get('warehouse_id');
        $categoryId = $request->get('category_id');
        $search = $request->get('search');

        $baseQuery = app('db')->table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->whereNull('sales_orders.deleted_at')
            ->whereIn('sales_orders.status', [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_PROCESSING, SalesOrder::STATUS_CONFIRMED])
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->where('sales_orders.tenant_id', tenant('id'))
            ->when($warehouseId, fn ($q) => $q->where('sales_orders.warehouse_id', $warehouseId))
            ->when($categoryId, fn ($q) => $q->where('products.category_id', $categoryId))
            ->when($search, function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('products.name', 'like', "%{$term}%")
                        ->orWhere('products.sku', 'like', "%{$term}%");
                });
            });

        $summary = (clone $baseQuery)
            ->select(
                new Expression('COALESCE(SUM(sales_order_items.quantity), 0) as total_quantity_sold'),
                new Expression('COALESCE(SUM(sales_order_items.total_amount), 0) as total_revenue'),
                new Expression('COALESCE(SUM(sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0)), 0) as total_cogs'),
                new Expression('COALESCE(SUM(sales_order_items.total_amount - (sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0))), 0) as total_profit'),
                new Expression('COUNT(sales_order_items.id) as total_sale_lines'),
                new Expression('COUNT(DISTINCT products.id) as total_products')
            )->first();

        $totalRevenue = (float) ($summary->total_revenue ?? 0);
        $totalCogs = (float) ($summary->total_cogs ?? 0);
        $totalProfit = (float) ($summary->total_profit ?? 0);
        $totalQuantity = (float) ($summary->total_quantity_sold ?? 0);
        $totalSaleLines = (int) ($summary->total_sale_lines ?? 0);
        $totalProducts = (int) ($summary->total_products ?? 0);
        $profitMargin = $totalRevenue > 0 ? (($totalProfit / $totalRevenue) * 100) : 0;

        $orderColumn = match ($sortBy) {
            'name' => 'products.name',
            'quantity' => 'total_quantity_sold',
            'revenue' => 'total_revenue',
            'cogs' => 'total_cogs',
            'margin' => 'profit_margin',
            default => 'total_profit',
        };

        $fileName = 'Single_Product_Profit_Report_'.date('Y-m-d_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        return response()->stream(function () use ($baseQuery, $orderColumn, $direction, $totalRevenue, $totalCogs, $totalProfit, $totalQuantity, $totalSaleLines, $totalProducts, $profitMargin) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['--- SINGLE PRODUCT PROFIT EXECUTIVE SUMMARY ---']);
            fputcsv($handle, ['Total Revenue', 'Total COGS', 'Total Realized Profit', 'Average Margin (%)', 'Quantity Sold', 'Sale Lines', 'Unique Products']);
            fputcsv($handle, [
                number_format($totalRevenue, 2),
                number_format($totalCogs, 2),
                number_format($totalProfit, 2),
                number_format($profitMargin, 2).'%',
                number_format($totalQuantity, 2),
                $totalSaleLines,
                $totalProducts,
            ]);
            fputcsv($handle, []);

            fputcsv($handle, ['Product Name', 'SKU', 'Category', 'Quantity Sold', 'Sale Lines', 'Revenue', 'COGS', 'Total Profit', 'Avg Profit / Sale', 'Margin (%)']);

            $items = (clone $baseQuery)
                ->select(
                    'products.name as product_name',
                    'products.sku',
                    'categories.name as category_name',
                    new Expression('SUM(sales_order_items.quantity) as total_quantity_sold'),
                    new Expression('SUM(sales_order_items.total_amount) as total_revenue'),
                    new Expression('SUM(sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0)) as total_cogs'),
                    new Expression('SUM(sales_order_items.total_amount - (sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0))) as total_profit'),
                    new Expression('COUNT(sales_order_items.id) as sale_count'),
                    new Expression('AVG(sales_order_items.total_amount - (sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), products.cost_price, 0))) as avg_profit_per_sale')
                )
                ->groupBy('products.id', 'products.name', 'products.sku', 'categories.name')
                ->orderBy($orderColumn, $direction)
                ->get();

            foreach ($items as $item) {
                $margin = $item->total_revenue > 0 ? (($item->total_profit / $item->total_revenue) * 100) : 0;
                fputcsv($handle, [
                    $item->product_name,
                    $item->sku,
                    $item->category_name ?? 'N/A',
                    $item->total_quantity_sold,
                    $item->sale_count,
                    number_format((float) $item->total_revenue, 2),
                    number_format((float) $item->total_cogs, 2),
                    number_format((float) $item->total_profit, 2),
                    number_format((float) $item->avg_profit_per_sale, 2),
                    number_format((float) $margin, 2).'%',
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Export Single Product Detailed Profit as PDF
     */
    public function exportSingleProductProfitShowPdf(Request $request, Product $product)
    {
        [$period, $dateFrom, $dateTo] = $this->resolveReportDateRange($request);
        $warehouseId = $request->get('warehouse_id');

        $baseQuery = app('db')->table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->leftJoin('customers', 'sales_orders.customer_id', '=', 'customers.id')
            ->leftJoin('warehouses', 'sales_orders.warehouse_id', '=', 'warehouses.id')
            ->whereNull('sales_orders.deleted_at')
            ->where('sales_order_items.product_id', $product->id)
            ->whereIn('sales_orders.status', [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_PROCESSING, SalesOrder::STATUS_CONFIRMED])
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->where('sales_orders.tenant_id', tenant('id'))
            ->when($warehouseId, fn ($q) => $q->where('sales_orders.warehouse_id', $warehouseId));

        $saleLines = (clone $baseQuery)
            ->select(
                'sales_orders.order_number',
                'sales_orders.order_date',
                'sales_order_items.quantity',
                'sales_order_items.unit_price',
                new Expression('COALESCE(NULLIF(sales_order_items.unit_cost, 0), '.(float) $product->cost_price.') as unit_cost'),
                'sales_order_items.total_amount as line_revenue',
                new Expression('(sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), '.(float) $product->cost_price.')) as line_cogs'),
                new Expression('(sales_order_items.total_amount - (sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), '.(float) $product->cost_price.'))) as line_profit'),
                'customers.name as customer_name',
                'warehouses.name as warehouse_name'
            )
            ->orderByDesc('sales_orders.order_date')
            ->limit(5000)
            ->get();

        $summary = (clone $baseQuery)
            ->selectRaw('
                COALESCE(SUM(sales_order_items.quantity), 0) as total_quantity_sold,
                COALESCE(SUM(sales_order_items.total_amount), 0) as total_revenue,
                COALESCE(SUM(sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), '.(float) $product->cost_price.')), 0) as total_cogs,
                COALESCE(SUM(sales_order_items.total_amount - (sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), '.(float) $product->cost_price.'))), 0) as total_profit,
                COUNT(sales_order_items.id) as sale_count
            ')
            ->first();

        $totalRevenue = (float) ($summary->total_revenue ?? 0);
        $totalCogs = (float) ($summary->total_cogs ?? 0);
        $totalProfit = (float) ($summary->total_profit ?? 0);
        $profitMargin = $totalRevenue > 0 ? ($totalProfit / $totalRevenue) * 100 : 0;
        $currency = Setting::getValue('currency', 'BDT');

        $fileName = 'Product_Profit_'.$product->sku.'_'.date('Y-m-d_His').'.pdf';

        $pdf = Pdf::loadView('reports.single-product-profit-show-export', compact(
            'product',
            'saleLines',
            'period',
            'dateFrom',
            'dateTo',
            'totalRevenue',
            'totalCogs',
            'totalProfit',
            'profitMargin',
            'summary',
            'currency'
        ))->setPaper('a4', 'landscape');

        return $pdf->download($fileName);
    }

    /**
     * Export Single Product Detailed Profit as CSV
     */
    public function exportSingleProductProfitShowCsv(Request $request, Product $product)
    {
        [$period, $dateFrom, $dateTo] = $this->resolveReportDateRange($request);
        $warehouseId = $request->get('warehouse_id');

        $baseQuery = app('db')->table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->leftJoin('customers', 'sales_orders.customer_id', '=', 'customers.id')
            ->leftJoin('warehouses', 'sales_orders.warehouse_id', '=', 'warehouses.id')
            ->whereNull('sales_orders.deleted_at')
            ->where('sales_order_items.product_id', $product->id)
            ->whereIn('sales_orders.status', [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_PROCESSING, SalesOrder::STATUS_CONFIRMED])
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->where('sales_orders.tenant_id', tenant('id'))
            ->when($warehouseId, fn ($q) => $q->where('sales_orders.warehouse_id', $warehouseId));

        $fileName = 'Product_Profit_'.$product->sku.'_'.date('Y-m-d_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        return response()->stream(function () use ($baseQuery, $product) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['--- PRODUCT PROFIT AUDIT LEDGER ---']);
            fputcsv($handle, ['Product Name', $product->name]);
            fputcsv($handle, ['SKU', $product->sku]);
            fputcsv($handle, ['Master Cost Price', $product->cost_price]);
            fputcsv($handle, ['Master Selling Price', $product->selling_price]);
            fputcsv($handle, []);

            fputcsv($handle, ['Date', 'Invoice #', 'Customer', 'Warehouse', 'Qty', 'Unit Price', 'Unit Cost', 'Revenue', 'COGS', 'Profit', 'Margin (%)']);

            $saleLines = (clone $baseQuery)
                ->select(
                    'sales_orders.order_number',
                    'sales_orders.order_date',
                    'sales_order_items.quantity',
                    'sales_order_items.unit_price',
                    new Expression('COALESCE(NULLIF(sales_order_items.unit_cost, 0), '.(float) $product->cost_price.') as unit_cost'),
                    'sales_order_items.total_amount as line_revenue',
                    new Expression('(sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), '.(float) $product->cost_price.')) as line_cogs'),
                    new Expression('(sales_order_items.total_amount - (sales_order_items.quantity * COALESCE(NULLIF(sales_order_items.unit_cost, 0), '.(float) $product->cost_price.'))) as line_profit'),
                    'customers.name as customer_name',
                    'warehouses.name as warehouse_name'
                )
                ->orderByDesc('sales_orders.order_date')
                ->get();

            foreach ($saleLines as $line) {
                $margin = $line->line_revenue > 0 ? (($line->line_profit / $line->line_revenue) * 100) : 0;
                fputcsv($handle, [
                    $line->order_date,
                    $line->order_number,
                    $line->customer_name ?? 'Walk-in Customer',
                    $line->warehouse_name ?? 'Default',
                    $line->quantity,
                    number_format((float) $line->unit_price, 2),
                    number_format((float) $line->unit_cost, 2),
                    number_format((float) $line->line_revenue, 2),
                    number_format((float) $line->line_cogs, 2),
                    number_format((float) $line->line_profit, 2),
                    number_format((float) $margin, 2).'%',
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Top Customers & Staff Performance Report.
     */
    public function topCustomersStaffReport(Request $request)
    {
        $period = $request->get('period', 'monthly');
        ['from' => $dateFrom, 'to' => $dateTo] = $this->resolveDateRange($period, $request->get('date_from'), $request->get('date_to'));
        $currency = Setting::getValue('currency', 'BDT');

        $customerSearch = $request->customer_search;
        $staffSearch = $request->staff_search;

        // Top customers
        $topCustomersQuery = app('db')->table('sales_orders')
            ->join('customers', 'sales_orders.customer_id', '=', 'customers.id')
            ->where('sales_orders.tenant_id', tenant('id'))
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->whereNotNull('sales_orders.customer_id');

        if ($customerSearch) {
            $term = '%'.str_replace(['%', '_'], ['\%', '\_'], $customerSearch).'%';
            $topCustomersQuery->where(function ($q) use ($term) {
                $q->whereRaw('LOWER(customers.name) LIKE LOWER(?)', [$term])
                    ->orWhereRaw('LOWER(customers.email) LIKE LOWER(?)', [$term])
                    ->orWhereRaw('customers.phone LIKE ?', [$term]);
            });
        }

        $topCustomers = $topCustomersQuery
            ->select(
                'customers.id as customer_id',
                'customers.name as customer_name',
                'customers.email',
                'customers.phone',
                app('db')->raw('SUM(sales_orders.total_amount) as total_revenue'),
                app('db')->raw('COUNT(sales_orders.id) as total_orders')
            )
            ->groupBy('customers.id', 'customers.name', 'customers.email', 'customers.phone')
            ->orderByDesc('total_revenue')
            ->get();

        // Staff performance
        $staffPerformanceQuery = app('db')->table('sales_orders')
            ->join('users', 'sales_orders.salesperson_id', '=', 'users.id')
            ->where('sales_orders.tenant_id', tenant('id'))
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->whereNotNull('sales_orders.salesperson_id');

        if ($staffSearch) {
            $staffTerm = '%'.str_replace(['%', '_'], ['\%', '\_'], $staffSearch).'%';
            $staffPerformanceQuery->where(function ($q) use ($staffTerm) {
                $q->whereRaw('LOWER(users.name) LIKE LOWER(?)', [$staffTerm])
                    ->orWhereRaw('LOWER(users.email) LIKE LOWER(?)', [$staffTerm]);
            });
        }

        $staffPerformance = $staffPerformanceQuery
            ->select(
                'users.id as user_id',
                'users.name as staff_name',
                'users.email as staff_email',
                app('db')->raw('SUM(sales_orders.total_amount) as total_revenue'),
                app('db')->raw('COUNT(sales_orders.id) as total_orders')
            )
            ->groupBy('users.id', 'users.name', 'users.email')
            ->orderByDesc('total_revenue')
            ->get();

        $totalRevenueFromCustomers = (float) $topCustomers->sum('total_revenue');
        $totalCustomerOrders = (int) $topCustomers->sum('total_orders');
        $avgOrderValue = $totalCustomerOrders > 0 ? ($totalRevenueFromCustomers / $totalCustomerOrders) : 0;
        $topCustomerName = $topCustomers->first()?->customer_name ?? 'N/A';
        $topCustomerSpend = (float) ($topCustomers->first()?->total_revenue ?? 0);
        $topStaffName = $staffPerformance->first()?->staff_name ?? 'N/A';
        $topStaffRev = (float) ($staffPerformance->first()?->total_revenue ?? 0);

        $summary = [
            'total_customer_revenue' => $totalRevenueFromCustomers,
            'total_orders' => $totalCustomerOrders,
            'avg_order_value' => $avgOrderValue,
            'top_customer_name' => $topCustomerName,
            'top_customer_spend' => $topCustomerSpend,
            'top_staff_name' => $topStaffName,
            'top_staff_revenue' => $topStaffRev,
            'total_customers_count' => $topCustomers->count(),
            'total_staff_count' => $staffPerformance->count(),
        ];

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'top_customers' => $topCustomers,
                'staff_performance' => $staffPerformance,
                'summary' => $summary,
                'period' => $period,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'currency' => $currency,
            ]);
        }

        return view('reports.top-customers-staff', compact(
            'topCustomers',
            'staffPerformance',
            'summary',
            'period',
            'dateFrom',
            'dateTo',
            'currency'
        ));
    }

    public function exportTopCustomersStaffPdf(Request $request)
    {
        $period = $request->get('period', 'monthly');
        ['from' => $dateFrom, 'to' => $dateTo] = $this->resolveDateRange($period, $request->get('date_from'), $request->get('date_to'));
        $currency = Setting::getValue('currency', 'BDT');

        $topCustomers = app('db')->table('sales_orders')
            ->join('customers', 'sales_orders.customer_id', '=', 'customers.id')
            ->where('sales_orders.tenant_id', tenant('id'))
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->whereNotNull('sales_orders.customer_id')
            ->select(
                'customers.id as customer_id',
                'customers.name as customer_name',
                'customers.email',
                'customers.phone',
                app('db')->raw('SUM(sales_orders.total_amount) as total_revenue'),
                app('db')->raw('COUNT(sales_orders.id) as total_orders')
            )
            ->groupBy('customers.id', 'customers.name', 'customers.email', 'customers.phone')
            ->orderByDesc('total_revenue')
            ->get();

        $staffPerformance = app('db')->table('sales_orders')
            ->join('users', 'sales_orders.salesperson_id', '=', 'users.id')
            ->where('sales_orders.tenant_id', tenant('id'))
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->whereNotNull('sales_orders.salesperson_id')
            ->select(
                'users.id as user_id',
                'users.name as staff_name',
                'users.email as staff_email',
                app('db')->raw('SUM(sales_orders.total_amount) as total_revenue'),
                app('db')->raw('COUNT(sales_orders.id) as total_orders')
            )
            ->groupBy('users.id', 'users.name', 'users.email')
            ->orderByDesc('total_revenue')
            ->get();

        $pdf = Pdf::loadView('reports.top-customers-staff-export', compact('topCustomers', 'staffPerformance', 'period', 'dateFrom', 'dateTo', 'currency'))
            ->setPaper('a4', 'portrait');

        return $pdf->download("top-customers-staff-{$dateFrom}-to-{$dateTo}.pdf");
    }

    public function exportTopCustomersStaffCsv(Request $request): StreamedResponse
    {
        $period = $request->get('period', 'monthly');
        ['from' => $dateFrom, 'to' => $dateTo] = $this->resolveDateRange($period, $request->get('date_from'), $request->get('date_to'));
        $currency = Setting::getValue('currency', 'BDT');

        $topCustomers = app('db')->table('sales_orders')
            ->join('customers', 'sales_orders.customer_id', '=', 'customers.id')
            ->where('sales_orders.tenant_id', tenant('id'))
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->whereNotNull('sales_orders.customer_id')
            ->select(
                'customers.id as customer_id',
                'customers.name as customer_name',
                'customers.email',
                'customers.phone',
                app('db')->raw('SUM(sales_orders.total_amount) as total_revenue'),
                app('db')->raw('COUNT(sales_orders.id) as total_orders')
            )
            ->groupBy('customers.id', 'customers.name', 'customers.email', 'customers.phone')
            ->orderByDesc('total_revenue')
            ->get();

        $staffPerformance = app('db')->table('sales_orders')
            ->join('users', 'sales_orders.salesperson_id', '=', 'users.id')
            ->where('sales_orders.tenant_id', tenant('id'))
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->whereNotNull('sales_orders.salesperson_id')
            ->select(
                'users.id as user_id',
                'users.name as staff_name',
                'users.email as staff_email',
                app('db')->raw('SUM(sales_orders.total_amount) as total_revenue'),
                app('db')->raw('COUNT(sales_orders.id) as total_orders')
            )
            ->groupBy('users.id', 'users.name', 'users.email')
            ->orderByDesc('total_revenue')
            ->get();

        $fileName = "top-customers-staff-{$dateFrom}-to-{$dateTo}.csv";

        return response()->streamDownload(function () use ($topCustomers, $staffPerformance, $dateFrom, $dateTo, $currency) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Top Customers Performance Report']);
            fputcsv($handle, ['Period', "{$dateFrom} to {$dateTo}"]);
            fputcsv($handle, []);
            fputcsv($handle, ['Rank', 'Customer Name', 'Email', 'Phone', 'Orders Count', "Total Revenue ({$currency})"]);

            foreach ($topCustomers as $rank => $c) {
                fputcsv($handle, [
                    $rank + 1,
                    $c->customer_name,
                    $c->email ?? '',
                    $c->phone ?? '',
                    $c->total_orders,
                    number_format((float) $c->total_revenue, 2, '.', ''),
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['Sales Staff Performance Ranking']);
            fputcsv($handle, ['Rank', 'Staff Name', 'Email', 'Orders Handled', "Total Revenue Generated ({$currency})"]);

            foreach ($staffPerformance as $rank => $s) {
                fputcsv($handle, [
                    $rank + 1,
                    $s->staff_name,
                    $s->staff_email ?? '',
                    $s->total_orders,
                    number_format((float) $s->total_revenue, 2, '.', ''),
                ]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    /**
     * Today's Profit report page (dashboard drill-down).
     */
    public function todaysProfitReport(Request $request)
    {
        $pinVerified = $this->resolveDashboardPinVerification($request);
        [$dateFrom, $dateTo, $period] = $this->todaysProfitTodayRange($request);

        $productsPayload = $this->todaysProfitProductsPayload(
            tap($request->duplicate(), function (Request $initialRequest) {
                $initialRequest->merge([
                    'section' => 'products',
                    'page' => 1,
                    'sort_by' => 'profit',
                    'sort_dir' => 'desc',
                ]);
            }),
            $dateFrom,
            $dateTo,
            $pinVerified,
            $period
        );

        $productsTable = $this->renderTodaysProfitProductsResponse($productsPayload, $pinVerified);

        return view('reports.todays-profit', compact('pinVerified', 'dateFrom', 'dateTo', 'period', 'productsTable', 'productsPayload'));
    }

    /**
     * AJAX data for Today's Profit report (products, invoices).
     */
    public function todaysProfitData(Request $request)
    {
        $pinVerified = $this->resolveDashboardPinVerification($request);
        [$dateFrom, $dateTo, $period] = $this->todaysProfitTodayRange($request);
        $section = $request->get('section', 'products');

        if ($section === 'invoices') {
            $includeSummary = ! $request->boolean('paginate_only');
            $payload = $this->todaysProfitInvoicesPayload($request, $dateFrom, $dateTo, $pinVerified, $period, $includeSummary);

            return response()->json(
                $this->renderTodaysProfitInvoicesResponse($payload, $pinVerified, $includeSummary)
            );
        }

        $payload = $this->todaysProfitProductsPayload($request, $dateFrom, $dateTo, $pinVerified, $period);

        return response()->json($this->renderTodaysProfitProductsResponse($payload, $pinVerified));
    }

    /**
     * AJAX autocomplete suggestions for Today's Profit search.
     */
    public function todaysProfitSuggest(Request $request)
    {
        $query = trim((string) $request->get('q', ''));

        if ($query === '') {
            return response()->json(['suggestions' => []]);
        }

        [$dateFrom, $dateTo] = array_slice($this->todaysProfitTodayRange($request), 0, 2);
        $limit = min(max((int) $request->get('limit', 12), 5), 20);

        return response()->json([
            'suggestions' => $this->buildTodaysProfitSuggestions($query, $dateFrom, $dateTo, $limit),
        ]);
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    protected function todaysProfitTodayRange(?Request $request = null): array
    {
        $period = $request?->get('period', 'daily') ?? 'daily';

        switch ($period) {
            case 'yesterday':
                $dateFrom = now()->subDay()->format('Y-m-d');
                $dateTo = now()->subDay()->format('Y-m-d');
                break;
            case 'weekly':
                $dateFrom = now()->startOfWeek()->format('Y-m-d');
                $dateTo = now()->endOfWeek()->format('Y-m-d');
                break;
            case 'monthly':
                $dateFrom = now()->startOfMonth()->format('Y-m-d');
                $dateTo = now()->endOfMonth()->format('Y-m-d');
                break;
            case 'custom':
                $dateFrom = $request?->get('date_from') ?? now()->format('Y-m-d');
                $dateTo = $request?->get('date_to') ?? now()->format('Y-m-d');
                break;
            case 'daily':
            default:
                $dateFrom = $request?->get('date_from', now()->format('Y-m-d')) ?? now()->format('Y-m-d');
                $dateTo = $request?->get('date_to', now()->format('Y-m-d')) ?? now()->format('Y-m-d');
                $period = 'daily';
                break;
        }

        return [$dateFrom, $dateTo, $period];
    }

    protected function todaysProfitInvoicesBaseQuery(string $dateFrom, string $dateTo, string $search)
    {
        $query = SalesOrder::query()
            ->where('status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('order_date', [$dateFrom, $dateTo]);

        if ($search !== '') {
            FlexibleSearch::applySalesInvoiceSearch($query, $search);
        }

        return $query;
    }

    protected function todaysProfitInvoiceStatusSummary($baseQuery): array
    {
        $stats = (clone $baseQuery)
            ->select(
                'payment_status',
                new Expression('COUNT(*) as invoice_count'),
                new Expression('SUM(total_amount) as total_amount')
            )
            ->groupBy('payment_status')
            ->get()
            ->keyBy('payment_status');

        $totalCount = (int) $stats->sum('invoice_count');
        $totalAmount = (float) $stats->sum('total_amount');

        $statusMap = [
            'paid' => 'Paid',
            'partial' => 'Partially Paid',
            'pending' => 'Due / Unpaid',
        ];

        $rows = [];
        foreach ($statusMap as $key => $label) {
            $row = $stats->get($key);
            $count = (int) ($row->invoice_count ?? 0);
            $rows[] = [
                'status' => $label,
                'status_key' => $key,
                'count' => $count,
                'amount' => round((float) ($row->total_amount ?? 0), 2),
                'percentage' => $totalCount > 0 ? round(($count / $totalCount) * 100, 1) : 0,
            ];
        }

        foreach ($stats as $key => $row) {
            if (array_key_exists($key, $statusMap)) {
                continue;
            }

            $count = (int) $row->invoice_count;
            $rows[] = [
                'status' => ucfirst(str_replace('_', ' ', (string) $key)),
                'status_key' => $key,
                'count' => $count,
                'amount' => round((float) $row->total_amount, 2),
                'percentage' => $totalCount > 0 ? round(($count / $totalCount) * 100, 1) : 0,
            ];
        }

        return [
            'rows' => $rows,
            'totals' => [
                'count' => $totalCount,
                'amount' => round($totalAmount, 2),
                'percentage' => $totalCount > 0 ? 100.0 : 0,
            ],
        ];
    }

    protected function todaysProfitProductsPayload(Request $request, string $dateFrom, string $dateTo, bool $pinVerified, string $period): array
    {
        $search = trim((string) $request->get('search', ''));
        $sortBy = $request->get('sort_by', 'profit');
        $sortDir = strtolower($request->get('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $perPage = min(max((int) $request->get('per_page', 15), 5), 100);
        $page = max((int) $request->get('page', 1), 1);
        $paginateOnly = $request->boolean('paginate_only');

        $baseQuery = app('db')->table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->leftJoin(new Expression("LATERAL jsonb_array_elements_text(
                CASE 
                    WHEN sales_order_items.batch_numbers IS NOT NULL 
                         AND jsonb_typeof(sales_order_items.batch_numbers::jsonb) = 'array' 
                         AND jsonb_array_length(sales_order_items.batch_numbers::jsonb) > 0 
                    THEN sales_order_items.batch_numbers::jsonb 
                    ELSE '[\"—\"]'::jsonb 
                END
            ) b(batch_name)"), new Expression('true'), '=', new Expression('true'))
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->where('sales_order_items.tenant_id', tenant('id'));

        if ($search !== '') {
            FlexibleSearch::applyProductProfitSearch($baseQuery, $search);
        }

        // Calculate overall Top KPI Summary
        $kpiSummary = null;
        if (! $paginateOnly) {
            $completedOrders = SalesOrder::query()
                ->where('status', SalesOrder::STATUS_COMPLETED)
                ->whereBetween('order_date', [$dateFrom, $dateTo]);

            $totalRevenue = (float) $completedOrders->sum('total_amount');
            $totalOrderDiscounts = (float) $completedOrders->sum('discount_amount');

            $totalCogs = (float) app('db')->table('sales_order_items')
                ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
                ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
                ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
                ->where('sales_order_items.tenant_id', tenant('id'))
                ->sum(new Expression('sales_order_items.unit_cost * sales_order_items.quantity'));

            $grossProfit = $totalRevenue - $totalCogs;

            $totalRefunds = 0;
            if (Schema::hasTable('sales_order_refunds')) {
                $totalRefunds = (float) app('db')->table('sales_order_refunds')
                    ->where('tenant_id', tenant('id'))
                    ->whereBetween(new Expression('DATE(created_at)'), [$dateFrom, $dateTo])
                    ->sum('amount');
            }

            $discountsReturns = $totalOrderDiscounts + $totalRefunds;
            $netProfit = $grossProfit - $totalRefunds;
            $profitMargin = $totalRevenue > 0 ? ($netProfit / $totalRevenue) * 100 : 0;

            $kpiSummary = [
                'total_revenue' => round($totalRevenue, 2),
                'total_cogs' => round($totalCogs, 2),
                'gross_profit' => round($grossProfit, 2),
                'discounts_returns' => round($discountsReturns, 2),
                'net_profit' => round($netProfit, 2),
                'profit_margin' => round($profitMargin, 1),
            ];
        }

        // Batch number expression with fallback to batches table lookup by product_id and unit_cost (Rule #30)
        $batchSql = "COALESCE(
            (
                SELECT b_match.batch_number 
                FROM batches b_match 
                WHERE b_match.product_id = sales_order_items.product_id 
                  AND b_match.unit_cost = sales_order_items.unit_cost 
                LIMIT 1
            ),
            NULLIF(b.batch_name, ''),
            '—'
        )";

        // Net sales amount prorating order discounts evenly across items
        $salesAmountSql = 'SUM(sales_order_items.total_amount * (CASE WHEN sales_orders.subtotal > 0 THEN (sales_orders.total_amount / sales_orders.subtotal) ELSE 1 END))';
        $costAmountSql = 'SUM(sales_order_items.unit_cost * sales_order_items.quantity)';
        $profitSql = 'SUM((sales_order_items.total_amount * (CASE WHEN sales_orders.subtotal > 0 THEN (sales_orders.total_amount / sales_orders.subtotal) ELSE 1 END)) - (sales_order_items.unit_cost * sales_order_items.quantity))';

        $totals = null;
        if (! $paginateOnly) {
            $totals = (clone $baseQuery)
                ->select(
                    new Expression('SUM(sales_order_items.quantity) as sold_qty'),
                    new Expression($salesAmountSql.' as sales_amount'),
                    new Expression($costAmountSql.' as cost_amount'),
                    new Expression($profitSql.' as profit')
                )
                ->first();
        }

        $sortColumn = match ($sortBy) {
            'product_name' => 'products.name',
            'batch_number' => 'batch_number',
            'sold_qty' => 'sold_qty',
            'sales_amount' => 'sales_amount',
            'cost_amount' => 'cost_amount',
            default => 'profit',
        };

        $totalRows = (clone $baseQuery)
            ->select('products.id', new Expression($batchSql))
            ->groupBy('products.id', new Expression($batchSql))
            ->get()
            ->count();

        $lastPage = max((int) ceil($totalRows / $perPage), 1);
        $page = min($page, $lastPage);

        $rows = (clone $baseQuery)
            ->select(
                'products.id as product_id',
                'products.name as product_name',
                'products.sku',
                new Expression($batchSql.' as batch_number'),
                new Expression('SUM(sales_order_items.quantity) as sold_qty'),
                new Expression($salesAmountSql.' as sales_amount'),
                new Expression($costAmountSql.' as cost_amount'),
                new Expression($profitSql.' as profit')
            )
            ->groupBy('products.id', 'products.name', 'products.sku', new Expression($batchSql))
            ->orderBy($sortColumn, $sortDir)
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get()
            ->map(fn ($row) => [
                'product_id' => (int) $row->product_id,
                'product_name' => $row->product_name,
                'sku' => $row->sku,
                'batch_number' => $row->batch_number,
                'sold_qty' => round((float) $row->sold_qty, 2),
                'sales_amount' => round((float) $row->sales_amount, 2),
                'cost_amount' => round((float) $row->cost_amount, 2),
                'profit' => round((float) $row->profit, 2),
            ]);

        return [
            'pin_verified' => $pinVerified,
            'period' => $period,
            'period_label' => $this->formatReportPeriodLabel($period, $dateFrom, $dateTo),
            'kpi_summary' => $kpiSummary,
            'rows' => $rows,
            'totals' => $totals ? [
                'sold_qty' => round((float) ($totals->sold_qty ?? 0), 2),
                'sales_amount' => round((float) ($totals->sales_amount ?? 0), 2),
                'cost_amount' => round((float) ($totals->cost_amount ?? 0), 2),
                'profit' => round((float) ($totals->profit ?? 0), 2),
            ] : null,
            'pagination' => [
                'current_page' => $page,
                'last_page' => $lastPage,
                'per_page' => $perPage,
                'total' => $totalRows,
            ],
        ];
    }

    protected function todaysProfitInvoicesPayload(Request $request, string $dateFrom, string $dateTo, bool $pinVerified, string $period, bool $includeSummary = true): array
    {
        $search = trim((string) $request->get('search', ''));
        $sortBy = $request->get('sort_by', 'order_date');
        $sortDir = strtolower($request->get('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $perPage = min(max((int) $request->get('per_page', 15), 5), 100);

        $baseQuery = $this->todaysProfitInvoicesBaseQuery($dateFrom, $dateTo, $search);
        $statusSummary = $includeSummary
            ? $this->todaysProfitInvoiceStatusSummary($baseQuery)
            : ['rows' => [], 'totals' => []];

        $query = (clone $baseQuery)->with('customer:id,name');

        $sortColumn = match ($sortBy) {
            'order_number' => 'order_number',
            'customer' => 'customers.name',
            'total_amount' => 'total_amount',
            'paid_amount' => 'paid_amount',
            'due_amount' => 'due_amount',
            'payment_status' => 'payment_status',
            default => 'order_date',
        };

        if ($sortBy === 'customer') {
            $query->leftJoin('customers', 'sales_orders.customer_id', '=', 'customers.id')
                ->select('sales_orders.*')
                ->orderBy($sortColumn, $sortDir);
        } else {
            $query->orderBy($sortColumn, $sortDir);
        }

        $paginator = $query->paginate($perPage)->withQueryString();

        $statusLabels = [
            'paid' => 'Paid',
            'partial' => 'Partially Paid',
            'pending' => 'Due / Unpaid',
        ];

        $rows = collect($paginator->items())->map(function (SalesOrder $order) use ($statusLabels) {
            $status = $order->payment_status ?? 'pending';

            $costAmount = (float) app('db')->table('sales_order_items')
                ->where('sales_order_id', $order->id)
                ->sum(new Expression('unit_cost * quantity'));

            $totalAmount = (float) $order->total_amount;
            $profit = $totalAmount - $costAmount;

            return [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'customer_name' => $order->customer?->name ?? 'Walk-in',
                'order_date' => $order->order_date?->format('M j, Y') ?? '—',
                'total_amount' => round($totalAmount, 2),
                'cost_amount' => round($costAmount, 2),
                'profit' => round($profit, 2),
                'paid_amount' => round((float) $order->paid_amount, 2),
                'due_amount' => round((float) $order->due_amount, 2),
                'payment_status' => $status,
                'payment_status_label' => $statusLabels[$status] ?? ucfirst($status),
                'show_url' => route('sales-orders.show', $order->id),
            ];
        });

        return [
            'pin_verified' => $pinVerified,
            'period' => $period,
            'period_label' => $this->formatReportPeriodLabel($period, $dateFrom, $dateTo),
            'rows' => $rows,
            'status_summary' => $statusSummary,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ];
    }

    protected function formatReportPeriodLabel(string $period, string $dateFrom, string $dateTo): string
    {
        return match ($period) {
            'custom' => Carbon::parse($dateFrom)->format('M d, Y').' to '.Carbon::parse($dateTo)->format('M d, Y'),
            'daily' => 'Today ('.Carbon::parse($dateFrom)->format('M d, Y').')',
            'weekly' => Carbon::parse($dateFrom)->format('M d').' to '.Carbon::parse($dateTo)->format('M d, Y'),
            'monthly' => Carbon::parse($dateFrom)->format('F Y'),
            default => ucfirst($period),
        };
    }

    protected function buildTodaysProfitSuggestions(string $query, string $dateFrom, string $dateTo, int $limit): array
    {
        $candidates = [];
        $seen = [];
        $likeOp = FlexibleSearch::likeOperator();
        $pattern = FlexibleSearch::likePattern($query);
        $lowerPattern = mb_strtolower($pattern, 'UTF-8');

        $productRows = app('db')->table('sales_order_items')
            ->join('sales_orders', 'sales_order_items.sales_order_id', '=', 'sales_orders.id')
            ->join('products', 'sales_order_items.product_id', '=', 'products.id')
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->where('sales_order_items.tenant_id', tenant('id'))
            ->where(function ($q) use ($likeOp, $pattern, $lowerPattern) {
                if ($likeOp === 'ILIKE') {
                    $q->where('products.name', 'ilike', $pattern)
                        ->orWhere('products.sku', 'ilike', $pattern)
                        ->orWhere('products.barcode', 'ilike', $pattern);
                } else {
                    $q->whereRaw('LOWER(products.name) LIKE ?', [$lowerPattern])
                        ->orWhereRaw('LOWER(products.sku) LIKE ?', [$lowerPattern])
                        ->orWhereRaw('LOWER(products.barcode) LIKE ?', [$lowerPattern]);
                }
            })
            ->select('products.name', 'products.sku')
            ->distinct()
            ->orderBy('products.name')
            ->limit(20)
            ->get();

        foreach ($productRows as $row) {
            $ranked = $this->rankTodaysProfitSuggestion($row->name, 'product', $query, $row->sku ? 'SKU: '.$row->sku : null);
            if ($ranked !== null) {
                $candidates[] = $ranked;
            }
        }

        $invoiceRows = SalesOrder::query()
            ->with('customer:id,name')
            ->where('status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('order_date', [$dateFrom, $dateTo])
            ->where(function ($q) use ($likeOp, $pattern, $lowerPattern, $query) {
                if ($likeOp === 'ILIKE') {
                    $q->where('order_number', 'ilike', $pattern);
                } else {
                    $q->whereRaw('LOWER(order_number) LIKE ?', [$lowerPattern])
                        ->orWhereRaw(FlexibleSearch::normalizedColumnSql('order_number').' LIKE ?', [FlexibleSearch::likePattern($query, true)]);
                }
                $q->orWhereHas('customer', function ($customerQuery) use ($likeOp, $pattern, $lowerPattern) {
                    if ($likeOp === 'ILIKE') {
                        $customerQuery->where('name', 'ilike', $pattern);
                    } else {
                        $customerQuery->whereRaw('LOWER(name) LIKE ?', [$lowerPattern]);
                    }
                });
                if (FlexibleSearch::termMatchesWalkIn($query)) {
                    $q->orWhereNull('customer_id');
                }
            })
            ->orderBy('order_number')
            ->limit(20)
            ->get(['id', 'order_number', 'customer_id']);

        $customerNames = [];

        foreach ($invoiceRows as $order) {
            $rankedInvoice = $this->rankTodaysProfitSuggestion(
                $order->order_number,
                'invoice',
                $query,
                ($order->customer?->name ?? 'Walk-in').' · Invoice'
            );
            if ($rankedInvoice !== null) {
                $candidates[] = $rankedInvoice;
            }

            $customerLabel = $order->customer?->name ?? 'Walk-in';
            $customerNames[$customerLabel] = true;
        }

        if ($customerNames === []) {
            $walkInOnly = SalesOrder::query()
                ->where('status', SalesOrder::STATUS_COMPLETED)
                ->whereBetween('order_date', [$dateFrom, $dateTo])
                ->whereNull('customer_id')
                ->exists();

            if ($walkInOnly && FlexibleSearch::termMatchesWalkIn($query)) {
                $customerNames['Walk-in'] = true;
            }
        }

        $extraCustomers = app('db')->table('customers')
            ->join('sales_orders', 'customers.id', '=', 'sales_orders.customer_id')
            ->where('sales_orders.status', SalesOrder::STATUS_COMPLETED)
            ->whereBetween('sales_orders.order_date', [$dateFrom, $dateTo])
            ->where(function ($q) use ($likeOp, $pattern, $lowerPattern) {
                if ($likeOp === 'ILIKE') {
                    $q->where('customers.name', 'ilike', $pattern);
                } else {
                    $q->whereRaw('LOWER(customers.name) LIKE ?', [$lowerPattern]);
                }
            })
            ->select('customers.name')
            ->distinct()
            ->orderBy('customers.name')
            ->limit(15)
            ->pluck('name');

        foreach ($extraCustomers as $customerName) {
            $customerNames[$customerName] = true;
        }

        foreach (array_keys($customerNames) as $customerName) {
            $rankedCustomer = $this->rankTodaysProfitSuggestion($customerName, 'customer', $query, 'Customer');
            if ($rankedCustomer !== null) {
                $candidates[] = $rankedCustomer;
            }
        }

        usort($candidates, function (array $a, array $b) use ($query) {
            if ($a['score'] !== $b['score']) {
                return $a['score'] <=> $b['score'];
            }

            $typeOrder = ['invoice' => 0, 'customer' => 1, 'product' => 2];
            $needle = mb_strtolower($query, 'UTF-8');
            if (str_starts_with($needle, 'inv')) {
                $typeOrder = ['invoice' => 0, 'customer' => 1, 'product' => 2];
            } elseif (str_starts_with($needle, 'cu') || str_starts_with($needle, 'c')) {
                $typeOrder = ['customer' => 0, 'product' => 1, 'invoice' => 2];
            }

            $aType = $typeOrder[$a['type']] ?? 9;
            $bType = $typeOrder[$b['type']] ?? 9;
            if ($aType !== $bType) {
                return $aType <=> $bType;
            }

            return strcasecmp($a['label'], $b['label']);
        });

        $results = [];
        foreach ($candidates as $candidate) {
            $key = $candidate['type'].'|'.mb_strtolower($candidate['value'], 'UTF-8');
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            unset($candidate['score']);
            $results[] = $candidate;
            if (count($results) >= $limit) {
                break;
            }
        }

        return $results;
    }

    protected function rankTodaysProfitSuggestion(string $label, string $type, string $query, ?string $subtitle = null): ?array
    {
        $needle = mb_strtolower(trim($query), 'UTF-8');
        $needleNorm = FlexibleSearch::normalizeAlphanumeric($query);
        $labelLower = mb_strtolower($label, 'UTF-8');
        $labelNorm = FlexibleSearch::normalizeAlphanumeric($label);

        if ($needle === '') {
            return null;
        }

        $score = null;

        if (str_starts_with($labelLower, $needle) || ($needleNorm !== '' && str_starts_with($labelNorm, $needleNorm))) {
            $score = 0;
        } elseif (preg_match('/(?:^|\s)'.preg_quote($needle, '/').'/iu', $label)) {
            $score = 1;
        } elseif (str_contains($labelLower, $needle) || ($needleNorm !== '' && str_contains($labelNorm, $needleNorm))) {
            $score = 2;
        }

        if ($score === null) {
            return null;
        }

        if ($type === 'invoice' && str_starts_with($needle, 'inv')) {
            $score = max(0, $score - 1);
        }

        if ($type === 'customer' && (str_starts_with($needle, 'cu') || str_starts_with($needle, 'c'))) {
            $score = max(0, $score - 1);
        }

        return [
            'type' => $type,
            'label' => $label,
            'value' => $label,
            'subtitle' => $subtitle,
            'score' => $score,
        ];
    }
}
