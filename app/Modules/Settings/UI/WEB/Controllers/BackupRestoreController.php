<?php

declare(strict_types=1);

namespace App\Modules\Settings\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Settings\Services\BackupRestoreService;
use App\Modules\Settings\Services\ManagerPinService;
use App\Modules\Settings\Services\RemoteBackupStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupRestoreController extends Controller
{
    public function __construct(
        protected BackupRestoreService $backupRestoreService,
        protected RemoteBackupStorageService $remoteBackupStorageService,
        protected ManagerPinService $managerPinService
    ) {}

    /**
     * Display Disaster Recovery and Backup/Restore management console.
     */
    public function index()
    {
        $diagnostics = $this->backupRestoreService->getSystemDiagnostics();
        $remoteConfig = $this->remoteBackupStorageService->getRemoteConfig();
        $personalScriptCode = $this->remoteBackupStorageService->getPersonalDriveScriptCode();

        return view('settings.backup-restore.index', [
            'hideLayoutAlerts' => true,
            'diagnostics' => $diagnostics,
            'remoteConfig' => $remoteConfig,
            'personalScriptCode' => $personalScriptCode,
        ]);
    }

    /**
     * Download Full Disaster Recovery Archive (ZIP containing database.json, manifest.json, and all storage media).
     */
    public function downloadFull(): BinaryFileResponse
    {
        $zipPath = $this->backupRestoreService->createFullDisasterRecoveryArchive();
        $filename = basename($zipPath);

        return response()->download($zipPath, $filename, [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Download standalone database snapshot (JSON).
     */
    public function downloadDatabase(): StreamedResponse
    {
        $data = $this->backupRestoreService->exportData();
        $filename = 'database-backup-'.(tenant('id') ?? 'tenant').'-'.now()->format('Y-m-d-His').'.json';

        return response()->streamDownload(
            function () use ($data) {
                echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            },
            $filename,
            ['Content-Type' => 'application/json']
        );
    }

    /**
     * Download standalone media & storage files archive (ZIP).
     */
    public function downloadMedia(): BinaryFileResponse
    {
        $zipPath = $this->backupRestoreService->createMediaArchive();
        $filename = basename($zipPath);

        return response()->download($zipPath, $filename, [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Backward-compatible default download.
     */
    public function download(): StreamedResponse
    {
        return $this->downloadDatabase();
    }

    /**
     * Save remote storage configuration (Decommissioned in favor of SuperAdmin Governance).
     */
    public function saveRemoteConfig(Request $request)
    {
        return redirect()->route('settings.backup-restore')
            ->with('warning', 'Remote cloud storage configurations are centrally governed by Platform SuperAdmin for enterprise security and multi-tenant isolation.');
    }

    /**
     * 1-Click Redirect to Google OAuth consent screen (with auto-save for credentials).
     */
    public function redirectToGoogleDrive(Request $request)
    {
        return redirect()->route('settings.backup-restore')
            ->with('info', 'Google Drive integration is temporarily disabled. Please use S3 / Cloudflare R2, FTP, or SFTP for off-site backups.');
    }

    /**
     * Handle Google Drive OAuth callback.
     */
    public function handleGoogleDriveCallback(Request $request)
    {
        $code = (string) $request->input('code');
        $error = $request->input('error');

        if ($error) {
            return redirect()->route('settings.backup-restore')
                ->with('error', 'Google authentication canceled or denied: '.$error);
        }

        if (empty($code)) {
            return redirect()->route('settings.backup-restore')
                ->with('error', 'Google OAuth did not return an authorization code.');
        }

        try {
            $redirectUri = route('settings.backup-restore.gdrive.callback');
            $result = $this->remoteBackupStorageService->handleGoogleDriveCallback($code, $redirectUri);

            return redirect()->route('settings.backup-restore')
                ->with('success', "Google Drive connected successfully for {$result['email']}! 'MaccPro ERP Backups' folder is active.");
        } catch (\Throwable $e) {
            return redirect()->route('settings.backup-restore')
                ->with('error', 'Failed linking Google Drive: '.$e->getMessage());
        }
    }

    /**
     * Disconnect Google Drive account.
     */
    public function disconnectGoogleDrive()
    {
        $this->remoteBackupStorageService->disconnectGoogleDrive();

        return redirect()->route('settings.backup-restore')
            ->with('success', 'Google Drive account disconnected.');
    }

    /**
     * Test remote storage connection.
     */
    public function testRemoteConnection(Request $request): JsonResponse
    {
        $data = $request->all();
        $result = $this->remoteBackupStorageService->testConnection(! empty($data['provider']) ? $data : null);

        return response()->json($result);
    }

    /**
     * Immediately generate Full DR backup and sync to configured remote storage.
     */
    public function syncToRemote(Request $request)
    {
        try {
            $zipPath = $this->backupRestoreService->createFullDisasterRecoveryArchive();
            $filename = basename($zipPath);

            $result = $this->remoteBackupStorageService->uploadToRemote($zipPath, $filename);

            if ($result['success']) {
                return redirect()->route('settings.backup-restore')
                    ->with('success', $result['message'] ?? 'Backup successfully synchronized to remote cloud storage!');
            }

            return redirect()->route('settings.backup-restore')
                ->with('error', $result['message'] ?? 'Remote cloud upload failed.');
        } catch (\Throwable $e) {
            return redirect()->route('settings.backup-restore')
                ->with('error', 'Sync to remote storage failed: '.$e->getMessage());
        }
    }

    /**
     * Restore system (Decommissioned in favor of SuperAdmin Governance).
     */
    public function restore(Request $request)
    {
        return redirect()->route('settings.backup-restore')
            ->with('warning', 'Database restoration from snapshots is strictly governed by Platform SuperAdmin to prevent data loss and ensure audit compliance. Please contact Platform Support to request a restoration.');
    }
}
