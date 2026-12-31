<?php

namespace App\Modules\Product\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Product\Actions\BulkAssignProductBrandAction;
use App\Modules\Product\Actions\BulkUploadProductsAction;
use App\Modules\Product\Actions\CreateProductAction;
use App\Modules\Product\Actions\DeleteProductAction;
use App\Modules\Product\Actions\GetProductAction;
use App\Modules\Product\Actions\SearchProductsAction;
use App\Modules\Product\Actions\UpdateProductAction;
use App\Modules\Product\Models\Brand;
use App\Modules\Product\Models\Category;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductAttribute;
use App\Modules\Product\Services\ProductBulkUploadService;
use App\Modules\Product\Services\ProductDeletionGuard;
use App\Modules\SuperAdmin\Services\ResourceLimitService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class ProductController extends Controller
{
    public function __construct(
        protected ResourceLimitService $resourceLimitService,
        protected ProductDeletionGuard $productDeletionGuard,
    ) {}

    public function index(Request $request)
    {
        return SearchProductsAction::make()->asController($request);
    }

    public function create()
    {
        $limitError = $this->resourceLimitService->getLimitError('products');
        if ($limitError) {
            return redirect()->route('products.index')->withErrors(['error' => $limitError]);
        }

        $categories = Category::query()->where('is_active', true)->orderBy('name')->get();
        $brands = Brand::query()->where('is_active', true)->orderBy('name')->get();
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $defaultWarehouse = Warehouse::query()->where('is_active', true)->where('is_default', true)->first()
            ?? $warehouses->first();
        $defaultWarehouseId = $defaultWarehouse ? $defaultWarehouse->id : null;

        $nextId = (int) Product::max('id') + 1;
        $suggestedSku = 'SKU-'.str_pad((string) $nextId, 5, '0', STR_PAD_LEFT);
        $suggestedBarcode = (string) (100000000000 + $nextId);
        $suggestedSerialNumber = 'SN-'.str_pad((string) $nextId, 6, '0', STR_PAD_LEFT);

        $variantAttributes = ProductAttribute::with('values')
            ->where('type', ProductAttribute::TYPE_SELECT)
            ->orderBy('sort_order')
            ->get();

        $productAttributes = $this->productSpecificationAttributes();

        return view('products.create', compact('categories', 'brands', 'warehouses', 'defaultWarehouseId', 'suggestedSku', 'suggestedBarcode', 'suggestedSerialNumber', 'variantAttributes', 'productAttributes'));
    }

    public function store(Request $request)
    {
        return CreateProductAction::make()->asController($request);
    }

    public function show($id)
    {
        $product = $id instanceof Product ? $id : Product::findOrFail($id);
        $action = GetProductAction::make();
        $loadedProduct = $action->run($product);

        return $action->htmlResponse($loadedProduct);
    }

    /**
     * Server-side paginated & filtered serials AJAX data for instant search across millions of serials.
     */
    public function serialsData(Request $request, $id)
    {
        $product = $id instanceof Product ? $id : Product::findOrFail($id);

        $query = $product->productSerials()->with(['warehouse', 'batch', 'variant', 'salesOrderItem.salesOrder']);

        if ($request->filled('search')) {
            $search = trim((string) $request->get('search'));
            $query->where('serial_number', 'like', "%{$search}%");
        }

        if ($request->filled('status') && $request->get('status') !== 'all') {
            $query->where('status', $request->get('status'));
        }

        if ($request->filled('warehouse_id') && $request->get('warehouse_id') !== 'all') {
            $query->where('warehouse_id', (int) $request->get('warehouse_id'));
        }

        if ($request->filled('batch_id') && $request->get('batch_id') !== 'all') {
            $query->where('batch_id', (int) $request->get('batch_id'));
        }

        $perPage = min(100, max(10, (int) $request->get('per_page', 25)));
        $serials = $query->orderBy('id', 'asc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $serials->items(),
            'current_page' => $serials->currentPage(),
            'last_page' => $serials->lastPage(),
            'per_page' => $serials->perPage(),
            'total' => $serials->total(),
            'from' => $serials->firstItem() ?: 0,
            'to' => $serials->lastItem() ?: 0,
        ]);
    }

    /**
     * Server-side paginated & filtered stock movements AJAX data for instant audit ledger access across all tenants.
     */
    public function stockMovementsData(Request $request, $id)
    {
        $product = $id instanceof Product ? $id : Product::findOrFail($id);

        $query = StockLedger::where('product_id', $product->id)
            ->with(['warehouse', 'creator', 'batch', 'reference']);

        if ($request->filled('search')) {
            $search = trim((string) $request->get('search'));
            $query->where(function ($q) use ($search) {
                $q->where('notes', 'like', "%{$search}%")
                    ->orWhere('reference_id', 'like', "%{$search}%")
                    ->orWhere('transaction_type', 'like', "%{$search}%");
            });
        }

        if ($request->filled('transaction_type') && $request->get('transaction_type') !== 'all') {
            $query->where('transaction_type', $request->get('transaction_type'));
        }

        if ($request->filled('warehouse_id') && $request->get('warehouse_id') !== 'all') {
            $query->where('warehouse_id', (int) $request->get('warehouse_id'));
        }

        $perPage = min(100, max(10, (int) $request->get('per_page', 25)));
        $movements = $query->orderBy('transaction_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate($perPage);

        $items = collect($movements->items())->map(function ($ledger) {
            $refName = null;
            $refUrl = null;

            if ($ledger->reference_type && $ledger->reference_id) {
                $base = class_basename($ledger->reference_type);
                if ($base === 'SalesOrder') {
                    $orderNum = $ledger->reference?->order_number ?? ('#'.$ledger->reference_id);
                    $refName = 'Order #'.ltrim((string) $orderNum, '#');
                    if (Route::has('sales-orders.show')) {
                        $refUrl = route('sales-orders.show', $ledger->reference_id);
                    }
                } elseif ($base === 'PurchaseOrder') {
                    $poNum = $ledger->reference?->po_number ?? ('#'.$ledger->reference_id);
                    $refName = 'PO #'.ltrim((string) $poNum, '#');
                    if (Route::has('purchase-orders.show')) {
                        $refUrl = route('purchase-orders.show', $ledger->reference_id);
                    }
                } elseif ($base === 'StockTransfer') {
                    $refName = 'Transfer #'.$ledger->reference_id;
                } else {
                    $refName = $base.' #'.$ledger->reference_id;
                }
            }

            return [
                'id' => $ledger->id,
                'transaction_type' => $ledger->transaction_type,
                'quantity' => (float) $ledger->quantity,
                'balance_quantity' => (float) ($ledger->balance_quantity ?? 0),
                'unit_cost' => (float) ($ledger->unit_cost ?? 0),
                'total_cost' => (float) ($ledger->total_cost ?? 0),
                'transaction_date' => $ledger->transaction_date ? Carbon::parse($ledger->transaction_date)->format('d M, Y') : ($ledger->created_at ? $ledger->created_at->format('d M, Y') : '—'),
                'created_at_time' => $ledger->created_at ? $ledger->created_at->format('h:i A') : null,
                'warehouse_name' => $ledger->warehouse?->name ?? '—',
                'batch_number' => $ledger->batch?->batch_number ?? null,
                'notes' => $ledger->notes,
                'reference_name' => $refName,
                'reference_url' => $refUrl,
                'creator_name' => $ledger->creator?->name ?? 'System',
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $items,
            'current_page' => $movements->currentPage(),
            'last_page' => $movements->lastPage(),
            'per_page' => $movements->perPage(),
            'total' => $movements->total(),
            'from' => $movements->firstItem() ?: 0,
            'to' => $movements->lastItem() ?: 0,
        ]);
    }

    public function edit($id)
    {
        $product = Product::with('productSerials')->findOrFail($id);
        $categories = Category::query()->where('is_active', true)->orderBy('name')->get();
        $brands = Brand::query()->where('is_active', true)->orderBy('name')->get();
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $defaultWarehouse = Warehouse::query()->where('is_active', true)->where('is_default', true)->first()
            ?? $warehouses->first();
        $defaultWarehouseId = $defaultWarehouse ? $defaultWarehouse->id : null;

        // Prefer product's saved warehouse_id (old data) if column exists, then warehouse with most stock, then last ledger, else default
        $warehouseIds = $warehouses->pluck('id')->map(fn ($id) => (int) $id)->all();
        $productWarehouseId = null;
        if (Schema::hasColumn('products', 'warehouse_id')) {
            $v = $product->warehouse_id;
            $productWarehouseId = ($v !== null && $v !== '') ? (int) $v : null;
        }
        $selectedWarehouseId = null;
        if ($productWarehouseId !== null && in_array($productWarehouseId, $warehouseIds, true)) {
            $selectedWarehouseId = $productWarehouseId;
        } elseif ($product->track_inventory && $warehouses->isNotEmpty()) {
            $stockService = app(StockService::class);
            $maxStock = 0;
            foreach ($warehouses as $warehouse) {
                $currentStock = $stockService->getCurrentStock($product, $warehouse);
                if ($currentStock > $maxStock) {
                    $maxStock = $currentStock;
                    $selectedWarehouseId = $warehouse->id;
                }
            }
            if ($selectedWarehouseId === null) {
                $lastLedger = StockLedger::query()->where('product_id', $product->id)
                    ->whereIn('warehouse_id', $warehouseIds)
                    ->orderByDesc('created_at')
                    ->first();
                $selectedWarehouseId = $lastLedger ? $lastLedger->warehouse_id : $defaultWarehouseId;
            }
        } else {
            $selectedWarehouseId = $defaultWarehouseId;
        }
        // Ensure we always have a selection when there are warehouses (so "old data" / default shows)
        if ($selectedWarehouseId === null && $warehouses->isNotEmpty()) {
            $selectedWarehouseId = $defaultWarehouseId ?? $warehouses->first()->id;
        }

        // Current stock from ledger (for Serial/IMEI section row count when form stock_quantity is 0)
        $currentStockFromLedger = 0;
        if ($product->track_inventory && $warehouses->isNotEmpty()) {
            $stockService = app(StockService::class);
            foreach ($warehouses as $warehouse) {
                $currentStockFromLedger += $stockService->getCurrentStock($product, $warehouse);
            }
        }

        $productBatchTracking = $product->attributes['batch_tracking'] ?? [];
        $productAttributes = $this->productSpecificationAttributes();
        $productAttributeValues = $this->savedProductAttributeValues($product);
        // Batches with their Serial/IMEI (from PO receive / product create) for Batch section on edit page — pass as arrays to avoid Blade parse issues
        $batchesForEdit = Batch::query()->where('product_id', $product->id)
            ->with(['productSerials', 'warehouse'])
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($batch) use ($productBatchTracking) {
                return [
                    'id' => $batch->id,
                    'batch_number' => $batch->batch_number,
                    'manufacturing_date' => $batch->manufacturing_date ? $batch->manufacturing_date->format('Y-m-d') : '',
                    'expiry_date' => $batch->expiry_date ? $batch->expiry_date->format('Y-m-d') : '',
                    'notes' => $batch->notes ?? '',
                    'quantity' => $batch->quantity,
                    'warehouse_name' => $batch->warehouse ? $batch->warehouse->name : '—',
                    'serials' => $batch->productSerials ? $batch->productSerials->pluck('serial_number')->all() : [],
                    'batch_number_prefix' => $batch->batch_number_prefix ?? ($productBatchTracking['batch_number_prefix'] ?? ''),
                    'batch_number_format' => $batch->batch_number_format ?? ($productBatchTracking['batch_number_format'] ?? 'sequential'),
                    'default_expiry_days' => $batch->default_expiry_days ?? ($productBatchTracking['default_expiry_days'] ?? 365),
                    'expiry_warning_days' => $batch->expiry_warning_days ?? ($productBatchTracking['expiry_warning_days'] ?? 30),
                    'default_expiry_date' => $batch->default_expiry_date ? $batch->default_expiry_date->format('Y-m-d') : ($productBatchTracking['default_expiry_date'] ?? ''),
                    'require_batch_on_purchase' => (bool) ($batch->require_batch_on_purchase ?? $productBatchTracking['require_batch_on_purchase'] ?? false),
                    'require_batch_on_sale' => (bool) ($batch->require_batch_on_sale ?? $productBatchTracking['require_batch_on_sale'] ?? false),
                ];
            })
            ->all();

        return view('products.edit', compact('product', 'categories', 'brands', 'warehouses', 'selectedWarehouseId', 'currentStockFromLedger', 'batchesForEdit', 'productAttributes', 'productAttributeValues'));
    }

    public function update(Request $request, $id)
    {
        return UpdateProductAction::make()->asController($request);
    }

    public function updateCriticalFlags(Request $request, $id)
    {
        $product = $id instanceof Product ? $id : Product::findOrFail($id);
        $isActive = $request->boolean('is_active');
        $trackInv = $request->boolean('track_inventory');
        $manageStk = $request->boolean('manage_stock');
        $product->updateQuietly([
            'is_active' => $isActive,
            'track_inventory' => $trackInv,
            'manage_stock' => $manageStk,
        ]);

        return response()->json(['ok' => true]);
    }

    public function bulkDestroy(Request $request)
    {
        $validated = $request->validate([
            'product_ids' => 'required|array|min:1',
            'product_ids.*' => 'integer|exists:products,id',
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['product_ids'])));
        $deleteAction = app(DeleteProductAction::class);

        $deletedCount = 0;
        $skipped = [];

        foreach ($ids as $id) {
            $result = $deleteAction->run($id);
            if ($result['success'] ?? false) {
                $deletedCount++;
            } else {
                $p = Product::query()->find($id);
                $skipped[] = [
                    'name' => $p?->name ?? ('#'.$id),
                    'message' => $result['message'] ?? 'Cannot be permanently deleted due to historical dependencies.',
                ];
            }
        }

        $redirect = redirect()->route('products.index');

        if ($deletedCount > 0) {
            $redirect->with('success', 'Bulk system: '.$deletedCount.' product(s) deleted permanently. SKU(s) released.');
        }
        if (count($skipped) > 0) {
            $preview = collect($skipped)->pluck('name')->take(8)->implode(', ');
            $suffix = count($skipped) > 8 ? ' …' : '';
            if ($deletedCount === 0) {
                $redirect->with(
                    'error',
                    'Bulk system: no products were deleted. All selected items have historical activity or are linked elsewhere: '.$preview.$suffix
                );
            } else {
                $redirect->with(
                    'warning',
                    'Bulk system: skipped '.count($skipped).' linked product(s): '.$preview.$suffix
                );
            }
        }

        return $redirect;
    }

    /**
     * Bulk assign brand to selected products.
     */
    public function bulkAssignBrand(Request $request, BulkAssignProductBrandAction $action)
    {
        $validated = $request->validate([
            'product_ids' => 'required|array|min:1',
            'product_ids.*' => 'integer|exists:products,id',
            'brand_id' => 'required|integer|exists:brands,id',
        ]);

        $result = $action->run($validated['product_ids'], (int) $validated['brand_id']);

        return redirect()->route('products.index')->with(
            'success',
            "Brand '{$result['brand_name']}' successfully assigned to {$result['assigned_count']} product(s)."
        );
    }

    public function destroy($id)
    {
        return DeleteProductAction::make()->asController(request());
    }

    /**
     * Show bulk upload form.
     */
    public function bulkUploadForm()
    {
        $categories = Category::query()->where('is_active', true)->orderBy('name')->get();
        $brands = Brand::query()->orderBy('name')->get();
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $hideLayoutAlerts = true; // Avoid duplicate success/error with in-page alert

        return view('products.bulk-upload', compact('categories', 'brands', 'warehouses', 'hideLayoutAlerts'));
    }

    /**
     * Download CSV template for bulk product upload.
     */
    public function bulkUploadTemplate()
    {
        return app(ProductBulkUploadService::class)->generateTemplateStream();
    }

    /**
     * Process bulk product upload (CSV).
     */
    public function bulkUpload(Request $request)
    {
        return BulkUploadProductsAction::make()->asController($request);
    }

    private function parseBool($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        $v = strtolower(trim((string) $value));

        return in_array($v, ['1', 'yes', 'true', 'on'], true);
    }

    /**
     * Parse checkbox value from request (handles hidden+checkbox duplicate names as array).
     */
    private function parseCheckbox(Request $request, string $key): bool
    {
        $val = $request->input($key);
        if (is_array($val)) {
            $val = end($val);
        }

        return $this->parseBool($val ?? false);
    }

    private function productSpecificationAttributes(): Collection
    {
        return ProductAttribute::query()
            ->whereIn('type', [
                ProductAttribute::TYPE_TEXT,
                ProductAttribute::TYPE_NUMBER,
                ProductAttribute::TYPE_COLOR,
                ProductAttribute::TYPE_IMAGE,
            ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    private function withProductAttributeRules(
        array $rules,
        Collection $productAttributes,
        ?Product $product = null
    ): array {
        $scalarIds = $productAttributes
            ->where('type', '!=', ProductAttribute::TYPE_IMAGE)
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->all();
        $imageIds = $productAttributes
            ->where('type', ProductAttribute::TYPE_IMAGE)
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->all();

        $rules['attribute_values'] = $this->whitelistedAttributeArrayRules($scalarIds);
        $rules['attribute_images'] = $this->whitelistedAttributeArrayRules($imageIds);
        $rules['remove_attribute_images'] = $this->whitelistedAttributeArrayRules($imageIds);
        $savedValues = $product ? $this->savedProductAttributeValues($product) : [];

        foreach ($productAttributes as $productAttribute) {
            $field = $productAttribute->type === ProductAttribute::TYPE_IMAGE
                ? 'attribute_images.'.$productAttribute->id
                : 'attribute_values.'.$productAttribute->id;

            $required = $productAttribute->is_required;
            if ($productAttribute->type === ProductAttribute::TYPE_IMAGE && isset($savedValues[$productAttribute->id])) {
                $required = false;
            }

            $rules[$field] = match ($productAttribute->type) {
                ProductAttribute::TYPE_NUMBER => [$required ? 'required' : 'nullable', 'numeric'],
                ProductAttribute::TYPE_COLOR => [$required ? 'required' : 'nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
                ProductAttribute::TYPE_IMAGE => [
                    $required ? 'required' : 'nullable',
                    'image',
                    'mimes:jpg,jpeg,png,webp,gif',
                    'max:2048',
                ],
                default => [$required ? 'required' : 'nullable', 'string', 'max:255'],
            };

            if ($productAttribute->type === ProductAttribute::TYPE_IMAGE) {
                $rules['remove_attribute_images.'.$productAttribute->id] = [
                    $productAttribute->is_required ? 'prohibited' : 'nullable',
                    'boolean',
                ];
            }
        }

        return $rules;
    }

    private function whitelistedAttributeArrayRules(array $allowedIds): array
    {
        return [
            'nullable',
            'array',
            function (string $attribute, mixed $value, \Closure $fail) use ($allowedIds): void {
                $submittedIds = array_map('strval', array_keys((array) $value));
                if (array_diff($submittedIds, $allowedIds) !== []) {
                    $fail('One or more submitted product attributes are invalid.');
                }
            },
        ];
    }

    private function productAttributeLabels(Collection $productAttributes): array
    {
        $labels = [];

        foreach ($productAttributes as $productAttribute) {
            $prefix = $productAttribute->type === ProductAttribute::TYPE_IMAGE
                ? 'attribute_images.'
                : 'attribute_values.';
            $labels[$prefix.$productAttribute->id] = $productAttribute->name;
            $labels['remove_attribute_images.'.$productAttribute->id] = $productAttribute->name;
        }

        return $labels;
    }

    private function normalizeProductAttributeValues(array $submitted, Collection $productAttributes): array
    {
        $values = [];

        foreach ($productAttributes->where('type', '!=', ProductAttribute::TYPE_IMAGE) as $productAttribute) {
            $value = trim((string) ($submitted[$productAttribute->id] ?? ''));
            if ($value === '') {
                continue;
            }

            $values[(string) $productAttribute->id] = $productAttribute->type === ProductAttribute::TYPE_COLOR
                ? strtoupper($value)
                : $value;
        }

        return $values;
    }

    private function resolveProductAttributeImages(
        Request $request,
        Collection $productAttributes,
        ?Product $product = null
    ): array {
        $savedValues = $product ? $this->savedProductAttributeValues($product) : [];
        $images = [];
        $imagesToDelete = [];

        foreach ($productAttributes->where('type', ProductAttribute::TYPE_IMAGE) as $productAttribute) {
            $id = (string) $productAttribute->id;
            $currentImage = trim((string) ($savedValues[$id] ?? ''));

            if ($request->hasFile('attribute_images.'.$id)) {
                $images[$id] = $request->file('attribute_images.'.$id)->store('products/attributes', 'public');
                if ($currentImage !== '') {
                    $imagesToDelete[] = $currentImage;
                }
            } elseif ($request->boolean('remove_attribute_images.'.$id)) {
                if ($currentImage !== '') {
                    $imagesToDelete[] = $currentImage;
                }
            } elseif ($currentImage !== '') {
                $images[$id] = $currentImage;
            }
        }

        if ($product) {
            $activeImageIds = $productAttributes
                ->where('type', ProductAttribute::TYPE_IMAGE)
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->all();
            $storedImageValues = data_get($product->attributes, 'product_attribute_images', []);

            foreach (is_array($storedImageValues) ? $storedImageValues : [] as $storedId => $storedPath) {
                if (! in_array((string) $storedId, $activeImageIds, true)
                    && is_string($storedPath)
                    && str_starts_with($storedPath, 'products/attributes/')) {
                    $imagesToDelete[] = $storedPath;
                }
            }
        }

        return [$images, array_values(array_unique($imagesToDelete))];
    }

    private function mergeProductAttributeValues(
        array $attributes,
        array $scalarValues,
        array $imageValues
    ): array {
        if ($scalarValues === []) {
            unset($attributes['product_attribute_values']);
        } else {
            $attributes['product_attribute_values'] = $scalarValues;
        }

        if ($imageValues === []) {
            unset($attributes['product_attribute_images']);
        } else {
            $attributes['product_attribute_images'] = $imageValues;
        }

        unset($attributes['text_attribute_values']);

        return $attributes;
    }

    private function savedProductAttributeValues(Product $product): array
    {
        $values = data_get($product->attributes, 'product_attribute_values', []);
        $imageValues = data_get($product->attributes, 'product_attribute_images', []);
        $legacyTextValues = data_get($product->attributes, 'text_attribute_values', []);

        return array_replace(
            is_array($legacyTextValues) ? $legacyTextValues : [],
            is_array($values) ? $values : [],
            is_array($imageValues) ? $imageValues : []
        );
    }

    private function productAttributeImagePaths(Product $product): array
    {
        $imageValues = data_get($product->attributes, 'product_attribute_images', []);
        if (! is_array($imageValues)) {
            return [];
        }

        return collect($imageValues)
            ->filter(fn ($path) => is_string($path) && str_starts_with($path, 'products/attributes/'))
            ->values()
            ->all();
    }

    private function displayProductAttributeValues(Product $product): Collection
    {
        if (! $product->isVariable()) {
            return collect();
        }

        $savedValues = $this->savedProductAttributeValues($product);
        if ($savedValues === []) {
            return collect();
        }

        return $this->productSpecificationAttributes()
            ->filter(function (ProductAttribute $attribute) use ($savedValues) {
                $value = trim((string) ($savedValues[$attribute->id] ?? ''));
                if ($value === '') {
                    return false;
                }

                return $attribute->type !== ProductAttribute::TYPE_COLOR
                    || preg_match('/^#[0-9A-Fa-f]{6}$/', $value) === 1;
            })
            ->map(fn (ProductAttribute $attribute) => [
                'name' => $attribute->name,
                'type' => $attribute->type,
                'value' => trim((string) $savedValues[$attribute->id]),
            ])
            ->values();
    }
}
