<?php

declare(strict_types=1);

namespace App\Modules\Settings\Actions;

use App\Modules\Settings\Services\BackupRestoreService;
use App\Ship\Abstracts\Actions\Action;

class CreateBackupAction extends Action
{
    public function __construct(
        protected BackupRestoreService $backupService
    ) {}

    public function run(): string
    {
        return $this->transaction(function () {
            return $this->backupService->createBackup();
        });
    }

    public function htmlResponse($filePath = null)
    {
        return back()
            ->with('success', 'Backup created: '.basename($filePath));
    }

    public function jsonResponse($filePath = null, $status = 200)
    {
        return response()->json([
            'message' => 'Backup created successfully.',
            'file' => basename($filePath),
        ]);
    }
}
