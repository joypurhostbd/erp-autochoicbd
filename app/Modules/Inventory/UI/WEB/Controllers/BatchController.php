<?php

namespace App\Modules\Inventory\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Product\Models\Category;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductSerial;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Sales\Models\SalesOrderItem;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BatchController extends Controller
{
    /**
     * Resolve manager PIN verification status from session.
     */
    protected function resolveDashboardPinVerification(Request $request): bool
    {
        return $request->hasSession() ? (bool) $request->session()->get('dashboard_pin_verified', false) : false;
    }

    public function index(Request $request)
    {
        $pinVerified = $this->resolveDashboardPinVerification($request);

        $query = Batch::query()->with(['product', 'variant', 'warehouse'])
            ->when($request->product_id, fn ($q, $id) => $q->where('product_id', $id))
            ->when($request->warehouse_id, fn ($q, $id) => $q->where('warehouse_id', $id))
            ->when($request->batch_number, fn ($q, $batch) => $q->where('batch_number', 'like', "%{$batch}%"))
            ->when($request->expiry_status === 'expired', fn ($q) => $q->whereNotNull('expiry_date')->where('expiry_date', '<', Carbon::now()))
            ->when($request->expiry_status === 'expiring_soon', fn ($q) => $q->whereNotNull('expiry_date')
                ->where('expiry_date', '>=', Carbon::now())
                ->where('expiry_date', '<=', Carbon::now()->addDays(30)))
            ->when($request->expiry_status === 'valid', fn ($q) => $q->where(function ($q) {
                $q->whereNull('expiry_date')
                    ->orWhere('expiry_date', '>', Carbon::now()->addDays(30));
            }))
            ->when($request->date_from, fn ($q, $date) => $q->whereDate('expiry_date', '>=', $date))
            ->when($request->date_to, fn ($q, $date) => $q->whereDate('expiry_date', '<=', $date))
            ->orderByRaw('expiry_date ASC NULLS LAST')
            ->orderBy('batch_number', 'asc')
            ->orderBy('created_at', 'desc');

        // Summary KPI Metrics
        $allBatches = (clone $query)->get();
        $totalBatches = $allBatches->count();
        $totalUnits = (float) $allBatches->sum('quantity');
        $totalValuation = (float) $allBatches->sum(function ($b) {
            $cost = ($b->unit_cost && $b->unit_cost > 0) ? (float) $b->unit_cost : (float) ($b->product?->cost_price ?? 0);

            return $b->total_cost ?: ($b->quantity * $cost);
        });

        $expiringSoonCount = $allBatches->filter(fn ($b) => $b->expiry_date && Carbon::parse($b->expiry_date) >= Carbon::now() && Carbon::parse($b->expiry_date) <= Carbon::now()->addDays(30))->count();
        $expiredCount = $allBatches->filter(fn ($b) => $b->expiry_date && Carbon::parse($b->expiry_date) < Carbon::now())->count();

        $summary = [
            'total_batches' => $totalBatches,
            'total_units' => $totalUnits,
            'total_valuation' => $totalValuation,
            'expiring_soon_count' => $expiringSoonCount,
            'expired_count' => $expiredCount,
        ];

        $batches = $query->paginate(20)->withQueryString();
        $products = Product::query()->where('is_active', true)->orderBy('name')->get();
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $currency = Setting::getValue('currency', 'BDT');
        $hideLayoutAlerts = true;

        return view('batches.index', compact('batches', 'products', 'warehouses', 'summary', 'currency', 'pinVerified', 'hideLayoutAlerts'));
    }

    public function exportBatchesPdf(Request $request)
    {
        $query = Batch::query()->with(['product', 'variant', 'warehouse'])
            ->when($request->product_id, fn ($q, $id) => $q->where('product_id', $id))
            ->when($request->warehouse_id, fn ($q, $id) => $q->where('warehouse_id', $id))
            ->when($request->batch_number, fn ($q, $batch) => $q->where('batch_number', 'like', "%{$batch}%"))
            ->when($request->expiry_status === 'expired', fn ($q) => $q->whereNotNull('expiry_date')->where('expiry_date', '<', Carbon::now()))
            ->when($request->expiry_status === 'expiring_soon', fn ($q) => $q->whereNotNull('expiry_date')
                ->where('expiry_date', '>=', Carbon::now())
                ->where('expiry_date', '<=', Carbon::now()->addDays(30)))
            ->when($request->expiry_status === 'valid', fn ($q) => $q->where(function ($q) {
                $q->whereNull('expiry_date')
                    ->orWhere('expiry_date', '>', Carbon::now()->addDays(30));
            }))
            ->when($request->date_from, fn ($q, $date) => $q->whereDate('expiry_date', '>=', $date))
            ->when($request->date_to, fn ($q, $date) => $q->whereDate('expiry_date', '<=', $date))
            ->orderByRaw('expiry_date ASC NULLS LAST')
            ->orderBy('batch_number', 'asc');

        $batches = $query->get();
        $currency = Setting::getValue('currency', 'BDT');

        $pdf = Pdf::loadView('batches.index-export', compact('batches', 'currency'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('inventory-batches-'.now()->format('Y-m-d').'.pdf');
    }

    public function exportBatchesCsv(Request $request): StreamedResponse
    {
        $query = Batch::query()->with(['product', 'variant', 'warehouse'])
            ->when($request->product_id, fn ($q, $id) => $q->where('product_id', $id))
            ->when($request->warehouse_id, fn ($q, $id) => $q->where('warehouse_id', $id))
            ->when($request->batch_number, fn ($q, $batch) => $q->where('batch_number', 'like', "%{$batch}%"))
            ->when($request->expiry_status === 'expired', fn ($q) => $q->whereNotNull('expiry_date')->where('expiry_date', '<', Carbon::now()))
            ->when($request->expiry_status === 'expiring_soon', fn ($q) => $q->whereNotNull('expiry_date')
                ->where('expiry_date', '>=', Carbon::now())
                ->where('expiry_date', '<=', Carbon::now()->addDays(30)))
            ->when($request->expiry_status === 'valid', fn ($q) => $q->where(function ($q) {
                $q->whereNull('expiry_date')
                    ->orWhere('expiry_date', '>', Carbon::now()->addDays(30));
            }))
            ->when($request->date_from, fn ($q, $date) => $q->whereDate('expiry_date', '>=', $date))
            ->when($request->date_to, fn ($q, $date) => $q->whereDate('expiry_date', '<=', $date))
            ->orderByRaw('expiry_date ASC NULLS LAST')
            ->orderBy('batch_number', 'asc');

        $batches = $query->get();
        $fileName = 'inventory-batches-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($batches) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Inventory Batches Ledger']);
            fputcsv($handle, ['Generated At', now()->format('Y-m-d H:i:s')]);
            fputcsv($handle, []);
            fputcsv($handle, ['Batch Number', 'Product Name', 'SKU', 'Warehouse', 'Quantity', 'Mfg Date', 'Expiry Date', 'Status', 'Unit Cost', 'Total Cost']);

            foreach ($batches as $b) {
                $unitCost = ($b->unit_cost && $b->unit_cost > 0) ? (float) $b->unit_cost : (float) ($b->product?->cost_price ?? 0);
                $totalCost = $b->total_cost ?: ($b->quantity * $unitCost);
                fputcsv($handle, [
                    $b->batch_number,
                    $b->product?->name ?? 'N/A',
                    $b->product?->sku ?? '',
                    $b->warehouse?->name ?? 'N/A',
                    number_format((float) $b->quantity, 2, '.', ''),
                    $b->manufacturing_date?->format('Y-m-d') ?? '',
                    $b->expiry_date?->format('Y-m-d') ?? 'No Expiry',
                    $b->expiry_status ?? 'valid',
                    number_format($unitCost, 2, '.', ''),
                    number_format($totalCost, 2, '.', ''),
                ]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    public function show($id)
    {
        $batch = Batch::query()->with([
            'product.category',
            'variant',
            'warehouse',
            'stockLedgers' => fn ($q) => $q->orderBy('transaction_date', 'desc')->orderBy('id', 'desc'),
            'productSerials.warehouse',
            'productSerials.variant',
            'reference',
        ])->findOrFail($id);

        $purchaseOrder = null;
        $purchaseOrderItem = null;
        if ($batch->reference instanceof PurchaseOrder) {
            $purchaseOrder = $batch->reference;
        } elseif (($batch->reference_type === PurchaseOrder::class || $batch->reference_type === 'PurchaseOrder') && $batch->reference_id) {
            $purchaseOrder = PurchaseOrder::with(['supplier', 'warehouse', 'creator', 'items'])->find($batch->reference_id);
        }

        if ($purchaseOrder) {
            if (! $purchaseOrder->relationLoaded('supplier')) {
                $purchaseOrder->load('supplier');
            }
            if (! $purchaseOrder->relationLoaded('items')) {
                $purchaseOrder->load('items');
            }
            $purchaseOrderItem = $purchaseOrder->items
                ->where('product_id', $batch->product_id)
                ->when($batch->variant_id, fn ($items) => $items->where('variant_id', $batch->variant_id))
                ->first();
        }

        $availableSerials = $batch->productSerials->filter(
            fn ($s) => $s->status === ProductSerial::STATUS_AVAILABLE || $s->status === 'available'
        );

        $soldSerials = $batch->productSerials->filter(
            fn ($s) => $s->status !== ProductSerial::STATUS_AVAILABLE && $s->status !== 'available'
        );

        $batchNumber = $batch->batch_number;
        $batchUnitCost = (float) $batch->unit_cost;

        $soldSalesItems = SalesOrderItem::query()
            ->where('product_id', $batch->product_id)
            ->where(function ($q) use ($batchNumber) {
                $q->whereJsonContains('batch_numbers', $batchNumber)
                    ->orWhere('batch_numbers', 'like', '%'.$batchNumber.'%');
            })
            ->with(['salesOrder.customer', 'variant'])
            ->orderBy('created_at', 'desc')
            ->get();

        $stockOutLedgers = $batch->stockLedgers->filter(
            fn ($l) => $l->transaction_type === 'out'
        );

        $otherBatchesInGroup = Batch::query()->with(['product', 'variant', 'warehouse'])
            ->where('batch_number', $batch->batch_number)
            ->where('id', '!=', $batch->id)
            ->get();

        // Financial & Commercial Metrics
        $currentSellingPrice = (float) ($batch->selling_price !== null
            ? $batch->selling_price
            : ($purchaseOrderItem?->selling_price ?? $batch->product?->selling_price ?? 0));

        $baseUnitCost = (float) ($purchaseOrderItem?->unit_cost ?? $batch->unit_cost);
        $lineDiscountAmount = (float) ($purchaseOrderItem?->discount_amount ?? 0);
        $lineDiscountRate = (float) ($purchaseOrderItem?->discount_rate ?? 0);
        $poQuantity = (float) ($purchaseOrderItem?->quantity ?? $batch->quantity ?: 1);
        $perUnitLineDiscount = $poQuantity > 0 ? ($lineDiscountAmount / $poQuantity) : 0;

        $allocatedOrderDiscount = (float) ($purchaseOrderItem?->allocated_order_discount ?? 0);
        $perUnitOrderDiscount = $poQuantity > 0 ? ($allocatedOrderDiscount / $poQuantity) : 0;

        $totalPerUnitDiscount = $perUnitLineDiscount + $perUnitOrderDiscount;
        $netUnitCost = max(0, $baseUnitCost - $totalPerUnitDiscount);

        $totalBatchStockValue = (float) ($netUnitCost > 0 ? ($batch->quantity * $netUnitCost) : ($batch->total_cost ?: ($batch->quantity * $batch->unit_cost)));
        $projectedSalesValue = (float) ($batch->quantity * $currentSellingPrice);
        $projectedGrossProfit = max(0, $projectedSalesValue - $totalBatchStockValue);
        $markupPercentage = $totalBatchStockValue > 0 ? (($projectedGrossProfit / $totalBatchStockValue) * 100) : 0;
        $marginPercentage = $projectedSalesValue > 0 ? (($projectedGrossProfit / $projectedSalesValue) * 100) : 0;

        return view('batches.show', compact(
            'batch',
            'purchaseOrder',
            'purchaseOrderItem',
            'availableSerials',
            'soldSerials',
            'soldSalesItems',
            'stockOutLedgers',
            'otherBatchesInGroup',
            'currentSellingPrice',
            'baseUnitCost',
            'netUnitCost',
            'perUnitLineDiscount',
            'perUnitOrderDiscount',
            'totalPerUnitDiscount',
            'allocatedOrderDiscount',
            'lineDiscountRate',
            'lineDiscountAmount',
            'totalBatchStockValue',
            'projectedSalesValue',
            'projectedGrossProfit',
            'markupPercentage',
            'marginPercentage'
        ));
    }

    /**
     * Set what the units in this batch sell for.
     */
    public function updateSellingPrice(Request $request, $id)
    {
        $validated = $request->validate([
            'selling_price' => 'nullable|numeric|min:0',
        ]);

        $batch = Batch::query()->findOrFail($id);
        $batch->selling_price = $validated['selling_price'] !== null && $validated['selling_price'] !== ''
            ? (float) $validated['selling_price']
            : null;
        $batch->save();

        return redirect()->route('batches.show', $batch->id)
            ->with('success', $batch->selling_price === null
                ? 'Batch selling price cleared. This batch now uses the product price.'
                : 'Batch selling price updated.');
    }

    /**
     * Expiring Batches Report.
     */
    public function expiringReport(Request $request)
    {
        $pinVerified = $this->resolveDashboardPinVerification($request);

        $days = (int) ($request->days ?? 30);
        $warehouseId = $request->warehouse_id;
        $categoryId = $request->category_id;
        $productId = $request->product_id;
        $search = $request->search;
        $sortBy = $request->get('sort_by', 'days_left'); // days_left, value, quantity, expiry_date, batch_number
        $direction = strtolower($request->get('direction', 'asc')) === 'desc' ? 'desc' : 'asc';
        $perPage = (int) ($request->get('per_page', 25));

        $baseQuery = app('db')->table('batches')
            ->join('products', 'batches.product_id', '=', 'products.id')
            ->join('warehouses', 'batches.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->where('batches.tenant_id', tenant('id'))
            ->whereNull('products.deleted_at')
            ->whereNotNull('batches.expiry_date')
            ->where('batches.expiry_date', '>=', Carbon::now()->startOfDay())
            ->where('batches.expiry_date', '<=', Carbon::now()->addDays($days)->endOfDay())
            ->where('batches.quantity', '>', 0)
            ->when($warehouseId, fn ($q) => $q->where('batches.warehouse_id', $warehouseId))
            ->when($categoryId, fn ($q) => $q->where('products.category_id', $categoryId))
            ->when($productId, fn ($q) => $q->where('batches.product_id', $productId))
            ->when($search, function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('batches.batch_number', 'like', "%{$term}%")
                        ->orWhere('products.name', 'like', "%{$term}%")
                        ->orWhere('products.sku', 'like', "%{$term}%");
                });
            });

        // Summary Calculations
        $summaryBatches = (clone $baseQuery)->select(
            'batches.quantity',
            'batches.unit_cost',
            'batches.total_cost',
            'batches.expiry_date',
            'products.cost_price as default_cost'
        )->get();

        $totalBatchesCount = $summaryBatches->count();
        $totalQuantity = (float) $summaryBatches->sum('quantity');
        $totalCostValue = (float) $summaryBatches->sum(function ($b) {
            $cost = ($b->unit_cost && $b->unit_cost > 0) ? $b->unit_cost : ($b->default_cost ?? 0);

            return $b->total_cost ?: ($b->quantity * $cost);
        });

        $critical7dDays = Carbon::now()->addDays(7)->endOfDay();
        $critical7d = $summaryBatches->filter(fn ($b) => Carbon::parse($b->expiry_date) <= $critical7dDays);
        $critical7dCount = $critical7d->count();
        $critical7dValue = (float) $critical7d->sum(function ($b) {
            $cost = ($b->unit_cost && $b->unit_cost > 0) ? $b->unit_cost : ($b->default_cost ?? 0);

            return $b->total_cost ?: ($b->quantity * $cost);
        });

        $urgent30dDays = Carbon::now()->addDays(30)->endOfDay();
        $urgent30d = $summaryBatches->filter(fn ($b) => Carbon::parse($b->expiry_date) <= $urgent30dDays);
        $urgent30dCount = $urgent30d->count();

        // Order mapping
        $orderRaw = match ($sortBy) {
            'value' => 'COALESCE(batches.total_cost, batches.quantity * COALESCE(NULLIF(batches.unit_cost, 0), products.cost_price, 0)) '.$direction,
            'quantity' => 'batches.quantity '.$direction,
            'batch_number' => 'batches.batch_number '.$direction,
            'product' => 'products.name '.$direction,
            default => 'batches.expiry_date '.$direction,
        };

        $expiringBatches = (clone $baseQuery)
            ->leftJoin('product_variants', 'batches.variant_id', '=', 'product_variants.id')
            ->select(
                'batches.*',
                'products.name as product_name',
                'products.sku as product_sku',
                'products.cost_price as product_cost_price',
                'categories.name as category_name',
                'warehouses.name as warehouse_name',
                'product_variants.name as variant_name'
            )
            ->orderByRaw($orderRaw)
            ->paginate($perPage)
            ->withQueryString();

        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $categories = Category::query()->where('is_active', true)->orderBy('name')->get();
        $products = Product::query()->where('is_active', true)->orderBy('name')->get();
        $currency = Setting::getValue('currency', 'BDT');

        $summary = [
            'total_batches_count' => $totalBatchesCount,
            'total_quantity' => $totalQuantity,
            'total_cost_value' => $totalCostValue,
            'critical_7d_count' => $critical7dCount,
            'critical_7d_value' => $critical7dValue,
            'urgent_30d_count' => $urgent30dCount,
        ];

        return view('batches.expiring', compact(
            'expiringBatches',
            'summary',
            'warehouses',
            'categories',
            'products',
            'days',
            'warehouseId',
            'categoryId',
            'productId',
            'search',
            'sortBy',
            'direction',
            'currency',
            'pinVerified'
        ));
    }

    /**
     * Export Expiring Batches as PDF.
     */
    public function exportExpiringPdf(Request $request)
    {
        $days = (int) ($request->days ?? 30);
        $warehouseId = $request->warehouse_id;
        $categoryId = $request->category_id;
        $productId = $request->product_id;
        $search = $request->search;

        $request->merge(['per_page' => 5000]);
        $viewData = $this->expiringReport($request)->getData();

        $currency = Setting::getValue('currency', 'BDT');
        $fileName = 'Expiring_Batches_Report_'.date('Y-m-d_His').'.pdf';

        $pdf = Pdf::loadView('batches.expiring-export', array_merge($viewData, [
            'currency' => $currency,
        ]))->setPaper('a4', 'landscape');

        return $pdf->download($fileName);
    }

    /**
     * Export Expiring Batches as CSV.
     */
    public function exportExpiringCsv(Request $request)
    {
        $request->merge(['per_page' => 10000]);
        $viewData = $this->expiringReport($request)->getData();
        $expiringBatches = $viewData['expiringBatches'];
        $summary = $viewData['summary'];
        $days = $viewData['days'];

        $fileName = 'Expiring_Batches_Report_'.date('Y-m-d_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        return response()->stream(function () use ($expiringBatches, $summary, $days) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ["--- EXPIRING BATCHES AUDIT REPORT (WITHIN {$days} DAYS) ---"]);
            fputcsv($handle, ['Total Batches', 'Total Expiring Units', 'Total Inventory Value', 'Critical (< 7 Days) Count', 'Critical Value']);
            fputcsv($handle, [
                $summary['total_batches_count'],
                number_format($summary['total_quantity'], 2),
                number_format($summary['total_cost_value'], 2),
                $summary['critical_7d_count'],
                number_format($summary['critical_7d_value'], 2),
            ]);
            fputcsv($handle, []);

            fputcsv($handle, ['Batch Number', 'Product Name', 'SKU', 'Category', 'Warehouse', 'Quantity', 'Unit Cost', 'Total Value', 'Expiry Date', 'Days Remaining', 'Urgency Status']);

            foreach ($expiringBatches as $batch) {
                $daysRemaining = (int) max(0, Carbon::now()->startOfDay()->diffInDays(Carbon::parse($batch->expiry_date)->startOfDay(), false));
                $unitCost = ($batch->unit_cost && $batch->unit_cost > 0) ? $batch->unit_cost : ($batch->product_cost_price ?? 0);
                $totalVal = $batch->total_cost ?: ($batch->quantity * $unitCost);
                $status = $daysRemaining <= 7 ? 'Critical (<7d)' : ($daysRemaining <= 15 ? 'High Urgency (<15d)' : 'Expiring Soon');

                fputcsv($handle, [
                    $batch->batch_number,
                    $batch->product_name,
                    $batch->product_sku ?? 'N/A',
                    $batch->category_name ?? 'N/A',
                    $batch->warehouse_name,
                    number_format($batch->quantity, 2),
                    number_format($unitCost, 2),
                    number_format($totalVal, 2),
                    Carbon::parse($batch->expiry_date)->format('Y-m-d'),
                    $daysRemaining.' days',
                    $status,
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Expired Batches Report.
     */
    public function expiredReport(Request $request)
    {
        $pinVerified = $this->resolveDashboardPinVerification($request);

        $warehouseId = $request->warehouse_id;
        $categoryId = $request->category_id;
        $productId = $request->product_id;
        $search = $request->search;
        $sortBy = $request->get('sort_by', 'days_expired'); // days_expired, value, quantity, expiry_date, batch_number
        $direction = strtolower($request->get('direction', 'desc')) === 'asc' ? 'asc' : 'desc';
        $perPage = (int) ($request->get('per_page', 25));

        $baseQuery = app('db')->table('batches')
            ->join('products', 'batches.product_id', '=', 'products.id')
            ->join('warehouses', 'batches.warehouse_id', '=', 'warehouses.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->where('batches.tenant_id', tenant('id'))
            ->whereNull('products.deleted_at')
            ->whereNotNull('batches.expiry_date')
            ->where('batches.expiry_date', '<', Carbon::now()->startOfDay())
            ->where('batches.quantity', '>', 0)
            ->when($warehouseId, fn ($q) => $q->where('batches.warehouse_id', $warehouseId))
            ->when($categoryId, fn ($q) => $q->where('products.category_id', $categoryId))
            ->when($productId, fn ($q) => $q->where('batches.product_id', $productId))
            ->when($search, function ($q, $term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('batches.batch_number', 'like', "%{$term}%")
                        ->orWhere('products.name', 'like', "%{$term}%")
                        ->orWhere('products.sku', 'like', "%{$term}%");
                });
            });

        // Summary Calculations
        $summaryBatches = (clone $baseQuery)->select(
            'batches.quantity',
            'batches.unit_cost',
            'batches.total_cost',
            'products.cost_price as default_cost'
        )->get();

        $totalExpiredBatches = $summaryBatches->count();
        $totalExpiredQuantity = (float) $summaryBatches->sum('quantity');
        $totalExpiredValue = (float) $summaryBatches->sum(function ($b) {
            $cost = ($b->unit_cost && $b->unit_cost > 0) ? $b->unit_cost : ($b->default_cost ?? 0);

            return $b->total_cost ?: ($b->quantity * $cost);
        });

        // Order mapping
        $orderRaw = match ($sortBy) {
            'value' => 'COALESCE(batches.total_cost, batches.quantity * COALESCE(NULLIF(batches.unit_cost, 0), products.cost_price, 0)) '.$direction,
            'quantity' => 'batches.quantity '.$direction,
            'batch_number' => 'batches.batch_number '.$direction,
            'product' => 'products.name '.$direction,
            default => 'batches.expiry_date '.($direction === 'desc' ? 'asc' : 'desc'), // oldest expired first
        };

        $expiredBatches = (clone $baseQuery)
            ->leftJoin('product_variants', 'batches.variant_id', '=', 'product_variants.id')
            ->select(
                'batches.*',
                'products.name as product_name',
                'products.sku as product_sku',
                'products.cost_price as product_cost_price',
                'categories.name as category_name',
                'warehouses.name as warehouse_name',
                'product_variants.name as variant_name'
            )
            ->orderByRaw($orderRaw)
            ->paginate($perPage)
            ->withQueryString();

        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $categories = Category::query()->where('is_active', true)->orderBy('name')->get();
        $products = Product::query()->where('is_active', true)->orderBy('name')->get();
        $currency = Setting::getValue('currency', 'BDT');

        $summary = [
            'total_expired_batches' => $totalExpiredBatches,
            'total_expired_quantity' => $totalExpiredQuantity,
            'total_expired_value' => $totalExpiredValue,
        ];

        return view('batches.expired', compact(
            'expiredBatches',
            'summary',
            'warehouses',
            'categories',
            'products',
            'warehouseId',
            'categoryId',
            'productId',
            'search',
            'sortBy',
            'direction',
            'currency',
            'pinVerified'
        ));
    }

    /**
     * Export Expired Batches as PDF.
     */
    public function exportExpiredPdf(Request $request)
    {
        $request->merge(['per_page' => 5000]);
        $viewData = $this->expiredReport($request)->getData();

        $currency = Setting::getValue('currency', 'BDT');
        $fileName = 'Expired_Batches_Report_'.date('Y-m-d_His').'.pdf';

        $pdf = Pdf::loadView('batches.expired-export', array_merge($viewData, [
            'currency' => $currency,
        ]))->setPaper('a4', 'landscape');

        return $pdf->download($fileName);
    }

    /**
     * Export Expired Batches as CSV.
     */
    public function exportExpiredCsv(Request $request)
    {
        $request->merge(['per_page' => 10000]);
        $viewData = $this->expiredReport($request)->getData();
        $expiredBatches = $viewData['expiredBatches'];
        $summary = $viewData['summary'];

        $fileName = 'Expired_Batches_Report_'.date('Y-m-d_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        return response()->stream(function () use ($expiredBatches, $summary) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['--- EXPIRED BATCHES LOSS & WRITE-OFF AUDIT REPORT ---']);
            fputcsv($handle, ['Total Expired Batches', 'Total Expired Quantity', 'Total Financial Loss (Cost Value)']);
            fputcsv($handle, [
                $summary['total_expired_batches'],
                number_format($summary['total_expired_quantity'], 2),
                number_format($summary['total_expired_value'], 2),
            ]);
            fputcsv($handle, []);

            fputcsv($handle, ['Batch Number', 'Product Name', 'SKU', 'Category', 'Warehouse', 'Expired Qty', 'Unit Cost', 'Loss Value', 'Expiry Date', 'Days Expired']);

            foreach ($expiredBatches as $batch) {
                $daysExpired = (int) max(1, Carbon::parse($batch->expiry_date)->startOfDay()->diffInDays(Carbon::now()->startOfDay(), false));
                $unitCost = ($batch->unit_cost && $batch->unit_cost > 0) ? $batch->unit_cost : ($batch->product_cost_price ?? 0);
                $totalVal = $batch->total_cost ?: ($batch->quantity * $unitCost);

                fputcsv($handle, [
                    $batch->batch_number,
                    $batch->product_name,
                    $batch->product_sku ?? 'N/A',
                    $batch->category_name ?? 'N/A',
                    $batch->warehouse_name,
                    number_format($batch->quantity, 2),
                    number_format($unitCost, 2),
                    number_format($totalVal, 2),
                    Carbon::parse($batch->expiry_date)->format('Y-m-d'),
                    $daysExpired.' days ago',
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }
}
