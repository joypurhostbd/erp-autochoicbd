<?php

declare(strict_types=1);

namespace App\Modules\Inventory\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Actions\ProcessStockAdjustmentAction;
use App\Modules\Inventory\Actions\ReverseStockAdjustmentAction;
use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Inventory\Dtos\StockAdjustmentDto;
use App\Modules\Inventory\Jobs\ProcessOpeningStockJob;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\OpeningStockRun;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Requests\StockAdjustmentRequest;
use App\Modules\Inventory\Requests\UpdateStockAdjustmentRequest;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductSerial;
use App\Modules\Settings\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AdjustmentController extends Controller
{
    public function __construct(
        protected InventoryRepositoryInterface $inventoryRepository,
        protected StockService $stockService,
    ) {}

    /**
     * Display a listing of adjustments.
     */
    public function index(Request $request)
    {
        $allAdjustments = $this->inventoryRepository->queryAdjustments($request->all());

        // Group by Reference Number if available, otherwise by transaction_date and notes
        $groupedAdjustments = $allAdjustments->groupBy(function ($adj) {
            if ($adj->notes && preg_match('/Reference:\s*([^\n\r]+)/', $adj->notes, $matches)) {
                return 'REF:'.trim($matches[1]);
            }

            return $adj->transaction_date->format('Y-m-d H:i:s').'|'.($adj->notes ?? '');
        });

        $uniqueAdjustments = $groupedAdjustments->map(function ($group) {
            return $group->first();
        })->values();

        $currentPage = (int) request()->get('page', 1);
        $perPage = 20;
        $items = $uniqueAdjustments->forPage($currentPage, $perPage);
        $total = $uniqueAdjustments->count();

        $adjustments = new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $currentPage,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        $products = $this->inventoryRepository->listTrackedProducts();
        $warehouses = $this->inventoryRepository->listWarehouses(true);
        $lowStockProducts = $this->inventoryRepository->getLowStockProductsList(10);

        $totalAdjustments = $allAdjustments->count();
        $totalIncrease = $allAdjustments->where('quantity', '>', 0)->sum('quantity');
        $totalDecrease = abs($allAdjustments->where('quantity', '<', 0)->sum('quantity'));
        $totalValue = $allAdjustments->sum('total_cost');
        $reversalCount = $allAdjustments->filter(fn ($adj) => $adj->notes && str_contains($adj->notes ?? '', 'Reversal of adjustment #'))->count();
        $activeCount = $totalAdjustments - $reversalCount;

        // Opening stock metrics
        $openingStockConfiguredCount = Product::whereHas('stockLedgers', fn ($q) => $q->where('reference_type', 'opening_stock')->orWhere('transaction_type', StockLedger::TYPE_OPENING_STOCK)->orWhere('notes', 'like', '%Opening Stock%'))->count();
        $totalProductsCount = Product::count();
        $totalOpeningStockValuation = (float) StockLedger::where(fn ($q) => $q->where('reference_type', 'opening_stock')->orWhere('transaction_type', StockLedger::TYPE_OPENING_STOCK)->orWhere('notes', 'like', '%Opening Stock%'))->sum('total_cost');

        if ($request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'stats_html' => view('adjustments.partials.stats', compact('totalAdjustments', 'totalIncrease', 'totalDecrease', 'totalValue', 'reversalCount', 'activeCount'))->render(),
                'table_html' => view('adjustments.partials.table', compact('adjustments'))->render(),
                'pagination_html' => $adjustments->appends($request->query())->links()->render(),
            ]);
        }

        return view('adjustments.index', compact(
            'adjustments',
            'products',
            'warehouses',
            'lowStockProducts',
            'totalAdjustments',
            'totalIncrease',
            'totalDecrease',
            'totalValue',
            'reversalCount',
            'activeCount',
            'openingStockConfiguredCount',
            'totalProductsCount',
            'totalOpeningStockValuation'
        ));
    }

    /**
     * Show the form for setting Opening Stock for products.
     */
    public function openingStockForm(Request $request)
    {
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $defaultWarehouseId = session('warehouse_id')
            ?? Warehouse::query()->where('is_active', true)->where('is_default', true)->value('id')
            ?? $warehouses->first()?->id;

        // Products that do NOT have opening stock configured yet
        $eligibleProducts = Product::query()
            ->with(['category'])
            ->whereDoesntHave('stockLedgers', fn ($q) => $q->where('reference_type', 'opening_stock')->orWhere('transaction_type', StockLedger::TYPE_OPENING_STOCK)->orWhere('notes', 'like', '%Opening Stock%'))
            ->orderBy('name')
            ->get();

        // Products that already have opening stock configured (for information / lock status)
        $configuredProducts = Product::query()
            ->with(['category', 'stockLedgers' => fn ($q) => $q->where('reference_type', 'opening_stock')->orWhere('transaction_type', StockLedger::TYPE_OPENING_STOCK)->orWhere('notes', 'like', '%Opening Stock%')])
            ->whereHas('stockLedgers', fn ($q) => $q->where('reference_type', 'opening_stock')->orWhere('transaction_type', StockLedger::TYPE_OPENING_STOCK)->orWhere('notes', 'like', '%Opening Stock%'))
            ->orderBy('name')
            ->get();

        $totalProducts = Product::count();
        $configuredCount = $configuredProducts->count();
        $pendingCount = $eligibleProducts->count();
        $totalOpeningStockValuation = (float) StockLedger::where(fn ($q) => $q->where('reference_type', 'opening_stock')->orWhere('transaction_type', StockLedger::TYPE_OPENING_STOCK)->orWhere('notes', 'like', '%Opening Stock%'))->sum('total_cost');

        $activeRun = OpeningStockRun::whereIn('status', [
            OpeningStockRun::STATUS_PENDING,
            OpeningStockRun::STATUS_PROCESSING,
        ])->latest()->first();

        $hideSerialBatchField = (bool) Setting::getValue('sales_order_hide_serial_batch', false);

        return view('adjustments.opening-stock', compact(
            'warehouses',
            'defaultWarehouseId',
            'eligibleProducts',
            'configuredProducts',
            'totalProducts',
            'configuredCount',
            'pendingCount',
            'totalOpeningStockValuation',
            'activeRun',
            'hideSerialBatchField'
        ));
    }

    /**
     * Store Opening Stock for products and synchronize with Capital Amounts & Balance Sheet via Background Queue.
     */
    public function storeOpeningStock(Request $request)
    {
        $existingActiveRun = OpeningStockRun::whereIn('status', [
            OpeningStockRun::STATUS_PENDING,
            OpeningStockRun::STATUS_PROCESSING,
        ])->latest()->first();

        if ($existingActiveRun) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'An opening stock synchronization is already in progress in the background.',
                    'run_id' => $existingActiveRun->id,
                    'status_url' => route('adjustments.opening-stock.status', $existingActiveRun->id),
                ], 409);
            }

            return redirect()->back()
                ->withInput()
                ->withErrors(['error' => 'An opening stock synchronization is already in progress in the background.']);
        }

        try {
            $validated = $request->validate([
                'warehouse_id' => 'required|exists:warehouses,id',
                'transaction_date' => 'required|date',
                'notes' => 'nullable|string|max:1000',
                'items' => 'required|array|min:1',
                'items.*.product_id' => 'required|integer|exists:products,id',
                'items.*.quantity' => 'required|numeric|min:0.01',
                'items.*.unit_cost' => 'required|numeric|min:0',
                'items.*.selling_price' => 'nullable|numeric|min:0',
                'items.*.batch_number' => 'nullable|string|max:100',
                'items.*.expiry_date' => 'nullable|date',
                'items.*.serial_numbers' => 'nullable|string',
            ]);

            $tenantId = tenant('id');
            $run = OpeningStockRun::create([
                'tenant_id' => $tenantId,
                'status' => OpeningStockRun::STATUS_PENDING,
                'total_items' => count($validated['items']),
                'processed_items' => 0,
                'total_valuation' => 0,
                'payload' => array_merge($validated, ['user_id' => auth()->id()]),
                'created_by' => auth()->id(),
            ]);

            ProcessOpeningStockJob::dispatch($run->id, $tenantId);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Opening stock synchronization has been queued in background.',
                    'run_id' => $run->id,
                    'status_url' => route('adjustments.opening-stock.status', $run->id),
                ]);
            }

            return redirect()->route('adjustments.opening-stock.create')
                ->with('success', 'Opening stock synchronization has been queued in background.');
        } catch (ValidationException $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->validator->errors()->first(),
                    'errors' => $e->validator->errors(),
                ], 422);
            }

            return redirect()->back()
                ->withInput()
                ->withErrors($e->validator);
        } catch (\Throwable $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to process opening stock: '.$e->getMessage(),
                ], 500);
            }

            return redirect()->back()
                ->withInput()
                ->withErrors(['error' => 'Failed to process opening stock: '.$e->getMessage()]);
        }
    }

    /**
     * Check Opening Stock background job run status.
     */
    public function checkOpeningStockStatus(Request $request, $runId): JsonResponse
    {
        $run = OpeningStockRun::where('id', $runId)->first();

        if (! $run) {
            return response()->json([
                'success' => false,
                'status' => 'not_found',
                'percentage' => 0,
                'message' => 'Run record not found.',
            ], 404);
        }

        $percentage = match ($run->status) {
            OpeningStockRun::STATUS_COMPLETED => 100,
            OpeningStockRun::STATUS_FAILED => $run->total_items > 0 ? (int) round(($run->processed_items / $run->total_items) * 100) : 0,
            default => $run->total_items > 0 ? (int) min(99, round(($run->processed_items / $run->total_items) * 100)) : 0,
        };

        $formattedValuation = number_format((float) $run->total_valuation, 2);
        $message = match ($run->status) {
            OpeningStockRun::STATUS_COMPLETED => "Opening stock successfully configured for {$run->processed_items} product(s) with total valuation of BDT {$formattedValuation} and synchronized to Capital Amounts & Balance Sheet!",
            OpeningStockRun::STATUS_FAILED => $run->error_message ?? 'Failed to process opening stock in background.',
            OpeningStockRun::STATUS_PROCESSING => "Processing opening stock in background ({$run->processed_items} / {$run->total_items} items, {$percentage}%)...",
            default => 'Opening stock synchronization queued in background, waiting to process...',
        };

        return response()->json([
            'success' => true,
            'status' => $run->status,
            'percentage' => $percentage,
            'total_items' => $run->total_items,
            'processed_items' => $run->processed_items,
            'total_valuation' => (float) $run->total_valuation,
            'error_message' => $run->error_message,
            'results' => $run->results,
            'redirect_url' => route('adjustments.index'),
            'message' => $message,
        ]);
    }

    /**
     * Get current stock for a product in a warehouse (AJAX endpoint).
     */
    public function getCurrentStock(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'warehouse_id' => 'required|exists:warehouses,id',
        ]);

        try {
            $product = $this->inventoryRepository->findProductById((int) $validated['product_id']);
            $warehouse = $this->inventoryRepository->findWarehouseById((int) $validated['warehouse_id']);

            if (! $product || ! $warehouse) {
                return response()->json([
                    'success' => false,
                    'message' => 'Product or warehouse not found.',
                ], 404);
            }

            $currentStock = $this->stockService->getCurrentStock($product, $warehouse);

            return response()->json([
                'success' => true,
                'data' => [
                    'current_stock' => $currentStock,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve current stock: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Search products by barcode, SKU, or name (AJAX endpoint).
     */
    public function searchProducts(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => 'nullable|string',
            'product_id' => 'nullable|integer|exists:products,id',
            'limit' => 'nullable|integer|min:1|max:50',
            'warehouse_id' => 'nullable|exists:warehouses,id',
        ]);

        try {
            $limit = isset($validated['limit']) ? (int) $validated['limit'] : 20;
            $search = (string) ($validated['search'] ?? '');
            $warehouseId = ! empty($validated['warehouse_id']) ? (int) $validated['warehouse_id'] : null;

            $warehouse = $warehouseId
                ? $this->inventoryRepository->findWarehouseById($warehouseId)
                : $this->inventoryRepository->listWarehouses(true)->first();

            if (! empty($validated['product_id'])) {
                $product = $this->inventoryRepository->findTrackedProductById((int) $validated['product_id']);
                $productsCollection = $product ? collect([$product]) : collect([]);
            } else {
                $productsCollection = $this->inventoryRepository->searchTrackedProducts($search, $limit);
            }

            $products = $productsCollection
                ->map(function ($product) use ($warehouse) {
                    $currentStock = $warehouse ? $this->stockService->getCurrentStock($product, $warehouse) : (float) ($product->stock_quantity ?? 0);

                    // Fetch available batches for this warehouse
                    $batches = $warehouse ? Batch::where('product_id', $product->id)
                        ->where('warehouse_id', $warehouse->id)
                        ->where('quantity', '>', 0)
                        ->get(['id', 'batch_number', 'expiry_date', 'quantity'])
                        ->map(fn ($b) => [
                            'id' => $b->id,
                            'batch_number' => $b->batch_number,
                            'expiry_date' => $b->expiry_date ? $b->expiry_date->format('Y-m-d') : null,
                            'quantity' => (float) $b->quantity,
                        ])->toArray() : [];

                    // Fetch available serials/IMEIs for this warehouse (limit to 200 for safety)
                    $serialsQuery = $warehouse ? ProductSerial::where('product_id', $product->id)
                        ->where('warehouse_id', $warehouse->id)
                        ->where('status', ProductSerial::STATUS_AVAILABLE)
                        : null;

                    $serials = $serialsQuery ? $serialsQuery->limit(200)->pluck('serial_number')->toArray() : [];

                    return [
                        'id' => $product->id,
                        'name' => $product->name,
                        'sku' => $product->sku ?? '',
                        'barcode' => $product->barcode ?? '',
                        'unit' => $product->unit ?? 'pcs',
                        'unit_cost' => (float) ($product->cost_price ?? 0),
                        'current_stock' => (float) $currentStock,
                        'batches' => $batches,
                        'available_serials' => $serials,
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $products,
            ]);
        } catch (\Throwable $e) {
            Log::error('Search products adjustment error: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to search products: '.$e->getMessage(),
                'data' => [],
            ], 500);
        }
    }

    /**
     * Show the form for creating a new adjustment.
     */
    public function create(Request $request)
    {
        $warehouses = $this->inventoryRepository->listWarehouses(true);
        $defaultWarehouseId = session('warehouse_id')
            ?? $warehouses->where('is_default', true)->first()?->id
            ?? $warehouses->first()?->id;

        $preSelectedProduct = null;
        if ($request->filled('product_id')) {
            $product = $this->inventoryRepository->findTrackedProductById($request->product_id);
            if ($product) {
                $selectedWarehouse = $warehouses->where('id', $defaultWarehouseId)->first() ?? $warehouses->first();
                $currentStock = $selectedWarehouse ? $this->stockService->getCurrentStock($product, $selectedWarehouse) : (float) ($product->stock_quantity ?? 0);

                $batches = $selectedWarehouse ? Batch::where('product_id', $product->id)
                    ->where('warehouse_id', $selectedWarehouse->id)
                    ->where('quantity', '>', 0)
                    ->get(['id', 'batch_number', 'expiry_date', 'quantity'])
                    ->map(fn ($b) => [
                        'id' => $b->id,
                        'batch_number' => $b->batch_number,
                        'expiry_date' => $b->expiry_date ? $b->expiry_date->format('Y-m-d') : null,
                        'quantity' => (float) $b->quantity,
                    ])->toArray() : [];

                $serialsQuery = $selectedWarehouse ? ProductSerial::where('product_id', $product->id)
                    ->where('warehouse_id', $selectedWarehouse->id)
                    ->where('status', ProductSerial::STATUS_AVAILABLE)
                    : null;

                $serials = $serialsQuery ? $serialsQuery->limit(200)->pluck('serial_number')->toArray() : [];

                $preSelectedProduct = [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku ?? '',
                    'barcode' => $product->barcode ?? '',
                    'unit' => $product->unit ?? 'pcs',
                    'unit_cost' => (float) ($product->cost_price ?? 0),
                    'current_stock' => (float) $currentStock,
                    'batches' => $batches,
                    'available_serials' => $serials,
                ];
            }
        }

        $adjustmentReasons = [
            'Stock Reductions (স্টক হ্রাস / ক্ষতি)' => [
                'Damaged or Expired' => 'Damaged or Expired (নষ্ট বা মেয়াদোত্তীর্ণ পণ্য)',
                'Lost or Theft' => 'Lost or Theft / Shrinkage (হারিয়ে যাওয়া বা চুরি)',
                'Physical Count Shortage' => 'Physical Count Shortage (গণনায় ঘাটতি)',
                'Internal Use or Sampling' => 'Internal Use or Sampling (অভ্যন্তরীণ ব্যবহার বা স্যাম্পল)',
            ],
            'Stock Additions (স্টক বৃদ্ধি / প্রাপ্তি)' => [
                'Physical Count Surplus' => 'Physical Count Surplus (গণনায় অতিরিক্ত পণ্য প্রাপ্তি)',
                'Supplier Extra Delivery' => 'Supplier Extra Delivery (সরবরাহকারী হতে অতিরিক্ত প্রাপ্তি)',
            ],
            'Capital & Corrections (মূলধন ও ডাটা সমন্বয়)' => [
                'Opening Stock Correction' => 'Opening Stock Correction (প্রারম্ভিক মূলধন ও স্টক সমন্বয় — Direct Equity)',
                'Data Entry Correction' => 'Data Entry Correction (ভুল এন্ট্রি সংশোধন)',
            ],
        ];

        return view('adjustments.create', compact('preSelectedProduct', 'warehouses', 'defaultWarehouseId', 'adjustmentReasons'));
    }

    /**
     * Store a newly created adjustment.
     */
    public function store(StockAdjustmentRequest $request, ProcessStockAdjustmentAction $action)
    {
        // Handle file attachments
        $attachmentPaths = [];
        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('adjustments', 'public');
                $attachmentPaths[] = $path;
            }
        }

        $dto = StockAdjustmentDto::fromRequest($request);

        // Inject attachment paths into DTO
        $dto = new StockAdjustmentDto(
            datetime: $dto->datetime,
            products: $dto->products,
            warehouse_id: $dto->warehouse_id,
            reference_no: $dto->reference_no,
            reason: $dto->reason,
            note: $dto->note,
            attachments: ! empty($attachmentPaths) ? $attachmentPaths : $dto->attachments,
        );

        try {
            $result = $action->run($dto);

            return $action->htmlResponse($result);
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['error' => $e->getMessage()]);
        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['error' => 'Failed to create adjustment: '.$e->getMessage()]);
        }
    }

    /**
     * Display the specified adjustment.
     */
    public function show($id)
    {
        $adjustment = $this->inventoryRepository->findAdjustmentByIdWithRelations($id);
        $relatedAdjustments = $this->inventoryRepository->findRelatedAdjustments($adjustment);
        $parsed = $this->parseNotes($adjustment->notes);

        return view('adjustments.show', compact('adjustment', 'relatedAdjustments') + $parsed);
    }

    /**
     * Preview adjustment in a modal-friendly format.
     */
    public function preview($id)
    {
        $adjustment = $this->inventoryRepository->findAdjustmentByIdWithRelations($id);
        $relatedAdjustments = $this->inventoryRepository->findRelatedAdjustments($adjustment);
        $parsed = $this->parseNotes($adjustment->notes);

        return view('adjustments.preview', compact('adjustment', 'relatedAdjustments') + $parsed);
    }

    /**
     * Print adjustment.
     */
    public function print($id)
    {
        $adjustment = $this->inventoryRepository->findAdjustmentByIdWithRelations($id);
        $relatedAdjustments = $this->inventoryRepository->findRelatedAdjustments($adjustment);
        $parsed = $this->parseNotes($adjustment->notes);

        return view('adjustments.print', compact('adjustment', 'relatedAdjustments') + $parsed);
    }

    /**
     * Export adjustment as PDF.
     */
    public function export($id)
    {
        $adjustment = $this->inventoryRepository->findAdjustmentByIdWithRelations($id);
        $relatedAdjustments = $this->inventoryRepository->findRelatedAdjustments($adjustment);
        $parsed = $this->parseNotes($adjustment->notes);

        $fileName = 'Adjustment_'.($parsed['referenceNo'] ?? $adjustment->id).'_'.date('Y-m-d').'.pdf';
        $pdf = Pdf::loadView('adjustments.export', compact('adjustment', 'relatedAdjustments') + $parsed);

        return $pdf->download($fileName);
    }

    /**
     * Show the form for editing the specified adjustment.
     */
    public function edit($id)
    {
        $adjustment = $this->inventoryRepository->findAdjustmentByIdWithRelations($id);
        $relatedAdjustments = $this->inventoryRepository->findRelatedAdjustments($adjustment);
        $parsed = $this->parseNotes($adjustment->notes);

        return view('adjustments.edit', compact('adjustment', 'relatedAdjustments') + $parsed);
    }

    /**
     * Update the specified adjustment (metadata only).
     */
    public function update(UpdateStockAdjustmentRequest $request, $id)
    {
        $adjustment = $this->inventoryRepository->findAdjustmentByIdWithRelations($id);

        try {
            $validated = $request->validated();

            // Build new notes
            $notesParts = [];
            if (! empty($validated['reference_no'])) {
                $notesParts[] = 'Reference: '.$validated['reference_no'];
            }
            if (! empty($validated['note'])) {
                $notesParts[] = $validated['note'];
            }

            // Preserve attachments from existing notes
            if ($adjustment->notes) {
                $lines = explode("\n", $adjustment->notes);
                foreach ($lines as $line) {
                    if (str_starts_with($line, 'Attachments: ')) {
                        $notesParts[] = $line;
                        break;
                    }
                }
            }

            $newNotes = implode("\n", $notesParts);

            $this->inventoryRepository->updateAdjustmentNotesAndDate($adjustment, $newNotes, $validated['datetime']);

            return redirect()->route('adjustments.show', $adjustment->id)
                ->with('success', 'Adjustment updated successfully!');
        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['error' => 'Failed to update adjustment: '.$e->getMessage()]);
        }
    }

    /**
     * Remove the specified adjustment (reverse + delete).
     */
    public function destroy($id, ReverseStockAdjustmentAction $action)
    {
        try {
            $action->run((int) $id);

            return $action->htmlResponse();
        } catch (\Exception $e) {
            return redirect()->back()
                ->withErrors(['error' => 'Failed to delete adjustment: '.$e->getMessage()]);
        }
    }

    /**
     * Parse notes to extract reference number, note, and attachments.
     */
    protected function parseNotes(?string $notes): array
    {
        $referenceNo = null;
        $reason = null;
        $note = null;
        $attachments = [];

        if ($notes) {
            $lines = explode("\n", $notes);
            $noteLines = [];

            foreach ($lines as $line) {
                $line = trim($line);
                if (empty($line)) {
                    continue;
                }

                if (str_starts_with($line, 'Reference: ')) {
                    $referenceNo = str_replace('Reference: ', '', $line);
                } elseif (str_starts_with($line, 'Reason: ')) {
                    $reason = str_replace('Reason: ', '', $line);
                } elseif (str_starts_with($line, 'Attachments: ')) {
                    $attachmentStr = str_replace('Attachments: ', '', $line);
                    $attachments = array_filter(array_map('trim', explode(',', $attachmentStr)));
                } else {
                    $noteLines[] = $line;
                }
            }

            if (! empty($noteLines)) {
                $note = implode("\n", $noteLines);
            }
        }

        return compact('referenceNo', 'reason', 'note', 'attachments');
    }
}
