<?php

namespace App\Modules\Purchase\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\CashRegisterSession;
use App\Modules\Accounting\Models\ManagerPinOverride;
use App\Modules\Accounting\Services\CashRegisterSessionService;
use App\Modules\Banking\Models\Bank;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\BatchService;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Product\Models\Category;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductSerial;
use App\Modules\Product\Models\ProductVariant;
use App\Modules\Product\Services\ProductSerialService;
use App\Modules\Purchase\Actions\CreatePurchaseOrderAction;
use App\Modules\Purchase\Actions\DeletePurchaseOrderAction;
use App\Modules\Purchase\Actions\GetPurchaseOrderAction;
use App\Modules\Purchase\Actions\ReceivePurchaseOrderAction;
use App\Modules\Purchase\Actions\RecordPurchasePaymentAction;
use App\Modules\Purchase\Actions\SearchPurchaseOrdersAction;
use App\Modules\Purchase\Actions\UpdatePurchaseOrderAction;
use App\Modules\Purchase\Dtos\RecordPurchasePaymentDto;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\PurchaseOrderReceiveRun;
use App\Modules\Purchase\Models\PurchaseOrderRefund;
use App\Modules\Purchase\Models\PurchaseOrderReturn;
use App\Modules\Purchase\Models\PurchaseOrderReturnItem;
use App\Modules\Purchase\Models\Supplier;
use App\Modules\Purchase\Requests\ReceivePurchaseOrderRequest;
use App\Modules\Purchase\Services\PurchasePricingCalculator;
use App\Modules\Sales\Models\Payment;
use App\Modules\Settings\Models\Setting;
use App\Modules\Settings\Services\ManagerPinService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PurchaseOrderController extends Controller
{
    protected $stockService;

    protected $batchService;

    public function __construct(
        StockService $stockService,
        BatchService $batchService
    ) {
        $this->stockService = $stockService;
        $this->batchService = $batchService;
    }

    /**
     * @return RedirectResponse|null
     */
    protected function validatePurchaseOrderItemsVariants(array $items)
    {
        foreach ($items as $index => $itemData) {
            $product = Product::query()->find($itemData['product_id'] ?? 0);
            if (! $product) {
                continue;
            }
            if ($product->isVariable()) {
                $vid = (int) ($itemData['variant_id'] ?? 0);
                if ($vid <= 0) {
                    return redirect()->back()->withInput()->withErrors([
                        "items.{$index}.variant_id" => 'Select a variant (e.g. size) for '.$product->name.'.',
                    ]);
                }
                if (! ProductVariant::query()->where('id', $vid)->where('product_id', $product->id)->exists()) {
                    return redirect()->back()->withInput()->withErrors([
                        "items.{$index}.variant_id" => 'Invalid variant for '.$product->name.'.',
                    ]);
                }
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildPurchaseOrderItemPayload(Product $product, array $item): array
    {
        $variantId = isset($item['variant_id']) ? (int) $item['variant_id'] : 0;
        $variant = null;
        if ($product->isVariable() && $variantId > 0) {
            $variant = ProductVariant::query()->where('id', $variantId)->where('product_id', $product->id)->first();
        }

        // Kept on the line, not pushed onto the product: receive stamps it onto the batch it
        // creates, so units bought at this price keep it when a later PO buys at another.
        $pricingCalculator = app(PurchasePricingCalculator::class);
        $unitCost = (float) ($item['unit_cost'] ?? 0);
        $rawSellingPrice = PurchasePricingCalculator::parseNullableFloat($item['selling_price'] ?? null);
        $rawProfitMargin = PurchasePricingCalculator::parseNullableFloat($item['profit_margin'] ?? null);
        $resolvedPricing = $pricingCalculator->resolveLinePricing($unitCost, $rawSellingPrice, $rawProfitMargin);
        $wholesalePrice = isset($item['wholesale_selling_price']) && $item['wholesale_selling_price'] !== '' && $item['wholesale_selling_price'] !== null
            ? (float) $item['wholesale_selling_price']
            : null;

        $payload = [
            'tenant_id' => tenant('id'),
            'product_id' => $product->id,
            'variant_id' => $variant?->id,
            'quantity' => $item['quantity'],
            'unit_cost' => $item['unit_cost'],
            'selling_price' => $resolvedPricing['selling_price'],
            'wholesale_selling_price' => $wholesalePrice !== null && $wholesalePrice >= 0 ? $wholesalePrice : null,
            'discount_rate' => $item['discount_rate'] ?? 0,
            'tax_rate' => $item['tax_rate'] ?? 0,
            'notes' => $item['notes'] ?? null,
            'serial_imei' => trim((string) ($item['serial_imei'] ?? '')),
        ];

        if (PurchasePricingCalculator::tableHasProfitMarginColumn('purchase_order_items')) {
            $payload['profit_margin'] = $resolvedPricing['profit_margin'];
        }

        return $payload;
    }

    public function index(Request $request)
    {
        return SearchPurchaseOrdersAction::make()->asController($request);
    }

    public function create(Request $request)
    {
        $suppliers = Supplier::query()->where('is_active', true)->orderBy('name')->get();
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $banks = Bank::query()->where('is_active', true)->orderBy('name')->get();

        $defaultWarehouse = Warehouse::query()->where('is_active', true)->where('is_default', true)->first()
            ?? $warehouses->first();
        $defaultWarehouseId = old('warehouse_id', $defaultWarehouse?->id);
        $enableWholesalePricing = (bool) Setting::getValue('enable_wholesale_pricing', false);

        // Pre-select supplier from query parameter or old input
        $preselectedSupplierId = old('supplier_id', $request->query('supplier_id'));
        $preselectedSupplier = null;
        if ($preselectedSupplierId) {
            $preselectedSupplier = Supplier::query()->where('is_active', true)->find($preselectedSupplierId);
        }

        // Reconstruct initial lines if old('items') exists after a validation failure,
        // or if a specific product_id query param was passed (e.g. from low stock alerts).
        $initialLines = [];
        $oldItems = old('items');
        $pricingCalculator = app(PurchasePricingCalculator::class);

        if (is_array($oldItems) && ! empty($oldItems)) {
            $productIds = array_filter(array_map(fn ($it) => (int) ($it['product_id'] ?? 0), $oldItems));
            $products = Product::with(['variants.attributeValues.attribute'])->whereIn('id', $productIds)->get()->keyBy('id');
            $selectedWarehouse = $defaultWarehouseId ? Warehouse::query()->find($defaultWarehouseId) : null;

            foreach ($oldItems as $idx => $itemData) {
                $pid = (int) ($itemData['product_id'] ?? 0);
                $product = $products->get($pid);
                if (! $product) {
                    continue;
                }
                $isVariable = $product->isVariable();
                $variants = $isVariable ? $product->variantsForOrderForms($selectedWarehouse) : [];
                $unitCost = (float) ($itemData['unit_cost'] ?? $product->cost_price ?? 0);
                $rawSellingPrice = array_key_exists('selling_price', $itemData)
                    ? PurchasePricingCalculator::parseNullableFloat($itemData['selling_price'])
                    : ($product->selling_price !== null ? (float) $product->selling_price : null);
                $rawProfitMargin = array_key_exists('profit_margin', $itemData)
                    ? PurchasePricingCalculator::parseNullableFloat($itemData['profit_margin'])
                    : ($product->profit_margin !== null ? (float) $product->profit_margin : null);
                $resolvedPricing = $pricingCalculator->resolveLinePricing($unitCost, $rawSellingPrice, $rawProfitMargin);

                $initialLines[] = [
                    'lineId' => 'poline_old_'.$idx.'_'.uniqid(),
                    'id' => $product->id,
                    'variant_id' => ! empty($itemData['variant_id']) ? (int) $itemData['variant_id'] : null,
                    'is_variable' => $isVariable,
                    'variants' => $variants,
                    'name' => $product->name,
                    'sku' => $product->sku ?? '',
                    'unit' => $product->unit ?? '',
                    'cost_price' => $unitCost,
                    'unit_cost' => $unitCost,
                    'profit_margin' => $resolvedPricing['profit_margin'],
                    'selling_price' => $resolvedPricing['selling_price'],
                    'wholesale_selling_price' => isset($itemData['wholesale_selling_price']) && $itemData['wholesale_selling_price'] !== '' ? (float) $itemData['wholesale_selling_price'] : ($product->wholesale_selling_price !== null ? (float) $product->wholesale_selling_price : null),
                    'quantity' => max(0.01, (float) ($itemData['quantity'] ?? 1)),
                    'discount_rate' => (float) ($itemData['discount_rate'] ?? 0),
                    'tax_rate' => (float) ($itemData['tax_rate'] ?? 0),
                    'current_stock' => $selectedWarehouse ? (float) $this->stockService->getCurrentStock($product, $selectedWarehouse) : (float) $product->stock_quantity,
                    'notes' => (string) ($itemData['notes'] ?? ''),
                    'serial_imei' => (string) ($itemData['serial_imei'] ?? ''),
                    'show_details' => ! empty($itemData['notes']) || ! empty($itemData['serial_imei']),
                ];
            }
        } elseif ($request->has('product_id')) {
            $pid = (int) $request->query('product_id');
            $product = Product::with(['variants.attributeValues.attribute'])->find($pid);
            if ($product && $product->is_active) {
                $selectedWarehouse = $defaultWarehouseId ? Warehouse::query()->find($defaultWarehouseId) : null;
                $isVariable = $product->isVariable();
                $variants = $isVariable ? $product->variantsForOrderForms($selectedWarehouse) : [];
                $costPrice = (float) ($product->cost_price ?? 0);
                $sellingPrice = $product->selling_price !== null ? (float) $product->selling_price : null;
                $profitMargin = $product->profit_margin !== null
                    ? (float) $product->profit_margin
                    : $pricingCalculator->calculateMarginFromSellingPrice($costPrice, $sellingPrice);

                $initialLines[] = [
                    'lineId' => 'poline_init_'.uniqid(),
                    'id' => $product->id,
                    'variant_id' => $request->has('variant_id') ? (int) $request->query('variant_id') : null,
                    'is_variable' => $isVariable,
                    'variants' => $variants,
                    'name' => $product->name,
                    'sku' => $product->sku ?? '',
                    'unit' => $product->unit ?? '',
                    'cost_price' => $costPrice,
                    'unit_cost' => $costPrice,
                    'profit_margin' => $profitMargin,
                    'selling_price' => $sellingPrice,
                    'wholesale_selling_price' => $product->wholesale_selling_price !== null ? (float) $product->wholesale_selling_price : null,
                    'quantity' => max(0.01, (float) $request->query('quantity', 1)),
                    'discount_rate' => 0,
                    'tax_rate' => 0,
                    'current_stock' => $selectedWarehouse ? (float) $this->stockService->getCurrentStock($product, $selectedWarehouse) : (float) $product->stock_quantity,
                    'notes' => '',
                    'serial_imei' => '',
                    'show_details' => false,
                ];
            }
        }

        $categories = Category::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('purchase-orders.create', compact(
            'suppliers',
            'warehouses',
            'banks',
            'categories',
            'defaultWarehouseId',
            'enableWholesalePricing',
            'preselectedSupplier',
            'initialLines'
        ));
    }

    public function store(Request $request)
    {
        return CreatePurchaseOrderAction::make()->asController($request);
    }

    public function show($id)
    {
        return GetPurchaseOrderAction::make()->asController(request());
    }

    public function edit($id)
    {
        $purchaseOrder = PurchaseOrder::with(['items.product'])->findOrFail($id);

        // Only allow editing draft or pending POs
        if (! in_array($purchaseOrder->status, [PurchaseOrder::STATUS_DRAFT, PurchaseOrder::STATUS_PENDING])) {
            return redirect()->route('purchase-orders.show', $purchaseOrder->id)
                ->withErrors(['error' => 'Cannot edit purchase order with status: '.$purchaseOrder->status]);
        }

        $suppliers = Supplier::query()->where('is_active', true)->orderBy('name')->get();
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $products = Product::query()->where('is_active', true)->with('category')->orderBy('name')->get();

        $warehouse = $purchaseOrder->warehouse_id
            ? Warehouse::query()->find($purchaseOrder->warehouse_id)
            : null;

        $enableWholesalePricing = (bool) Setting::getValue('enable_wholesale_pricing', false);

        $pricingCalculator = app(PurchasePricingCalculator::class);

        $poInitialLines = $purchaseOrder->items->map(function ($item) use ($warehouse, $pricingCalculator) {
            $product = $item->product;
            $isVariable = $product && $product->isVariable();
            $variants = ($isVariable && $product) ? $product->variantsForOrderForms($warehouse) : [];
            $sellingPrice = $item->selling_price !== null
                ? (float) $item->selling_price
                : ($product && $product->selling_price !== null ? (float) $product->selling_price : null);
            $profitMargin = $item->selling_price !== null
                ? ($item->profit_margin !== null
                    ? (float) $item->profit_margin
                    : $pricingCalculator->calculateMarginFromSellingPrice((float) $item->unit_cost, $sellingPrice))
                : $pricingCalculator->calculateMarginFromSellingPrice((float) $item->unit_cost, $sellingPrice);

            return [
                'lineId' => 'poitem_'.$item->id,
                'id' => (int) $item->product_id,
                'variant_id' => $item->variant_id ? (int) $item->variant_id : null,
                'is_variable' => $isVariable,
                'variants' => $variants,
                'name' => $product?->name ?? 'N/A',
                'sku' => $product?->sku ?? '',
                'custom_field' => $product?->custom_field ?? '',
                'unit' => $product?->unit ?? '',
                'cost_price' => (float) $item->unit_cost,
                'quantity' => (float) $item->quantity,
                'unit_cost' => (float) $item->unit_cost,
                'discount_rate' => (float) ($item->discount_rate ?? 0),
                'current_stock' => 0,
                // What this PO priced at, falling back to the product for lines saved
                // before selling price was stored per line.
                'profit_margin' => $profitMargin,
                'selling_price' => $sellingPrice,
                'wholesale_selling_price' => $item->wholesale_selling_price !== null
                    ? (float) $item->wholesale_selling_price
                    : ($product && $product->wholesale_selling_price !== null ? (float) $product->wholesale_selling_price : null),
            ];
        })->values()->all();

        return view('purchase-orders.edit', compact('purchaseOrder', 'suppliers', 'warehouses', 'products', 'poInitialLines', 'enableWholesalePricing'));
    }

    public function update(Request $request, $id)
    {
        return UpdatePurchaseOrderAction::make()->asController($request);
    }

    /**
     * Make payment for a purchase order.
     */
    public function makePayment(Request $request, $id)
    {
        $order = PurchaseOrder::findOrFail($id);
        $dto = RecordPurchasePaymentDto::fromRequest($request);

        return RecordPurchasePaymentAction::make()->run($order, $dto);
    }

    public function destroy($id)
    {
        return DeletePurchaseOrderAction::make()->asController(request());
    }

    public function approve($id)
    {
        $purchaseOrder = PurchaseOrder::findOrFail($id);

        if ($purchaseOrder->status !== PurchaseOrder::STATUS_PENDING) {
            return redirect()->route('purchase-orders.show', $purchaseOrder->id)
                ->withErrors(['error' => 'Only pending purchase orders can be approved']);
        }

        $purchaseOrder->update([
            'status' => PurchaseOrder::STATUS_APPROVED,
            'approved_by' => auth()->id() ?? 'system',
            'approved_at' => now(),
        ]);

        return redirect()->route('purchase-orders.show', $purchaseOrder->id)
            ->with('success', 'Purchase order approved successfully!');
    }

    public function receiveView($id)
    {
        $purchaseOrder = PurchaseOrder::with([
            'supplier',
            'warehouse',
            'items.product',
            'items.variant.attributeValues.attribute',
        ])->findOrFail($id);

        if (! in_array($purchaseOrder->status, [PurchaseOrder::STATUS_APPROVED, PurchaseOrder::STATUS_PARTIALLY_RECEIVED])) {
            return redirect()->route('purchase-orders.show', $purchaseOrder->id)
                ->withErrors(['error' => 'Only approved or partially received purchase orders can be received']);
        }

        $activeRun = PurchaseOrderReceiveRun::where('purchase_order_id', $purchaseOrder->id)
            ->whereIn('status', [PurchaseOrderReceiveRun::STATUS_PENDING, PurchaseOrderReceiveRun::STATUS_PROCESSING])
            ->latest()
            ->first();

        // Stale run auto-detection (> 10 minutes without update)
        if ($activeRun && $activeRun->updated_at && $activeRun->updated_at->lt(now()->subMinutes(10))) {
            $activeRun->markFailed('Receive job timed out or worker stalled. Stale run automatically cleared.');
            $activeRun = null;
        }

        // One row per product + variant (simple products use variant_id null)
        $groupedRows = [];
        $existingBatchesByProduct = Batch::query()->where('reference_type', PurchaseOrder::class)
            ->where('reference_id', $purchaseOrder->id)
            ->where('warehouse_id', $purchaseOrder->warehouse_id)
            ->orderByDesc('id')
            ->get()
            ->keyBy('product_id');
        foreach ($purchaseOrder->items as $index => $item) {
            $groupKey = $item->product_id.':'.($item->variant_id ?? '');
            $remaining = $item->quantity - ($item->received_quantity ?? 0);
            if (! isset($groupedRows[$groupKey])) {
                $existingBatch = $existingBatchesByProduct->get($item->product_id);
                $groupedRows[$groupKey] = [
                    'product' => $item->product,
                    'variant' => $item->variant,
                    'variant_id' => $item->variant_id,
                    'items' => [],
                    'total_ordered' => 0,
                    'total_received' => 0,
                    'total_remaining' => 0,
                    'existing_batch_number' => $existingBatch ? $existingBatch->batch_number : null,
                ];
            }
            $groupedRows[$groupKey]['items'][] = ['index' => $index, 'item' => $item, 'remaining' => $remaining];
            $groupedRows[$groupKey]['total_ordered'] += $item->quantity;
            $groupedRows[$groupKey]['total_received'] += $item->received_quantity ?? 0;
            $groupedRows[$groupKey]['total_remaining'] += $remaining;
        }
        $groupedRows = array_values($groupedRows);

        return view('purchase-orders.receive', compact('purchaseOrder', 'groupedRows', 'activeRun'));
    }

    public function receive(ReceivePurchaseOrderRequest $request, PurchaseOrder $po)
    {
        return ReceivePurchaseOrderAction::make()->asController($request);
    }

    public function checkReceiveStatus(int $runId)
    {
        $run = PurchaseOrderReceiveRun::find($runId);
        if (! $run) {
            return response()->json([
                'status' => 'not_found',
                'percentage' => 0,
                'error_message' => 'Receive run not found.',
            ], 404);
        }

        // Stale run auto-detection: if pending/processing for > 10m without update, mark failed
        if (in_array($run->status, [PurchaseOrderReceiveRun::STATUS_PENDING, PurchaseOrderReceiveRun::STATUS_PROCESSING], true)
            && $run->updated_at && $run->updated_at->lt(now()->subMinutes(10))) {
            $run->markFailed('Receive operation timed out or background worker stalled. Please retry.');
            $run->refresh();
        }

        $totalUnits = max(1, (int) $run->total_serial_units);
        $processedUnits = (int) $run->processed_serial_units;
        $percentage = $run->status === PurchaseOrderReceiveRun::STATUS_COMPLETED
            ? 100
            : min(99, (int) round(($processedUnits / $totalUnits) * 100));

        if ($run->status === PurchaseOrderReceiveRun::STATUS_PROCESSING && $percentage === 0) {
            $percentage = 15;
        }

        return response()->json([
            'status' => $run->status,
            'percentage' => $percentage,
            'total_units' => $run->total_serial_units,
            'processed_units' => $run->processed_serial_units,
            'error_message' => $run->error_message,
            'redirect_url' => route('purchase-orders.show', $run->purchase_order_id),
        ]);
    }

    public function resetReceiveRun(int $id)
    {
        $purchaseOrder = PurchaseOrder::findOrFail($id);
        $stuckRuns = PurchaseOrderReceiveRun::where('purchase_order_id', $purchaseOrder->id)
            ->whereIn('status', [PurchaseOrderReceiveRun::STATUS_PENDING, PurchaseOrderReceiveRun::STATUS_PROCESSING])
            ->get();

        foreach ($stuckRuns as $run) {
            $run->markFailed('Manually reset by user.');
        }

        return redirect()
            ->route('purchase-orders.receive', $purchaseOrder->id)
            ->with('info', 'Pending receive background queue was successfully reset. You can now re-submit.');
    }

    /**
     * Resolve available cash for a warehouse using the same logic as balance preview:
     * open session cash if available; otherwise fallback to store cash balance.
     *
     * @return array{available: float, source: string, session: ?CashRegisterSession}
     */
    private function resolveAvailableCashForWarehouse(int $warehouseId): array
    {
        $storeCash = (float) (Setting::getValue('store_cash_balance') ?? 0);
        $service = app(CashRegisterSessionService::class);
        $session = $service->getActiveSession($warehouseId, auth()->id());

        if (! $session) {
            return [
                'available' => $storeCash,
                'source' => 'store',
                'session' => null,
            ];
        }

        $breakdown = $service->calculateSessionCashBreakdown($session);
        $sessionAvailable = $breakdown['expected_cash'];
        $totalAvailable = max(0, $storeCash + max(0, $sessionAvailable));

        return [
            'available' => $totalAvailable,
            'source' => 'store',
            'session' => $session,
        ];
    }

    public function cancel($id)
    {
        $purchaseOrder = PurchaseOrder::findOrFail($id);

        if ($purchaseOrder->status === PurchaseOrder::STATUS_RECEIVED || $purchaseOrder->status === PurchaseOrder::STATUS_CANCELLED) {
            return redirect()->route('purchase-orders.show', $purchaseOrder->id)
                ->withErrors(['error' => 'Cannot cancel purchase order with status: '.$purchaseOrder->status]);
        }

        $purchaseOrder->update(['status' => PurchaseOrder::STATUS_CANCELLED]);

        return redirect()->route('purchase-orders.show', $purchaseOrder->id)
            ->with('success', 'Purchase order cancelled successfully!');
    }

    /**
     * Process product return for a received purchase order.
     */
    public function returnStore(Request $request, $id)
    {
        $purchaseOrder = PurchaseOrder::with(['items.product', 'warehouse'])->findOrFail($id);

        if (! in_array($purchaseOrder->status, [PurchaseOrder::STATUS_RECEIVED, PurchaseOrder::STATUS_PARTIALLY_RECEIVED])) {
            return redirect()->route('purchase-orders.show', $purchaseOrder->id)
                ->withErrors(['error' => 'Only received or partially received purchase orders can have items returned.']);
        }

        $validated = $request->validate([
            'return_date' => 'required|date',
            'reason' => 'nullable|string|max:2000',
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|exists:purchase_order_items,id',
            'items.*.quantity' => 'required|numeric|min:0',
            'items.*.serial_imei' => 'nullable|string',
            'items.*.batch_number' => 'nullable|string|max:500',
            'refund_amount' => 'nullable|numeric|min:0',
            'refund_method' => ['nullable', Rule::in(['cash', 'card', 'bkash', 'nagad', 'rocket', 'bank_transfer', 'cheque'])],
            'refund_date' => 'nullable|date',
            'refund_notes' => 'nullable|string|max:1000',
            'refund_reference' => 'nullable|string|max:255',
        ]);

        $poItemIds = $purchaseOrder->items->pluck('id')->all();
        $alreadyReturned = PurchaseOrderReturnItem::whereIn('purchase_order_item_id', $poItemIds)
            ->selectRaw('purchase_order_item_id, SUM(quantity) as returned')
            ->groupBy('purchase_order_item_id')
            ->pluck('returned', 'purchase_order_item_id')
            ->all();

        return app('db')->transaction(function () use ($purchaseOrder, $validated, $alreadyReturned) {
            $returnDate = Carbon::parse($validated['return_date']);
            $totalAmount = 0;
            $itemsToProcess = [];

            foreach ($validated['items'] as $itemData) {
                $item = $purchaseOrder->items->firstWhere('id', $itemData['id']);
                if (! $item || ! in_array($item->id, $purchaseOrder->items->pluck('id')->all(), true)) {
                    continue;
                }
                $returnQty = (float) $itemData['quantity'];
                if ($returnQty <= 0) {
                    continue;
                }
                $received = (float) ($item->received_quantity ?? 0);
                $returnedSoFar = (float) ($alreadyReturned[$item->id] ?? 0);
                $maxReturnable = $received - $returnedSoFar;
                if ($maxReturnable <= 0) {
                    throw new \RuntimeException('No quantity available to return for product: '.($item->product->name ?? 'Item'));
                }
                $returnQty = min($returnQty, $maxReturnable);

                $product = $item->product;
                $hasSerialTracking = $product && isset($product->attributes['batch_tracking']) === false
                    && ProductSerial::query()->where('product_id', $product->id)->exists();
                if ($hasSerialTracking) {
                    $serialImei = trim((string) ($itemData['serial_imei'] ?? ''));
                    $serials = $serialImei !== '' ? array_values(array_filter(array_map('trim', preg_split('/[\s,]+/', $serialImei)))) : [];
                    $returnQty = min($returnQty, count($serials) > 0 ? count($serials) : $returnQty);
                }

                $itemsToProcess[] = [
                    'item' => $item,
                    'quantity' => $returnQty,
                    'serial_imei' => $itemData['serial_imei'] ?? null,
                    'batch_number' => $itemData['batch_number'] ?? null,
                ];
                $totalAmount += $returnQty * (float) $item->unit_cost;
            }

            if (empty($itemsToProcess)) {
                return redirect()->route('purchase-orders.show', $purchaseOrder->id)
                    ->withErrors(['error' => 'Please enter at least one quantity to return.']);
            }

            $returnRecord = PurchaseOrderReturn::query()->create([
                'tenant_id' => tenant('id'),
                'purchase_order_id' => $purchaseOrder->id,
                'return_date' => $returnDate,
                'reason' => $validated['reason'] ?? null,
                'total_amount' => $totalAmount,
                'created_by' => auth()->id(),
            ]);

            $warehouse = $purchaseOrder->warehouse;
            foreach ($itemsToProcess as $row) {
                $item = $row['item'];
                $qty = $row['quantity'];
                $serialImei = $row['serial_imei'];
                $batchNumber = $row['batch_number'] ?? null;

                PurchaseOrderReturnItem::query()->create([
                    'tenant_id' => tenant('id'),
                    'purchase_order_return_id' => $returnRecord->id,
                    'purchase_order_item_id' => $item->id,
                    'product_id' => $item->product_id,
                    'quantity' => $qty,
                    'unit_cost' => $item->unit_cost,
                    'serial_imei' => $serialImei,
                    'batch_number' => $batchNumber,
                ]);

                $this->stockService->recordTransaction(
                    $item->product,
                    $warehouse,
                    StockLedger::TYPE_OUT,
                    $qty,
                    (float) $item->unit_cost,
                    PurchaseOrderReturn::class,
                    $returnRecord->id,
                    "Purchase return: PO {$purchaseOrder->po_number}"
                );

                if ($serialImei !== null && trim($serialImei) !== '') {
                    $serials = array_values(array_filter(array_map('trim', preg_split('/[\s,]+/', $serialImei))));
                    $serials = array_slice($serials, 0, (int) $qty);
                    ProductSerial::query()->where('product_id', $item->product_id)
                        ->whereIn('serial_number', $serials)
                        ->where(function ($q) use ($warehouse) {
                            $q->where('warehouse_id', $warehouse->id)->orWhereNull('warehouse_id');
                        })
                        ->update(['status' => ProductSerial::STATUS_RETURNED]);
                }
            }

            $refundAmount = isset($validated['refund_amount']) ? (float) $validated['refund_amount'] : 0;
            if ($refundAmount > 0) {
                $maxRefund = min($refundAmount, (float) $purchaseOrder->paid_amount, $totalAmount);
                if ($maxRefund > 0) {
                    $refundMethod = $validated['refund_method'] ?? PurchaseOrderRefund::METHOD_CASH;
                    $bankId = null;
                    if (is_string($refundMethod) && str_starts_with($refundMethod, 'bank_')) {
                        $bankId = (int) substr($refundMethod, 5);
                        $refundMethod = PurchaseOrderRefund::METHOD_BANK_TRANSFER;
                    }
                    $refundMethod = in_array($refundMethod, ['cash', 'card', 'bkash', 'nagad', 'rocket', 'bank_transfer', 'cheque'], true) ? $refundMethod : PurchaseOrderRefund::METHOD_CASH;
                    PurchaseOrderRefund::query()->create([
                        'tenant_id' => tenant('id'),
                        'purchase_order_id' => $purchaseOrder->id,
                        'purchase_order_return_id' => $returnRecord->id,
                        'amount' => $maxRefund,
                        'refund_method' => $refundMethod,
                        'bank_id' => $bankId ?: null,
                        'refunded_at' => isset($validated['refund_date']) ? Carbon::parse($validated['refund_date']) : now(),
                        'notes' => $validated['refund_notes'] ?? null,
                        'reference_number' => $validated['refund_reference'] ?? null,
                        'processed_by' => auth()->id(),
                    ]);
                    $purchaseOrder->decrement('paid_amount', $maxRefund);
                    $purchaseOrder->calculateTotals();
                }
            }

            return redirect()->route('purchase-orders.show', $purchaseOrder->id)
                ->with('success', $refundAmount > 0 ? 'Purchase order return and supplier refund recorded successfully.' : 'Purchase order return recorded and stock updated successfully.');
        });
    }

    /**
     * Record a supplier refund for an existing purchase order return.
     */
    public function recordRefund(Request $request, $returnId)
    {
        $returnRecord = PurchaseOrderReturn::with('purchaseOrder')->findOrFail($returnId);
        $purchaseOrder = $returnRecord->purchaseOrder;

        if (! $purchaseOrder || $returnRecord->purchase_order_id != $purchaseOrder->id) {
            return redirect()->route('purchase-orders.show', $purchaseOrder->id)
                ->withErrors(['error' => 'Invalid return.']);
        }

        if ($returnRecord->refund()->exists()) {
            return redirect()->route('purchase-orders.show', $purchaseOrder->id)
                ->withErrors(['error' => 'A refund has already been recorded for this return.']);
        }

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'refund_method' => 'required|string|max:100',
            'refund_date' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
            'reference_number' => 'nullable|string|max:255',
        ]);

        $refundMethod = $validated['refund_method'];
        $bankId = null;
        if (str_starts_with($refundMethod, 'bank_')) {
            $bankId = (int) substr($refundMethod, 5);
            $refundMethod = PurchaseOrderRefund::METHOD_BANK_TRANSFER;
        }
        if (! in_array($refundMethod, ['cash', 'card', 'bkash', 'nagad', 'rocket', 'bank_transfer', 'cheque'], true)) {
            return redirect()->route('purchase-orders.show', $purchaseOrder->id)
                ->withErrors(['error' => 'Invalid refund method.']);
        }

        $maxRefund = min(
            (float) $validated['amount'],
            (float) $purchaseOrder->paid_amount,
            (float) $returnRecord->total_amount
        );
        if ($maxRefund <= 0) {
            return redirect()->route('purchase-orders.show', $purchaseOrder->id)
                ->withErrors(['error' => 'No refund amount available (check paid amount and return total).']);
        }

        app('db')->transaction(function () use ($returnRecord, $purchaseOrder, $validated, $maxRefund, $refundMethod, $bankId) {
            PurchaseOrderRefund::query()->create([
                'tenant_id' => tenant('id'),
                'purchase_order_id' => $purchaseOrder->id,
                'purchase_order_return_id' => $returnRecord->id,
                'amount' => $maxRefund,
                'refund_method' => $refundMethod,
                'bank_id' => $bankId,
                'refunded_at' => isset($validated['refund_date']) ? Carbon::parse($validated['refund_date']) : now(),
                'notes' => $validated['notes'] ?? null,
                'reference_number' => $validated['reference_number'] ?? null,
                'processed_by' => auth()->id(),
            ]);
            $purchaseOrder->decrement('paid_amount', $maxRefund);
            $purchaseOrder->calculateTotals();
        });

        return redirect()->route('purchase-orders.show', $purchaseOrder->id)
            ->with('success', 'Supplier refund recorded successfully.');
    }

    /**
     * Search suppliers by name, phone, email, or company (AJAX endpoint).
     */
    public function searchSuppliers(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string',
            'limit' => 'nullable|integer|min:1|max:50',
        ]);

        $search = $validated['search'] ?? '';
        $limit = $validated['limit'] ?? 20;

        $suppliers = Supplier::query()->where('is_active', true)
            ->when($search !== '', function ($query) use ($search) {
                $term = '%'.mb_strtolower($search).'%';
                $phoneTerm = '%'.$search.'%';

                return $query->where(function ($q) use ($term, $phoneTerm) {
                    $q->whereRaw('LOWER(name) LIKE ?', [$term])
                        ->orWhere('phone', 'like', $phoneTerm)
                        ->orWhereRaw('LOWER(email) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(company_name) LIKE ?', [$term]);
                });
            })
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->map(function ($supplier) {
                return [
                    'id' => $supplier->id,
                    'name' => $supplier->name,
                    'company_name' => $supplier->company_name ?? '',
                    'phone' => $supplier->phone ?? '',
                    'email' => $supplier->email ?? '',
                    'address' => $supplier->address ?? '',
                    'balance_due' => (float) ($supplier->balance_due ?? 0),
                    'credit_limit' => (float) ($supplier->credit_limit ?? 0),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $suppliers,
        ]);
    }

    /**
     * Quick create supplier (AJAX endpoint).
     */
    public function quickCreateSupplier(Request $request)
    {
        $validated = $request->validate([
            'name' => 'nullable|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'email' => ['nullable', 'email', 'max:255', Rule::unique('suppliers', 'email')->where(function ($query) {
                return $query->where('tenant_id', tenant('id'))->whereNull('deleted_at');
            })],
            'phone' => [
                'required',
                'string',
                'max:50',
                Rule::unique('suppliers', 'phone')->where(function ($query) {
                    return $query->where('tenant_id', tenant('id'))->whereNull('deleted_at');
                }),
            ],
            'address' => 'nullable|string|max:500',
        ], [
            'phone.required' => 'Phone number is required.',
            'phone.unique' => 'A supplier with this phone number already exists.',
            'email.unique' => 'A supplier with this email already exists.',
        ]);

        // Generate name if not provided
        $name = $validated['name'] ?? null;
        if (empty($name)) {
            if (! empty($validated['company_name'])) {
                $name = $validated['company_name'];
            } elseif (! empty($validated['phone'])) {
                $name = $validated['phone'];
            } else {
                $nextNumber = Supplier::query()->where('tenant_id', tenant('id'))->count() + 1;
                $name = 'Supplier #'.$nextNumber;
            }
        }

        $supplier = Supplier::query()->create([
            'tenant_id' => tenant('id'),
            'name' => $name,
            'company_name' => $validated['company_name'] ?? null,
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $supplier->id,
                'name' => $supplier->name,
                'company_name' => $supplier->company_name ?? '',
                'phone' => $supplier->phone ?? '',
                'email' => $supplier->email ?? '',
                'address' => $supplier->address ?? '',
                'balance_due' => (float) ($supplier->balance_due ?? 0),
                'credit_limit' => (float) ($supplier->credit_limit ?? 0),
            ],
            'message' => 'Supplier created successfully',
        ], 201);
    }

    /**
     * Quick create product (AJAX endpoint for PO creation).
     */
    public function quickCreateProduct(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'cost_price' => 'required|numeric|min:0',
            'selling_price' => 'nullable|numeric|min:0',
            'wholesale_selling_price' => 'nullable|numeric|min:0',
            'sku' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'sku')->where(function ($query) {
                    return $query->where('tenant_id', tenant('id'))->whereNull('deleted_at');
                }),
            ],
            'barcode' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'barcode')->where(function ($query) {
                    return $query->where('tenant_id', tenant('id'))->whereNull('deleted_at');
                }),
            ],
            'category_id' => 'nullable|exists:categories,id',
            'unit' => 'nullable|string|max:50',
        ], [
            'name.required' => 'Product name is required.',
            'cost_price.required' => 'Cost price is required.',
            'sku.unique' => 'A product with this SKU already exists.',
            'barcode.unique' => 'A product with this barcode already exists.',
        ]);

        $sku = $validated['sku'] ?? null;
        if (empty($sku)) {
            do {
                $sku = 'PO-'.strtoupper(Str::random(6));
            } while (Product::query()->where('tenant_id', tenant('id'))->where('sku', $sku)->exists());
        }

        $costPrice = (float) $validated['cost_price'];
        $sellingPrice = isset($validated['selling_price']) && $validated['selling_price'] !== ''
            ? (float) $validated['selling_price']
            : null;
        $wholesalePrice = isset($validated['wholesale_selling_price']) && $validated['wholesale_selling_price'] !== ''
            ? (float) $validated['wholesale_selling_price']
            : null;
        $pricingCalculator = app(PurchasePricingCalculator::class);
        $profitMargin = $pricingCalculator->calculateMarginFromSellingPrice($costPrice, $sellingPrice);

        $productData = [
            'tenant_id' => tenant('id'),
            'name' => $validated['name'],
            'sku' => $sku,
            'barcode' => ! empty($validated['barcode']) ? $validated['barcode'] : null,
            'category_id' => ! empty($validated['category_id']) ? (int) $validated['category_id'] : null,
            'unit' => ! empty($validated['unit']) ? $validated['unit'] : 'pcs',
            'cost_price' => $costPrice,
            'selling_price' => $sellingPrice,
            'wholesale_selling_price' => $wholesalePrice,
            'stock_quantity' => 0,
            'is_active' => true,
            'track_inventory' => true,
        ];

        if (PurchasePricingCalculator::tableHasProfitMarginColumn('products')) {
            $productData['profit_margin'] = $profitMargin;
        }

        $product = Product::query()->create($productData);

        return response()->json([
            'success' => true,
            'message' => 'Product created successfully.',
            'data' => [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'barcode' => $product->barcode ?? '',
                'custom_field' => '',
                'unit' => $product->unit ?? 'pcs',
                'cost_price' => $costPrice,
                'profit_margin' => $profitMargin,
                'selling_price' => $sellingPrice,
                'wholesale_selling_price' => $wholesalePrice,
                'current_stock' => 0,
                'is_variable' => false,
                'variants' => [],
                'matched_variant_id' => null,
            ],
        ], 201);
    }

    /**
     * Search products by name, SKU, or barcode (AJAX endpoint).
     */
    public function searchProducts(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'limit' => 'nullable|integer|min:1|max:50',
        ]);

        $limit = $validated['limit'] ?? 20;
        $search = trim((string) ($validated['search'] ?? ''));
        $warehouseId = $validated['warehouse_id'] ?? null;

        $warehouse = $warehouseId ? Warehouse::query()->find($warehouseId) : null;

        $products = Product::query()->where('is_active', true)
            ->with(['variants.attributeValues.attribute'])
            ->when($search !== '', function ($query) use ($search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%")
                        ->orWhereHas('variants', function ($vq) use ($search) {
                            $vq->where('barcode', 'like', "%{$search}%")
                                ->orWhere('sku', 'like', "%{$search}%");
                        });
                });
            })
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->map(function ($product) use ($warehouse, $search) {
                $currentStock = $warehouse ? $this->stockService->getCurrentStock($product, $warehouse) : $product->stock_quantity;
                $isVariable = $product->isVariable();
                $variants = $isVariable ? $product->variantsForOrderForms($warehouse) : [];

                // Detect if search directly matched a specific variant's barcode or SKU
                $matchedVariantId = null;
                if ($isVariable && $search !== '') {
                    foreach ($variants as $v) {
                        if ((! empty($v['barcode']) && strcasecmp((string) $v['barcode'], $search) === 0) ||
                            (! empty($v['sku']) && strcasecmp((string) $v['sku'], $search) === 0)) {
                            $matchedVariantId = (int) $v['id'];
                            break;
                        }
                    }
                }

                $costPrice = (float) ($product->cost_price ?? 0);
                $sellingPrice = $product->selling_price !== null ? (float) $product->selling_price : null;
                $wholesaleSellingPrice = $product->wholesale_selling_price !== null ? (float) $product->wholesale_selling_price : null;
                $profitMargin = $product->profit_margin !== null
                    ? (float) $product->profit_margin
                    : app(PurchasePricingCalculator::class)->calculateMarginFromSellingPrice($costPrice, $sellingPrice);

                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku ?? '',
                    'barcode' => $product->barcode ?? '',
                    'custom_field' => $product->custom_field ?? '',
                    'unit' => $product->unit ?? '',
                    'cost_price' => $costPrice,
                    'profit_margin' => $profitMargin,
                    'selling_price' => $sellingPrice,
                    'wholesale_selling_price' => $wholesaleSellingPrice,
                    'current_stock' => $currentStock,
                    'is_variable' => $isVariable,
                    'variants' => $variants,
                    'matched_variant_id' => $matchedVariantId,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $products,
        ]);
    }

    /**
     * Current stock for selected PO line items (selected warehouse) — refreshes table after warehouse change.
     */
    public function lineItemsStock(Request $request)
    {
        $validated = $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'product_ids' => 'required|array|max:100',
            'product_ids.*' => 'integer|exists:products,id',
        ]);

        $warehouse = Warehouse::findOrFail($validated['warehouse_id']);
        $ids = array_values(array_unique($validated['product_ids']));
        $products = Product::whereIn('id', $ids)->get()->keyBy('id');

        $data = [];
        foreach ($ids as $id) {
            $product = $products->get($id);
            if (! $product) {
                continue;
            }
            $data[$id] = round((float) $this->stockService->getCurrentStock($product, $warehouse), 4);
        }

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Generate Serial/IMEI for a product (AJAX) for display in PO form.
     */
    public function generateSerial(Request $request)
    {
        $maxCount = config('app.max_quantity_per_add', 1000);
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'count' => 'nullable|integer|min:1|max:'.$maxCount,
        ]);
        $productId = (int) $validated['product_id'];
        $count = (int) ($validated['count'] ?? 1);
        $count = max(1, min($maxCount, $count));

        $serialService = app(ProductSerialService::class);
        $used = [];
        $serials = [];
        for ($i = 0; $i < $count; $i++) {
            $sn = $serialService->generateUniqueSerial($productId, $used);
            $used[] = $sn;
            $serials[] = $sn;
        }
        $serialImei = implode(', ', $serials);

        return response()->json([
            'success' => true,
            'data' => [
                'serial_imei' => $serialImei,
                'serials' => $serials,
            ],
        ]);
    }

    /**
     * Preview purchase orders list as PDF.
     */
    public function preview(Request $request)
    {
        // Check if PIN is verified for preview/export
        $pinVerified = $request->session()->get('purchase_orders_pdf_pin_verified', false);

        if (! $pinVerified) {
            // Store the current request parameters to redirect back after PIN verification
            $request->session()->put('purchase_orders_pdf_redirect', [
                'action' => 'preview',
                'params' => $request->all(),
            ]);

            return view('purchase-orders.verify-pin-pdf');
        }

        // Clear PIN verification immediately after checking (one-time use)
        $request->session()->forget(['purchase_orders_pdf_pin_verified', 'purchase_orders_pdf_pin_verified_at']);

        $query = PurchaseOrder::with(['supplier', 'warehouse', 'items.product'])
            ->when($request->search, function ($q, $search) {
                return $q->where('po_number', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            })
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->supplier_id, fn ($q, $id) => $q->where('supplier_id', $id))
            ->when($request->warehouse_id, fn ($q, $id) => $q->where('warehouse_id', $id))
            ->when($request->date_from, fn ($q, $date) => $q->where('order_date', '>=', $date))
            ->when($request->date_to, fn ($q, $date) => $q->where('order_date', '<=', $date))
            ->orderBy('order_date', 'desc')
            ->orderBy('id', 'desc');

        $purchaseOrders = $query->get();

        $totalOrders = $purchaseOrders->count();
        $totalAmount = $purchaseOrders->sum('total_amount');
        $totalPaid = $purchaseOrders->sum('paid_amount');
        $totalDue = $purchaseOrders->sum('due_amount');

        $supplierName = null;
        $warehouseName = null;
        if ($request->supplier_id) {
            $supplier = Supplier::query()->find($request->supplier_id);
            $supplierName = $supplier ? $supplier->name : null;
        }
        if ($request->warehouse_id) {
            $warehouse = Warehouse::query()->find($request->warehouse_id);
            $warehouseName = $warehouse ? $warehouse->name : null;
        }

        $filters = [
            'search' => $request->search,
            'status' => $request->status,
            'supplier_id' => $request->supplier_id,
            'supplier_name' => $supplierName,
            'warehouse_id' => $request->warehouse_id,
            'warehouse_name' => $warehouseName,
            'date_from' => $request->date_from,
            'date_to' => $request->date_to,
        ];

        return view('purchase-orders.preview', compact('purchaseOrders', 'filters', 'totalOrders', 'totalAmount', 'totalPaid', 'totalDue'));
    }

    /**
     * Export purchase orders list as PDF.
     */
    public function export(Request $request)
    {
        // Check if PIN is verified for preview/export
        $pinVerified = $request->session()->get('purchase_orders_pdf_pin_verified', false);

        if (! $pinVerified) {
            // Store the current request parameters to redirect back after PIN verification
            $request->session()->put('purchase_orders_pdf_redirect', [
                'action' => 'export',
                'params' => $request->all(),
            ]);

            return view('purchase-orders.verify-pin-pdf');
        }

        // Clear PIN verification immediately after checking (one-time use)
        $request->session()->forget(['purchase_orders_pdf_pin_verified', 'purchase_orders_pdf_pin_verified_at']);

        $query = PurchaseOrder::with(['supplier', 'warehouse', 'items.product'])
            ->when($request->search, function ($q, $search) {
                return $q->where('po_number', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            })
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->supplier_id, fn ($q, $id) => $q->where('supplier_id', $id))
            ->when($request->warehouse_id, fn ($q, $id) => $q->where('warehouse_id', $id))
            ->when($request->date_from, fn ($q, $date) => $q->where('order_date', '>=', $date))
            ->when($request->date_to, fn ($q, $date) => $q->where('order_date', '<=', $date))
            ->orderBy('order_date', 'desc')
            ->orderBy('id', 'desc');

        $purchaseOrders = $query->get();

        $totalOrders = $purchaseOrders->count();
        $totalAmount = $purchaseOrders->sum('total_amount');
        $totalPaid = $purchaseOrders->sum('paid_amount');
        $totalDue = $purchaseOrders->sum('due_amount');

        $supplierName = null;
        $warehouseName = null;
        if ($request->supplier_id) {
            $supplier = Supplier::query()->find($request->supplier_id);
            $supplierName = $supplier ? $supplier->name : null;
        }
        if ($request->warehouse_id) {
            $warehouse = Warehouse::query()->find($request->warehouse_id);
            $warehouseName = $warehouse ? $warehouse->name : null;
        }

        $filters = [
            'search' => $request->search,
            'status' => $request->status,
            'supplier_id' => $request->supplier_id,
            'supplier_name' => $supplierName,
            'warehouse_id' => $request->warehouse_id,
            'warehouse_name' => $warehouseName,
            'date_from' => $request->date_from,
            'date_to' => $request->date_to,
        ];

        $fileName = 'Purchase_Orders_'.date('Y-m-d').'.pdf';

        $pdf = Pdf::loadView('purchase-orders.export', compact('purchaseOrders', 'filters', 'totalOrders', 'totalAmount', 'totalPaid', 'totalDue'));

        return $pdf->download($fileName);
    }

    /**
     * Download single purchase order as A4 invoice PDF.
     */
    public function downloadInvoice($id)
    {
        $purchaseOrder = PurchaseOrder::with(['supplier', 'warehouse', 'items.product'])
            ->findOrFail($id);

        $purchaseOrder->calculateTotals();

        $pdf = Pdf::loadView('purchase-orders.invoice', compact('purchaseOrder'))
            ->setPaper('a4', 'portrait');

        $fileName = 'purchase-order-invoice-'.preg_replace('/[^a-zA-Z0-9\-]/', '_', $purchaseOrder->po_number).'.pdf';

        return $pdf->download($fileName);
    }

    /**
     * Verify PIN for PDF preview/export.
     */
    public function verifyPdfPin(Request $request)
    {
        $validated = $request->validate([
            'pin' => 'required|string|min:4|max:8',
        ]);

        $managerPinService = app(ManagerPinService::class);

        if ($managerPinService->verifyPin($validated['pin'])) {
            $request->session()->put('purchase_orders_pdf_pin_verified', true);
            $request->session()->put('purchase_orders_pdf_pin_verified_at', now());
            $managerPinService->logOverride(ManagerPinOverride::ACTION_VIEW_PDF, null, null, null, null, $validated['pin'], 'View purchase orders PDF');
            $redirect = $request->session()->get('purchase_orders_pdf_redirect', [
                'action' => 'preview',
                'params' => [],
            ]);

            $request->session()->forget('purchase_orders_pdf_redirect');

            if ($redirect['action'] === 'export') {
                return redirect()->route('purchase-orders.export', $redirect['params'])
                    ->with('success', 'PIN verified. Generating PDF...');
            } else {
                return redirect()->route('purchase-orders.preview', $redirect['params'])
                    ->with('success', 'PIN verified.');
            }
        }

        return back()->withErrors(['pin' => 'Invalid PIN. Please try again.'])->withInput();
    }
}
