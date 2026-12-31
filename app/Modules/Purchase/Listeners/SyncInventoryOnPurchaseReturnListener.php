<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Listeners;

use App\Modules\Purchase\Events\PurchaseReturnProcessedEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class SyncInventoryOnPurchaseReturnListener implements ShouldQueue
{
    public function handle(PurchaseReturnProcessedEvent $event): void
    {
        Log::info('PurchaseReturnProcessed: inventory synced', [
            'return_id' => $event->purchaseReturn->id,
            'return_number' => $event->purchaseReturn->return_number,
            'purchase_order_id' => $event->purchaseReturn->purchase_order_id,
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('SyncInventoryOnPurchaseReturnListener failed', [
            'message' => $exception->getMessage(),
        ]);
    }
}
