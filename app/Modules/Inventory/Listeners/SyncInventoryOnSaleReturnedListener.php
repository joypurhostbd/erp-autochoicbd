<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Listeners;

use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Services\BatchService;
use App\Modules\Sales\Events\SaleReturnedEvent;
use App\Modules\Sales\Models\SalesReturn;
use App\Modules\Sales\Models\SalesReturnItem;
use App\Ship\Services\IdempotencyService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

/**
 * Cross-module reconciliation for sales-return stock restoration.
 *
 * The authoritative stock restoration happens synchronously inside the QC
 * workflow (SalesReturnService::processQcAndDisposition) within the return
 * transaction. This listener is an idempotent safety net: it never double-posts
 * a stock movement (guarded by the stock-ledger reference check and the
 * processed_events idempotency store). It only heals a missed restoration if a
 * stock-posted return has no corresponding TYPE_IN ledger movement.
 */
class SyncInventoryOnSaleReturnedListener implements ShouldQueue
{
    public function __construct(
        protected InventoryRepositoryInterface $inventoryRepository,
        protected IdempotencyService $idempotencyService,
    ) {}

    public function handle(SaleReturnedEvent $event): void
    {
        $salesReturn = $event->salesReturn;

        if (! $salesReturn || $salesReturn->id === null) {
            Log::warning('SyncInventoryOnSaleReturnedListener: Sales return unavailable (likely rolled back). Skipping.');

            return;
        }

        // Stock is restored only when the return is marked stock-posted (QC stage).
        if (! (bool) $salesReturn->is_stock_posted) {
            return;
        }

        $salesReturn->loadMissing('items');

        foreach ($salesReturn->items as $item) {
            if ((float) $item->stock_posted_quantity <= 0) {
                continue;
            }

            if ((string) ($item->disposition ?? '') !== SalesReturnItem::DISPOSITION_RESTORE_TO_STOCK) {
                continue;
            }

            $eventId = "sale_returned_{$salesReturn->id}_item_{$item->id}";

            if (! $this->idempotencyService->tryProcess($eventId, SaleReturnedEvent::class, 'sales_return_item', (string) $item->id)) {
                continue;
            }

            // Primary guard: the stock ledger is the source of truth for movements.
            // A matching TYPE_IN movement means stock was already restored.
            $alreadyRestored = $this->inventoryRepository->stockMovementExists(
                $item->product_id,
                $salesReturn->id,
                SalesReturn::class,
                StockLedger::TYPE_IN
            );

            if ($alreadyRestored) {
                Log::info("Sales Return #{$salesReturn->return_number} item #{$item->id} stock already restored. Skipping duplicate.");

                continue;
            }

            $qty = (float) $item->stock_posted_quantity;

            $batchService = app(BatchService::class);
            $cleanSerials = ! empty($item->serial_imei) ? array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', (string) $item->serial_imei)))) : null;
            $batchNumbers = $item->salesOrderItem && ! empty($item->salesOrderItem->batch_numbers) ? (array) $item->salesOrderItem->batch_numbers : null;

            $restoredBatch = $batchService->restoreBatchStock(
                $item->product,
                $salesReturn->warehouse,
                $qty,
                $item->batch_id,
                $batchNumbers,
                $cleanSerials,
                $item->product_variant_id
            );
            $effectiveBatchId = $restoredBatch ? $restoredBatch->id : $item->batch_id;

            $this->inventoryRepository->recordStockMovement([
                'tenant_id' => $salesReturn->tenant_id,
                'product_id' => $item->product_id,
                'batch_id' => $effectiveBatchId,
                'warehouse_id' => $salesReturn->warehouse_id,
                'transaction_type' => StockLedger::TYPE_IN,
                'reference_type' => SalesReturn::class,
                'reference_id' => $salesReturn->id,
                'quantity' => $qty,
                'unit_cost' => (float) ($item->unit_cost ?? 0),
                'total_cost' => round($qty * (float) ($item->unit_cost ?? 0), 2),
                'transaction_date' => now()->toDateString(),
                'notes' => 'Sales Return #'.$salesReturn->return_number,
                'created_by' => $salesReturn->created_by,
            ]);

            Log::info("Sales Return #{$salesReturn->return_number} item #{$item->id} stock restored via listener reconciliation.");
        }
    }
}
