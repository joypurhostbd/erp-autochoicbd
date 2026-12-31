<?php

declare(strict_types=1);

namespace App\Modules\Sales\Services;

use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\ProductSerial;
use App\Modules\Product\Models\ProductVariant;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Settings\Models\Setting;
use Illuminate\Validation\ValidationException;

class SalesOrderProcessingService
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
        protected SalesOrderDiscountValidationService $discountValidationService,
        protected StockService $stockService,
    ) {}

    /**
     * Process line items, validating products, stock, pricing, and calculating subtotals.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array{
     *     itemsData: array<int, array<string, mixed>>,
     *     stockMovements: array<int, array<string, mixed>>,
     *     rawSubtotal: float,
     *     hasOrderBackorder: bool
     * }
     */
    public function processLineItems(
        array $items,
        ?int $warehouseId,
        string $orderType = 'retail',
        ?string $tenantId = null
    ): array {
        $itemsData = [];
        $stockMovements = [];
        $rawSubtotal = 0.0;
        $hasOrderBackorder = false;
        $allowBackorders = (bool) Setting::getValue('allow_backorders', false);
        $warehouse = ! empty($warehouseId) ? Warehouse::find($warehouseId) : null;

        foreach ($items as $index => $itemData) {
            $product = $this->productRepository->findById($itemData['product_id'] ?? null);
            if (! $product) {
                continue;
            }

            if (! $product->is_active) {
                throw ValidationException::withMessages([
                    "items.{$index}.product_id" => ["Product '{$product->name}' is archived/inactive and cannot be used for sales."],
                ]);
            }

            $variantId = ! empty($itemData['variant_id']) ? (int) $itemData['variant_id'] : null;
            $variant = null;
            if ($variantId && $product->is_variable) {
                $variant = ProductVariant::where('id', $variantId)->where('product_id', $product->id)->first();
            }

            $qty = (float) ($itemData['quantity'] ?? 1);
            $defaultPrice = $variant
                ? (($orderType === 'wholesale') ? $variant->getEffectiveWholesalePrice($product) : (float) $variant->price)
                : (float) $product->getPriceForOrderChannel($orderType);
            $unitPrice = isset($itemData['unit_price']) && $itemData['unit_price'] !== '' && $itemData['unit_price'] !== null
                ? (float) $itemData['unit_price']
                : $defaultPrice;
            $discountRate = max(0, (float) ($itemData['discount_rate'] ?? 0));
            $lineSubtotal = round($qty * $unitPrice, 2);
            $itemDiscount = round(($lineSubtotal * $discountRate) / 100, 2);
            $lineTotal = max(0, round($lineSubtotal - $itemDiscount, 2));
            $itemSerialImei = isset($itemData['serial_imei']) ? (string) $itemData['serial_imei'] : null;

            if ($itemSerialImei !== null && trim($itemSerialImei) !== '') {
                $enteredSerials = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $itemSerialImei))));
                if (! empty($enteredSerials)) {
                    $unavailableQuery = ProductSerial::query()
                        ->where('product_id', $product->id)
                        ->whereIn('serial_number', $enteredSerials)
                        ->where('status', '!=', ProductSerial::STATUS_AVAILABLE);

                    if (! empty($itemData['id'])) {
                        $unavailableQuery->where('sales_order_item_id', '!=', (int) $itemData['id']);
                    }

                    $unavailableSerials = $unavailableQuery->pluck('serial_number')->all();

                    if (! empty($unavailableSerials)) {
                        throw ValidationException::withMessages([
                            "items.{$index}.serial_imei" => 'The following serial(s) are already sold or unavailable: '.implode(', ', $unavailableSerials),
                        ]);
                    }
                }
            }
            $itemBatchNumber = isset($itemData['batch_number'])
                ? (string) $itemData['batch_number']
                : (isset($itemData['batch_numbers'][0]) ? (string) $itemData['batch_numbers'][0] : null);
            $costPrice = $this->discountValidationService->resolveUnitCost($product, $variant, $itemSerialImei, $itemBatchNumber);
            $productName = $variant ? ($variant->name ?: ($product->name.' — '.$variant->display_name)) : $product->name;
            $productSku = $variant ? ($variant->sku ?: ($product->sku.'-'.$variant->id)) : $product->sku;

            $deliveredQty = $qty;
            $backorderQty = 0.0;

            // Inventory stock validation check
            if ($product->track_inventory) {
                $currentStock = $warehouse
                    ? $this->stockService->getAvailableQuantityForSale($product, $warehouse, $variantId)
                    : ($variant ? (float) ($variant->stock_quantity ?? 0) : (float) ($product->stock_quantity ?? 0));
                $currentStock = max(0.0, (float) $currentStock);

                if ($qty > $currentStock) {
                    if (! $allowBackorders) {
                        throw ValidationException::withMessages([
                            "items.{$index}.quantity" => "Insufficient stock for '{$productName}'. Available: {$currentStock}, Required: {$qty}.",
                        ]);
                    }
                    $deliveredQty = min($qty, $currentStock);
                    $backorderQty = max(0.0, round($qty - $deliveredQty, 2));
                    $hasOrderBackorder = true;
                }
            }

            $rawSubtotal += $lineSubtotal;

            $itemsData[] = [
                'tenant_id' => $tenantId,
                'product_id' => $product->id,
                'variant_id' => $variantId,
                'product_name' => $productName,
                'product_sku' => $productSku,
                'quantity' => $qty,
                'delivered_quantity' => $deliveredQty,
                'backorder_quantity' => $backorderQty,
                'unit_price' => $unitPrice,
                'unit_cost' => $costPrice,
                'discount_rate' => $discountRate,
                'discount_amount' => $itemDiscount,
                'subtotal' => $lineSubtotal,
                'total_amount' => $lineTotal,
                'serial_imei' => $itemData['serial_imei'] ?? null,
                'batch_numbers' => ! empty($itemData['batch_numbers']) && is_array($itemData['batch_numbers'])
                    ? array_values(array_filter(array_map('strval', $itemData['batch_numbers'])))
                    : (! empty($itemData['batch_number'])
                        ? (str_contains((string) $itemData['batch_number'], ',')
                            ? array_values(array_filter(array_map('trim', explode(',', (string) $itemData['batch_number']))))
                            : [(string) $itemData['batch_number']])
                        : null),
            ];

            if ($product->track_inventory && $deliveredQty > 0) {
                $stockMovements[] = [
                    'product' => $product,
                    'qty' => $deliveredQty,
                    'cost' => $costPrice,
                ];
            }
        }

        return [
            'itemsData' => $itemsData,
            'stockMovements' => $stockMovements,
            'rawSubtotal' => $rawSubtotal,
            'hasOrderBackorder' => $hasOrderBackorder,
        ];
    }

    /**
     * Calculate order financials: discount, tax, shipping, round-off, due amount, and payment status.
     *
     * @param  array<string, mixed>  $inputs
     * @return array<string, mixed>
     */
    public function calculateFinancials(float $rawSubtotal, array $inputs): array
    {
        $discountType = in_array($inputs['discount_type'] ?? 'flat', ['flat', 'percentage'], true)
            ? $inputs['discount_type']
            : 'flat';
        $discountInput = max(0, (float) ($inputs['discount_amount'] ?? 0));
        $orderDiscountRate = 0.0;
        $orderDiscountAmount = 0.0;

        if ($discountType === 'percentage') {
            $orderDiscountRate = $discountInput;
            $orderDiscountAmount = round(($rawSubtotal * $orderDiscountRate) / 100, 2);
        } else {
            $discountType = 'flat';
            $orderDiscountAmount = $discountInput;
            $orderDiscountRate = $rawSubtotal > 0 ? round(($orderDiscountAmount / $rawSubtotal) * 100, 2) : 0.0;
        }

        $discountedSubtotal = max(0, $rawSubtotal - $orderDiscountAmount);
        $taxRate = (float) ($inputs['tax_rate'] ?? 0);
        $taxAmount = (float) ($inputs['tax_amount'] ?? 0);
        if ($taxRate > 0) {
            $taxAmount = round(($discountedSubtotal * $taxRate) / 100, 2);
        }
        $shippingCost = (float) ($inputs['shipping_cost'] ?? 0);
        $grossTotal = max(0, $discountedSubtotal + $taxAmount + $shippingCost);
        $breakdown = SalesOrder::resolveRoundOffBreakdown($grossTotal);
        $calculatedTotal = $breakdown['payable_total'];
        $roundOffAmount = $breakdown['round_off_amount'];

        $paid = (float) ($inputs['paid_amount'] ?? 0);
        $total = (float) ((isset($inputs['total_amount']) && (float) $inputs['total_amount'] > 0)
            ? $inputs['total_amount']
            : $calculatedTotal);
        $due = max(0, round($total - $paid, 2));

        $paymentStatus = 'pending';
        if ($due <= 0 && $total > 0 && $paid > 0) {
            $paymentStatus = 'paid';
        } elseif ($paid > 0) {
            $paymentStatus = 'partial';
        }

        return [
            'subtotal' => $rawSubtotal,
            'discount_type' => $discountType,
            'discount_rate' => $orderDiscountRate,
            'discount_amount' => $orderDiscountAmount,
            'tax_rate' => $taxRate,
            'tax_amount' => $taxAmount,
            'shipping_cost' => $shippingCost,
            'round_off_amount' => $roundOffAmount,
            'total_amount' => $total,
            'paid_amount' => $paid,
            'due_amount' => $due,
            'payment_status' => $paymentStatus,
        ];
    }

    /**
     * Auto-allocate available serial numbers if serial-tracked items have fewer serials than required quantity.
     */
    public function autoAllocateSerials(SalesOrder $order): void
    {
        foreach ($order->items as $item) {
            $serialImei = trim((string) ($item->serial_imei ?? ''));
            $serials = $serialImei !== ''
                ? array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $serialImei))))
                : [];

            $hasSerialTracking = ProductSerial::query()
                ->where('product_id', $item->product_id)
                ->exists();

            if ($hasSerialTracking) {
                // Keep only valid available serials for this order/item
                $validSerials = empty($serials) ? [] : ProductSerial::query()
                    ->where('product_id', $item->product_id)
                    ->whereIn('serial_number', $serials)
                    ->where(function ($q) use ($item) {
                        $q->where('status', ProductSerial::STATUS_AVAILABLE)
                            ->orWhere('sales_order_item_id', $item->id);
                    })
                    ->pluck('serial_number')
                    ->all();

                if (count($validSerials) < (int) $item->quantity) {
                    $needed = (int) $item->quantity - count($validSerials);
                    $autoSerials = ProductSerial::query()
                        ->where('product_id', $item->product_id)
                        ->where('status', ProductSerial::STATUS_AVAILABLE)
                        ->where(function ($q) use ($order) {
                            $q->where('warehouse_id', $order->warehouse_id)->orWhereNull('warehouse_id');
                        })
                        ->whereNotIn('serial_number', $validSerials)
                        ->orderBy('id')
                        ->limit($needed)
                        ->pluck('serial_number')
                        ->all();

                    if (! empty($autoSerials)) {
                        $validSerials = array_merge($validSerials, $autoSerials);
                    }
                }

                if ($validSerials !== $serials) {
                    $item->update(['serial_imei' => ! empty($validSerials) ? implode(', ', $validSerials) : null]);
                }
            }
        }
    }

    /**
     * Mark serials as sold when order is completed.
     */
    public function markSerialsAsSold(SalesOrder $order): int
    {
        $totalSerials = 0;
        foreach ($order->items as $item) {
            $serialImei = trim((string) ($item->serial_imei ?? ''));
            $serials = $serialImei !== ''
                ? array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $serialImei))))
                : [];

            if (! empty($serials)) {
                $totalSerials += count($serials);
                $chunks = array_chunk($serials, 300);
                foreach ($chunks as $chunk) {
                    ProductSerial::query()
                        ->where('product_id', $item->product_id)
                        ->whereIn('serial_number', $chunk)
                        ->where('status', ProductSerial::STATUS_AVAILABLE)
                        ->update([
                            'status' => ProductSerial::STATUS_SOLD,
                            'sales_order_item_id' => $item->id,
                        ]);
                }
            }
        }

        return $totalSerials;
    }
}
