<?php

namespace App\Modules\Sales\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Accounting\Models\CashRegisterSession;
use App\Modules\Banking\Models\Bank;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Services\CustomerService;
use App\Modules\Hr\Models\Employee;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User as IdentityUser;
use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\BatchPricingService;
use App\Modules\Inventory\Services\BatchService;
use App\Modules\Inventory\Services\CompositeStockService;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductSerial;
use App\Modules\Product\Models\ProductVariant;
use App\Modules\Product\Models\ProductWarranty;
use App\Modules\Product\Services\ProductCodeLookupService;
use App\Modules\Product\Services\ProductSerialService;
use App\Modules\Product\Services\SerialImeiValidationService;
use App\Modules\Sales\Actions\CreateSalesOrderAction;
use App\Modules\Sales\Actions\FulfillSalesOrderBackorderAction;
use App\Modules\Sales\Actions\ProcessSalesPaymentAction;
use App\Modules\Sales\Actions\ProcessSalesRefundAction;
use App\Modules\Sales\Actions\UpdateSalesOrderAction;
use App\Modules\Sales\Actions\VoidSaleAction;
use App\Modules\Sales\Dtos\ProcessSalesPaymentDto;
use App\Modules\Sales\Dtos\VoidSaleDto;
use App\Modules\Sales\Jobs\ProcessSalesOrderFulfillmentJob;
use App\Modules\Sales\Models\EmiPlan;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderItem;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Services\SalesOrderDiscountValidationService;
use App\Modules\Settings\Models\Setting;
use App\Modules\SuperAdmin\Services\ResourceLimitService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SalesOrderController extends Controller
{
    protected $stockService;

    protected $resourceLimitService;

    protected CompositeStockService $compositeStockService;

    protected SalesOrderDiscountValidationService $discountValidationService;

    protected SerialImeiValidationService $serialImeiValidationService;

    protected ProductCodeLookupService $productCodeLookupService;

    public function __construct(
        StockService $stockService,
        ResourceLimitService $resourceLimitService,
        CompositeStockService $compositeStockService,
        SalesOrderDiscountValidationService $discountValidationService,
        SerialImeiValidationService $serialImeiValidationService,
        ProductCodeLookupService $productCodeLookupService
    ) {
        $this->stockService = $stockService;
        $this->resourceLimitService = $resourceLimitService;
        $this->compositeStockService = $compositeStockService;
        $this->discountValidationService = $discountValidationService;
        $this->serialImeiValidationService = $serialImeiValidationService;
        $this->productCodeLookupService = $productCodeLookupService;
    }

    /**
     * Resolved variant row when the line sells a variable product SKU.
     */
    protected function variantForSalesOrderItem(SalesOrderItem $item, Product $product): ?ProductVariant
    {
        if (! $item->variant_id || ! $product->isVariable()) {
            return null;
        }

        return ProductVariant::query()->where('id', (int) $item->variant_id)
            ->where('product_id', $product->id)
            ->first();
    }

    /**
     * @return RedirectResponse|null
     */
    protected function validateSalesOrderItemsVariants(array $items)
    {
        foreach ($items as $index => $itemData) {
            $product = Product::query()->find($itemData['product_id'] ?? 0);
            if (! $product) {
                continue;
            }
            if ($product->is_variable) {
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
    protected function buildSalesOrderItemRow(Product $product, array $itemData): array
    {
        $unitPrice = isset($itemData['unit_price']) && $itemData['unit_price'] !== '' && $itemData['unit_price'] !== null
            ? (float) $itemData['unit_price']
            : null;
        $quantity = (int) $itemData['quantity'];
        $discountRate = (float) ($itemData['discount_rate'] ?? 0);

        $productName = $this->compositeStockService->bundleDisplayName($product);
        $productSku = $product->sku;
        $serialImei = isset($itemData['serial_imei']) ? trim((string) $itemData['serial_imei']) : null;
        $batchPricing = app(BatchPricingService::class);

        // Resolve the variant first — a scanned serial names its own, which is more reliable
        // than the one selected on screen, so it stands in when none was passed.
        $variantId = isset($itemData['variant_id']) ? (int) $itemData['variant_id'] : 0;
        $variant = null;
        if ($product->is_variable) {
            $variantId = $variantId > 0
                ? $variantId
                : (int) ($batchPricing->variantIdForSerialNumber($product, $serialImei) ?? 0);

            if ($variantId > 0) {
                $variant = ProductVariant::query()->where('id', $variantId)->where('product_id', $product->id)->first();
            }
        }

        if ($variant) {
            $productName = $variant->name ?: ($product->name.' — '.$variant->display_name);
            $productSku = $variant->sku ?: ($product->sku.'-'.$variant->id);
        }

        // COGS from the batch these serials came from, then the variant's cost, then the
        // product's.
        $unitCost = $batchPricing->costForSerialNumber($product, $serialImei)
            ?? (float) ($variant->cost ?? $product->cost_price ?? 0);

        if ($unitPrice === null) {
            // Price the units actually being sold: the scanned serial's batch, or the batch
            // the inventory method would consume next, scoped to this variant.
            $unitPrice = $serialImei
                ? $batchPricing->priceForSerialNumber($product, $serialImei, null, $quantity, $variant?->id)
                : $batchPricing->priceForProduct($product, null, $quantity, $variant?->id);
        }

        $subtotal = $quantity * $unitPrice;
        $discountAmount = ($subtotal * $discountRate) / 100;
        $totalAmount = $subtotal - $discountAmount;

        return [
            'tenant_id' => tenant('id'),
            'product_id' => $product->id,
            'variant_id' => $variant?->id,
            'product_name' => $productName,
            'product_sku' => $productSku,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'unit_cost' => $unitCost,
            'discount_rate' => $discountRate,
            'discount_amount' => $discountAmount,
            'subtotal' => $subtotal,
            'total_amount' => $totalAmount,
            'notes' => $itemData['notes'] ?? null,
            'serial_imei' => isset($itemData['serial_imei']) ? trim((string) $itemData['serial_imei']) : null,
        ];
    }

    /**
     * Show the form for creating a new sales order.
     */
    public function create(Request $request)
    {
        $limitError = $this->resourceLimitService->getLimitError('orders');
        if ($limitError) {
            return redirect()->route('sales-orders.index')->withErrors(['error' => $limitError]);
        }

        $customers = Customer::query()->where('is_active', true)->orderBy('name')->get();
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $products = Product::query()->where('is_active', true)->with('category')->orderBy('name')->get();
        $banks = Bank::query()->where('is_active', true)->orderBy('name')->get();
        $defaultWarehouse = Warehouse::query()->where('is_active', true)->where('is_default', true)->first()
            ?? $warehouses->first();
        $defaultWarehouseId = $defaultWarehouse?->id;
        $defaultCustomerId = null;
        if ($request->filled('warehouse_id') && $warehouses->contains('id', (int) $request->warehouse_id)) {
            $defaultWarehouseId = (int) $request->warehouse_id;
        }
        if ($request->filled('customer_id') && $customers->contains('id', (int) $request->customer_id)) {
            $defaultCustomerId = (int) $request->customer_id;
        }

        $exchangeReturn = null;
        if ($request->filled('exchange_return_id')) {
            $exchangeReturn = SalesReturn::with(['customer', 'salesOrder'])
                ->where('id', (int) $request->exchange_return_id)
                ->whereNull('replacement_sales_order_id')
                ->whereNotIn('status', [SalesReturn::STATUS_CANCELLED, SalesReturn::STATUS_REJECTED])
                ->first();

            if ($exchangeReturn) {
                if ($exchangeReturn->customer_id) {
                    $defaultCustomerId = (int) $exchangeReturn->customer_id;
                    if ($exchangeReturn->customer && ! $customers->contains('id', $exchangeReturn->customer_id)) {
                        $customers->push($exchangeReturn->customer);
                    }
                }
                if ($exchangeReturn->warehouse_id && $warehouses->contains('id', (int) $exchangeReturn->warehouse_id)) {
                    $defaultWarehouseId = (int) $exchangeReturn->warehouse_id;
                }
            }
        }

        $emiPlans = EmiPlan::query()->where('is_active', true)->orderBy('months')->get();

        $hideSerialBatchField = (bool) Setting::getValue('sales_order_hide_serial_batch', false);
        $allowSaleBelowCost = (bool) Setting::getValue('allow_sale_below_cost', false);
        $allowBackorders = (bool) Setting::getValue('allow_backorders', false);
        $enableWholesalePricing = (bool) Setting::getValue('enable_wholesale_pricing', false);
        $storeCurrency = Setting::getValue('currency', 'BDT');
        $loyaltyPointsRedeemRate = (float) Setting::getValue('loyalty_point_value', 1.0);
        $loyaltyPointsEarnRate = (float) Setting::getValue('loyalty_earn_rate', 1.0);
        $defaultOrderType = Setting::getValue('default_order_type', 'retail');
        $defaultOrderStatus = Setting::getValue('default_order_status', 'pending');

        $openCashSession = CashRegisterSession::where('status', CashRegisterSession::STATUS_OPEN)
            ->when($defaultWarehouseId, fn ($q) => $q->where('warehouse_id', $defaultWarehouseId))
            ->orderByDesc('opened_at')
            ->first();
        $currentDrawerCash = $openCashSession
            ? (float) $openCashSession->calculateExpectedCash()
            : (float) Setting::getValue('store_cash_balance', 0);

        $salespeople = User::query()->orderBy('name')->get(['id', 'name', 'email']);

        $currentUser = auth()->user();
        $employees = Employee::where('status', 'active')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();
        $defaultEmployeeId = $currentUser?->linked_employee?->id ?? ($currentUser?->employee_id ?? null);
        $canAssignAnyStaff = $currentUser ? ($currentUser->hasAnyRole(Role::MANAGEMENT_SLUGS) || $currentUser->can('can_edit_all_customers') || $currentUser->can('customers.manage-all')) : false;
        $showProfitMargin = $this->shouldShowProfitMargin($currentUser);

        $initialProducts = [];
        if (is_array(old('items')) && count(old('items')) > 0) {
            $oldWarehouse = $defaultWarehouseId ? $warehouses->firstWhere('id', $defaultWarehouseId) : null;
            $initialProducts = $this->hydrateOldItems(old('items'), $oldWarehouse);
        }

        return view('sales-orders.create', compact('customers', 'warehouses', 'products', 'banks', 'emiPlans', 'defaultWarehouseId', 'defaultCustomerId', 'hideSerialBatchField', 'allowSaleBelowCost', 'allowBackorders', 'enableWholesalePricing', 'showProfitMargin', 'storeCurrency', 'loyaltyPointsRedeemRate', 'loyaltyPointsEarnRate', 'defaultOrderType', 'defaultOrderStatus', 'openCashSession', 'currentDrawerCash', 'salespeople', 'employees', 'defaultEmployeeId', 'canAssignAnyStaff', 'exchangeReturn', 'initialProducts'));
    }

    /**
     * Edit a sales order (draft/pending only).
     */
    public function edit($id)
    {
        $salesOrder = SalesOrder::with(['customer', 'warehouse', 'items.product', 'items.variant'])->findOrFail($id);
        if (auth()->check() && ! auth()->user()->isSuperAdmin()) {
            $this->authorize('update', $salesOrder);
        }
        $warehouseForStock = $salesOrder->warehouse;

        if (! in_array($salesOrder->status, [SalesOrder::STATUS_DRAFT, SalesOrder::STATUS_PENDING], true)) {
            return redirect()
                ->route('sales-orders.show', $salesOrder->id)
                ->with('error', 'Only draft or pending sales orders can be edited.');
        }

        $customers = Customer::query()->where('is_active', true)->orderBy('name')->get();
        if ($salesOrder->customer && ! $customers->contains('id', $salesOrder->customer_id)) {
            $customers->push($salesOrder->customer);
        }
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $products = Product::query()->where('is_active', true)->with('category')->orderBy('name')->get();
        $banks = Bank::query()->where('is_active', true)->orderBy('name')->get();
        $emiPlans = EmiPlan::query()->where('is_active', true)->orderBy('months')->get();
        $hideSerialBatchField = (bool) Setting::getValue('sales_order_hide_serial_batch', false);
        $allowSaleBelowCost = (bool) Setting::getValue('allow_sale_below_cost', false);
        $allowBackorders = (bool) Setting::getValue('allow_backorders', false);
        $enableWholesalePricing = (bool) Setting::getValue('enable_wholesale_pricing', false);

        $defaultWarehouseId = $salesOrder->warehouse_id;
        $defaultCustomerId = $salesOrder->customer_id;

        $openCashSession = CashRegisterSession::where('status', CashRegisterSession::STATUS_OPEN)
            ->when($defaultWarehouseId, fn ($q) => $q->where('warehouse_id', $defaultWarehouseId))
            ->orderByDesc('opened_at')
            ->first();
        $currentDrawerCash = $openCashSession
            ? (float) $openCashSession->calculateExpectedCash()
            : (float) Setting::getValue('store_cash_balance', 0);

        $salespeople = User::query()->orderBy('name')->get(['id', 'name', 'email']);

        $currentUser = auth()->user();
        $employees = Employee::where('status', 'active')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();
        $defaultEmployeeId = $currentUser?->linked_employee?->id ?? ($currentUser?->employee_id ?? null);
        $canAssignAnyStaff = $currentUser ? ($currentUser->hasAnyRole(Role::MANAGEMENT_SLUGS) || $currentUser->can('can_edit_all_customers') || $currentUser->can('customers.manage-all')) : false;

        $itemProductIds = $salesOrder->items->pluck('product_id')->filter()->unique()->values()->all();
        $hasSerialTrackingIds = $itemProductIds
            ? ProductSerial::whereIn('product_id', $itemProductIds)->select('product_id')->distinct()->pluck('product_id')->all()
            : [];

        // Provide initial items to hydrate the JS selectedProducts list.
        $initialProducts = [];
        if (is_array(old('items')) && count(old('items')) > 0) {
            $initialProducts = $this->hydrateOldItems(old('items'), $warehouseForStock);
        } else {
            $initialProducts = $salesOrder->items->map(function ($item) use ($hasSerialTrackingIds, $warehouseForStock) {
                $p = $item->product;
                $currentStock = 0.0;
                if ($p && $warehouseForStock) {
                    $currentStock = (float) $this->stockService->getCurrentStock($p, $warehouseForStock);
                }
                $isVariable = $p && $p->isVariable();
                $variants = $p && $isVariable ? $p->variantsForOrderForms($warehouseForStock) : [];
                $variantStock = null;
                if ($item->variant_id && $p && $isVariable) {
                    foreach ($variants as $v) {
                        if ((int) ($v['id'] ?? 0) === (int) $item->variant_id) {
                            $variantStock = (float) ($v['stock_quantity'] ?? 0);
                            break;
                        }
                    }
                }

                $batchNumbers = $item->getBatchNumbersArray();
                $batchNumberStr = ! empty($batchNumbers)
                    ? implode(', ', $batchNumbers)
                    : (string) ($item->batch_number ?? '');

                return [
                    'lineId' => 'line_'.$item->id,
                    'id' => (int) $item->product_id,
                    'variant_id' => $item->variant_id ? (int) $item->variant_id : null,
                    'is_variable' => (bool) $isVariable,
                    'variants' => $variants,
                    'name' => $item->product_name ?? ($p?->name ?? 'N/A'),
                    'sku' => $item->product_sku ?? ($p?->sku ?? ''),
                    'barcode' => $p?->barcode ?? '',
                    'custom_field' => $p?->custom_field ?? '',
                    'unit' => $p?->unit ?? '',
                    'selling_price' => (float) ($item->unit_price ?? $p?->selling_price ?? 0),
                    'wholesale_selling_price' => (float) ($p?->wholesale_selling_price ?? 0),
                    'current_stock' => $variantStock !== null ? $variantStock : $currentStock,
                    'quantity' => (int) $item->quantity,
                    'unit_price' => (float) ($item->unit_price ?? 0),
                    'is_price_manual' => true,
                    'unit_cost' => (float) ($item->unit_cost ?? ($item->variant?->cost ?? $p?->cost_price ?? 0)),
                    'discount_rate' => (float) ($item->discount_rate ?? 0),
                    'serial_imei' => (string) ($item->serial_imei ?? ''),
                    'batch_number' => $batchNumberStr,
                    'batch_numbers' => $batchNumbers,
                    'has_serial_tracking' => in_array((int) $item->product_id, $hasSerialTrackingIds, true),
                ];
            })->values()->all();
        }

        $storeCurrency = Setting::getValue('currency', 'BDT');
        $loyaltyPointsRedeemRate = (float) Setting::getValue('loyalty_point_value', 1.0);
        $loyaltyPointsEarnRate = (float) Setting::getValue('loyalty_earn_rate', 1.0);
        $defaultOrderType = Setting::getValue('default_order_type', 'retail');
        $defaultOrderStatus = Setting::getValue('default_order_status', 'pending');
        $showProfitMargin = $this->shouldShowProfitMargin($currentUser);

        return view('sales-orders.create', compact(
            'salesOrder',
            'customers',
            'warehouses',
            'products',
            'banks',
            'emiPlans',
            'defaultWarehouseId',
            'defaultCustomerId',
            'hideSerialBatchField',
            'allowSaleBelowCost',
            'allowBackorders',
            'enableWholesalePricing',
            'showProfitMargin',
            'initialProducts',
            'storeCurrency',
            'loyaltyPointsRedeemRate',
            'loyaltyPointsEarnRate',
            'defaultOrderType',
            'defaultOrderStatus',
            'openCashSession',
            'currentDrawerCash',
            'salespeople',
            'employees',
            'defaultEmployeeId',
            'canAssignAnyStaff'
        ));
    }

    /**
     * Reconstruct validated old('items') rows for both create() and edit() forms.
     *
     * @param  array<int|string, array<string, mixed>>  $oldItems
     * @return list<array<string, mixed>>
     */
    private function hydrateOldItems(array $oldItems, ?Warehouse $warehouse): array
    {
        $hydrated = [];
        foreach ($oldItems as $idx => $oldItem) {
            $p = Product::query()->find($oldItem['product_id'] ?? 0);
            if (! $p) {
                continue;
            }
            $isVar = $p->isVariable();
            $vars = $isVar ? $p->variantsForOrderForms($warehouse) : [];
            $oldVariantId = ! empty($oldItem['variant_id']) ? (int) $oldItem['variant_id'] : null;
            $matchedVariantCost = null;
            if ($oldVariantId !== null && $isVar) {
                foreach ($vars as $varRow) {
                    if ((int) ($varRow['id'] ?? 0) === $oldVariantId && isset($varRow['cost'])) {
                        $matchedVariantCost = (float) $varRow['cost'];
                        break;
                    }
                }
            }
            $hydrated[] = [
                'lineId' => 'line_old_'.$idx.'_'.uniqid(),
                'id' => (int) $p->id,
                'variant_id' => $oldVariantId,
                'is_variable' => (bool) $isVar,
                'variants' => $vars,
                'name' => $p->name,
                'sku' => $p->sku ?? '',
                'barcode' => $p->barcode ?? '',
                'custom_field' => $p->custom_field ?? '',
                'unit' => $p->unit ?? '',
                'selling_price' => (float) ($oldItem['unit_price'] ?? $p->selling_price ?? 0),
                'wholesale_selling_price' => (float) ($p->wholesale_selling_price ?? 0),
                'current_stock' => $warehouse ? (float) $this->stockService->getCurrentStock($p, $warehouse) : (float) $p->stock_quantity,
                'quantity' => (int) ($oldItem['quantity'] ?? 1),
                'unit_price' => (float) ($oldItem['unit_price'] ?? $p->selling_price ?? 0),
                'is_price_manual' => true,
                'unit_cost' => $matchedVariantCost ?? (float) ($p->cost_price ?? 0),
                'discount_rate' => (float) ($oldItem['discount_rate'] ?? 0),
                'serial_imei' => (string) ($oldItem['serial_imei'] ?? ''),
                'batch_number' => (string) ($oldItem['batch_number'] ?? ''),
                'batch_numbers' => ! empty($oldItem['batch_numbers']) && is_array($oldItem['batch_numbers']) ? array_values(array_filter(array_map('strval', $oldItem['batch_numbers']))) : (! empty($oldItem['batch_number']) ? array_map('trim', explode(',', (string) $oldItem['batch_number'])) : []),
                'has_serial_tracking' => ProductSerial::where('product_id', $p->id)->exists(),
            ];
        }

        return $hydrated;
    }

    /**
     * Determine whether live profit margin (%) should be exposed on Sales Order forms.
     * Requires both the store setting toggle and a management role (Super Admin, Admin, Manager).
     */
    private function shouldShowProfitMargin(?IdentityUser $user): bool
    {
        return (bool) Setting::getValue(Setting::KEY_SALES_ORDER_SHOW_PROFIT_MARGIN, false)
            && $user !== null
            && $user->canViewSalesProfitMargin();
    }

    /**
     * Update a sales order (draft/pending only).
     */
    public function update(Request $request, $id)
    {
        if (! $request->route('id') && ! $request->has('id')) {
            $request->merge(['id' => $id]);
        }

        return UpdateSalesOrderAction::make()->asController($request);
    }

    /**
     * Search customers by name, phone, email, or barcode (AJAX endpoint).
     */
    public function searchCustomers(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $limit = (int) ($request->input('limit', 20) ?: 20);

        $query = Customer::query()->where('is_active', true);

        if ($search !== '') {
            $termLower = mb_strtolower($search);
            $prefix = "{$termLower}%";
            $contains = "%{$termLower}%";

            $query->where(function ($q) use ($contains) {
                $q->whereRaw('LOWER(name) LIKE ?', [$contains])
                    ->orWhereRaw('LOWER(phone) LIKE ?', [$contains])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$contains]);
            })
                ->orderByRaw('
                CASE 
                    WHEN LOWER(name) LIKE ? THEN 1
                    WHEN LOWER(phone) LIKE ? THEN 2
                    WHEN LOWER(name) LIKE ? THEN 3
                    ELSE 4
                END ASC, name ASC
            ', [$prefix, $prefix, $contains]);
        } else {
            $query->orderBy('name', 'asc');
        }

        $customers = $query->limit($limit)
            ->get()
            ->map(function ($customer) {
                return [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'phone' => $customer->phone ?? '',
                    'email' => $customer->email ?? '',
                    'address' => $customer->address ?? '',
                    'due_balance' => (float) ($customer->due_balance ?? 0),
                    'credit_limit' => (float) ($customer->credit_limit ?? 0),
                    'loyalty_points' => (float) ($customer->loyalty_points ?? 0),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $customers,
        ]);
    }

    /**
     * Search completed or refunded sales orders for return order selection (AJAX endpoint).
     * Refunded orders are allowed so users can create a new order (e.g. resale) from a refunded one.
     */
    public function searchSalesOrders(Request $request)
    {
        $search = $request->input('search', '');
        $limit = (int) $request->input('limit', 20);

        $orders = SalesOrder::whereIn('status', [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_REFUNDED])
            ->with(['customer', 'items.product'])
            ->when($search !== '', function ($query) use ($search) {
                $term = '%'.$search.'%';

                return $query->where(function ($q) use ($term) {
                    $q->where('order_number', 'ilike', $term)
                        ->orWhereHas('customer', function ($cq) use ($term) {
                            $cq->where('name', 'ilike', $term)
                                ->orWhere('phone', 'ilike', $term)
                                ->orWhere('email', 'ilike', $term);
                        });
                });
            })
            ->orderBy('order_date', 'desc')
            ->orderBy('id', 'desc')
            ->limit($limit)
            ->get()
            ->map(function ($order) {
                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'order_date' => $order->order_date->format('Y-m-d'),
                    'total_amount' => (float) $order->total_amount,
                    'customer_id' => $order->customer_id,
                    'customer_name' => $order->customer ? $order->customer->name : 'Walk-in',
                    'warehouse_id' => $order->warehouse_id,
                    'order_type' => $order->order_type ?? 'retail',
                    'notes' => $order->notes ?? '',
                    'customer_notes' => $order->customer_notes ?? '',
                    'status' => $order->status ?? 'draft',
                    'discount_type' => ($order->discount_rate ?? 0) > 0 ? 'percentage' : 'flat',
                    'discount_rate' => (float) ($order->discount_rate ?? 0),
                    'discount_amount' => (float) ($order->discount_amount ?? 0),
                    'shipping_cost' => (float) ($order->shipping_cost ?? 0),
                    'coupon_code' => $order->coupon_code ?? '',
                    'loyalty_points_used' => (float) ($order->loyalty_points_used ?? 0),
                    'payment_method' => $order->payment_method ?? '',
                    'paid_amount' => (float) ($order->paid_amount ?? 0),
                    'subtotal' => (float) ($order->subtotal ?? 0),
                    'items' => $order->items->map(function ($item) {
                        return [
                            'id' => $item->id,
                            'product_id' => $item->product_id,
                            'product_name' => $item->product ? $item->product->name : 'N/A',
                            'quantity' => (float) $item->quantity,
                            'unit_price' => (float) $item->unit_price,
                            'unit_cost' => (float) $item->unit_cost,
                            'discount_rate' => (float) ($item->discount_rate ?? 0),
                        ];
                    })->values()->all(),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $orders,
        ]);
    }

    /**
     * Get full order details for return-order form (AJAX). Ensures all fields are present for auto-fill.
     * Allows completed or refunded orders so "Create return order" from a refunded order still works (resale).
     */
    public function getOrderForReturn($id)
    {
        $order = SalesOrder::whereIn('status', [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_REFUNDED])
            ->with(['customer', 'items.product'])
            ->findOrFail($id);

        $data = [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'order_date' => $order->order_date->format('Y-m-d'),
            'total_amount' => (float) $order->total_amount,
            'subtotal' => (float) ($order->subtotal ?? 0),
            'customer_id' => $order->customer_id,
            'customer_name' => $order->customer ? $order->customer->name : 'Walk-in',
            'customer_phone' => $order->customer ? ($order->customer->phone ?? '') : '',
            'warehouse_id' => $order->warehouse_id,
            'order_type' => $order->order_type ?? 'retail',
            'notes' => $order->notes ?? '',
            'customer_notes' => $order->customer_notes ?? '',
            'status' => $order->status ?? 'draft',
            'discount_type' => ($order->discount_rate ?? 0) > 0 ? 'percentage' : 'flat',
            'discount_rate' => (float) ($order->discount_rate ?? 0),
            'discount_amount' => (float) ($order->discount_amount ?? 0),
            'shipping_cost' => (float) ($order->shipping_cost ?? 0),
            'coupon_code' => $order->coupon_code ?? '',
            'loyalty_points_used' => (float) ($order->loyalty_points_used ?? 0),
            'payment_method' => $order->payment_method ?? '',
            'paid_amount' => (float) ($order->paid_amount ?? 0),
            'items' => $order->items->map(function ($item) {
                return [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'product_name' => $item->product ? $item->product->name : 'N/A',
                    'quantity' => (float) $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                    'unit_cost' => (float) $item->unit_cost,
                    'discount_rate' => (float) ($item->discount_rate ?? 0),
                    'serial_imei' => $item->serial_imei ?? '',
                ];
            })->values()->all(),
        ];

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Quick create customer (AJAX endpoint).
     */
    public function quickCreateCustomer(Request $request)
    {
        $limitError = $this->resourceLimitService->getLimitError('customers');
        if ($limitError) {
            return response()->json([
                'success' => false,
                'message' => $limitError,
            ], 422);
        }

        if ($request->has('phone')) {
            $request->merge([
                'phone' => Customer::normalizePhoneNumber($request->input('phone')),
            ]);
        }

        $validated = $request->validate([
            'name' => 'nullable|string|max:255',
            'email' => ['nullable', 'email', 'max:255', Rule::unique('customers')->where(function ($query) {
                $q = $query->whereNull('deleted_at');
                if (tenant('id')) {
                    $q->where('tenant_id', tenant('id'));
                }

                return $q;
            })],
            'phone' => [
                'required',
                'string',
                'max:50',
                Rule::unique('customers', 'phone')->where(function ($query) {
                    $q = $query->whereNull('deleted_at');
                    if (tenant('id')) {
                        $q->where('tenant_id', tenant('id'));
                    }

                    return $q;
                }),
            ],
            'address' => 'nullable|string|max:500',
            'assigned_employee_id' => 'nullable|integer|exists:employees,id',
        ], [
            'phone.required' => 'Phone number is required.',
            'phone.unique' => 'A customer with this phone number already exists.',
            'email.unique' => 'A customer with this email already exists.',
        ]);

        // Generate name if not provided (use phone or auto-generate)
        $name = $validated['name'] ?? null;
        if (empty($name)) {
            if (! empty($validated['phone'])) {
                $name = $validated['phone'];
            } else {
                // Auto-generate customer name
                $nextNumber = Customer::query()->where('tenant_id', tenant('id'))->count() + 1;
                $name = 'Customer #'.$nextNumber;
            }
        }

        $customer = Customer::query()->create([
            'tenant_id' => tenant('id'),
            'name' => $name,
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'assigned_employee_id' => $validated['assigned_employee_id'] ?? null,
            'is_active' => true,
            'loyalty_level' => 'bronze',
            'loyalty_points' => 0,
            'total_spent' => 0,
            'total_orders' => 0,
        ]);

        $customer->updateLoyaltyLevel();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone ?? '',
                'email' => $customer->email ?? '',
                'address' => $customer->address ?? '',
                'loyalty_points' => $customer->loyalty_points ?? 0,
            ],
            'message' => 'Customer created successfully',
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
        $search = $validated['search'] ?? '';
        $warehouseId = $validated['warehouse_id'] ?? null;

        // Get warehouse - if warehouse_id is provided, find it; otherwise get first active warehouse
        $warehouse = null;
        if ($warehouseId) {
            $warehouse = Warehouse::query()->find($warehouseId);
        } else {
            $warehouse = Warehouse::query()->where('is_active', true)->first();
        }

        $query = Product::query()->where('is_active', true)
            ->where(function ($q) {
                $q->where('is_composite', false)
                    ->orWhereHas('compositeProduct', fn ($c) => $c->where('is_active', true));
            })
            ->with('compositeProduct');

        // Serial/IMEI and batch numbers matching the term — each becomes its own suggestion row.
        $codeMatches = [];
        if (! empty($search) && strlen(trim($search)) >= 1) {
            $codeMatches = $this->productCodeLookupService->suggest($search, $warehouse, $limit);
        }
        $codeProductIds = array_values(array_unique(array_column($codeMatches, 'product_id')));

        // If search term is provided, filter by it (case-insensitive) and rank prefix matches first
        if (! empty($search) && strlen(trim($search)) >= 1) {
            $termLower = mb_strtolower(trim($search));
            $prefix = "{$termLower}%";
            $contains = "%{$termLower}%";

            $query->where(function ($q) use ($contains, $codeProductIds) {
                $q->whereRaw('LOWER(name) LIKE ?', [$contains])
                    ->orWhereRaw('LOWER(sku) LIKE ?', [$contains])
                    ->orWhereRaw('LOWER(barcode) LIKE ?', [$contains])
                    ->orWhereHas('compositeProduct', function ($cq) use ($contains) {
                        $cq->whereRaw('LOWER(name) LIKE ?', [$contains]);
                    });
                if (! empty($codeProductIds)) {
                    $q->orWhereIn('id', $codeProductIds);
                }
            });

            $query->orderByRaw('
                CASE 
                    WHEN LOWER(name) LIKE ? THEN 1
                    WHEN LOWER(sku) LIKE ? THEN 2
                    WHEN LOWER(barcode) LIKE ? THEN 3
                    WHEN LOWER(name) LIKE ? THEN 4
                    ELSE 5
                END ASC, name ASC
            ', [$prefix, $prefix, $prefix, $contains]);
        } else {
            $query->orderBy('name', 'asc');
        }

        $products = $query->limit($limit + count($codeProductIds))->get();
        $productIds = $products->pluck('id')->all();
        $availableCounts = [];
        $hasSerialTrackingIds = [];
        if (! empty($productIds)) {
            $availableCounts = ProductSerial::whereIn('product_id', $productIds)
                ->where('status', ProductSerial::STATUS_AVAILABLE)
                ->when($warehouse, function ($q) use ($warehouse) {
                    $q->where(function ($q2) use ($warehouse) {
                        $q2->where('warehouse_id', $warehouse->id)->orWhereNull('warehouse_id');
                    });
                })
                ->selectRaw('product_id, count(*) as cnt')
                ->groupBy('product_id')
                ->pluck('cnt', 'product_id')
                ->all();
            $hasSerialTrackingIds = ProductSerial::whereIn('product_id', $productIds)
                ->select('product_id')
                ->distinct()
                ->pluck('product_id')
                ->all();
        }

        // One query for the whole list rather than one per row.
        $batchPrices = app(BatchPricingService::class)->pricesForProducts($products, $warehouse);

        $products = $products->map(function ($product) use ($warehouse, $availableCounts, $hasSerialTrackingIds, $batchPrices) {
            $hasSerialTracking = in_array($product->id, $hasSerialTrackingIds);
            $availableSerialCount = (int) ($availableCounts[$product->id] ?? 0);
            $isVariable = (bool) $product->is_variable;
            $variants = $isVariable ? $product->variantsForOrderForms($warehouse) : [];
            $currentStock = $isVariable
                ? array_sum(array_map(fn ($v) => (float) ($v['stock_quantity'] ?? 0), $variants))
                : ($warehouse
                    ? $this->stockService->getAvailableQuantityForSale($product, $warehouse)
                    : $product->stock_quantity);

            return [
                'id' => $product->id,
                'name' => $this->compositeStockService->bundleDisplayName($product),
                'sku' => $product->sku,
                'barcode' => $product->barcode,
                'custom_field' => $product->custom_field ?? '',
                'unit' => $product->unit ?? '',
                'selling_price' => (float) ($batchPrices[(int) $product->id] ?? $product->selling_price),
                'cost_price' => (float) $product->cost_price,
                'current_stock' => $currentStock,
                'has_serial_tracking' => $hasSerialTracking,
                'available_serial_count' => $availableSerialCount,
                'is_variable' => $isVariable,
                'is_composite' => $product->isComposite(),
                'base_product_name' => $product->name,
                'variants' => $variants,
                'match_type' => null,
                'serial_imei' => null,
                'batch_number' => null,
            ];
        });

        // Put serial/batch hits first — they are the more specific match — and keep the
        // plain product rows after them so name/SKU/barcode search is unchanged.
        $byId = $products->keyBy('id');
        $codeRows = [];
        $batchPricing = app(BatchPricingService::class);
        $productsById = Product::whereIn('id', array_column($codeMatches, 'product_id'))->get()->keyBy('id');

        foreach ($codeMatches as $match) {
            $row = $byId->get($match['product_id']);
            if (! $row) {
                continue;
            }
            $pModel = $productsById->get($match['product_id']);
            $overridePrice = $row['selling_price'];
            $overrideCost = $row['cost_price'];
            if ($pModel) {
                if ($match['match_type'] === 'serial' && ! empty($match['serial_imei'])) {
                    $matchedVariantId = $batchPricing->variantIdForSerialNumber($pModel, $match['serial_imei']);
                    $overridePrice = $batchPricing->priceForSerialNumber($pModel, $match['serial_imei'], $warehouse, 1, $matchedVariantId);
                    $overrideCost = $batchPricing->costForSerialNumber($pModel, $match['serial_imei']) ?? $overrideCost;
                } elseif ($match['match_type'] === 'batch' && ! empty($match['batch_number'])) {
                    $overridePrice = $batchPricing->priceForBatchNumber($pModel, $match['batch_number'], $warehouse);
                    $overrideCost = $batchPricing->costForBatchNumber($pModel, $match['batch_number'], $warehouse) ?? $overrideCost;
                }
            }

            $codeRows[] = array_merge($row, [
                'match_type' => $match['match_type'],
                'serial_imei' => $match['serial_imei'],
                'batch_number' => $match['batch_number'],
                'selling_price' => (float) $overridePrice,
                'cost_price' => (float) $overrideCost,
                'unit_cost' => (float) $overrideCost,
            ]);
        }

        $data = array_merge($codeRows, $products->values()->all());

        return response()->json([
            'success' => true,
            'data' => array_slice($data, 0, $limit + count($codeRows)),
        ]);
    }

    /**
     * Current stock for selected line items (selected warehouse) — refreshes table after warehouse change.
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
            if ($product->isVariable()) {
                $variants = $product->variantsForOrderForms($warehouse);
                $total = array_sum(array_map(fn ($v) => (float) ($v['stock_quantity'] ?? 0), $variants));
                $data[$id] = [
                    'current_stock' => round((float) $total, 4),
                    'variants' => $variants,
                ];
            } else {
                $data[$id] = [
                    'current_stock' => round((float) $this->stockService->getAvailableQuantityForSale($product, $warehouse), 4),
                    'variants' => [],
                ];
            }
        }

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Generate Serial/IMEI for a product (AJAX) for display in sales order form.
     * One serial per unit, same logic as purchase orders.
     */
    public function generateSerial(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'count' => 'nullable|integer|min:1|max:50',
        ]);
        $productId = (int) $validated['product_id'];
        $count = (int) ($validated['count'] ?? 1);
        $count = max(1, min(50, $count));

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
     * Get available serial/IMEI numbers for a product in the given warehouse (for sales order create).
     * Only returns serials that exist in product_serials and are available — no new serials generated.
     */
    public function getAvailableSerials(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'limit' => 'nullable|integer|min:1|max:100000',
            'exclude' => 'nullable',
        ]);

        $productId = (int) $validated['product_id'];
        $warehouseId = (int) $validated['warehouse_id'];
        $limit = (int) ($validated['limit'] ?? 1);
        $limit = max(1, min(100000, $limit));

        $exclude = [];
        $rawExclude = $request->input('exclude');
        if (is_array($rawExclude)) {
            $exclude = array_values(array_filter(array_map('trim', $rawExclude)));
        } elseif (is_string($rawExclude) && trim($rawExclude) !== '') {
            $exclude = array_values(array_filter(array_map('trim', explode(',', $rawExclude))));
        }

        $query = ProductSerial::query()->where('product_id', $productId)
            ->where('status', ProductSerial::STATUS_AVAILABLE)
            ->where(function ($q) use ($warehouseId) {
                $q->where('warehouse_id', $warehouseId)->orWhereNull('warehouse_id');
            })
            ->orderBy('id');

        if (! empty($exclude)) {
            $query->whereNotIn('serial_number', $exclude);
        }

        $serials = $query->limit($limit)->pluck('serial_number')->all();
        $serialImei = implode(', ', $serials);

        $product = Product::find($productId);
        $batchPricing = app(BatchPricingService::class);
        $serialCost = ($product && ! empty($serialImei)) ? $batchPricing->costForSerialNumber($product, $serialImei) : null;
        $serialPrice = ($product && ! empty($serialImei)) ? $batchPricing->priceForSerialNumber($product, $serialImei, Warehouse::find($warehouseId), count($serials)) : null;

        return response()->json([
            'success' => true,
            'data' => [
                'serials' => $serials,
                'serial_imei' => $serialImei,
                'count' => count($serials),
                'unit_cost' => $serialCost !== null ? (float) $serialCost : null,
                'unit_price' => $serialPrice !== null ? (float) $serialPrice : null,
            ],
        ]);
    }

    /**
     * Preview batch numbers that would be consumed for a product in a warehouse (FIFO/LIFO).
     * Used by add-products popup to display batch numbers before submit.
     */
    public function previewBatches(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'quantity' => 'required|numeric|min:0.01',
            'variant_id' => 'nullable|integer',
            'exclude' => 'nullable',
        ]);

        $product = Product::findOrFail($validated['product_id']);
        $warehouse = Warehouse::findOrFail($validated['warehouse_id']);
        $quantity = (float) $validated['quantity'];
        $variantId = ! empty($validated['variant_id']) ? (int) $validated['variant_id'] : null;

        $exclude = [];
        $rawExclude = $request->input('exclude');
        if (is_array($rawExclude)) {
            $exclude = array_values(array_filter(array_map('trim', $rawExclude)));
        } elseif (is_string($rawExclude) && trim($rawExclude) !== '') {
            $exclude = array_values(array_filter(array_map('trim', explode(',', $rawExclude))));
        }

        $batchService = app(BatchService::class);
        $batchPricing = app(BatchPricingService::class);
        $method = strtolower((string) ($product->inventory_method ?? 'fifo'));
        if ($method !== 'fifo' && $method !== 'lifo') {
            $method = 'fifo';
        }

        $batches = $batchService->getBatchesForConsumption($product, $warehouse, $method);
        $batchNumbers = [];
        $allocations = [];
        $remaining = $quantity;

        $hasSerialTracking = ProductSerial::where('product_id', $product->id)->exists();

        foreach ($batches as $batch) {
            if ($remaining <= 0) {
                break;
            }
            $availableInBatch = (float) $batch->quantity;
            if ($availableInBatch <= 0) {
                continue;
            }
            $take = min($remaining, $availableInBatch);
            $batchNumbers[] = $batch->batch_number;

            $batchSerials = [];
            if ($hasSerialTracking) {
                $batchSerials = ProductSerial::query()
                    ->where('product_id', $product->id)
                    ->where('batch_id', $batch->id)
                    ->where('status', ProductSerial::STATUS_AVAILABLE)
                    ->where(function ($q) use ($warehouse) {
                        $q->where('warehouse_id', $warehouse->id)->orWhereNull('warehouse_id');
                    })
                    ->when(! empty($exclude), function ($q) use ($exclude) {
                        $q->whereNotIn('serial_number', $exclude);
                    })
                    ->orderBy('id')
                    ->limit((int) round($take))
                    ->pluck('serial_number')
                    ->all();

                $exclude = array_merge($exclude, $batchSerials);
            }

            $batchPrice = $batchPricing->priceForBatchNumber($product, $batch->batch_number, $warehouse, $variantId);
            $batchCost = (float) ($batch->unit_cost ?? $batchPricing->costForBatchNumber($product, $batch->batch_number, $warehouse, $variantId ?? ($batch->variant_id ?? null)) ?? $product->cost_price ?? 0);

            $allocations[] = [
                'batch_id' => $batch->id,
                'batch_number' => $batch->batch_number,
                'available_quantity' => $availableInBatch,
                'allocated_quantity' => $take,
                'unit_cost' => $batchCost,
                'unit_price' => $batchPrice > 0 ? (float) $batchPrice : null,
                'expiry_date' => $batch->expiry_date ? $batch->expiry_date->format('Y-m-d') : null,
                'has_serial_tracking' => $hasSerialTracking,
                'serials' => $batchSerials,
                'serial_imei' => implode(', ', $batchSerials),
            ];
            $remaining -= $take;
        }

        return response()->json([
            'success' => true,
            'data' => [
                'batch_numbers' => $batchNumbers,
                'allocations' => $allocations,
                'total_allocated' => $quantity - $remaining,
                'unallocated' => max(0, $remaining),
                'has_serial_tracking' => $hasSerialTracking,
            ],
        ]);
    }

    /**
     * Lookup product by serial/IMEI, batch number, barcode or SKU (add-products popup / scanner).
     * A serial resolves to one exact unit; a batch resolves to the next unit out of that batch
     * following the product's FIFO/LIFO inventory method.
     */
    public function lookupProductByCode(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:255',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            // Set when the user picked a product from the batch-ambiguity dropdown.
            'product_id' => 'nullable|exists:products,id',
        ]);

        $code = trim((string) $validated['code']);
        if ($code === '') {
            return response()->json(['success' => false, 'message' => 'Code is required'], 400);
        }

        $warehouseId = $validated['warehouse_id'] ?? null;
        $warehouse = $warehouseId ? Warehouse::query()->find($warehouseId) : null;
        $productId = isset($validated['product_id']) ? (int) $validated['product_id'] : null;

        $result = $this->productCodeLookupService->resolve($code, $warehouse, $productId);

        if ($result['status'] === 'ambiguous_batch') {
            return response()->json([
                'success' => false,
                'status' => 'ambiguous_batch',
                'message' => 'This batch number exists on more than one product. Select the product to add.',
                'data' => [
                    'batch_number' => $result['batch_number'],
                    'candidates' => $result['candidates'],
                ],
            ], 409);
        }

        if ($result['status'] === 'error') {
            return response()->json(['success' => false, 'message' => $result['message']], 422);
        }

        if ($result['status'] !== 'found') {
            return response()->json([
                'success' => false,
                'message' => 'No product found for this serial/IMEI, batch, barcode or SKU',
            ], 404);
        }

        return $this->formatProductLookupResponse(
            $result['product'],
            $warehouse,
            $result['serial_imei'] ?? null,
            $result['batch_number'] ?? null,
            $result['match_type'] ?? null
        );
    }

    /**
     * @param  string|null  $serialImei  Pre-filled when the code resolved to one exact unit
     * @param  string|null  $batchNumber  Batch the unit came from, when the code was a batch number
     * @param  string|null  $matchType  One of serial|batch|barcode|sku
     */
    private function formatProductLookupResponse(
        Product $product,
        ?Warehouse $warehouse,
        ?string $serialImei = null,
        ?string $batchNumber = null,
        ?string $matchType = null
    ) {
        $hasSerialTrackingIds = ProductSerial::query()->where('product_id', $product->id)->select('product_id')->distinct()->pluck('product_id')->all();
        $hasSerialTracking = in_array($product->id, $hasSerialTrackingIds);
        $availableCounts = ProductSerial::query()->where('product_id', $product->id)
            ->where('status', ProductSerial::STATUS_AVAILABLE)
            ->when($warehouse, function ($q) use ($warehouse) {
                $q->where(function ($q2) use ($warehouse) {
                    $q2->where('warehouse_id', $warehouse->id)->orWhereNull('warehouse_id');
                });
            })
            ->count();

        $isVariable = (bool) $product->is_variable;
        $variants = $isVariable ? $product->variantsForOrderForms($warehouse) : [];
        $currentStock = $isVariable
            ? array_sum(array_map(fn ($v) => (float) ($v['stock_quantity'] ?? 0), $variants))
            : ($warehouse ? $this->stockService->getCurrentStock($product, $warehouse) : (float) $product->stock_quantity);

        $pricing = app(BatchPricingService::class);
        // A scanned serial settles the variant too, so the caller can build the right line.
        $matchedVariantId = $pricing->variantIdForSerialNumber($product, $serialImei);

        if ($serialImei) {
            $batchPricing = $pricing->priceForSerialNumber($product, $serialImei, $warehouse, 1, $matchedVariantId);
            $batchCost = $pricing->costForSerialNumber($product, $serialImei);
        } elseif ($batchNumber) {
            $batchPricing = $pricing->priceForBatchNumber($product, $batchNumber, $warehouse, $matchedVariantId);
            $batchCost = $pricing->costForBatchNumber($product, $batchNumber, $warehouse, $matchedVariantId);
        } else {
            $batchPricing = $pricing->priceForProduct($product, $warehouse, 1, $matchedVariantId);
            $batchCost = null;
        }

        $resolvedCost = (float) ($batchCost ?? $product->cost_price ?? 0);

        $data = [
            'id' => $product->id,
            'product_id' => $product->id,
            'name' => $this->compositeStockService->bundleDisplayName($product),
            'sku' => $product->sku,
            'barcode' => $product->barcode,
            'custom_field' => $product->custom_field ?? '',
            'unit' => $product->unit ?? '',
            // Price the exact unit the scan resolved to: its serial's batch, the batch the
            // code named, or whichever batch the inventory method would sell next.
            'selling_price' => (float) $batchPricing,
            'cost_price' => $resolvedCost,
            'unit_cost' => $resolvedCost,
            'current_stock' => $currentStock,
            'has_serial_tracking' => $hasSerialTracking,
            'available_serial_count' => (int) $availableCounts,
            'is_variable' => $isVariable,
            'matched_variant_id' => $matchedVariantId,
            'is_composite' => $product->isComposite(),
            'base_product_name' => $product->name,
            'variants' => $variants,
            'match_type' => $matchType,
            'batch_number' => $batchNumber,
        ];
        if ($serialImei !== null && $serialImei !== '') {
            $data['serial_imei'] = $serialImei;
        }

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Store a newly created sales order.
     */
    public function store(Request $request)
    {
        return CreateSalesOrderAction::make()->asController($request);
    }

    /**
     * Generate unique order number.
     */
    protected function generateOrderNumber(): string
    {
        $prefix = 'SO-'.date('Ymd');
        $lastOrder = SalesOrder::query()->where('order_number', 'like', $prefix.'%')
            ->orderBy('id', 'desc')
            ->first();

        if ($lastOrder) {
            $parts = explode('-', $lastOrder->order_number);
            $lastNumber = isset($parts[2]) ? (int) $parts[2] : 0;
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $prefix.'-'.str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Calculate loyalty points earned.
     */
    protected function calculateLoyaltyPoints(SalesOrder $salesOrder): float
    {
        if (! $salesOrder->customer_id) {
            return 0;
        }

        $customerService = app(CustomerService::class);
        $points = $customerService->calculatePointsEarned($salesOrder->total_amount);

        // Update customer loyalty points
        $customer = $salesOrder->customer;
        $customer->increment('loyalty_points', $points);
        $customer->increment('total_orders');
        $customer->increment('total_spent', $salesOrder->total_amount);
        $customer->updateLoyaltyLevel();

        return $points;
    }

    /**
     * Void sales order.
     */
    public function void(Request $request, $id)
    {
        $salesOrder = SalesOrder::with(['items.product', 'warehouse'])->findOrFail($id);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
            'pin' => ['nullable', 'string', 'max:10'],
        ]);

        $dto = VoidSaleDto::fromArray($validated);
        $result = VoidSaleAction::make()->run($salesOrder, $dto);

        return VoidSaleAction::make()->htmlResponse($result);
    }

    /**
     * Suspend sales order.
     */
    public function suspend($id)
    {
        $salesOrder = SalesOrder::findOrFail($id);

        if (! in_array($salesOrder->status, [SalesOrder::STATUS_DRAFT, SalesOrder::STATUS_PENDING])) {
            return redirect()
                ->back()
                ->with('error', 'Can only suspend draft or pending sales orders');
        }

        $salesOrder->update([
            'status' => SalesOrder::STATUS_SUSPENDED,
            'suspended_at' => now(),
            'suspended_by' => auth()->id(),
        ]);

        return redirect()
            ->route('sales-orders.show', $salesOrder->id)
            ->with('success', 'Sales order suspended successfully!');
    }

    /**
     * Resume suspended sales order.
     */
    public function resume($id)
    {
        $salesOrder = SalesOrder::findOrFail($id);

        if ($salesOrder->status !== SalesOrder::STATUS_SUSPENDED) {
            return redirect()
                ->back()
                ->with('error', 'Can only resume suspended sales orders');
        }

        $salesOrder->update([
            'status' => SalesOrder::STATUS_PENDING,
            'suspended_at' => null,
            'suspended_by' => null,
        ]);

        return redirect()
            ->route('sales-orders.show', $salesOrder->id)
            ->with('success', 'Sales order resumed successfully!');
    }

    /**
     * Start processing sales order.
     */
    public function startProcessing($id)
    {
        $salesOrder = SalesOrder::findOrFail($id);

        if (! in_array($salesOrder->status, [SalesOrder::STATUS_DRAFT, SalesOrder::STATUS_PENDING], true)) {
            return redirect()
                ->back()
                ->with('error', 'Only draft or pending sales orders can be moved to processing.');
        }

        $salesOrder->update([
            'status' => SalesOrder::STATUS_PROCESSING,
        ]);

        return redirect()
            ->route('sales-orders.show', $salesOrder->id)
            ->with('success', "Sales order #{$salesOrder->order_number} is now in processing.");
    }

    /**
     * Complete sales order (process stock out).
     */
    public function complete($id)
    {
        $salesOrder = SalesOrder::with(['items.product', 'warehouse', 'customer'])->findOrFail($id);

        if (! in_array($salesOrder->status, [SalesOrder::STATUS_DRAFT, SalesOrder::STATUS_PENDING, SalesOrder::STATUS_CONFIRMED, SalesOrder::STATUS_PROCESSING])) {
            return redirect()
                ->back()
                ->with('error', 'Cannot complete sales order with status: '.$salesOrder->status);
        }

        try {
            app('db')->beginTransaction();

            $isReturnOrder = ! empty($salesOrder->return_sales_order_id);

            if ($isReturnOrder) {
                // Return order: receive stock back and re-add serials (reverse of a sale)
                foreach ($salesOrder->items as $item) {
                    if ($item->product->isComposite()) {
                        $this->compositeStockService->processStockIn($salesOrder, $item, $salesOrder->warehouse, 'Return');
                    } elseif ($item->product->track_inventory) {
                        $variant = $this->variantForSalesOrderItem($item, $item->product);
                        if ($variant) {
                            $this->stockService->incrementVariantStockForReturn($variant, $salesOrder->warehouse, $item->quantity);
                            $unitCost = (float) ($item->unit_cost ?? $variant->cost ?? $item->product->cost_price ?? 0);
                            if ($unitCost <= 0) {
                                $unitCost = (float) ($variant->cost ?? $item->product->cost_price ?? 0);
                            }
                            $item->update(['unit_cost' => $unitCost]);
                        } else {
                            $unitCost = (float) ($item->unit_cost ?? 0);
                            if ($unitCost <= 0) {
                                $unitCost = $this->getProductCost($item->product, $salesOrder->warehouse, $item->quantity);
                            }
                            $item->update(['unit_cost' => $unitCost]);
                            $this->stockService->recordTransaction(
                                $item->product,
                                $salesOrder->warehouse,
                                StockLedger::TYPE_IN,
                                $item->quantity,
                                $unitCost,
                                SalesOrder::class,
                                $salesOrder->id,
                                "Return: {$salesOrder->order_number}"
                            );
                        }
                    }
                    $serialImei = trim((string) ($item->serial_imei ?? ''));
                    if ($serialImei !== '' && ! $item->product->isComposite()) {
                        foreach (array_filter(array_map('trim', explode(',', $serialImei))) as $serialNumber) {
                            if ($serialNumber === '') {
                                continue;
                            }
                            ProductSerial::updateOrCreate(
                                [
                                    'tenant_id' => tenant('id'),
                                    'product_id' => $item->product_id,
                                    'serial_number' => $serialNumber,
                                ],
                                [
                                    'status' => ProductSerial::STATUS_AVAILABLE,
                                    'warehouse_id' => null,
                                    'sales_order_item_id' => null,
                                ]
                            );
                        }
                    }
                }
                if ($salesOrder->customer_id) {
                    $customer = $salesOrder->customer;
                    if ($salesOrder->loyalty_points_earned > 0) {
                        $customer->decrement('loyalty_points', $salesOrder->loyalty_points_earned);
                    }
                    if ($salesOrder->loyalty_points_used > 0) {
                        $customer->increment('loyalty_points', $salesOrder->loyalty_points_used);
                    }
                    $customer->decrement('total_spent', $salesOrder->total_amount);
                    $customer->decrement('total_orders', 1);
                    $customer->updateLoyaltyLevel();
                }
                // Record refund payment and reduce original order's paid amount
                $returnTotal = (float) $salesOrder->total_amount;
                if ($returnTotal > 0) {
                    Payment::query()->create([
                        'tenant_id' => tenant('id'),
                        'sales_order_id' => $salesOrder->id,
                        'payment_method' => Payment::METHOD_CASH,
                        'amount' => $returnTotal,
                        'status' => Payment::STATUS_REFUNDED,
                        'notes' => 'Refund for return order: '.$salesOrder->order_number,
                        'paid_at' => now(),
                        'processed_by' => auth()->id(),
                    ]);
                    $originalOrder = SalesOrder::query()->find($salesOrder->return_sales_order_id);
                    if ($originalOrder && $originalOrder->paid_amount > 0) {
                        $deduct = min($returnTotal, (float) $originalOrder->paid_amount);
                        $originalOrder->decrement('paid_amount', $deduct);
                    }
                }
            } else {
                // Normal sale: check stock, process stock out, remove serials, update customer
                foreach ($salesOrder->items as $item) {
                    if ($item->product->isComposite() || $item->product->track_inventory) {
                        $variantId = $item->variant_id ? (int) $item->variant_id : null;
                        $currentStock = $this->stockService->getAvailableQuantityForSale($item->product, $salesOrder->warehouse, $variantId);
                        if ($currentStock < $item->quantity) {
                            app('db')->rollBack();
                            $label = $variantId
                                ? 'this variant'
                                : $this->compositeStockService->bundleDisplayName($item->product);

                            return redirect()
                                ->back()
                                ->with('error', "Insufficient stock for {$label}. Available: {$currentStock}, Required: {$item->quantity}");
                        }
                    }
                }
                foreach ($salesOrder->items as $item) {
                    if ($item->product->isComposite()) {
                        try {
                            $this->compositeStockService->processStockOut($salesOrder, $item, $salesOrder->warehouse, 'Sale');
                        } catch (\RuntimeException $e) {
                            app('db')->rollBack();

                            return redirect()
                                ->back()
                                ->with('error', $e->getMessage());
                        }
                    } elseif ($item->product->track_inventory) {
                        $variant = $this->variantForSalesOrderItem($item, $item->product);
                        if ($variant) {
                            try {
                                $this->stockService->decrementVariantStockForSale($variant, $salesOrder->warehouse, $item->quantity);
                            } catch (\RuntimeException $e) {
                                app('db')->rollBack();

                                return redirect()
                                    ->back()
                                    ->with('error', $e->getMessage());
                            }
                            $unitCost = (float) ($variant->cost ?? $item->product->cost_price ?? 0);
                            $item->update([
                                'unit_cost' => $unitCost,
                                'batch_numbers' => null,
                            ]);
                        } else {
                            $unitCost = $this->getProductCost($item->product, $salesOrder->warehouse, $item->quantity);
                            $batchHolder = new \stdClass;
                            $batchHolder->consumedBatchNumbers = [];
                            $this->stockService->recordTransaction(
                                $item->product,
                                $salesOrder->warehouse,
                                StockLedger::TYPE_OUT,
                                $item->quantity,
                                $unitCost,
                                SalesOrder::class,
                                $salesOrder->id,
                                "Sale: {$salesOrder->order_number}",
                                null,
                                $batchHolder
                            );
                            $consumedBatchNumbers = $batchHolder->consumedBatchNumbers ?? [];
                            $item->update([
                                'unit_cost' => $unitCost,
                                'batch_numbers' => ! empty($consumedBatchNumbers) ? $consumedBatchNumbers : null,
                            ]);
                        }
                    }
                    $serialImei = trim((string) ($item->serial_imei ?? ''));
                    if ($serialImei !== '') {
                        $serials = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $serialImei))));
                        if (! empty($serials)) {
                            // Strict 300-chunk processing
                            $serialChunks = array_chunk($serials, 300);
                            foreach ($serialChunks as $chunk) {
                                ProductSerial::query()->where('product_id', $item->product_id)
                                    ->whereIn('serial_number', $chunk)
                                    ->where('status', ProductSerial::STATUS_AVAILABLE)
                                    ->where(function ($q) use ($salesOrder) {
                                        $q->where('warehouse_id', $salesOrder->warehouse_id)->orWhereNull('warehouse_id');
                                    })
                                    ->update([
                                        'status' => ProductSerial::STATUS_SOLD,
                                        'sales_order_item_id' => $item->id,
                                    ]);
                            }
                        }
                    }
                }

                // If this order has massive serials (>300), dispatch queue job for background assurance and lock session
                $orderTotalSerials = 0;
                foreach ($salesOrder->items as $orderItm) {
                    $rawSn = trim((string) ($orderItm->serial_imei ?? ''));
                    if ($rawSn !== '') {
                        $orderTotalSerials += count(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $rawSn))));
                    }
                }
                if ($orderTotalSerials > 300) {
                    $tenantId = (string) tenant('id');
                    $userId = auth()->id() ?: 0;
                    $lockKey = "tenant:{$tenantId}:sales_lock:user:{$userId}";
                    Cache::put($lockKey, [
                        'is_locked' => true,
                        'order_id' => $salesOrder->id,
                        'total' => $orderTotalSerials,
                        'processed' => 0,
                        'progress' => 0,
                        'updated_at' => now()->toIso8601String(),
                    ], 300);

                    ProcessSalesOrderFulfillmentJob::dispatch($salesOrder->id, $tenantId, $userId);
                }
                if ($salesOrder->customer_id) {
                    $customer = $salesOrder->customer;
                    if (! $salesOrder->loyalty_points_earned) {
                        $customerService = app(CustomerService::class);
                        $salesOrder->loyalty_points_earned = $customerService->calculatePointsEarned($salesOrder->total_amount);
                        $salesOrder->is_loyalty_eligible = true;
                    }
                    if ($salesOrder->is_loyalty_eligible && $salesOrder->loyalty_points_earned > 0) {
                        $customer->increment('loyalty_points', $salesOrder->loyalty_points_earned);
                    }
                    if ($salesOrder->loyalty_points_used > 0) {
                        $customer->decrement('loyalty_points', $salesOrder->loyalty_points_used);
                    }
                    $customer->increment('total_spent', $salesOrder->total_amount);
                    $customer->increment('total_orders', 1);
                    $customer->updateLoyaltyLevel();
                }

                // Auto-register product warranty for each sold item whose product has a warranty
                $startDate = Carbon::today();
                foreach ($salesOrder->items as $item) {
                    $product = $item->product;
                    $warrantyStr = trim((string) ($product->warranty ?? ''));
                    if ($warrantyStr === '') {
                        continue;
                    }
                    $endDate = $this->parseWarrantyEndDate($warrantyStr, $startDate);
                    ProductWarranty::query()->create([
                        'tenant_id' => tenant('id'),
                        'product_id' => $product->id,
                        'sales_order_id' => $salesOrder->id,
                        'sales_order_item_id' => $item->id,
                        'customer_id' => $salesOrder->customer_id,
                        'product_name' => $item->product_name ?? $product->name,
                        'warranty_type' => $warrantyStr,
                        'start_date' => $startDate,
                        'end_date' => $endDate,
                        'serial_imei' => $item->serial_imei,
                        'status' => $endDate->isPast() ? ProductWarranty::STATUS_EXPIRED : ProductWarranty::STATUS_ACTIVE,
                    ]);
                }
            }

            // Update sales order status
            $salesOrder->update([
                'status' => SalesOrder::STATUS_COMPLETED,
                'completed_at' => now(),
            ]);

            // Reload sales order to get updated payment info
            $salesOrder->refresh();

            // Create Payment record if payment_method and paid_amount exist but no Payment records yet
            // This ensures cash sales from sales-orders/create page (created as draft, then completed)
            // are tracked in cash register
            if (! empty($salesOrder->payment_method) && ($salesOrder->paid_amount ?? 0) > 0) {
                // Check if Payment records already exist for this order
                $existingPayments = Payment::query()->where('sales_order_id', $salesOrder->id)
                    ->where('status', Payment::STATUS_COMPLETED)
                    ->sum('amount') ?? 0;

                // If paid_amount is greater than existing payments total, create missing Payment record
                if (($salesOrder->paid_amount ?? 0) > $existingPayments) {
                    $paymentMethod = $salesOrder->payment_method;
                    $remainingAmount = $salesOrder->paid_amount - $existingPayments;

                    // Skip if payment_method is 'credit' (due sale - no payment record yet)
                    if ($paymentMethod !== 'credit' && $remainingAmount > 0) {
                        // Normalize payment method
                        $normalizedMethod = $paymentMethod === 'mixed' ? Payment::METHOD_CASH : $paymentMethod;
                        $bankId = $salesOrder->bank_id;
                        if (preg_match('/^bank_(\d+)$/', (string) $paymentMethod, $m)) {
                            $normalizedMethod = Payment::METHOD_BANK;
                            $bankId = (int) $m[1];
                        } elseif ($paymentMethod === 'bank') {
                            $normalizedMethod = Payment::METHOD_BANK;
                        }

                        // Ensure payment method is valid
                        $validMethods = [
                            Payment::METHOD_CASH,
                            Payment::METHOD_CARD,
                            Payment::METHOD_BKASH,
                            Payment::METHOD_NAGAD,
                            Payment::METHOD_ROCKET,
                            Payment::METHOD_SSLCOMMERZ,
                            Payment::METHOD_STORE_CREDIT,
                            Payment::METHOD_BANK,
                        ];

                        if (in_array($normalizedMethod, $validMethods)) {
                            try {
                                $paymentPayload = [
                                    'tenant_id' => tenant('id'),
                                    'sales_order_id' => $salesOrder->id,
                                    'payment_method' => $normalizedMethod,
                                    'amount' => $remainingAmount,
                                    'status' => Payment::STATUS_COMPLETED,
                                    'paid_at' => now(),
                                    'processed_by' => auth()->id(),
                                ];
                                if ($bankId) {
                                    $paymentPayload['bank_id'] = $bankId;
                                }
                                Payment::query()->create($paymentPayload);
                                \Log::info('Payment record created when completing sales order', [
                                    'sales_order_id' => $salesOrder->id,
                                    'order_number' => $salesOrder->order_number,
                                    'payment_method' => $normalizedMethod,
                                    'amount' => $remainingAmount,
                                ]);
                            } catch (\Exception $e) {
                                \Log::error('Failed to create payment record when completing order', [
                                    'sales_order_id' => $salesOrder->id,
                                    'payment_method' => $normalizedMethod,
                                    'amount' => $remainingAmount,
                                    'error' => $e->getMessage(),
                                ]);
                                // Continue even if payment record creation fails
                            }
                        }
                    }
                }
            }

            // Post to ledger accounts
            try {
                $salesOrder->postToLedger();
            } catch (\Exception $e) {
                \Log::error('Failed to post sales order to ledger', [
                    'sales_order_id' => $salesOrder->id,
                    'error' => $e->getMessage(),
                ]);
                // Continue even if ledger posting fails
            }

            app('db')->commit();

            return redirect()
                ->route('sales-orders.show', $salesOrder->id)
                ->with('success', 'Sales order completed successfully! Stock ledger entries created.');
        } catch (\Exception $e) {
            app('db')->rollBack();

            return redirect()
                ->back()
                ->with('error', 'Failed to complete sales order: '.$e->getMessage());
        }
    }

    /**
     * Get product cost based on inventory method.
     */
    protected function getProductCost(Product $product, Warehouse $warehouse, float $quantity): float
    {
        if ($quantity <= 0) {
            return (float) ($product->cost_price ?? 0);
        }
        $method = $product->inventory_method ?? 'fifo';
        switch ($method) {
            case 'lifo':
                $total = $this->stockService->calculateLIFOCost($product, $warehouse, $quantity);

                return $total > 0 ? $total / $quantity : (float) ($product->cost_price ?? 0);
            case 'average':
                return $this->stockService->calculateAverageCost($product, $warehouse);
            case 'fifo':
            default:
                $total = $this->stockService->calculateFIFOCost($product, $warehouse, $quantity);

                return $total > 0 ? $total / $quantity : (float) ($product->cost_price ?? 0);
        }
    }

    /**
     * Parse warranty string (e.g. "1 year", "2 years", "6 months") to end date from start.
     */
    protected function parseWarrantyEndDate(string $warrantyStr, Carbon $startDate): Carbon
    {
        if (preg_match('/(\d+)\s*year/i', $warrantyStr, $m)) {
            return $startDate->copy()->addYears((int) $m[1]);
        }
        if (preg_match('/(\d+)\s*month/i', $warrantyStr, $m)) {
            return $startDate->copy()->addMonths((int) $m[1]);
        }
        if (preg_match('/(\d+)\s*day/i', $warrantyStr, $m)) {
            return $startDate->copy()->addDays((int) $m[1]);
        }

        return $startDate->copy()->addYear();
    }

    /**
     * Make payment for a due sales order.
     */
    public function makePayment(Request $request, $id)
    {
        $order = SalesOrder::with('customer')->findOrFail($id);
        $dto = ProcessSalesPaymentDto::fromRequest($request);

        return ProcessSalesPaymentAction::make()->run($order, $dto);
    }

    /**
     * Refund a completed sales order (full or partial).
     */
    public function refund(Request $request, $id)
    {
        return ProcessSalesRefundAction::make()->asController($request);
    }

    /**
     * Check if there is an active background queue job running for the current user/session.
     */
    public function getProcessingStatus(Request $request)
    {
        $tenantId = (string) tenant('id');
        $userId = auth()->id() ?: 0;
        $lockKey = "tenant:{$tenantId}:sales_lock:user:{$userId}";

        $status = app('globalCache')->get($lockKey);

        // Self-healing: if lock is stale (older than 180s without heartbeat), auto-release
        if ($status && ! empty($status['updated_at'])) {
            try {
                $lastUpdated = Carbon::parse($status['updated_at']);
                if ($lastUpdated->diffInSeconds(now()) > 180) {
                    app('globalCache')->forget($lockKey);
                    $status = null;
                }
            } catch (\Throwable $e) {
                // ignore parse errors
            }
        }

        if (! $status || empty($status['is_locked'])) {
            return response()->json([
                'success' => true,
                'is_locked' => false,
                'progress' => 100,
                'message' => 'Ready for new sale',
            ]);
        }

        return response()->json([
            'success' => true,
            'is_locked' => true,
            'order_id' => $status['order_id'] ?? null,
            'total' => $status['total'] ?? 0,
            'processed' => $status['processed'] ?? 0,
            'progress' => $status['progress'] ?? 0,
            'message' => 'Processing order #'.($status['order_id'] ?? '').' ('.($status['processed'] ?? 0).'/'.($status['total'] ?? 0).')',
        ]);
    }

    /**
     * Fulfill pending backordered items for a sales order.
     */
    public function fulfillBackorder(Request $request, $id)
    {
        $salesOrder = SalesOrder::with(['items.product', 'warehouse'])->findOrFail($id);

        if (! $salesOrder->hasBackorders()) {
            return redirect()->route('sales-orders.show', $salesOrder->id)
                ->with('info', 'No pending backorders to fulfill for this order.');
        }

        $itemsInput = $request->input('fulfill_items', []);
        $quantities = null;
        if (! empty($itemsInput) && is_array($itemsInput)) {
            $quantities = [];
            foreach ($itemsInput as $itemId => $qty) {
                $quantities[(int) $itemId] = (float) $qty;
            }
        }

        $serialsInput = $request->input('fulfill_serials', []);
        $serials = null;
        if (! empty($serialsInput) && is_array($serialsInput)) {
            $serials = [];
            foreach ($serialsInput as $itemId => $itemSerials) {
                if (is_string($itemSerials)) {
                    $parsed = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $itemSerials))));
                } elseif (is_array($itemSerials)) {
                    $parsed = array_values(array_filter(array_map('trim', $itemSerials)));
                } else {
                    $parsed = [];
                }
                if (! empty($parsed)) {
                    $serials[(int) $itemId] = $parsed;
                }
            }
        }

        try {
            $action = app(FulfillSalesOrderBackorderAction::class);
            $action->run($salesOrder, $quantities, $serials);

            return redirect()->route('sales-orders.show', $salesOrder->id)
                ->with('success', 'Backorder items fulfilled and stock updated successfully.');
        } catch (ValidationException $e) {
            return redirect()->route('sales-orders.show', $salesOrder->id)
                ->withErrors($e->validator);
        } catch (\Throwable $e) {
            return redirect()->route('sales-orders.show', $salesOrder->id)
                ->with('error', $e->getMessage());
        }
    }
}
