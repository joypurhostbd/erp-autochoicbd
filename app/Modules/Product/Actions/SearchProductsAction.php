<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\Brand;
use App\Modules\Product\Models\Category;
use App\Modules\Product\Models\Product;
use App\Modules\Settings\Models\Setting;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SearchProductsAction extends Action
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function run(Request $request): mixed
    {
        if ($request->get('export') === 'csv') {
            return $this->exportCsv($request);
        }

        $perPage = (int) $request->get('per_page', 50);

        return $this->productRepository->search($request->all(), min($perPage, 100));
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer'],
            'brand_id' => ['nullable', 'string'],
            'product_type' => ['nullable', 'string'],
            'stock_status' => ['nullable', 'string'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'is_active' => ['nullable', 'string'],
            'low_stock' => ['nullable', 'boolean'],
            'sort_by' => ['nullable', 'string'],
            'export' => ['nullable', 'string'],
        ];
    }

    public function htmlResponse($products = null)
    {
        if ($products instanceof Response) {
            return $products;
        }

        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $brands = Brand::where('is_active', true)->orderBy('name')->get();
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();

        // Catalog Executive Summary Metrics
        $totalProductsCount = Product::count();
        $activeProductsCount = Product::where('is_active', true)->count();
        $inactiveProductsCount = $totalProductsCount - $activeProductsCount;
        $totalCatalogStock = (float) (Product::sum('stock_quantity') ?? 0);
        $totalCatalogCostValue = (float) (Product::selectRaw('SUM(stock_quantity * cost_price) as total_cost')->value('total_cost') ?? 0);
        $totalCatalogRetailValue = (float) (Product::selectRaw('SUM(stock_quantity * selling_price) as total_retail')->value('total_retail') ?? 0);
        $lowStockProductsCount = Product::where('track_inventory', true)
            ->whereNotNull('min_stock_level')
            ->whereColumn('stock_quantity', '<=', 'min_stock_level')
            ->where('stock_quantity', '>', 0)
            ->count();
        $outOfStockProductsCount = Product::where('track_inventory', true)
            ->where('stock_quantity', '<=', 0)
            ->count();

        $metrics = [
            'total_products' => $totalProductsCount,
            'active_products' => $activeProductsCount,
            'inactive_products' => $inactiveProductsCount,
            'total_stock' => $totalCatalogStock,
            'total_cost_val' => $totalCatalogCostValue,
            'total_retail_val' => $totalCatalogRetailValue,
            'low_stock_count' => $lowStockProductsCount,
            'out_of_stock_count' => $outOfStockProductsCount,
        ];

        $lockTimeout = (int) Setting::getValue('manager_pin_lock_timeout', 15);
        $pinVerified = $lockTimeout === -2 || request()->session()->get('dashboard_pin_verified', false);

        return view('products.index', compact('products', 'categories', 'brands', 'warehouses', 'metrics', 'pinVerified', 'lockTimeout'));
    }

    public function jsonResponse($products = null, $status = 200)
    {
        if ($products instanceof Response) {
            return $products;
        }

        if (request()->ajax() && ! request()->is('api/*')) {
            $lockTimeout = (int) Setting::getValue('manager_pin_lock_timeout', 15);
            $pinVerified = $lockTimeout === -2 || request()->session()->get('dashboard_pin_verified', false);
            $tbody = view('products.partials.tbody', compact('products', 'pinVerified'))->render();
            $pagination = $products ? view('products.partials.pagination', compact('products'))->render() : '';

            return response()->json(compact('tbody', 'pagination', 'pinVerified'));
        }

        return response()->json($products, $status);
    }

    protected function exportCsv(Request $request): StreamedResponse
    {
        $products = $this->productRepository->search($request->except(['export', 'page', 'per_page']), 10000);

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="products_catalog_'.date('Y-m-d_His').'.csv"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($products) {
            $file = fopen('php://output', 'w');
            fputcsv($file, [
                'ID', 'Name', 'SKU', 'Barcode', 'Category', 'Brand', 'Unit', 'Cost Price', 'Selling Price', 'Margin %', 'Stock Quantity', 'Min Stock Level', 'Product Type', 'Status',
            ]);

            foreach ($products as $p) {
                $cost = (float) ($p->cost_price ?? 0);
                $sell = (float) ($p->selling_price ?? 0);
                $profit = $sell - $cost;
                $margin = $cost > 0 ? round(($profit / $cost) * 100, 1) : 0;
                $type = $p->is_variable ? 'Variable' : ($p->is_composite ? 'Bundle' : ($p->is_service ? 'Service' : 'Simple'));

                fputcsv($file, [
                    $p->id,
                    $p->name,
                    $p->sku,
                    $p->barcode ?? '',
                    $p->category?->name ?? 'Uncategorized',
                    $p->brand?->name ?? '—',
                    $p->unit ?? 'pcs',
                    number_format($cost, 2, '.', ''),
                    number_format($sell, 2, '.', ''),
                    $margin.'%',
                    (float) $p->stock_quantity,
                    (float) ($p->min_stock_level ?? 0),
                    $type,
                    $p->is_active ? 'Active' : 'Inactive',
                ]);
            }

            fclose($file);
        }, 200, $headers);
    }
}
