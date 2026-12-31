<?php

namespace App\Modules\Purchase\Jobs;

use App\Modules\Purchase\Models\PurchaseOrderReceiveRun;
use App\Modules\Purchase\Services\PurchaseOrderReceiveService;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessPurchaseOrderReceiveSerialChunkJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 600;

    public function __construct(
        public int $runId,
        public string $tenantId,
        public int $chunkIndex
    ) {}

    public function handle(PurchaseOrderReceiveService $service): void
    {
        $tenant = Tenant::find($this->tenantId);
        if (! $tenant) {
            return;
        }

        tenancy()->initialize($tenant);

        $run = PurchaseOrderReceiveRun::find($this->runId);
        if (! $run || $run->status === PurchaseOrderReceiveRun::STATUS_FAILED) {
            return;
        }

        $chunk = $service->resolveSerialChunkData($run, $this->chunkIndex);
        if ($chunk === null) {
            return;
        }

        try {
            $service->processSerialChunk($run, $chunk);
        } catch (\Throwable $e) {
            Log::error('PO receive serial chunk failed', [
                'run_id' => $this->runId,
                'chunk_index' => $this->chunkIndex,
                'error' => $e->getMessage(),
            ]);
            $run->markFailed($e->getMessage());
            throw $e;
        }

        $run->refresh();
        if ($run->status !== PurchaseOrderReceiveRun::STATUS_FAILED
            && $run->completed_chunks < $run->pending_chunks) {
            self::dispatch($run->id, $this->tenantId, $run->completed_chunks);
        }
    }
}
