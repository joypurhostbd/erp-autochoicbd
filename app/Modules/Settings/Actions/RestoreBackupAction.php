<?php

declare(strict_types=1);

namespace App\Modules\Settings\Actions;

use App\Modules\Settings\Services\BackupRestoreService;
use App\Ship\Abstracts\Actions\Action;
use RuntimeException;

class RestoreBackupAction extends Action
{
    public function __construct(
        protected BackupRestoreService $backupService
    ) {}

    public function run(string $filePath): bool
    {
        if (! file_exists($filePath)) {
            throw new RuntimeException('Backup file not found: '.basename($filePath));
        }

        return $this->transaction(function () use ($filePath) {
            return $this->backupService->restore($filePath);
        });
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'string'],
        ];
    }

    public function htmlResponse($data = null)
    {
        return redirect()
            ->route('settings.backup')
            ->with('success', 'Backup restored successfully.');
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json(['message' => 'Backup restored successfully.']);
    }
}
