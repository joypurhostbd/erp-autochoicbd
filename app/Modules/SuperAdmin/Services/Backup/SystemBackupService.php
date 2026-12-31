<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Services\Backup;

use App\Modules\SuperAdmin\Dtos\BackupRequestDTO;
use App\Modules\SuperAdmin\Dtos\ManifestDTO;
use App\Modules\SuperAdmin\Models\SuperAdminAuditLog;
use App\Modules\SuperAdmin\Models\SystemBackup;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use ZipArchive;

class SystemBackupService
{
    public function __construct(
        protected DatabaseBackupEngine $dbEngine,
        protected FileBackupEngine $fileEngine,
        protected StorageDestinationManager $destinationManager,
        protected BackupChainManager $chainManager,
    ) {}

    /**
     * Pre-initialize a backup record with 'pending' status for immediate queue dispatch & UI polling.
     */
    public function initializeBackup(BackupRequestDTO $dto): SystemBackup
    {
        $uuid = (string) Str::uuid();
        $dateStr = now()->format('Y-m-d_His');

        // Resolve Parent & Chain
        $parent = null;
        if ($dto->mode === 'incremental') {
            $parent = $this->chainManager->resolveParentForIncremental($dto->scope, $dto->tenantId);
            // If no parent exists for incremental, fallback gracefully to full
            if (! $parent) {
                Log::info('No parent backup found for incremental mode. Fallback to full base backup.');
            }
        }

        $effectiveMode = ($dto->mode === 'incremental' && $parent) ? 'incremental' : 'full';
        $chainMeta = $this->chainManager->resolveChainMeta($effectiveMode, $parent);

        // Generate Human-Readable Name
        $prefix = match ($dto->scope) {
            'single_tenant' => "backup_tenant_{$dto->tenantId}",
            'central_only' => 'backup_central',
            default => 'backup_system',
        };
        $backupName = "{$prefix}_{$effectiveMode}_{$dateStr}";

        // Initialize record in Database as pending
        return SystemBackup::create([
            'uuid' => $uuid,
            'tenant_id' => $dto->tenantId,
            'name' => $backupName,
            'scope' => $dto->scope,
            'type' => $dto->type,
            'mode' => $effectiveMode,
            'parent_id' => $chainMeta['parent_id'],
            'chain_id' => $chainMeta['chain_id'],
            'chain_sequence' => $chainMeta['chain_sequence'],
            'status' => 'pending',
            'progress_percentage' => 0,
            'current_step' => 'Queued in background...',
            'created_by' => $dto->createdBy ? (int) $dto->createdBy : null,
        ]);
    }

    /**
     * Execute the complete backup pipeline for a pre-initialized SystemBackup record.
     */
    public function executeBackup(SystemBackup $backup, BackupRequestDTO $dto, ?callable $progressCallback = null): SystemBackup
    {
        @set_time_limit(3600);
        @ignore_user_abort(true);

        $start = microtime(true);
        $uuid = $backup->uuid;
        $backupName = $backup->name;
        $effectiveMode = $backup->mode;
        $parent = $backup->parent_id ? SystemBackup::find($backup->parent_id) : null;

        // Mark as running
        $backup->update([
            'status' => 'running',
            'progress_percentage' => 10,
            'current_step' => 'Initializing backup workspace...',
        ]);

        $this->reportProgress($backup, 10, 'Initializing backup workspace...', $progressCallback);

        $tempDir = storage_path("app/backups/.temp/{$uuid}");
        $archivePath = storage_path("app/backups/{$backupName}.zip");
        File::ensureDirectoryExists($tempDir);
        File::ensureDirectoryExists(dirname($archivePath));

        try {
            $databasesMeta = [];
            $dbDumps = [];

            // ── STEP 1: EXTRACT DATABASES ──────────────────────────────────
            if (in_array($dto->type, ['all', 'db'])) {
                $this->reportProgress($backup, 25, 'Extracting database(s)...', $progressCallback);

                $parentTimestamp = $parent ? $parent->created_at->format('Y-m-d H:i:s') : null;

                if ($dto->scope === 'single_tenant') {
                    $tenant = Tenant::findOrFail($dto->tenantId);
                    $creds = $this->dbEngine->resolveTenantCredentials($tenant);
                    $driver = $creds['driver'] ?? 'pgsql';
                    $dumpPath = "{$tempDir}/database/{$tenant->getDatabaseName()}_{$driver}.sql.gz";

                    $dumpResult = $this->dbEngine->dumpDatabase($creds, $dumpPath, $effectiveMode, $parentTimestamp);
                    $dumpResult['driver'] = $driver;
                    $dumpResult['engine'] = ($driver === 'pgsql' ? 'PostgreSQL' : 'MySQL').' (pg_dump / PDO stream)';
                    $dumpResult['dump_format'] = 'plain_sql_gzip (.sql.gz)';
                    $databasesMeta[$tenant->id] = $dumpResult;
                    $dbDumps[] = $dumpPath;
                } elseif ($dto->scope === 'central_only') {
                    $creds = $this->dbEngine->resolveCentralCredentials();
                    $driver = $creds['driver'] ?? 'pgsql';
                    $dumpPath = "{$tempDir}/database/{$creds['database']}_{$driver}.sql.gz";

                    $dumpResult = $this->dbEngine->dumpDatabase($creds, $dumpPath, $effectiveMode, $parentTimestamp);
                    $dumpResult['driver'] = $driver;
                    $dumpResult['engine'] = ($driver === 'pgsql' ? 'PostgreSQL' : 'MySQL').' (pg_dump / PDO stream)';
                    $dumpResult['dump_format'] = 'plain_sql_gzip (.sql.gz)';
                    $databasesMeta['central'] = $dumpResult;
                    $dbDumps[] = $dumpPath;
                } else {
                    // System-wide: Central + All Tenants
                    $centralCreds = $this->dbEngine->resolveCentralCredentials();
                    $centralDriver = $centralCreds['driver'] ?? 'pgsql';
                    $centralDumpPath = "{$tempDir}/database/central_{$centralCreds['database']}_{$centralDriver}.sql.gz";
                    $centralDumpResult = $this->dbEngine->dumpDatabase($centralCreds, $centralDumpPath, $effectiveMode, $parentTimestamp);
                    $centralDumpResult['driver'] = $centralDriver;
                    $centralDumpResult['engine'] = ($centralDriver === 'pgsql' ? 'PostgreSQL' : 'MySQL').' (pg_dump / PDO stream)';
                    $centralDumpResult['dump_format'] = 'plain_sql_gzip (.sql.gz)';
                    $databasesMeta['central'] = $centralDumpResult;
                    $dbDumps[] = $centralDumpPath;

                    // Iterate all tenants
                    $tenants = Tenant::all();
                    foreach ($tenants as $t) {
                        try {
                            $tCreds = $this->dbEngine->resolveTenantCredentials($t);
                            $tDriver = $tCreds['driver'] ?? 'pgsql';
                            $tDumpPath = "{$tempDir}/database/tenant_{$t->id}_{$t->getDatabaseName()}_{$tDriver}.sql.gz";
                            $tDumpResult = $this->dbEngine->dumpDatabase($tCreds, $tDumpPath, $effectiveMode, $parentTimestamp);
                            $tDumpResult['driver'] = $tDriver;
                            $tDumpResult['engine'] = ($tDriver === 'pgsql' ? 'PostgreSQL' : 'MySQL').' (pg_dump / PDO stream)';
                            $tDumpResult['dump_format'] = 'plain_sql_gzip (.sql.gz)';
                            $databasesMeta[$t->id] = $tDumpResult;
                            $dbDumps[] = $tDumpPath;
                        } catch (Throwable $e) {
                            Log::warning("Could not dump tenant {$t->id}: ".$e->getMessage());
                        }
                    }
                }
            }

            // ── STEP 2: SCAN & PACKAGE FILES ───────────────────────────────
            $this->reportProgress($backup, 50, 'Scanning and packaging files...', $progressCallback);

            $parentFilesIndex = ($parent && ! empty($parent->manifest['files_index']))
                ? (array) $parent->manifest['files_index']
                : [];

            $manifestTemplate = new ManifestDTO(
                backupUuid: $uuid,
                timestamp: now()->toIso8601String(),
                scope: $dto->scope,
                tenantId: $dto->tenantId,
                mode: $effectiveMode,
                parentUuid: $parent?->uuid,
                chainId: $backup->chain_id,
                chainSequence: $backup->chain_sequence,
                databasesMetadata: $databasesMeta,
                systemEnvironment: [
                    'database_default' => config('database.default', 'central'),
                    'database_driver' => config('database.connections.'.config('database.default', 'central').'.driver', 'pgsql'),
                    'database_engine' => 'PostgreSQL (pg_dump / PDO stream)',
                    'dump_format' => 'plain_sql_gzip (.sql.gz)',
                    'php_version' => PHP_VERSION,
                    'laravel' => app()->version(),
                    'app_url' => config('app.url'),
                ]
            );

            $scanDirs = in_array($dto->type, ['all', 'files'])
                ? $this->fileEngine->resolveScanDirectories($dto->scope, $dto->tenantId)
                : [];

            $packageResult = $this->fileEngine->packageFiles(
                scanDirs: $scanDirs,
                outputZipPath: $archivePath,
                mode: $effectiveMode,
                parentFilesIndex: $parentFilesIndex,
                manifestTemplate: $manifestTemplate,
                archivePassword: $dto->archivePassword
            );

            // Add database dump files into the zip archive
            if (! empty($dbDumps)) {
                $zip = new ZipArchive;
                if ($zip->open($archivePath) === true) {
                    foreach ($dbDumps as $dbDump) {
                        if (File::exists($dbDump)) {
                            $zip->addFile($dbDump, 'database/'.basename($dbDump));
                        }
                    }
                    $zip->close();
                }
            }

            // ── STEP 3: DISPATCH TO STORAGE DESTINATIONS ───────────────────
            $this->reportProgress($backup, 75, 'Uploading to storage destination(s)...', $progressCallback);

            $subDirectory = $dto->tenantId ? "tenants/{$dto->tenantId}" : 'system';
            $dispatchResults = $this->destinationManager->dispatchArchive(
                localFilePath: $archivePath,
                destinationIds: $dto->destinationIds,
                remoteFileName: basename($archivePath),
                subDirectory: $subDirectory
            );

            // ── STEP 4: FINAL INTEGRITY CHECK & RECORD METRICS ─────────────
            $this->reportProgress($backup, 95, 'Verifying checksum and finalizing...', $progressCallback);

            $checksum = hash_file('sha256', $archivePath);
            $duration = round(microtime(true) - $start, 2);
            $finalCompressedSize = filesize($archivePath);

            $backup->update([
                'status' => 'completed',
                'progress_percentage' => 100,
                'current_step' => 'Completed',
                'disk' => count($dto->destinationIds) > 1 ? 'multi' : 'local',
                'file_path' => 'backups/'.basename($archivePath),
                'file_size' => $packageResult['uncompressed_size'] ?: $finalCompressedSize,
                'compressed_size' => $finalCompressedSize,
                'checksum' => $checksum,
                'databases_count' => count($databasesMeta),
                'files_count' => $packageResult['files_count'],
                'files_added_count' => $packageResult['files_added'],
                'files_modified_count' => $packageResult['files_modified'],
                'files_deleted_count' => $packageResult['files_deleted'],
                'destinations' => $dispatchResults,
                'manifest' => array_merge($manifestTemplate->toArray(), [
                    'files_count' => $packageResult['files_count'],
                    'files_added_count' => $packageResult['files_added'],
                    'files_modified_count' => $packageResult['files_modified'],
                    'files_deleted_count' => $packageResult['files_deleted'],
                    'files_index' => $packageResult['files_index'],
                    'deleted_files' => $packageResult['deleted_files'],
                ]),
                'duration_seconds' => $duration,
            ]);

            // Audit log
            $this->recordAudit('backup.created', [
                'backup_id' => $backup->id,
                'backup_uuid' => $backup->uuid,
                'scope' => $backup->scope,
                'mode' => $backup->mode,
                'size_mb' => round($finalCompressedSize / 1048576, 2),
            ]);

            // Clean up temp directory
            File::deleteDirectory($tempDir);

            return $backup;
        } catch (Throwable $e) {
            File::deleteDirectory($tempDir);
            if (isset($archivePath) && File::exists($archivePath)) {
                @File::delete($archivePath);
            }

            $backup->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'current_step' => Str::limit('Failed: '.$e->getMessage(), 250),
            ]);

            Log::error("Backup failed for #{$backup->id}: ".$e->getMessage(), [
                'exception' => $e,
            ]);

            throw $e;
        }
    }

    /**
     * Create a backup synchronously (pre-initializes and executes immediately).
     */
    public function createBackup(BackupRequestDTO $dto, ?callable $progressCallback = null): SystemBackup
    {
        $backup = $this->initializeBackup($dto);

        return $this->executeBackup($backup, $dto, $progressCallback);
    }

    /**
     * Restore a backup archive.
     */
    public function restoreBackup(int $backupId, array $options = []): array
    {
        @set_time_limit(3600);
        $targetBackup = SystemBackup::findOrFail($backupId);

        // 1. Resolve complete chronological restore chain (BaseFull -> Inc1 -> ... -> Target)
        $chain = $this->chainManager->resolveRestoreChain($targetBackup);
        if (empty($chain)) {
            throw new RuntimeException('Could not resolve backup chain for restore.');
        }

        $restoredFiles = 0;
        $deletedFiles = 0;
        $databasesRestored = 0;

        foreach ($chain as $stepBackup) {
            // Ensure local file is available (downloads from remote if stored only on FTP/SFTP)
            $localArchivePath = $this->destinationManager->resolveLocalArchive($stepBackup);
            $archivePassword = $options['archive_password'] ?? null;

            // Restore files
            $fileResult = $this->fileEngine->restoreFiles($localArchivePath, $archivePassword);
            $restoredFiles += $fileResult['restored_count'];
            $deletedFiles += $fileResult['deleted_count'];

            // Restore databases from inside the zip
            $zip = new ZipArchive;
            if ($zip->open($localArchivePath) === true) {
                $tempSqlExtractDir = sys_get_temp_dir().'/restore_sql_'.uniqid();
                File::ensureDirectoryExists($tempSqlExtractDir);

                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $entry = $zip->getNameIndex($i);
                    if (str_starts_with($entry, 'database/') && str_ends_with($entry, '.sql.gz')) {
                        $zip->extractTo($tempSqlExtractDir, $entry);
                        $extractedSqlGz = $tempSqlExtractDir.DIRECTORY_SEPARATOR.$entry;

                        if ($stepBackup->scope === 'single_tenant' && $stepBackup->tenant) {
                            $creds = $this->dbEngine->resolveTenantCredentials($stepBackup->tenant);
                            $this->dbEngine->restoreDatabase($creds, $extractedSqlGz);
                            $databasesRestored++;
                        } elseif ($stepBackup->scope === 'central_only') {
                            $creds = $this->dbEngine->resolveCentralCredentials();
                            $this->dbEngine->restoreDatabase($creds, $extractedSqlGz);
                            $databasesRestored++;
                        } elseif ($stepBackup->scope === 'system_wide') {
                            $baseName = basename($entry);
                            if (str_starts_with($baseName, 'central_')) {
                                $creds = $this->dbEngine->resolveCentralCredentials();
                                $this->dbEngine->restoreDatabase($creds, $extractedSqlGz);
                                $databasesRestored++;
                            } elseif (preg_match('/^tenant_([^_]+)_/', $baseName, $matches)) {
                                $tenantId = $matches[1];
                                $tenant = Tenant::find($tenantId);
                                if ($tenant) {
                                    $creds = $this->dbEngine->resolveTenantCredentials($tenant);
                                    $this->dbEngine->restoreDatabase($creds, $extractedSqlGz);
                                    $databasesRestored++;
                                }
                            }
                        }
                    }
                }

                $zip->close();
                File::deleteDirectory($tempSqlExtractDir);
            }
        }

        // Post-restore cache clear
        try {
            Artisan::call('cache:clear');
            Artisan::call('config:clear');
        } catch (Throwable) {
            // Ignore cache clear error
        }

        $this->recordAudit('backup.restored', [
            'backup_id' => $targetBackup->id,
            'chain_length' => count($chain),
            'restored_files' => $restoredFiles,
            'databases_restored' => $databasesRestored,
        ]);

        return [
            'success' => true,
            'chain_length' => count($chain),
            'restored_files' => $restoredFiles,
            'deleted_files' => $deletedFiles,
            'databases_restored' => $databasesRestored,
            'message' => 'Backup chain successfully restored.',
        ];
    }

    /**
     * Prune expired backups honoring Parent-Protection Matrix.
     */
    public function pruneExpiredBackups(int $keepCount = 10, int $maxDays = 30, ?string $tenantId = null): array
    {
        $deletedIds = [];

        $query = SystemBackup::query()
            ->where('status', 'completed')
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->orderBy('id', 'desc');

        // Always keep the latest N backups regardless of age
        $totalCount = $query->count();
        if ($totalCount <= $keepCount) {
            return [];
        }

        $candidates = SystemBackup::query()
            ->where('status', 'completed')
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->where('created_at', '<', now()->subDays($maxDays))
            ->skip($keepCount)
            ->take(100)
            ->get();

        foreach ($candidates as $backup) {
            // Parent Protection: Don't delete Full if child incrementals depend on it
            if ($this->chainManager->hasActiveDependentChildren($backup, $maxDays)) {
                Log::info("Preserved parent full backup #{$backup->id} because active incremental children depend on it.");

                continue;
            }

            $this->deleteBackup($backup);
            $deletedIds[] = $backup->id;
        }

        return $deletedIds;
    }

    /**
     * Self-healing purge for orphaned temp workspace folders, partial upload streams, unindexed files, and stale failed records.
     */
    public function cleanJunkArtifacts(int $tempMaxAgeHours = 24, int $failedMaxAgeHours = 48): array
    {
        $freedBytes = 0;
        $orphanedTempDirsCount = 0;
        $strayFilesCount = 0;
        $failedRecordsPurged = 0;

        // 1. Purge Orphaned Temp Directories in storage/app/backups/.temp/
        $tempBase = storage_path('app/backups/.temp');
        if (File::isDirectory($tempBase)) {
            $threshold = now()->subHours($tempMaxAgeHours)->getTimestamp();
            $directories = File::directories($tempBase);

            foreach ($directories as $dir) {
                $lastModified = filemtime($dir);
                if ($lastModified && $lastModified < $threshold) {
                    $size = 0;
                    try {
                        foreach (File::allFiles($dir) as $f) {
                            $size += $f->getSize();
                        }
                    } catch (Throwable) {
                        // ignore size calculation error
                    }
                    if (File::deleteDirectory($dir)) {
                        $freedBytes += $size;
                        $orphanedTempDirsCount++;
                    }
                }
            }
        }

        // 2. Purge Stray .part files and partial streams in storage/app/backups
        $backupRoot = storage_path('app/backups');
        if (File::isDirectory($backupRoot)) {
            $partThreshold = now()->subHours(2)->getTimestamp();
            $allFiles = File::allFiles($backupRoot);

            foreach ($allFiles as $file) {
                $path = $file->getRealPath();
                $filename = $file->getFilename();

                // Check for .part files older than 2 hours
                if (str_ends_with($filename, '.part')) {
                    $mtime = filemtime($path);
                    if ($mtime && $mtime < $partThreshold) {
                        $size = $file->getSize();
                        if (@File::delete($path)) {
                            $freedBytes += $size;
                            $strayFilesCount++;
                        }
                    }
                }
            }
        }

        // 3. Purge Stale Failed Backup Records and their residual local files
        $failedCutoff = now()->subHours($failedMaxAgeHours);
        $staleFailedBackups = SystemBackup::where('status', 'failed')
            ->where('created_at', '<', $failedCutoff)
            ->get();

        foreach ($staleFailedBackups as $failedBackup) {
            if (! empty($failedBackup->file_path)) {
                $localPath = storage_path('app/'.ltrim($failedBackup->file_path, '/\\'));
                if (File::exists($localPath)) {
                    $freedBytes += (int) filesize($localPath);
                    @File::delete($localPath);
                }
            }
            $failedBackup->delete();
            $failedRecordsPurged++;
        }

        // Format freed size
        $units = ['B', 'KB', 'MB', 'GB'];
        $b = $freedBytes;
        $i = $b > 0 ? (int) floor(log($b, 1024)) : 0;
        $formattedFreed = round($b / pow(1024, $i), 2).' '.($units[$i] ?? 'B');

        $result = [
            'orphaned_temp_dirs_deleted' => $orphanedTempDirsCount,
            'stray_files_deleted' => $strayFilesCount,
            'failed_backups_purged' => $failedRecordsPurged,
            'total_items_cleaned' => $orphanedTempDirsCount + $strayFilesCount + $failedRecordsPurged,
            'freed_bytes' => $freedBytes,
            'freed_formatted' => $formattedFreed,
        ];

        if ($result['total_items_cleaned'] > 0) {
            $this->recordAudit('backup.junk_cleaned', $result);
            Log::info("Backup junk cleaner reclaimed {$formattedFreed}.", $result);
        }

        return $result;
    }

    /**
     * Delete a backup archive from all destinations and purge database record.
     */
    public function deleteBackup(SystemBackup|int $backup): void
    {
        if (is_int($backup)) {
            $backup = SystemBackup::findOrFail($backup);
        }

        $this->destinationManager->deleteBackupFromAllDestinations($backup);

        $backupId = $backup->id;
        $backupName = $backup->name;

        $backup->delete();

        $this->recordAudit('backup.deleted', [
            'backup_id' => $backupId,
            'backup_name' => $backupName,
        ]);
    }

    protected function reportProgress(SystemBackup $backup, int $pct, string $step, ?callable $callback = null): void
    {
        $backup->update([
            'progress_percentage' => $pct,
            'current_step' => Str::limit($step, 250),
        ]);

        if ($callback) {
            $callback($pct, $step);
        }
    }

    protected function recordAudit(string $action, array $payload = []): void
    {
        try {
            SuperAdminAuditLog::create([
                'super_admin_user_id' => auth()->id() ?? 1,
                'action' => $action,
                'route_name' => 'super-admin.backups',
                'method' => 'SYSTEM',
                'url' => url()->current(),
                'ip_address' => request()->ip() ?? '127.0.0.1',
                'user_agent' => request()->userAgent() ?? 'CLI/System',
                'request_payload' => $payload,
                'status_code' => 200,
            ]);
        } catch (Throwable) {
            // Ignore audit log failure
        }
    }
}
