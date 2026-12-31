<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Services\BatchService;
use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Sales\Contracts\SalesRepositoryInterface;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Auth;

class CancelSalesOrderAction extends Action
{
    public function __construct(
        protected SalesRepositoryInterface $salesRepository,
        protected InventoryRepositoryInterface $inventoryRepository,
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function run(SalesOrder $order, ?string $reason = null): SalesOrder
    {
        return $this->transaction(function () use ($order, $reason) {
            if ($order->status === SalesOrder::STATUS_CANCELLED || $order->status === SalesOrder::STATUS_VOIDED) {
                return $order;
            }

            // Restore stock if items exist
            $order->loadMissing(['items']);
            $tenantId = function_exists('tenant') ? tenant('id') : null;

            foreach ($order->items as $item) {
                $product = $this->productRepository->findById($item->product_id);
                if ($product && $product->track_inventory) {
                    $qty = (float) ($item->delivered_quantity ?? $item->quantity);
                    if ($qty <= 0) {
                        continue;
                    }
                    $costPrice = (float) ($product->cost_price ?? 0);
                    $newStock = (float) ($product->stock_quantity ?? 0) + $qty;

                    $this->inventoryRepository->recordStockMovement([
                        'tenant_id' => $tenantId,
                        'product_id' => $product->id,
                        'warehouse_id' => $order->warehouse_id,
                        'transaction_type' => StockLedger::TYPE_IN,
                        'reference_type' => SalesOrder::class,
                        'reference_id' => $order->id,
                        'quantity' => $qty,
                        'unit_cost' => $costPrice,
                        'total_cost' => $costPrice * $qty,
                        'balance_quantity' => $newStock,
                        'balance_cost' => $newStock * $costPrice,
                        'transaction_date' => now(),
                        'notes' => 'Cancelled Sale Order #'.$order->order_number.($reason ? ': '.$reason : ''),
                        'created_by' => Auth::id(),
                    ]);

                    $this->productRepository->update($product, ['stock_quantity' => $newStock]);

                    if ($order->warehouse && ($product->hasBatchTracking() || ! empty($item->batch_numbers))) {
                        $batchService = app(BatchService::class);
                        $cleanSerials = ! empty($item->serial_imei) ? array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', (string) $item->serial_imei)))) : null;
                        $batchNumbers = ! empty($item->batch_numbers) ? (array) $item->batch_numbers : null;
                        $batchService->restoreBatchStock(
                            $product,
                            $order->warehouse,
                            $qty,
                            null,
                            $batchNumbers,
                            $cleanSerials,
                            $item->variant_id
                        );
                    }
                }
            }

            foreach ($order->payments()->where('status', Payment::STATUS_COMPLETED)->get() as $payment) {
                $payment->update([
                    'status' => Payment::STATUS_CANCELLED,
                    'notes' => trim(($payment->notes ?? '').' | Cancelled upon order cancellation'.($reason ? ': '.$reason : '')),
                ]);
            }

            $this->salesRepository->updateOrder($order, [
                'status' => SalesOrder::STATUS_CANCELLED,
                'void_reason' => $reason,
                'voided_at' => now(),
                'voided_by' => Auth::id(),
            ]);

            return $order->fresh();
        });
    }

    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function htmlResponse($order = null)
    {
        return redirect()
            ->route('sales.show', $order)
            ->with('success', 'Sales Order cancelled successfully.');
    }

    public function jsonResponse($order = null, $status = 200)
    {
        return response()->json([
            'message' => 'Sales Order cancelled successfully.',
            'data' => $order,
        ]);
    }
}
