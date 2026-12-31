<?php

declare(strict_types=1);

namespace App\Modules\Reports\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Product\Models\Product;
use App\Modules\Reports\Models\ScheduledReport;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Settings\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReportsHubController extends Controller
{
    /**
     * Display the Enterprise Reports & Business Intelligence Hub.
     */
    public function index(Request $request)
    {
        $currency = Setting::getValue('currency', 'BDT');

        // Executive Quick Stats
        $todaySales = 0.0;
        $monthSales = 0.0;
        $totalProductsCount = 0;
        $scheduledReportsCount = 0;
        $activeWarehousesCount = 0;
        $totalStockValuation = 0.0;

        try {
            if (Schema::hasTable('sales_orders')) {
                $todaySales = (float) SalesOrder::where('status', SalesOrder::STATUS_COMPLETED)
                    ->whereDate('order_date', today())
                    ->sum('total_amount');

                $monthSales = (float) SalesOrder::where('status', SalesOrder::STATUS_COMPLETED)
                    ->whereMonth('order_date', now()->month)
                    ->whereYear('order_date', now()->year)
                    ->sum('total_amount');
            }

            if (Schema::hasTable('products')) {
                $totalProductsCount = Product::where('is_active', true)->count();
            }

            if (Schema::hasTable('warehouses')) {
                $activeWarehousesCount = Warehouse::where('is_active', true)->count();
            }

            if (Schema::hasTable('scheduled_reports')) {
                $scheduledReportsCount = ScheduledReport::where('is_active', true)->count();
            }

            if (Schema::hasTable('product_stocks')) {
                $totalStockValuation = (float) DB::table('product_stocks')
                    ->join('products', 'product_stocks.product_id', '=', 'products.id')
                    ->where('product_stocks.quantity', '>', 0)
                    ->sum(DB::raw('product_stocks.quantity * COALESCE(products.cost_price, products.purchase_price, 0)'));
            }
        } catch (\Throwable) {
            // Safe fallback
        }

        $stats = [
            'today_sales' => $todaySales,
            'month_sales' => $monthSales,
            'total_products' => $totalProductsCount,
            'scheduled_reports' => $scheduledReportsCount,
            'active_warehouses' => $activeWarehousesCount,
            'stock_valuation' => $totalStockValuation,
            'currency' => $currency,
        ];

        return view('reports.index', compact('stats', 'currency'));
    }
}
