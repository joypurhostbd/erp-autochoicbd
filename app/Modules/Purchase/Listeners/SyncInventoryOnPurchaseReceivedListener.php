<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Listeners;

use App\Modules\Purchase\Events\PurchaseReceivedEvent;
use App\Ship\Services\IdempotencyService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

/**
 * Purchase Receive side-effect listener.
 *
 * Stock, ledger, batch and serial mutations are applied atomically inside the
 * receive transaction; this listener performs cross-boundary side effects only
 * and must never re-apply stock (that would double-post inventory). Guarded by
 * the shared idempotency service so queue retries never duplicate side effects.
 */
class SyncInventoryOnPurchaseReceivedListener implements ShouldQueue
{
    public function __construct(
        protected IdempotencyService $idempotencyService,
    ) {}

    public function handle(PurchaseReceivedEvent $event): void
    {
        $po = $event->purchaseOrder;
        $eventId = "purchase_received_listener_{$po->id}";

        if (! $this->idempotencyService->tryProcess($eventId, PurchaseReceivedEvent::class, 'purchase_order', (string) $po->id)) {
            Log::info("Purchase Order #{$po->po_number} received side effects already processed. Skipping duplicate.");

            return;
        }

        Log::info('Purchase order received', [
            'purchase_order_id' => $po->id,
            'po_number' => $po->po_number,
            'status' => $po->status,
            'supplier_id' => $po->supplier_id,
            'warehouse_id' => $po->warehouse_id,
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('SyncInventoryOnPurchaseReceivedListener failed', [
            'message' => $exception->getMessage(),
        ]);
    }
}
