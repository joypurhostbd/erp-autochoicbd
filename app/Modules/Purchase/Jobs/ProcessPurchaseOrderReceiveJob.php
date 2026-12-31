<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Jobs;

use App\Modules\Purchase\Dtos\PurchaseReceiveDto;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\PurchaseOrderReceiveRun;
use App\Modules\Purchase\Services\PurchaseReceiveService;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessPurchaseOrderReceiveJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 1800;

    public function __construct(
        public int $runId,
        public string $tenantId
    ) {}

    public function handle(PurchaseReceiveService $service): void
    {
        @ini_set('memory_limit', '512M');

        if ($this->tenantId !== '') {
            $tenant = Tenant::find($this->tenantId);
            if ($tenant) {
                tenancy()->initialize($tenant);
            }
        }

        $run = PurchaseOrderReceiveRun::find($this->runId);
        if (! $run || $run->status === PurchaseOrderReceiveRun::STATUS_COMPLETED) {
            return;
        }

        $run->update(['status' => PurchaseOrderReceiveRun::STATUS_PROCESSING]);

        try {
            $po = PurchaseOrder::findOrFail($run->purchase_order_id);
            $dto = PurchaseReceiveDto::fromArray($run->payload ?? []);

            $service->executeReceiveWorkflow($po, $dto, null, $run);

            $run->update([
                'status' => PurchaseOrderReceiveRun::STATUS_COMPLETED,
                'processed_serial_units' => $run->total_serial_units,
                'error_message' => null,
            ]);
        } catch (\Throwable $e) {
            Log::error("ProcessPurchaseOrderReceiveJob failed for run #{$this->runId}", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            $run->markFailed($e->getMessage());
            throw $e;
        }
    }
}
