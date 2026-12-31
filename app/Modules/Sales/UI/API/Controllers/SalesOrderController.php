<?php

namespace App\Modules\Sales\UI\API\Controllers;

use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Services\CustomerService;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\BatchPricingService;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductVariant;
use App\Modules\Sales\Models\Coupon;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderItem;
use App\Modules\Sales\Services\SalesOrderVoidService;
use App\Modules\Settings\Models\Setting;
use App\Ship\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class SalesOrderController extends BaseController
{
    protected $stockService;

    public function __construct(StockService $stockService)
    {
        $this->stockService = $stockService;
    }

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
     * Display a listing of sales orders.
     */
    public function index(Request $request)
    {
        $query = SalesOrder::with(['customer', 'warehouse', 'items.product', 'payments'])
            ->when($request->search, function ($q, $search) {
                return $q->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            })
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->customer_id, fn ($q, $id) => $q->where('customer_id', $id))
            ->when($request->warehouse_id, fn ($q, $id) => $q->where('warehouse_id', $id))
            ->when($request->order_type, fn ($q, $type) => $q->where('order_type', $type))
            ->when($request->date_from, fn ($q, $date) => $q->where('order_date', '>=', $date))
            ->when($request->date_to, fn ($q, $date) => $q->where('order_date', '<=', $date))
            ->orderBy('order_date', 'desc')
            ->orderBy('id', 'desc');

        if ($request->per_page) {
            $orders = $query->paginate($request->per_page);

            return $this->sendPaginatedResponse($orders, 'Sales orders retrieved successfully');
        }

        $orders = $query->limit(100)->get();

        return $this->sendResponse($orders, 'Sales orders retrieved successfully');
    }

    /**
     * Store a newly created sales order.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'order_type' => ['nullable', Rule::in(['pos', 'online', 'wholesale', 'retail'])],
            'order_date' => 'nullable|date',
            'discount_rate' => 'nullable|numeric|min:0|max:100',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'shipping_cost' => 'nullable|numeric|min:0',
            'loyalty_points_used' => 'nullable|numeric|min:0',
            'coupon_code' => 'nullable|string',
            'coupon_discount' => 'nullable|numeric|min:0',
            'salesperson' => 'nullable|string',
            'notes' => 'nullable|string',
            'customer_notes' => 'nullable|string',
            'is_loyalty_eligible' => 'boolean',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'nullable|numeric|min:0',
            'items.*.discount_rate' => 'nullable|numeric|min:0|max:100',
            'items.*.tax_rate' => 'nullable|numeric|min:0|max:100',
            'items.*.notes' => 'nullable|string',
        ]);

        return app('db')->transaction(function () use ($validated) {
            $items = $validated['items'];
            unset($validated['items']);

            $validated['status'] = SalesOrder::STATUS_DRAFT;
            $validated['order_type'] = $validated['order_type'] ?? Setting::getValue('default_order_type', 'retail');
            $validated['created_by'] = auth()->id();
            $validated['salesperson_id'] = auth()->id(); // Always set logged-in user as salesperson
            if (! isset($validated['tax_rate'])) {
                $validated['tax_rate'] = (float) Setting::getValue('default_tax_rate', 0);
            }

            $salesOrder = SalesOrder::query()->create($validated);

            // Create order items
            foreach ($items as $itemData) {
                $product = Product::findOrFail($itemData['product_id']);

                // Use the price of the batch that would actually be sold if none was provided,
                // rather than a single product-wide price that the latest purchase overwrote.
                $unitPrice = $itemData['unit_price']
                    ?? app(BatchPricingService::class)->priceForProduct($product, null, (float) $itemData['quantity']);

                // Create item
                $item = $salesOrder->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'quantity' => $itemData['quantity'],
                    'unit_price' => $unitPrice,
                    'unit_cost' => $product->cost_price ?? 0,
                    'discount_rate' => $itemData['discount_rate'] ?? 0,
                    'tax_rate' => $itemData['tax_rate'] ?? $validated['tax_rate'] ?? 0,
                    'notes' => $itemData['notes'] ?? null,
                ]);
            }

            // Calculate totals
            $salesOrder->calculateTotals();

            // Validate and apply coupon if provided (after items and totals exist)
            if (! empty($validated['coupon_code'])) {
                $coupon = Coupon::query()->where('code', $validated['coupon_code'])->first();
                if ($coupon) {
                    $customer = $validated['customer_id'] ? Customer::query()->find($validated['customer_id']) : null;
                    $validation = $coupon->validateForOrder($salesOrder, $customer);
                    if ($validation['valid']) {
                        $salesOrder->coupon_id = $coupon->id;
                        $salesOrder->coupon_code = $coupon->code;
                        $salesOrder->coupon_discount = $coupon->calculateDiscount($salesOrder);
                        $salesOrder->calculateTotals();
                        $coupon->incrementUsage();
                    }
                }
            }

            // Calculate loyalty points earned
            if ($validated['is_loyalty_eligible'] ?? true && $salesOrder->customer_id) {
                $salesOrder->loyalty_points_earned = $this->calculateLoyaltyPoints($salesOrder);
                $salesOrder->save();
            }

            return $this->sendResponse(
                $salesOrder->load(['customer', 'warehouse', 'items.product', 'payments']),
                'Sales order created successfully',
                201
            );
        });
    }

    /**
     * Display the specified sales order.
     */
    public function show($id)
    {
        $order = SalesOrder::with(['customer', 'warehouse', 'items.product', 'payments'])->findOrFail($id);

        return $this->sendResponse($order, 'Sales order retrieved successfully');
    }

    /**
     * Update the specified sales order.
     */
    public function update(Request $request, $id)
    {
        $salesOrder = SalesOrder::with('items')->findOrFail($id);

        // Only allow updates if status is draft
        if ($salesOrder->status !== SalesOrder::STATUS_DRAFT) {
            return $this->sendError('Cannot update sales order with status: '.$salesOrder->status, [], 403);
        }

        $validated = $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'discount_rate' => 'nullable|numeric|min:0|max:100',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'shipping_cost' => 'nullable|numeric|min:0',
            'loyalty_points_used' => 'nullable|numeric|min:0',
            'coupon_code' => 'nullable|string',
            'coupon_discount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'customer_notes' => 'nullable|string',
        ]);

        $salesOrder->update($validated);
        $salesOrder->calculateTotals();

        return $this->sendResponse(
            $salesOrder->load(['customer', 'warehouse', 'items.product', 'payments']),
            'Sales order updated successfully'
        );
    }

    /**
     * Complete sales order (process stock out).
     */
    public function complete(Request $request, $id)
    {
        $salesOrder = SalesOrder::with(['items.product', 'warehouse', 'customer'])->findOrFail($id);

        if (! in_array($salesOrder->status, [SalesOrder::STATUS_DRAFT, SalesOrder::STATUS_PENDING, SalesOrder::STATUS_CONFIRMED])) {
            return $this->sendError('Cannot complete sales order with status: '.$salesOrder->status, [], 403);
        }

        return app('db')->transaction(function () use ($salesOrder) {
            foreach ($salesOrder->items as $item) {
                if ($item->product->track_inventory) {
                    $variantId = $item->variant_id ? (int) $item->variant_id : null;
                    $currentStock = $this->stockService->getAvailableQuantityForSale($item->product, $salesOrder->warehouse, $variantId);

                    if ($currentStock < $item->quantity) {
                        $label = $variantId ? 'this variant' : $item->product->name;

                        return $this->sendError(
                            "Insufficient stock for {$label}. Available: {$currentStock}, Required: {$item->quantity}",
                            [],
                            400
                        );
                    }
                }
            }

            foreach ($salesOrder->items as $item) {
                if ($item->product->track_inventory) {
                    $variant = $this->variantForSalesOrderItem($item, $item->product);
                    if ($variant) {
                        try {
                            $this->stockService->decrementVariantStockForSale($variant, $salesOrder->warehouse, $item->quantity);
                        } catch (\RuntimeException $e) {
                            return $this->sendError($e->getMessage(), [], 400);
                        }
                        $unitCost = (float) ($variant->cost ?? $item->product->cost_price ?? 0);
                        $item->update(['unit_cost' => $unitCost, 'batch_numbers' => null]);
                    } else {
                        $unitCost = $this->getProductCost($item->product, $salesOrder->warehouse, $item->quantity);
                        $item->update(['unit_cost' => $unitCost]);

                        $this->stockService->recordTransaction(
                            $item->product,
                            $salesOrder->warehouse,
                            StockLedger::TYPE_OUT,
                            $item->quantity,
                            $unitCost,
                            SalesOrder::class,
                            $salesOrder->id,
                            "Sale: {$salesOrder->order_number}"
                        );
                    }
                }
            }

            // Update customer loyalty points and totals
            if ($salesOrder->customer_id) {
                $customer = $salesOrder->customer;

                // Add loyalty points earned
                if ($salesOrder->is_loyalty_eligible && $salesOrder->loyalty_points_earned > 0) {
                    $customer->increment('loyalty_points', $salesOrder->loyalty_points_earned);
                }

                // Deduct loyalty points used
                if ($salesOrder->loyalty_points_used > 0) {
                    $customer->decrement('loyalty_points', $salesOrder->loyalty_points_used);
                }

                // Update customer totals
                $customer->increment('total_spent', $salesOrder->total_amount);
                $customer->increment('total_orders', 1);
                $customer->updateLoyaltyLevel();
            }

            // Update sales order status
            $salesOrder->update([
                'status' => SalesOrder::STATUS_COMPLETED,
                'completed_at' => now(),
            ]);

            // Post to ledger accounts
            try {
                $salesOrder->postToLedger();
            } catch (\Exception $e) {
                Log::error('Failed to post sales order to ledger', [
                    'sales_order_id' => $salesOrder->id,
                    'error' => $e->getMessage(),
                ]);
                // Continue even if ledger posting fails
            }

            return $this->sendResponse(
                $salesOrder->load(['customer', 'warehouse', 'items.product', 'payments']),
                'Sales order completed successfully'
            );
        });
    }

    /**
     * Cancel sales order.
     */
    public function cancel($id)
    {
        $salesOrder = SalesOrder::findOrFail($id);

        if (in_array($salesOrder->status, [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_CANCELLED, SalesOrder::STATUS_REFUNDED])) {
            return $this->sendError('Cannot cancel sales order with status: '.$salesOrder->status, [], 403);
        }

        // Reverse ledger entries if posted
        if ($salesOrder->ledger_posted_at) {
            try {
                $salesOrder->reverseLedger();
            } catch (\Exception $e) {
                Log::error('Failed to reverse sales order ledger', [
                    'sales_order_id' => $salesOrder->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $salesOrder->update([
            'status' => SalesOrder::STATUS_CANCELLED,
        ]);

        return $this->sendResponse($salesOrder, 'Sales order cancelled successfully');
    }

    /**
     * Void sales order (with reason log).
     */
    public function void(Request $request, $id)
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:1000',
        ]);

        $salesOrder = SalesOrder::with(['items.product', 'warehouse'])->findOrFail($id);

        if (! in_array($salesOrder->status, [SalesOrder::STATUS_COMPLETED, SalesOrder::STATUS_PENDING, SalesOrder::STATUS_CONFIRMED, SalesOrder::STATUS_PROCESSING])) {
            return $this->sendError('Cannot void sales order with status: '.$salesOrder->status, [], 403);
        }

        return app('db')->transaction(function () use ($salesOrder, $validated) {
            app(SalesOrderVoidService::class)->void(
                $salesOrder,
                $validated['reason'],
                auth()->id()
            );

            return $this->sendResponse(
                $salesOrder->fresh()->load(['customer', 'warehouse', 'items.product', 'payments']),
                'Sales order voided successfully'
            );
        });
    }

    /**
     * Suspend sales order (save for later).
     */
    public function suspend(Request $request, $id)
    {
        $salesOrder = SalesOrder::findOrFail($id);

        if (! in_array($salesOrder->status, [SalesOrder::STATUS_DRAFT, SalesOrder::STATUS_PENDING])) {
            return $this->sendError('Can only suspend draft or pending sales orders', [], 403);
        }

        $salesOrder->update([
            'status' => SalesOrder::STATUS_SUSPENDED,
            'suspended_at' => now(),
            'suspended_by' => auth()->id(),
        ]);

        return $this->sendResponse($salesOrder, 'Sales order suspended successfully');
    }

    /**
     * Resume suspended sales order.
     */
    public function resume($id)
    {
        $salesOrder = SalesOrder::findOrFail($id);

        if ($salesOrder->status !== SalesOrder::STATUS_SUSPENDED) {
            return $this->sendError('Can only resume suspended sales orders', [], 403);
        }

        $salesOrder->update([
            'status' => SalesOrder::STATUS_PENDING,
            'suspended_at' => null,
            'suspended_by' => null,
        ]);

        return $this->sendResponse($salesOrder, 'Sales order resumed successfully');
    }

    /**
     * Remove the specified sales order.
     */
    public function destroy($id)
    {
        $salesOrder = SalesOrder::findOrFail($id);

        if ($salesOrder->status !== SalesOrder::STATUS_DRAFT) {
            return $this->sendError('Only draft sales orders can be deleted', [], 403);
        }

        $salesOrder->delete();

        return $this->sendResponse([], 'Sales order deleted successfully');
    }

    /**
     * Calculate loyalty points earned based on order total.
     */
    protected function calculateLoyaltyPoints(SalesOrder $salesOrder): float
    {
        $customerService = app(CustomerService::class);

        return $customerService->calculatePointsEarned($salesOrder->total_amount);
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
}
