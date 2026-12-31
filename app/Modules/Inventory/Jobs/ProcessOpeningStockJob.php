<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Jobs;

use App\Modules\Inventory\Actions\ProcessOpeningStockAction;
use App\Modules\Inventory\Dtos\OpeningStockDto;
use App\Modules\Inventory\Dtos\OpeningStockItemDto;
use App\Modules\Inventory\Models\OpeningStockRun;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessOpeningStockJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 600;

    public function __construct(
        public int $runId,
        public string $tenantId
    ) {}

    public function handle(ProcessOpeningStockAction $action): void
    {
        $tenant = Tenant::find($this->tenantId);
        if (! $tenant) {
            Log::error("ProcessOpeningStockJob: Tenant {$this->tenantId} not found.");

            return;
        }

        tenancy()->initialize($tenant);

        $run = OpeningStockRun::find($this->runId);
        if (! $run) {
            Log::error("ProcessOpeningStockJob: OpeningStockRun {$this->runId} not found.");

            return;
        }

        if ($run->status === OpeningStockRun::STATUS_COMPLETED) {
            return;
        }

        try {
            $run->update(['status' => OpeningStockRun::STATUS_PROCESSING]);

            $payload = $run->payload;
            $items = array_map(function (array $item) {
                return OpeningStockItemDto::fromArray($item);
            }, $payload['items'] ?? []);

            $dto = new OpeningStockDto(
                warehouse_id: (int) $payload['warehouse_id'],
                transaction_date: (string) $payload['transaction_date'],
                items: $items,
                notes: $payload['notes'] ?? 'Initial Opening Stock Entry',
                user_id: isset($payload['user_id']) ? (int) $payload['user_id'] : $run->created_by,
            );

            $action->run($dto, $run);
        } catch (Throwable $e) {
            Log::error("ProcessOpeningStockJob failed for run {$this->runId}: ".$e->getMessage(), [
                'exception' => $e,
            ]);

            $run->update([
                'status' => OpeningStockRun::STATUS_FAILED,
                'error_message' => $e->getMessage(),
            ]);
        }
    }
}
