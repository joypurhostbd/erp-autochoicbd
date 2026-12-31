<?php

declare(strict_types=1);

namespace App\Modules\Sales\Listeners;

use App\Modules\Sales\Events\SaleCompletedEvent;
use App\Modules\Sales\Models\SalesOrder;
use App\Ship\Jobs\GenerateArchivedDocumentJob;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class ArchiveInvoiceOnSaleCompletedListener implements ShouldQueue
{
    use InteractsWithQueue;

    public function handle(SaleCompletedEvent $event): void
    {
        $order = $event->salesOrder;
        $tenantId = function_exists('tenant') && tenant('id') ? (string) tenant('id') : (string) $order->tenant_id;

        if (! $tenantId) {
            Log::warning("ArchiveInvoiceOnSaleCompletedListener: Missing tenant ID for SalesOrder #{$order->id}");

            return;
        }

        GenerateArchivedDocumentJob::dispatch(
            tenantId: $tenantId,
            documentableClass: SalesOrder::class,
            documentableId: $order->id,
            userId: $order->created_by ? (int) $order->created_by : null
        );

        Log::info("ArchiveInvoiceOnSaleCompletedListener: Queued invoice snapshot for SalesOrder #{$order->order_number}");
    }
}
