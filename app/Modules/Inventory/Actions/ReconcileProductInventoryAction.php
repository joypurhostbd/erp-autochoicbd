<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductSerial;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\DB;

class ReconcileProductInventoryAction extends Action
{
    /**
     * Reconcile stock, batches, and serials for a given product.
     *
     * @return array{
     *     product_id: int,
     *     product_name: string,
     *     product_stock: float,
     *     ledger_stock: float,
     *     batch_stock: float,
     *     available_serials: int,
     *     sold_serials: int,
     *     is_in_sync: bool,
     *     fixed: bool
     * }
     */
    public function run(Product|int $product, bool $fix = false): array
    {
        $productModel = $product instanceof Product ? $product : Product::findOrFail($product);

        $ledgerStock = (float) StockLedger::query()
            ->where('product_id', $productModel->id)
            ->sum('quantity');

        $batchStock = (float) Batch::query()
            ->where('product_id', $productModel->id)
            ->sum('quantity');

        $availableSerials = ProductSerial::query()
            ->where('product_id', $productModel->id)
            ->where('status', ProductSerial::STATUS_AVAILABLE)
            ->count();

        $soldSerials = ProductSerial::query()
            ->where('product_id', $productModel->id)
            ->where('status', ProductSerial::STATUS_SOLD)
            ->count();

        $hasSerialTracking = ProductSerial::query()
            ->where('product_id', $productModel->id)
            ->exists();

        $isInSync = (round((float) $productModel->stock_quantity, 4) === round($ledgerStock, 4))
            && (! Batch::where('product_id', $productModel->id)->exists() || round($batchStock, 4) === round($ledgerStock, 4))
            && (! $hasSerialTracking || $availableSerials === (int) round($ledgerStock));

        $wasFixed = false;

        if ($fix && ! $isInSync) {
            DB::transaction(function () use ($productModel, $ledgerStock, $hasSerialTracking) {
                // 1. Align product stock_quantity to ledger stock
                $productModel->update(['stock_quantity' => $ledgerStock]);

                // 2. Align latest active batch quantity to match ledger stock if batches are tracked
                $latestBatch = Batch::query()
                    ->where('product_id', $productModel->id)
                    ->orderBy('created_at', 'desc')
                    ->first();

                if ($latestBatch) {
                    $otherBatchesSum = (float) Batch::query()
                        ->where('product_id', $productModel->id)
                        ->where('id', '!=', $latestBatch->id)
                        ->sum('quantity');

                    $targetLatestBatchQty = max(0.0, $ledgerStock - $otherBatchesSum);
                    $latestBatch->update([
                        'quantity' => $targetLatestBatchQty,
                        'total_cost' => $targetLatestBatchQty * (float) $latestBatch->unit_cost,
                    ]);
                }

                // 3. Align available serials if serial tracking exists
                if ($hasSerialTracking) {
                    $currentAvailable = ProductSerial::query()
                        ->where('product_id', $productModel->id)
                        ->where('status', ProductSerial::STATUS_AVAILABLE)
                        ->orderBy('id', 'asc')
                        ->get();

                    $neededAvailable = (int) round($ledgerStock);

                    if ($currentAvailable->count() > $neededAvailable) {
                        $excessCount = $currentAvailable->count() - $neededAvailable;
                        $serialsToSell = $currentAvailable->take($excessCount)->pluck('id');
                        ProductSerial::query()
                            ->whereIn('id', $serialsToSell)
                            ->update(['status' => ProductSerial::STATUS_SOLD]);
                    }
                }
            });

            // Re-fetch after fix
            $productModel->refresh();
            $batchStock = (float) Batch::query()->where('product_id', $productModel->id)->sum('quantity');
            $availableSerials = ProductSerial::query()->where('product_id', $productModel->id)->where('status', ProductSerial::STATUS_AVAILABLE)->count();
            $soldSerials = ProductSerial::query()->where('product_id', $productModel->id)->where('status', ProductSerial::STATUS_SOLD)->count();
            $isInSync = true;
            $wasFixed = true;
        }

        return [
            'product_id' => $productModel->id,
            'product_name' => $productModel->name,
            'product_stock' => (float) $productModel->stock_quantity,
            'ledger_stock' => $ledgerStock,
            'batch_stock' => $batchStock,
            'available_serials' => $availableSerials,
            'sold_serials' => $soldSerials,
            'is_in_sync' => $isInSync,
            'fixed' => $wasFixed,
        ];
    }
}
