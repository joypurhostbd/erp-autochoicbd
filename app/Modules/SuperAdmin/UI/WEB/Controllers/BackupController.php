<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SuperAdmin\Dtos\BackupRequestDTO;
use App\Modules\SuperAdmin\Jobs\ProcessSystemBackupJob;
use App\Modules\SuperAdmin\Models\BackupDestination;
use App\Modules\SuperAdmin\Models\SystemBackup;
use App\Modules\SuperAdmin\Models\SystemBackupSchedule;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Services\Backup\StorageDestinationManager;
use App\Modules\SuperAdmin\Services\Backup\SystemBackupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class BackupController extends Controller
{
    public function __construct(
        protected SystemBackupService $backupService,
        protected StorageDestinationManager $destinationManager,
    ) {}

    /**
     * Display the main backups dashboard.
     */
    public function index(Request $request)
    {
        // Ensure default local destination exists
        $this->destinationManager->ensureDefaultLocalDestination();

        $query = SystemBackup::query()->with(['tenant', 'creator']);

        // Filter by scope
        if ($request->filled('scope')) {
            $query->where('scope', $request->input('scope'));
        }

        // Filter by tenant
        if ($request->filled('tenant_id')) {
            $query->where('tenant_id', $request->input('tenant_id'));
        }

        // Filter by mode
        if ($request->filled('mode')) {
            $query->where('mode', $request->input('mode'));
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $backups = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();

        // Top Statistics
        $totalBackups = SystemBackup::count();
        $totalBytes = (int) SystemBackup::sum('compressed_size');
        $lastBackup = SystemBackup::where('status', 'completed')->orderBy('id', 'desc')->first();
        $tenantBackupsCount = SystemBackup::whereNotNull('tenant_id')->count();

        // Destinations & Tenants for modal
        $destinations = BackupDestination::orderBy('id', 'asc')->get();
        $tenants = Tenant::all(['id', 'plan', 'is_active', 'admin_name']);

        $activeRunningBackup = SystemBackup::whereIn('status', ['pending', 'running'])->orderBy('id', 'desc')->first();

        $basePath = base_path();
        $phpBinary = PHP_BINARY;
        $serverTime = now()->format('Y-m-d H:i:s T');
        $logStatus = [
            'cron' => [
                'name' => 'Queue Worker Cron Log',
                'file' => 'storage/logs/cron.log',
                'exists' => File::exists(storage_path('logs/cron.log')),
                'size' => File::exists(storage_path('logs/cron.log')) ? File::size(storage_path('logs/cron.log')) : 0,
                'updated' => File::exists(storage_path('logs/cron.log')) ? date('Y-m-d H:i:s', File::lastModified(storage_path('logs/cron.log'))) : null,
            ],
            'incremental' => [
                'name' => 'Daily Incremental Log',
                'file' => 'storage/logs/backup-system-inc.log',
                'exists' => File::exists(storage_path('logs/backup-system-inc.log')),
                'size' => File::exists(storage_path('logs/backup-system-inc.log')) ? File::size(storage_path('logs/backup-system-inc.log')) : 0,
                'updated' => File::exists(storage_path('logs/backup-system-inc.log')) ? date('Y-m-d H:i:s', File::lastModified(storage_path('logs/backup-system-inc.log'))) : null,
            ],
            'full' => [
                'name' => 'Weekly Base Log',
                'file' => 'storage/logs/backup-system-full.log',
                'exists' => File::exists(storage_path('logs/backup-system-full.log')),
                'size' => File::exists(storage_path('logs/backup-system-full.log')) ? File::size(storage_path('logs/backup-system-full.log')) : 0,
                'updated' => File::exists(storage_path('logs/backup-system-full.log')) ? date('Y-m-d H:i:s', File::lastModified(storage_path('logs/backup-system-full.log'))) : null,
            ],
            'clean' => [
                'name' => 'Retention & Cleanup Log',
                'file' => 'storage/logs/backup-clean.log',
                'exists' => File::exists(storage_path('logs/backup-clean.log')),
                'size' => File::exists(storage_path('logs/backup-clean.log')) ? File::size(storage_path('logs/backup-clean.log')) : 0,
                'updated' => File::exists(storage_path('logs/backup-clean.log')) ? date('Y-m-d H:i:s', File::lastModified(storage_path('logs/backup-clean.log'))) : null,
            ],
        ];

        $scheduleConfig = SystemBackupSchedule::firstOrCreate(['id' => 1]);
        $scheduleDestMode = ($scheduleConfig->destinations === 'all' || empty($scheduleConfig->destinations)) ? 'all' : 'custom';
        $selectedScheduleDests = $scheduleConfig->getSelectedDestinationIds($destinations);
        $allDestinationIds = $destinations->pluck('id')->values()->all();

        return view('super-admin.backups.index', compact(
            'backups',
            'totalBackups',
            'totalBytes',
            'lastBackup',
            'tenantBackupsCount',
            'destinations',
            'tenants',
            'activeRunningBackup',
            'basePath',
            'phpBinary',
            'serverTime',
            'logStatus',
            'scheduleConfig',
            'scheduleDestMode',
            'selectedScheduleDests',
            'allDestinationIds'
        ));
    }

    /**
     * Trigger a new backup run.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'scope' => 'required|in:system_wide,central_only,single_tenant,batch_tenants',
            'tenant_id' => 'nullable|required_if:scope,single_tenant|string',
            'tenant_ids' => 'nullable|required_if:scope,batch_tenants|array',
            'tenant_ids.*' => 'string',
            'type' => 'required|in:all,db,files',
            'mode' => 'required|in:full,incremental',
            'destination_ids' => 'nullable|array',
            'destination_ids.*' => 'integer',
            'archive_password' => 'nullable|string|min:4',
            'is_async' => 'nullable|boolean',
        ]);

        try {
            if ($validated['scope'] === 'batch_tenants') {
                $tenantQuery = Tenant::where('is_active', true);
                if (! empty($validated['tenant_ids'])) {
                    $tenantQuery->whereIn('id', $validated['tenant_ids']);
                }
                $tenants = $tenantQuery->get();

                if ($tenants->isEmpty()) {
                    return $request->expectsJson()
                        ? response()->json(['success' => false, 'message' => 'No active tenants selected for batch backup.'], 422)
                        : back()->with('error', 'No active tenants selected for batch backup.');
                }

                $count = 0;
                $backupIds = [];

                foreach ($tenants as $t) {
                    $dto = new BackupRequestDTO(
                        scope: 'single_tenant',
                        tenantId: $t->id,
                        type: $validated['type'],
                        mode: $validated['mode'],
                        destinationIds: $validated['destination_ids'] ?? [],
                        createdBy: auth()->id() ? (int) auth()->id() : null,
                        archivePassword: $validated['archive_password'] ?? null,
                    );

                    $backup = $this->backupService->initializeBackup($dto);
                    ProcessSystemBackupJob::dispatch($backup->id, $dto);
                    $backupIds[] = $backup->id;
                    $count++;
                }

                $msg = "Batch backup initiated and queued for {$count} tenants.";

                return $request->expectsJson()
                    ? response()->json(['success' => true, 'batch' => true, 'count' => $count, 'backup_ids' => $backupIds, 'message' => $msg])
                    : back()->with('success', $msg);
            }

            $currentUserId = auth()->id() ? (int) auth()->id() : null;
            $dto = BackupRequestDTO::fromArray($validated, $currentUserId);

            // Pre-initialize backup record with status 'pending'
            $backup = $this->backupService->initializeBackup($dto);

            // Dispatch to background queue worker
            ProcessSystemBackupJob::dispatch($backup->id, $dto);

            $msg = "Backup '{$backup->name}' queued and processing in the background.";

            return $request->expectsJson()
                ? response()->json([
                    'success' => true,
                    'backup_id' => $backup->id,
                    'backup_name' => $backup->name,
                    'message' => $msg,
                ])
                : back()->with('success', $msg);
        } catch (Throwable $e) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $e->getMessage()], 500)
                : back()->with('error', 'Backup failed: '.$e->getMessage());
        }
    }

    /**
     * Retry a failed or past backup run using its original parameters.
     */
    public function retry(int $id, Request $request): RedirectResponse|JsonResponse
    {
        $target = SystemBackup::findOrFail($id);

        try {
            $destIds = [];
            if (! empty($target->destinations) && is_array($target->destinations)) {
                $destIds = array_filter(array_map(fn ($d) => $d['destination_id'] ?? null, $target->destinations));
            }

            $currentUserId = auth()->id() ? (int) auth()->id() : $target->created_by;

            $dto = new BackupRequestDTO(
                scope: $target->scope,
                tenantId: $target->tenant_id,
                type: $target->type,
                mode: $target->mode,
                destinationIds: array_values($destIds),
                createdBy: $currentUserId,
                archivePassword: null,
            );

            // Pre-initialize new backup run
            $newBackup = $this->backupService->initializeBackup($dto);

            // Dispatch to background queue worker
            ProcessSystemBackupJob::dispatch($newBackup->id, $dto);

            $msg = "Backup '{$newBackup->name}' queued for retry.";

            return $request->expectsJson()
                ? response()->json([
                    'success' => true,
                    'backup_id' => $newBackup->id,
                    'backup_name' => $newBackup->name,
                    'message' => $msg,
                ])
                : back()->with('success', $msg);
        } catch (Throwable $e) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => 'Retry failed: '.$e->getMessage()], 500)
                : back()->with('error', 'Retry failed: '.$e->getMessage());
        }
    }

    /**
     * Get real-time progress for a running backup.
     */
    public function progress(int $id): JsonResponse
    {
        $backup = SystemBackup::findOrFail($id);

        return response()->json([
            'id' => $backup->id,
            'status' => $backup->status,
            'progress_percentage' => $backup->progress_percentage,
            'current_step' => $backup->current_step,
            'error_message' => $backup->error_message,
            'file_size' => $backup->formatted_size,
        ]);
    }

    /**
     * Inspect manifest and metadata of a backup.
     */
    public function show(int $id): JsonResponse
    {
        $backup = SystemBackup::with(['tenant', 'creator', 'parent'])->findOrFail($id);

        return response()->json([
            'backup' => $backup,
            'manifest' => $backup->manifest,
        ]);
    }

    /**
     * Download backup archive directly to browser.
     */
    public function download(int $id): BinaryFileResponse
    {
        $backup = SystemBackup::findOrFail($id);
        $localPath = $this->destinationManager->resolveLocalArchive($backup);

        if (! File::exists($localPath)) {
            abort(404, 'Backup archive not found on storage.');
        }

        return response()->download($localPath, $backup->name.'.zip', [
            'Content-Type' => 'application/zip',
        ]);
    }

    /**
     * Restore a backup archive.
     */
    public function restore(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $request->validate([
            'confirm_text' => 'required|in:RESTORE',
            'archive_password' => 'nullable|string',
        ], [
            'confirm_text.in' => 'You must type RESTORE to confirm this restoration.',
        ]);

        try {
            $result = $this->backupService->restoreBackup($id, [
                'archive_password' => $request->input('archive_password'),
            ]);

            $msg = "Backup successfully restored! ({$result['restored_files']} files, {$result['databases_restored']} databases).";

            return $request->expectsJson()
                ? response()->json(['success' => true, 'message' => $msg])
                : back()->with('success', $msg);
        } catch (Throwable $e) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $e->getMessage()], 500)
                : back()->with('error', 'Restoration failed: '.$e->getMessage());
        }
    }

    /**
     * Delete a backup archive from local and remote destinations.
     */
    public function destroy(int $id): RedirectResponse|JsonResponse
    {
        $backup = SystemBackup::findOrFail($id);

        try {
            $name = $backup->name;
            $this->backupService->deleteBackup($backup);

            $msg = "Backup '{$name}' deleted from all destinations.";

            return request()->expectsJson()
                ? response()->json(['success' => true, 'message' => $msg])
                : back()->with('success', $msg);
        } catch (Throwable $e) {
            return request()->expectsJson()
                ? response()->json(['success' => false, 'message' => $e->getMessage()], 500)
                : back()->with('error', 'Deletion failed: '.$e->getMessage());
        }
    }

    /**
     * Purge orphaned temp directories, partial upload streams, and stale failed backup records.
     */
    public function cleanJunk(Request $request): JsonResponse|RedirectResponse
    {
        try {
            $stats = $this->backupService->cleanJunkArtifacts();

            $msg = "Self-healing cleanup completed: {$stats['orphaned_temp_dirs_deleted']} temp dir(s), {$stats['stray_files_deleted']} partial file(s), and {$stats['failed_backups_purged']} failed record(s) removed ({$stats['freed_formatted']} freed).";

            return $request->expectsJson()
                ? response()->json(array_merge(['success' => true, 'message' => $msg], $stats))
                : back()->with('success', $msg);
        } catch (Throwable $e) {
            return request()->expectsJson()
                ? response()->json(['success' => false, 'message' => $e->getMessage()], 500)
                : back()->with('error', 'Cleanup failed: '.$e->getMessage());
        }
    }

    /**
     * Fetch recent output lines of a scheduled backup log file.
     */
    public function getLogContent(Request $request, string $type): JsonResponse
    {
        $logMap = [
            'cron' => storage_path('logs/cron.log'),
            'worker' => storage_path('logs/worker.log'),
            'incremental' => storage_path('logs/backup-system-inc.log'),
            'full' => storage_path('logs/backup-system-full.log'),
            'clean' => storage_path('logs/backup-clean.log'),
        ];

        if (! isset($logMap[$type])) {
            return response()->json([
                'success' => false,
                'message' => "Invalid log type requested: {$type}",
            ], 404);
        }

        $filePath = $logMap[$type];
        $relativeFilePath = str_replace('\\', '/', str_replace(base_path().DIRECTORY_SEPARATOR, '', $filePath));

        if (! File::exists($filePath)) {
            return response()->json([
                'success' => true,
                'type' => $type,
                'file_path' => $relativeFilePath,
                'exists' => false,
                'content' => 'No log entries found yet. This log file will be generated automatically when the scheduled routine executes on the server.',
                'last_modified' => null,
                'size' => 0,
            ]);
        }

        try {
            $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $recentLines = array_slice($lines ?: [], -150);
            $content = implode("\n", $recentLines);

            return response()->json([
                'success' => true,
                'type' => $type,
                'file_path' => $relativeFilePath,
                'exists' => true,
                'content' => $content ?: 'Log file is currently empty.',
                'last_modified' => date('Y-m-d H:i:s', File::lastModified($filePath)),
                'size' => File::size($filePath),
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed reading log file: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update dynamic automated backup schedule & retention policy.
     */
    public function updateSchedule(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'is_active' => 'required|boolean',
            'strategy' => 'nullable|in:incremental_with_full,incremental_only,full_only',
            'frequency' => 'required|in:hourly,daily,weekly,monthly',
            'time' => 'nullable|string|max:10',
            'day_of_week' => 'nullable|integer|min:0|max:6',
            'day_of_month' => 'nullable|integer|min:1|max:28',
            'mode' => 'nullable|in:incremental,full',
            'type' => 'required|in:all,db,files',
            'scope' => 'required|in:system_wide,central_only',
            'full_backup_enabled' => 'nullable|boolean',
            'full_backup_frequency' => 'required|in:weekly,monthly',
            'full_backup_day_of_week' => 'nullable|integer|min:0|max:6',
            'full_backup_day_of_month' => 'nullable|integer|min:1|max:28',
            'full_backup_time' => 'nullable|string|max:10',
            'retention_enabled' => 'required|boolean',
            'retention_days' => 'required|integer|min:1|max:365',
            'keep_minimum_count' => 'required|integer|min:1|max:100',
            'prune_time' => 'nullable|string|max:10',
            'destinations' => 'nullable|string|max:255',
            'destinations_mode' => 'nullable|in:all,custom',
            'destination_ids' => 'nullable|array',
        ]);

        try {
            // Synchronize strategy, mode, and full_backup_enabled (JetBackup GFS standard)
            $strategy = $validated['strategy'] ?? null;
            if ($strategy === 'incremental_with_full') {
                $mode = 'incremental';
                $fullBackupEnabled = true;
            } elseif ($strategy === 'incremental_only') {
                $mode = 'incremental';
                $fullBackupEnabled = false;
            } elseif ($strategy === 'full_only') {
                $mode = 'full';
                $fullBackupEnabled = false;
            } else {
                $mode = $validated['mode'] ?? 'incremental';
                $fullBackupEnabled = (bool) ($validated['full_backup_enabled'] ?? true);
                $strategy = ($mode === 'full') ? 'full_only' : ($fullBackupEnabled ? 'incremental_with_full' : 'incremental_only');
            }

            // Resolve target destinations (all vs selected endpoint IDs)
            $destinations = 'all';
            if (($validated['destinations_mode'] ?? '') === 'custom' && ! empty($validated['destination_ids'])) {
                $destinations = implode(',', array_filter(array_map('intval', $validated['destination_ids'])));
                if (empty($destinations)) {
                    $destinations = 'all';
                }
            } elseif (! empty($validated['destinations'])) {
                $destinations = $validated['destinations'];
            }

            $scheduleConfig = SystemBackupSchedule::firstOrCreate(['id' => 1]);
            $scheduleConfig->update([
                'is_active' => (bool) $validated['is_active'],
                'strategy' => $strategy,
                'frequency' => $validated['frequency'],
                'time' => $validated['time'] ?: '03:15',
                'day_of_week' => (int) ($validated['day_of_week'] ?? 0),
                'day_of_month' => (int) ($validated['day_of_month'] ?? 1),
                'mode' => $mode,
                'type' => $validated['type'],
                'scope' => $validated['scope'],
                'full_backup_enabled' => $fullBackupEnabled,
                'full_backup_frequency' => $validated['full_backup_frequency'],
                'full_backup_day_of_week' => (int) ($validated['full_backup_day_of_week'] ?? 0),
                'full_backup_day_of_month' => (int) ($validated['full_backup_day_of_month'] ?? 1),
                'full_backup_time' => $validated['full_backup_time'] ?: '01:00',
                'retention_enabled' => (bool) $validated['retention_enabled'],
                'retention_days' => (int) $validated['retention_days'],
                'keep_minimum_count' => (int) $validated['keep_minimum_count'],
                'prune_time' => $validated['prune_time'] ?: '04:30',
                'destinations' => $destinations,
            ]);

            $msg = 'Automated backup schedule and retention policy updated successfully.';

            return $request->expectsJson()
                ? response()->json(['success' => true, 'message' => $msg, 'config' => $scheduleConfig])
                : back()->with('success', $msg);
        } catch (Throwable $e) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => 'Failed updating schedule: '.$e->getMessage()], 500)
                : back()->with('error', 'Failed updating schedule: '.$e->getMessage());
        }
    }

    /**
     * Store new storage destination.
     */
    public function storeDestination(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'driver' => 'required|in:local,ftp,sftp,s3,r2',
            'is_active' => 'nullable|boolean',
            'is_default' => 'nullable|boolean',
            'host' => 'nullable|string|max:255',
            'port' => 'nullable|integer',
            'username' => 'nullable|string|max:100',
            'password' => 'nullable|string',
            'private_key' => 'nullable|string',
            'passphrase' => 'nullable|string',
            'root_path' => 'nullable|string|max:255',
            'passive' => 'nullable|boolean',
            'ssl' => 'nullable|boolean',
            'timeout' => 'nullable|integer|min:5|max:300',
        ]);

        $destination = BackupDestination::create([
            'name' => $validated['name'],
            'driver' => $validated['driver'],
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'is_default' => (bool) ($validated['is_default'] ?? false),
            'host' => $validated['host'] ?? null,
            'port' => ! empty($validated['port']) ? (int) $validated['port'] : null,
            'username' => $validated['username'] ?? null,
            'password' => $validated['password'] ?? null,
            'private_key' => $validated['private_key'] ?? null,
            'passphrase' => $validated['passphrase'] ?? null,
            'root_path' => $validated['root_path'] ?: '/',
            'passive' => (bool) ($validated['passive'] ?? true),
            'ssl' => (bool) ($validated['ssl'] ?? false),
            'timeout' => (int) ($validated['timeout'] ?? 30),
        ]);

        // Auto-test connection
        $testResult = $this->destinationManager->testConnection($destination);

        $msg = "Storage destination '{$destination->name}' added. ".($testResult['success'] ? 'Connection verified!' : 'Warning: '.$testResult['message']);

        return $request->expectsJson()
            ? response()->json(['success' => true, 'destination' => $destination, 'message' => $msg])
            : back()->with($testResult['success'] ? 'success' : 'warning', $msg);
    }

    /**
     * Update storage destination.
     */
    public function updateDestination(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $destination = BackupDestination::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'is_active' => 'nullable|boolean',
            'is_default' => 'nullable|boolean',
            'host' => 'nullable|string|max:255',
            'port' => 'nullable|integer',
            'username' => 'nullable|string|max:100',
            'password' => 'nullable|string',
            'private_key' => 'nullable|string',
            'passphrase' => 'nullable|string',
            'root_path' => 'nullable|string|max:255',
            'passive' => 'nullable|boolean',
            'ssl' => 'nullable|boolean',
            'timeout' => 'nullable|integer|min:5|max:300',
        ]);

        $data = [
            'name' => $validated['name'],
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'is_default' => (bool) ($validated['is_default'] ?? false),
            'host' => $validated['host'] ?? null,
            'port' => ! empty($validated['port']) ? (int) $validated['port'] : null,
            'username' => $validated['username'] ?? null,
            'root_path' => $validated['root_path'] ?: '/',
            'passive' => (bool) ($validated['passive'] ?? true),
            'ssl' => (bool) ($validated['ssl'] ?? false),
            'timeout' => (int) ($validated['timeout'] ?? 30),
        ];

        if (! empty($validated['password'])) {
            $data['password'] = $validated['password'];
        }
        if (! empty($validated['private_key'])) {
            $data['private_key'] = $validated['private_key'];
        }
        if (! empty($validated['passphrase'])) {
            $data['passphrase'] = $validated['passphrase'];
        }

        $destination->update($data);

        return $request->expectsJson()
            ? response()->json(['success' => true, 'message' => 'Destination updated successfully.'])
            : back()->with('success', 'Destination updated successfully.');
    }

    /**
     * Delete storage destination.
     */
    public function destroyDestination(int $id): RedirectResponse|JsonResponse
    {
        $destination = BackupDestination::findOrFail($id);
        $destination->delete();

        return request()->expectsJson()
            ? response()->json(['success' => true, 'message' => 'Destination removed.'])
            : back()->with('success', 'Destination removed.');
    }

    /**
     * Test live connection to a destination.
     */
    public function testDestination(Request $request, ?int $id = null): JsonResponse
    {
        $destinationId = (int) ($id ?? $request->input('id'));
        $destination = BackupDestination::findOrFail($destinationId);
        $result = $this->destinationManager->testConnection($destination);

        return response()->json($result);
    }
}
