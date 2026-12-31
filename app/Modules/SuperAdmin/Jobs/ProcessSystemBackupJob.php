<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Jobs;

use App\Modules\SuperAdmin\Dtos\BackupRequestDTO;
use App\Modules\SuperAdmin\Models\SystemBackup;
use App\Modules\SuperAdmin\Services\Backup\SystemBackupService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessSystemBackupJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600;

    public int $tries = 1;

    public function __construct(
        public readonly int $backupId,
        public readonly BackupRequestDTO $dto,
    ) {}

    public function handle(SystemBackupService $backupService): void
    {
        $backup = SystemBackup::find($this->backupId);
        if (! $backup) {
            Log::error("ProcessSystemBackupJob: SystemBackup record #{$this->backupId} not found.");

            return;
        }

        $backupService->executeBackup($backup, $this->dto);
    }

    public function failed(Throwable $exception): void
    {
        Log::error("ProcessSystemBackupJob failed for backup #{$this->backupId}: ".$exception->getMessage(), [
            'exception' => $exception,
        ]);

        $backup = SystemBackup::find($this->backupId);
        if ($backup && $backup->status !== 'completed') {
            $backup->update([
                'status' => 'failed',
                'error_message' => $exception->getMessage(),
                'current_step' => 'Worker failed: '.$exception->getMessage(),
            ]);
        }
    }
}
