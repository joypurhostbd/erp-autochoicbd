<?php

namespace App\Modules\Sales\UI\API\Controllers;

use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Services\CustomerService;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\BatchPricingService;
use App\Modules\Inventory\Services\BatchService;
use App\Modules\Inventory\Services\CompositeStockService;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductSerial;
use App\Modules\Product\Models\ProductVariant;
use App\Modules\Product\Services\ProductCodeLookupService;
use App\Modules\Sales\Actions\PosCheckoutAction;
use App\Modules\Sales\Models\Coupon;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\SuperAdmin\Services\ResourceLimitService;
use App\Ship\Http\Controllers\BaseController;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class POSController extends BaseController
{
    protected $stockService;

    protected $batchService;

    protected ResourceLimitService $resourceLimitService;

    protected CompositeStockService $compositeStockService;

    protected ProductCodeLookupService $productCodeLookupService;

    protected BatchPricingService $batchPricingService;

    public function __construct(
        StockService $stockService,
        BatchService $batchService,
        ResourceLimitService $resourceLimitService,
        CompositeStockService $compositeStockService,
        ProductCodeLookupService $productCodeLookupService,
        BatchPricingService $batchPricingService
    ) {
        $this->stockService = $stockService;
        $this->batchService = $batchService;
        $this->resourceLimitService = $resourceLimitService;
        $this->compositeStockService = $compositeStockService;
        $this->productCodeLookupService = $productCodeLookupService;
        $this->batchPricingService = $batchPricingService;
    }

    public function quickCheckout(Request $request)
    {
        return PosCheckoutAction::make()->asController($request);
    }

    /**
     * Summary of createOrderItems
     *
     * @param  mixed  $salesOrder
     */
    private function createOrderItems(SalesOrder $salesOrder, array $data): void
    {
        if (empty($data)) {
            return;
        }

        $orderWarehouse = ! empty($data['warehouse_id']) ? Warehouse::query()->find($data['warehouse_id']) : null;

        foreach ($data['items'] as $itemData) {
            $product = Product::findOrFail($itemData['product_id']);

            // Check if this is a free item
            $isFreeItem = $itemData['is_free_item'] ?? false;

            // Handle variants
            $variant = null;
            $productName = $this->compositeStockService->bundleDisplayName($product);
            $productSku = $product->sku;

            // Get price based on customer group and quantity (0 for free items)
            $customer = $data['customer_id'] ? Customer::query()->find($data['customer_id']) : null;
            $customerGroup = $customer->customer_group ?? 'retail';

            $itemSerialImei = $itemData['serial_imei'] ?? null;

            // Resolve the variant before pricing, not after. A scanned serial names its own
            // variant, which is more trustworthy than whichever one the cashier picked, so it
            // wins when the cart did not specify one.
            if ($product->is_variable) {
                $variantId = $itemData['variant_id']
                    ?? $this->batchPricingService->variantIdForSerialNumber($product, $itemSerialImei);
                $variant = $variantId ? ProductVariant::query()->find($variantId) : null;

                if ($variant) {
                    $productName = $variant->name ?: $product->name;
                    $productSku = $variant->sku ?: ($product->sku.'-'.$variant->id);
                }
            }

            // Free items have 0 price; composite bundles always use server-calculated price.
            // Otherwise the cashier's own price wins, and the server falls back to the price
            // of the batch these units came from rather than a single product-wide price.
            if ($isFreeItem) {
                $unitPrice = 0;
            } elseif ($product->isComposite()) {
                $unitPrice = $product->getPriceForCustomer($customerGroup, $itemData['quantity']);
            } else {
                $unitPrice = $itemData['unit_price'] ?? $this->batchPricingService->priceForCustomer(
                    $product,
                    $customerGroup,
                    $itemData['quantity'],
                    $orderWarehouse,
                    $itemSerialImei,
                    $variant?->id
                );
            }

            // COGS from the same batch that set the price, so margin is computed off one row.
            // Falls back to the variant's cost, then the product's, when the unit has no batch
            // (no batch tracking, or a serial created before batches were linked).
            $unitCost = $this->batchPricingService->costForSerialNumber($product, $itemSerialImei)
                ?? $variant?->cost
                ?? ($product->cost_price ?? 0);

            // Add free item indicator to product name if it's a free item
            $itemNotes = $itemData['notes'] ?? null;
            if ($isFreeItem) {
                $productName = $productName.' (FREE)';
            }

            $serialImeiValue = isset($itemData['serial_imei']) ? trim((string) $itemData['serial_imei']) : null;

            $orderItem = $salesOrder->items()->create([
                'tenant_id' => tenant('id'),
                'product_id' => $product->id,
                'variant_id' => $variant ? $variant->id : null,
                'product_name' => $productName,
                'product_sku' => $productSku,
                'quantity' => $itemData['quantity'],
                'unit_price' => $unitPrice,
                'unit_cost' => $unitCost,
                'notes' => $isFreeItem ? ($itemNotes ?: 'Free item') : $itemNotes,
                'serial_imei' => $serialImeiValue,
            ]);

            // When products with serial/IMEI are sold, remove those serials from the database
            // (so they are no longer available for sale; sale record is kept on sales_order_items.serial_imei)
            if (! $isFreeItem && $serialImeiValue !== null && $serialImeiValue !== '') {
                $serials = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $serialImeiValue))));
                if (! empty($serials)) {
                    $serialChunks = array_chunk($serials, 300);
                    foreach ($serialChunks as $chunk) {
                        ProductSerial::query()->where('product_id', $product->id)
                            ->whereIn('serial_number', $chunk)
                            ->where('status', ProductSerial::STATUS_AVAILABLE)
                            ->where(function ($q) use ($data) {
                                $q->where('warehouse_id', $data['warehouse_id'])->orWhereNull('warehouse_id');
                            })
                            ->update([
                                'status' => ProductSerial::STATUS_SOLD,
                                'sales_order_item_id' => $orderItem->id,
                            ]);
                    }
                }
            }
        }
    }

    /**
     * Summary of loyaltyPointsUsed
     *
     * @return JsonResponse|void
     */
    private function loyaltyPointsUsed(SalesOrder $salesOrder, array $data)
    {
        // Validate and apply loyalty points if used
        $loyaltyPointsUsed = $data['loyalty_points_used'] ?? 0;
        if ($loyaltyPointsUsed > 0 && $data['customer_id']) {
            $customer = Customer::query()->find($data['customer_id']);
            if ($customer) {
                $customerService = app(CustomerService::class);
                $validation = $customerService->validatePointsRedemption(
                    $customer,
                    $loyaltyPointsUsed,
                    $salesOrder->total_amount
                );

                if (! $validation['valid']) {
                    return $this->sendError(
                        implode(', ', $validation['errors']),
                        [],
                        400
                    );
                }
            }
        }

        // Apply coupon if provided (must succeed or checkout fails — keeps due amount in sync with discounted total)
        if ($data['coupon_code'] ?? null) {
            $coupon = Coupon::query()->where('code', $data['coupon_code'])->first();
            if (! $coupon) {
                return $this->sendError('Coupon not found', [], 400);
            }

            $customer = $data['customer_id'] ? Customer::query()->find($data['customer_id']) : null;
            $salesOrder->load('items.product');
            $validation = $coupon->validateForOrder($salesOrder, $customer, $salesOrder->id);

            if (! $validation['valid']) {
                return $this->sendError(
                    $validation['message'] ?? 'This coupon cannot be applied to this order.',
                    [],
                    400
                );
            }

            $salesOrder->coupon_id = $coupon->id;
            $salesOrder->coupon_code = $coupon->code;
            $salesOrder->coupon_discount = $coupon->calculateDiscount($salesOrder);
            $salesOrder->calculateTotals();
            $coupon->incrementUsage();
        }
    }

    /**
     * Get customer wallet info (store credit + due amount + points) for POS.
     */
    public function getCustomerWallet(Request $request, $customerId)
    {
        $customer = Customer::findOrFail($customerId);
        $customerService = app(CustomerService::class);

        // Calculate actual loyalty points from completed orders
        $pointsEarned = (float) (SalesOrder::query()->where('customer_id', $customer->id)
            ->where('status', 'completed')
            ->where('is_loyalty_eligible', true)
            ->sum('loyalty_points_earned') ?? 0);

        $pointsUsed = (float) (SalesOrder::query()->where('customer_id', $customer->id)
            ->where('status', 'completed')
            ->sum('loyalty_points_used') ?? 0);

        $actualLoyaltyPoints = max(0, $pointsEarned - $pointsUsed);

        // Get wallet summary with actual loyalty points
        $walletSummary = $customerService->getCustomerWalletSummary($customer);

        // Override with actual calculated points
        $actualPointsValue = $customerService->calculateAmountFromPoints($actualLoyaltyPoints);
        $walletSummary['loyalty_points'] = $actualLoyaltyPoints;
        $walletSummary['points_value'] = $actualPointsValue;
        $walletSummary['total_available'] = $walletSummary['wallet_balance'] + $actualPointsValue;

        $storeCreditBalance = (float) $customer->store_credit_balance;

        return $this->sendResponse([
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'store_credit_balance' => $storeCreditBalance,
            'formatted_store_credit' => number_format($storeCreditBalance, 2),
            'refund_owed' => $walletSummary['refund_owed'] ?? 0,
            'formatted_refund_owed' => number_format($walletSummary['refund_owed'] ?? 0, 2),
            'total_due' => $walletSummary['total_due'],
            'formatted_due' => number_format($walletSummary['total_due'], 2),
            'wallet_balance' => $walletSummary['wallet_balance'],
            'formatted_wallet' => number_format($walletSummary['wallet_balance'], 2),
            'loyalty_points' => $walletSummary['loyalty_points'],
            'points_value' => $walletSummary['points_value'],
            'formatted_points_value' => number_format($walletSummary['points_value'], 2),
            'total_available' => $walletSummary['total_available'],
            'formatted_total_available' => number_format($walletSummary['total_available'], 2),
            'max_wallet_payment' => $storeCreditBalance,
            'formatted_max_wallet_payment' => number_format($storeCreditBalance, 2),
        ], 'Customer wallet information retrieved successfully');
    }

    /**
     * Get product details for POS (with stock info and variants).
     */
    public function getProduct(Request $request, $id)
    {
        $validated = $request->validate([
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'customer_id' => 'nullable|exists:customers,id',
            'quantity' => 'nullable|numeric|min:0.01',
        ]);

        $product = Product::with([
            'category',
            'variants.attributeValues.attribute',
            'priceTiers',
            'compositeProduct.items.product',
            'compositeProduct.items.variant',
        ])->findOrFail($id);

        // Get customer if provided
        $customer = null;
        $customerGroup = null;
        if ($validated['customer_id'] ?? null) {
            $customer = Customer::query()->find($validated['customer_id']);
            $customerGroup = $customer->customer_group ?? 'retail';
        }

        $quantity = $validated['quantity'] ?? 1;
        $warehouseId = $validated['warehouse_id'] ?? null;
        $warehouse = null;
        $currentStock = null;
        $averageCost = null;

        if ($warehouseId) {
            $warehouse = Warehouse::query()->find($warehouseId);
            $currentStock = $this->stockService->getAvailableQuantityForSale($product, $warehouse);
            $averageCost = $product->isComposite()
                ? (float) ($product->cost_price ?? 0)
                : $this->stockService->getUnitCostForQuantity($product, $warehouse, 1);
        } else {
            $currentStock = $product->stock_quantity;
            $averageCost = (float) ($product->cost_price ?? 0);
        }

        // Get price based on customer group and quantity, priced off the batches that would
        // actually be sold when no customer tier overrides it.
        $price = $this->batchPricingService->priceForCustomer($product, $customerGroup, $quantity, $warehouse);
        $effectivePrice = $this->batchPricingService->priceForProduct($product, $warehouse, $quantity);

        $data = [
            'product' => $product,
            'selling_price' => $effectivePrice,
            'price' => [
                'default' => $effectivePrice,
                'calculated' => (float) $price,
                'customer_group' => $customerGroup,
                'quantity' => $quantity,
            ],
            'stock' => [
                'current' => $currentStock,
                'min_level' => $product->min_stock_level,
                'is_low_stock' => $currentStock <= $product->min_stock_level,
            ],
            'cost' => [
                'average' => $averageCost,
            ],
        ];

        // Include variants if it's a variable product
        if ($product->is_variable) {
            $variants = $product->variants()
                ->where('is_active', true)
                ->with(['attributeValues.attribute', 'warehouse'])
                ->orderBy('sort_order')
                ->get()
                ->map(function ($variant) use ($warehouseId, $product) {
                    $variantStock = $variant->stock_quantity;

                    // If warehouse is specified and variant has warehouse, use variant stock
                    if ($warehouseId && $variant->warehouse_id == $warehouseId) {
                        $variantStock = $variant->stock_quantity;
                    } elseif ($warehouseId && ! $variant->warehouse_id) {
                        $variantStock = $variant->stock_quantity;
                    } elseif ($warehouseId && $variant->warehouse_id) {
                        $variantStock = 0;
                    }

                    return [
                        'id' => $variant->id,
                        'name' => $variant->name ?: $variant->display_name,
                        'sku' => $variant->sku ?: ($product->sku.'-'.$variant->id),
                        'barcode' => $variant->barcode,
                        'price' => $variant->price,
                        'cost' => $variant->cost,
                        'stock_quantity' => $variantStock,
                        'warehouse_id' => $variant->warehouse_id,
                        'image' => tenant_storage_url($variant->image) ?? tenant_storage_url($product->image),
                        'attributes' => $variant->attributeValues->map(function ($value) {
                            return [
                                'attribute_id' => $value->attribute_id,
                                'attribute_name' => $value->attribute->name,
                                'value' => $value->value,
                                'display_value' => $value->display_value ?: $value->value,
                                'color_code' => $value->color_code,
                            ];
                        }),
                        'is_low_stock' => $variantStock <= ($product->min_stock_level ?? 0),
                    ];
                });

            $data['variants'] = $variants;
            $data['min_price'] = $variants->min('price');
            $data['max_price'] = $variants->max('price');
        }

        // Include composite items if it's a composite product
        if ($product->is_composite && $product->compositeProduct) {
            $compositeItems = $product->compositeProduct->items()
                ->with(['product', 'variant'])
                ->get()
                ->map(function ($item) use ($warehouseId, $warehouse) {
                    $itemStock = null;
                    if ($warehouseId && $warehouse) {
                        $itemStock = $this->stockService->getCurrentStock($item->product, $warehouse);
                    } else {
                        $itemStock = $item->product->stock_quantity;
                    }

                    return [
                        'id' => $item->id,
                        'product_id' => $item->product_id,
                        'product_name' => $item->product->name,
                        'variant_id' => $item->variant_id,
                        'variant_name' => $item->variant ? $item->variant->name : null,
                        'quantity' => $item->quantity,
                        'price_override' => $item->price_override,
                        'item_price' => $item->item_price,
                        'stock_quantity' => $itemStock,
                    ];
                });

            $data['composite_items'] = $compositeItems;
            $data['composite_price'] = $product->compositeProduct->final_price;
            $data['use_component_prices'] = $product->compositeProduct->use_component_prices;
        }

        return $this->sendResponse($data, 'Product details retrieved successfully');
    }

    /**
     * Search products for POS.
     */
    public function searchProducts(Request $request)
    {
        $validated = $request->validate([
            'search' => 'required|string|min:1',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'limit' => 'nullable|integer|min:1|max:50',
        ]);

        $limit = $validated['limit'] ?? 20;
        $search = $validated['search'];

        $termLower = mb_strtolower(trim($search));
        $prefix = "{$termLower}%";
        $contains = "%{$termLower}%";

        $products = Product::with(['category', 'brand', 'compositeProduct.items.product', 'compositeProduct.items.variant'])
            ->where('is_active', true)
            ->where(function ($q) {
                $q->where('is_composite', false)
                    ->orWhereHas('compositeProduct', fn ($c) => $c->where('is_active', true));
            })
            ->where(function ($q) use ($contains) {
                $q->whereRaw('LOWER(name) LIKE ?', [$contains])
                    ->orWhereRaw('LOWER(sku) LIKE ?', [$contains])
                    ->orWhereRaw('LOWER(barcode) LIKE ?', [$contains])
                    ->orWhereHas('compositeProduct', fn ($c) => $c->whereRaw('LOWER(name) LIKE ?', [$contains]));
            })
            ->orderByRaw('
                CASE 
                    WHEN LOWER(name) LIKE ? THEN 1
                    WHEN LOWER(sku) LIKE ? THEN 2
                    WHEN LOWER(barcode) LIKE ? THEN 3
                    WHEN LOWER(name) LIKE ? THEN 4
                    ELSE 5
                END ASC, name ASC
            ', [$prefix, $prefix, $prefix, $contains])
            ->limit($limit)
            ->get()
            ->map(function ($product) use ($validated) {
                $warehouseId = $validated['warehouse_id'] ?? null;
                $currentStock = null;
                $warehouse = null;

                if ($warehouseId) {
                    $warehouse = Warehouse::query()->find($warehouseId);
                    $currentStock = $this->stockService->getAvailableQuantityForSale($product, $warehouse);
                } else {
                    $currentStock = $product->stock_quantity;
                }

                return [
                    'id' => $product->id,
                    'name' => $this->compositeStockService->bundleDisplayName($product),
                    'sku' => $product->sku,
                    'barcode' => $product->barcode,
                    'serial_number' => $product->serial_number,
                    'custom_field' => $product->custom_field ?? '',
                    // Priced off the batch the product's inventory method would sell next, so
                    // the tile matches what the cart will charge.
                    'selling_price' => $this->batchPricingService->priceForProduct($product, $warehouse, 1),
                    'current_stock' => $currentStock,
                    'is_low_stock' => $currentStock <= $product->min_stock_level,
                    'category' => $product->category->name ?? null,
                    'brand' => $product->brand->name ?? null,
                    'is_composite' => $product->isComposite(),
                ];
            });

        return $this->sendResponse($products, 'Products retrieved successfully');
    }

    /**
     * Find product by serial/IMEI (for barcode scanner on POS).
     * Returns product info if the serial exists and is available in the given warehouse.
     */
    public function getProductBySerial(Request $request)
    {
        $validated = $request->validate([
            'serial' => 'required|string|max:255',
            'warehouse_id' => 'nullable|exists:warehouses,id',
        ]);

        $serial = trim((string) $validated['serial']);
        if ($serial === '') {
            return $this->sendError('Serial/IMEI is required', [], 400);
        }

        $warehouseId = $validated['warehouse_id'] ?? null;
        $query = ProductSerial::query()->where('serial_number', $serial)
            ->where('status', ProductSerial::STATUS_AVAILABLE);

        if ($warehouseId) {
            $query->where(function ($q) use ($warehouseId) {
                $q->where('warehouse_id', $warehouseId)->orWhereNull('warehouse_id');
            });
        }

        $productSerial = $query->with('product')->first();
        if (! $productSerial || ! $productSerial->product) {
            return $this->sendError('No product found for this serial/IMEI', [], 404);
        }

        $product = $productSerial->product;
        if (! $product->is_active) {
            return $this->sendError('Product is not active', [], 404);
        }

        $warehouse = $warehouseId ? Warehouse::query()->find($warehouseId) : null;
        $currentStock = $warehouse
            ? $this->stockService->getCurrentStock($product, $warehouse)
            : (float) $product->stock_quantity;

        $data = [
            'id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'barcode' => $product->barcode,
            // This serial is one exact unit, so its own batch sets the price — and for a
            // variable product it also names the variant being sold.
            'selling_price' => $this->batchPricingService->priceForSerial($productSerial, $product),
            'stock_quantity' => $currentStock,
            'variant_id' => $productSerial->variant_id ? (int) $productSerial->variant_id : null,
            'serial_number' => $productSerial->serial_number,
            'serial_imei' => $productSerial->serial_number,
        ];

        return $this->sendResponse($data, 'Product found by serial/IMEI');
    }

    /**
     * Find a product by any scanned/typed code: Serial/IMEI, batch number, barcode or SKU.
     *
     * A Serial/IMEI identifies one exact unit. A batch holds many units, so a batch match picks
     * the next unit out of that batch using the product's own FIFO/LIFO inventory method. When
     * the same batch number exists on several products the caller gets a candidate list to
     * choose from (re-send with product_id).
     */
    public function lookupByCode(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:255',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'product_id' => 'nullable|exists:products,id',
        ]);

        $code = trim((string) $validated['code']);
        if ($code === '') {
            return $this->sendError('A code is required', [], 400);
        }

        $warehouse = ! empty($validated['warehouse_id']) ? Warehouse::query()->find($validated['warehouse_id']) : null;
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
            return $this->sendError($result['message'], [], 422);
        }

        if ($result['status'] !== 'found') {
            return $this->sendError('No product found for this Serial/IMEI, batch, barcode or SKU', [], 404);
        }

        $product = $result['product'];
        // Same stock basis the POS product grid uses — a variable product carries its stock on
        // the variants, so the product-level figure would read 0 and block the sale.
        $currentStock = (float) $product->stock_quantity;
        if ($warehouse) {
            if ($product->isVariable()) {
                $currentStock = 0.0;
                foreach ($product->variants as $variant) {
                    $currentStock += (float) $this->stockService->getVariantQuantityAvailableAtWarehouse($variant, $warehouse);
                }
            } else {
                $currentStock = (float) $this->stockService->getAvailableQuantityForSale($product, $warehouse);
            }
        }

        // Price the unit that was actually matched. A scanned serial belongs to one batch, so
        // it is priced from that batch; a bare barcode/SKU has no batch yet and is priced by
        // the product's own FIFO/LIFO/Average rule. For a variable product the serial also
        // settles which variant it is, which the caller needs to build the cart line.
        $serialImei = $result['serial_imei'] ?? null;
        $matchedVariantId = $this->batchPricingService->variantIdForSerialNumber($product, $serialImei);
        $sellingPrice = $serialImei
            ? $this->batchPricingService->priceForSerialNumber($product, $serialImei, $warehouse, 1, $matchedVariantId)
            : $this->batchPricingService->priceForProduct($product, $warehouse, 1);

        return $this->sendResponse([
            'id' => $product->id,
            'name' => $this->compositeStockService->bundleDisplayName($product),
            'sku' => $product->sku,
            'barcode' => $product->barcode,
            'selling_price' => $sellingPrice,
            'stock_quantity' => $currentStock,
            'is_variable' => (bool) $product->is_variable,
            'variant_id' => $matchedVariantId,
            'match_type' => $result['match_type'],
            'batch_number' => $result['batch_number'] ?? null,
            'serial_number' => $serialImei,
            'serial_imei' => $serialImei,
        ], 'Product found');
    }

    /**
     * Get N available serial/IMEI numbers for a product (Serial / IMEI per unit).
     * Excludes serials already in cart so each unit gets a different serial.
     */
    public function getAvailableSerials(Request $request, $productId)
    {
        $validated = $request->validate([
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'limit' => 'nullable|integer|min:1|max:100000',
            'exclude' => 'nullable|string|max:100000',
        ]);

        $product = Product::query()->find($productId);
        if (! $product || ! $product->is_active) {
            return $this->sendError('Product not found or inactive', [], 404);
        }

        $limit = (int) ($validated['limit'] ?? 1);
        $limit = max(1, min(100000, $limit));
        $warehouseId = $validated['warehouse_id'] ?? null;
        $exclude = [];
        $rawExclude = $request->input('exclude');
        if (is_array($rawExclude)) {
            $exclude = array_values(array_filter(array_map('trim', $rawExclude)));
        } elseif (is_string($rawExclude) && trim($rawExclude) !== '') {
            $exclude = array_values(array_filter(array_map('trim', explode(',', $rawExclude))));
        }

        $query = ProductSerial::query()->where('product_id', $productId)
            ->where('status', ProductSerial::STATUS_AVAILABLE)
            ->orderBy('id');

        if ($warehouseId) {
            $query->where(function ($q) use ($warehouseId) {
                $q->where('warehouse_id', $warehouseId)->orWhereNull('warehouse_id');
            });
        }

        if (! empty($exclude)) {
            $query->whereNotIn('serial_number', $exclude);
        }

        $serials = $query->limit($limit)->pluck('serial_number')->all();

        return $this->sendResponse(['serials' => $serials], 'Available serials retrieved');
    }

    /**
     * Get batch numbers that would be consumed for a product in a warehouse (FIFO/LIFO).
     * Used by POS to show batch numbers in the cart when the item has no serial/IMEI.
     */
    public function getBatchesPreview(Request $request, $productId)
    {
        $validated = $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'quantity' => 'required|numeric|min:0.01',
        ]);

        $product = Product::query()->find($productId);
        if (! $product || ! $product->is_active) {
            return $this->sendError('Product not found or inactive', [], 404);
        }

        $warehouse = Warehouse::findOrFail($validated['warehouse_id']);
        $quantity = (float) $validated['quantity'];
        $method = strtolower($product->inventory_method ?? 'fifo');
        if ($method !== 'fifo' && $method !== 'lifo') {
            $method = 'fifo';
        }

        $batches = $this->batchService->getBatchesForConsumption($product, $warehouse, $method);
        $batchNumbers = [];
        $allocations = [];
        $remaining = $quantity;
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
            $allocations[] = [
                'batch_id' => $batch->id,
                'batch_number' => $batch->batch_number,
                'available_quantity' => $availableInBatch,
                'allocated_quantity' => $take,
                'unit_cost' => (float) ($batch->unit_cost ?? $product->cost_price ?? 0),
                'expiry_date' => $batch->expiry_date ? $batch->expiry_date->format('Y-m-d') : null,
            ];
            $remaining -= $take;
        }

        return $this->sendResponse([
            'batch_numbers' => $batchNumbers,
            'allocations' => $allocations,
            'total_allocated' => $quantity - $remaining,
            'unallocated' => max(0, $remaining),
        ], 'Batches preview retrieved');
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
}
