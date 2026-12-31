<?php

declare(strict_types=1);

namespace App\Ship\Jobs;

use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Services\InvoiceSnapshotService;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GenerateArchivedDocumentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 15;

    public function __construct(
        public readonly string $tenantId,
        public readonly string $documentableClass,
        public readonly int|string $documentableId,
        public readonly ?int $userId = null
    ) {
        $this->onQueue('documents');
    }

    public function handle(InvoiceSnapshotService $invoiceSnapshotService): void
    {
        $initializedHere = false;

        if (function_exists('tenancy') && (! tenancy()->initialized || tenant('id') !== $this->tenantId)) {
            $tenant = Tenant::find($this->tenantId);
            if (! $tenant) {
                Log::warning("GenerateArchivedDocumentJob: Tenant {$this->tenantId} not found.");

                return;
            }
            tenancy()->initialize($tenant);
            $initializedHere = true;
        }

        try {
            $model = $this->documentableClass::find($this->documentableId);
            if (! $model) {
                Log::warning("GenerateArchivedDocumentJob: Entity {$this->documentableClass} #{$this->documentableId} not found in tenant {$this->tenantId}.");

                return;
            }

            if ($model instanceof SalesOrder) {
                $invoiceSnapshotService->snapshotInvoice($model, $this->userId);
                Log::info("GenerateArchivedDocumentJob: Successfully generated archived invoice for SalesOrder #{$model->order_number}.");
            }
        } finally {
            if ($initializedHere && function_exists('tenancy')) {
                tenancy()->end();
            }
        }
    }
}
