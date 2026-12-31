<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Listeners;

use App\Modules\Inventory\Events\StockTransferredEvent;
use App\Ship\Services\IdempotencyService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

/**
 * Stock Transfer side-effect listener.
 *
 * Stock, ledger, batch and serial mutations are applied atomically inside the
 * transfer transaction; this listener only performs cross-boundary side effects
 * and must never re-apply stock. Guarded by the shared idempotency service so
 * queue retries never duplicate side effects.
 */
class SyncInventoryOnStockTransferredListener implements ShouldQueue
{
    public function __construct(
        protected IdempotencyService $idempotencyService,
    ) {}

    public function handle(StockTransferredEvent $event): void
    {
        $eventId = 'stock_transferred_listener_'.$event->reference;

        if (! $this->idempotencyService->tryProcess($eventId, StockTransferredEvent::class, 'StockTransfer', $event->reference)) {
            Log::info("Stock transfer {$event->reference} side effects already processed. Skipping duplicate.");

            return;
        }

        Log::info('Stock transfer completed', [
            'reference' => $event->reference,
            'from_warehouse_id' => $event->fromWarehouseId,
            'to_warehouse_id' => $event->toWarehouseId,
            'out_ledger_count' => count($event->outLedgers),
            'in_ledger_count' => count($event->inLedgers),
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('SyncInventoryOnStockTransferredListener failed', [
            'message' => $exception->getMessage(),
        ]);
    }
}
