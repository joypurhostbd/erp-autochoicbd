<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\ProductSerial;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Services\SalesAccountingService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class FulfillSalesOrderBackorderAction extends Action
{
    public function __construct(
        protected InventoryRepositoryInterface $inventoryRepository,
        protected ProductRepositoryInterface $productRepository,
        protected SalesAccountingService $salesAccountingService,
    ) {}

    /**
     * Fulfill pending backorder quantities and serial numbers for a sales order.
     *
     * @param  array<int, float>|null  $quantitiesToFulfill  Keyed by sales_order_item_id => quantity to fulfill
     * @param  array<int, array<string>|string>|null  $serialsToFulfill  Keyed by sales_order_item_id => serials to fulfill
     *
     * @throws ValidationException|RuntimeException
     */
    public function run(
        SalesOrder $order,
        ?array $quantitiesToFulfill = null,
        ?array $serialsToFulfill = null
    ): SalesOrder {
        return DB::transaction(function () use ($order, $quantitiesToFulfill, $serialsToFulfill) {
            $order->loadMissing('items.product');
            $tenantId = function_exists('tenant') ? tenant('id') : ($order->tenant_id ?? null);
            $fulfilledSomething = false;
            $fulfilledLines = [];

            foreach ($order->items as $item) {
                $pendingBackorder = (float) ($item->backorder_quantity ?? 0);
                if ($pendingBackorder <= 0) {
                    continue;
                }

                $product = $this->productRepository->findById($item->product_id);
                if (! $product) {
                    throw new RuntimeException("Product not found for item #{$item->id}.");
                }

                // Extract provided serials if any
                $serialsProvided = [];
                if ($serialsToFulfill !== null && isset($serialsToFulfill[$item->id])) {
                    $rawSerials = $serialsToFulfill[$item->id];
                    if (is_string($rawSerials)) {
                        $serialsProvided = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $rawSerials))));
                    } elseif (is_array($rawSerials)) {
                        $serialsProvided = array_values(array_filter(array_map('trim', $rawSerials)));
                    }
                }

                // Determine quantity to fulfill for this line
                if (! empty($serialsProvided)) {
                    $fulfillQty = (float) count($serialsProvided);
                } elseif ($quantitiesToFulfill !== null) {
                    if (! isset($quantitiesToFulfill[$item->id])) {
                        continue;
                    }
                    $requestedQty = max(0.0, (float) $quantitiesToFulfill[$item->id]);
                    if ($requestedQty <= 0) {
                        continue;
                    }
                    $fulfillQty = min($requestedQty, $pendingBackorder);
                } else {
                    $fulfillQty = $pendingBackorder;
                }

                if ($fulfillQty <= 0) {
                    continue;
                }

                if ($fulfillQty > $pendingBackorder) {
                    throw ValidationException::withMessages([
                        "fulfill.{$item->id}" => "Cannot fulfill {$fulfillQty} units for '{$product->name}'. Only {$pendingBackorder} units are pending on backorder.",
                    ]);
                }

                // Handle Serial Tracking
                if ($product->has_serial_tracking) {
                    if (! empty($serialsProvided)) {
                        // Validate that each scanned/provided serial exists and is available in this warehouse
                        $availableDbSerials = ProductSerial::query()
                            ->where('product_id', $product->id)
                            ->where(function ($q) use ($order) {
                                $q->where('warehouse_id', $order->warehouse_id)->orWhereNull('warehouse_id');
                            })
                            ->where('status', ProductSerial::STATUS_AVAILABLE)
                            ->whereIn('serial_number', $serialsProvided)
                            ->pluck('serial_number')
                            ->all();

                        $missingSerials = array_values(array_diff($serialsProvided, $availableDbSerials));
                        if (! empty($missingSerials)) {
                            throw ValidationException::withMessages([
                                "fulfill_serials.{$item->id}" => "The following Serial/IMEI numbers for '{$product->name}' are invalid or not available in stock: ".implode(', ', $missingSerials),
                            ]);
                        }

                        $allocatedSerials = $serialsProvided;
                    } else {
                        // Auto-allocate available serials FIFO if not explicitly scanned
                        $allocatedSerials = ProductSerial::query()
                            ->where('product_id', $product->id)
                            ->where(function ($q) use ($order) {
                                $q->where('warehouse_id', $order->warehouse_id)->orWhereNull('warehouse_id');
                            })
                            ->where('status', ProductSerial::STATUS_AVAILABLE)
                            ->orderBy('id')
                            ->limit((int) $fulfillQty)
                            ->pluck('serial_number')
                            ->all();

                        if (count($allocatedSerials) < (int) $fulfillQty) {
                            $availCount = count($allocatedSerials);
                            throw ValidationException::withMessages([
                                "fulfill.{$item->id}" => "Insufficient Serial/IMEI units available in stock for '{$product->name}'. Available: {$availCount}, Requested: {$fulfillQty}.",
                            ]);
                        }
                    }

                    // Mark allocated serials as sold
                    ProductSerial::query()
                        ->where('product_id', $product->id)
                        ->whereIn('serial_number', $allocatedSerials)
                        ->update([
                            'status' => ProductSerial::STATUS_SOLD,
                            'sales_order_item_id' => $item->id,
                        ]);

                    // Append newly fulfilled serials to item's serial_imei
                    $currentSerials = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', (string) ($item->serial_imei ?? '')))));
                    $mergedSerials = array_values(array_unique(array_merge($currentSerials, $allocatedSerials)));
                    $item->serial_imei = implode(', ', $mergedSerials);
                }

                // Inventory ledger stock validation and reduction
                if ($product->track_inventory) {
                    $availableStock = max(0.0, (float) ($product->stock_quantity ?? 0));
                    if ($fulfillQty > $availableStock) {
                        throw ValidationException::withMessages([
                            "fulfill.{$item->id}" => "Insufficient stock to fulfill '{$product->name}'. Available: {$availableStock}, Requested: {$fulfillQty}.",
                        ]);
                    }

                    // Deduct fulfilled quantity from inventory ledger
                    $this->inventoryRepository->recordStockMovement([
                        'tenant_id' => $tenantId,
                        'product_id' => $product->id,
                        'warehouse_id' => $order->warehouse_id,
                        'transaction_type' => StockLedger::TYPE_OUT,
                        'reference_type' => SalesOrder::class,
                        'reference_id' => $order->id,
                        'quantity' => -$fulfillQty,
                        'unit_cost' => (float) ($item->unit_cost ?? $product->cost_price ?? 0),
                        'total_cost' => (float) ($item->unit_cost ?? $product->cost_price ?? 0) * $fulfillQty,
                        'transaction_date' => now(),
                        'notes' => "Backorder fulfillment for Order #{$order->order_number}",
                        'created_by' => Auth::id(),
                    ]);
                }

                $item->delivered_quantity = round((float) $item->delivered_quantity + $fulfillQty, 2);
                $item->backorder_quantity = max(0.0, round((float) $item->backorder_quantity - $fulfillQty, 2));
                $item->save();

                $fulfilledLines[] = [
                    'item_id' => $item->id,
                    'product_name' => $product->name,
                    'quantity' => $fulfillQty,
                    'unit_cost' => (float) ($item->unit_cost ?? $product->cost_price ?? 0),
                ];

                $fulfilledSomething = true;
            }

            if (! $fulfilledSomething && ($quantitiesToFulfill !== null || $serialsToFulfill !== null)) {
                throw ValidationException::withMessages([
                    'general' => 'No valid backorder quantities or serials were provided for fulfillment.',
                ]);
            }

            // Post backorder fulfillment COGS and Inventory entries to General Ledger
            if ($fulfilledSomething && ! empty($fulfilledLines)) {
                if ($order->ledger_posted_at) {
                    $this->salesAccountingService->postBackorderFulfillment($order, $fulfilledLines);
                } else {
                    $order->postToLedger();
                }
            }

            // Refresh items and update order fulfillment status
            $order->refresh();
            $order->load('items');

            $stillHasBackorders = $order->hasBackorders();
            $order->fulfillment_status = $stillHasBackorders ? SalesOrder::FULFILLMENT_PARTIAL : SalesOrder::FULFILLMENT_FULFILLED;
            $order->save();

            return $order;
        });
    }
}
