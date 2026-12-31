<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Services\Backup;

use App\Modules\SuperAdmin\Contracts\StorageDriverInterface;
use App\Modules\SuperAdmin\Models\BackupDestination;
use App\Modules\SuperAdmin\Models\SystemBackup;
use App\Modules\SuperAdmin\Services\Backup\Drivers\CurlFtpStorageDriver;
use App\Modules\SuperAdmin\Services\Backup\Drivers\CurlSftpStorageDriver;
use App\Modules\SuperAdmin\Services\Backup\Drivers\LocalStorageDriver;
use App\Modules\SuperAdmin\Services\Backup\Drivers\S3BackupStorageDriver;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

class StorageDestinationManager
{
    protected array $drivers = [];

    public function getDriver(string $driverName): StorageDriverInterface
    {
        if (isset($this->drivers[$driverName])) {
            return $this->drivers[$driverName];
        }

        $driver = match ($driverName) {
            'local' => new LocalStorageDriver,
            'ftp' => new CurlFtpStorageDriver,
            'sftp' => new CurlSftpStorageDriver,
            's3', 'r2' => new S3BackupStorageDriver,
            default => throw new InvalidArgumentException("Unsupported backup storage driver: {$driverName}"),
        };

        return $this->drivers[$driverName] = $driver;
    }

    /**
     * Dispatch an archive file to multiple destinations.
     *
     * @return array Array of destination upload result reports
     */
    public function dispatchArchive(string $localFilePath, array $destinationIds, string $remoteFileName, ?string $subDirectory = null): array
    {
        /** @var Collection<int, BackupDestination> $destinations */
        if (empty($destinationIds)) {
            // Use active default destinations, or fallback to first local
            $destinations = BackupDestination::query()
                ->where('is_active', true)
                ->where('is_default', true)
                ->get();

            if ($destinations->isEmpty()) {
                // Ensure at least one default local destination exists
                $defaultLocal = $this->ensureDefaultLocalDestination();
                $destinations = collect([$defaultLocal]);
            }
        } else {
            $destinations = BackupDestination::query()
                ->whereIn('id', $destinationIds)
                ->where('is_active', true)
                ->get();
        }

        $results = [];

        foreach ($destinations as $dest) {
            $driver = $this->getDriver($dest->driver);
            $uploadResult = $driver->upload($localFilePath, $dest, $remoteFileName, $subDirectory);

            $results[] = [
                'destination_id' => $dest->id,
                'destination_name' => $dest->name,
                'driver' => $dest->driver,
                'success' => $uploadResult['success'],
                'remote_path' => $uploadResult['remote_path'],
                'latency_ms' => $uploadResult['latency_ms'],
                'message' => $uploadResult['message'],
            ];
        }

        return $results;
    }

    /**
     * Test connection to a specific destination.
     */
    public function testConnection(BackupDestination $destination): array
    {
        $driver = $this->getDriver($destination->driver);
        $result = $driver->testConnection($destination);

        // Update destination record health status
        $destination->update([
            'last_tested_at' => now(),
            'last_test_status' => $result['success'] ? 'success' : 'failed',
            'last_test_message' => $result['message'],
            'last_latency_ms' => $result['latency_ms'] ?? null,
        ]);

        return $result;
    }

    /**
     * Delete an archive from all recorded destinations.
     */
    public function deleteBackupFromAllDestinations(SystemBackup $backup): void
    {
        $destinationsData = $backup->destinations ?: [];

        foreach ($destinationsData as $destInfo) {
            $destId = $destInfo['destination_id'] ?? null;
            $remotePath = $destInfo['remote_path'] ?? null;
            $driverName = $destInfo['driver'] ?? 'local';

            if (! $remotePath) {
                continue;
            }

            $dest = $destId ? BackupDestination::find($destId) : null;
            if ($dest) {
                try {
                    $driver = $this->getDriver($dest->driver);
                    $driver->delete($dest, $remotePath);
                } catch (Throwable $e) {
                    Log::warning("Failed deleting backup #{$backup->id} from destination #{$destId} ({$dest->name}): ".$e->getMessage());
                }
            } elseif ($driverName === 'local') {
                // Fallback for local destination if destination DB row was deleted
                try {
                    $localDriver = $this->getDriver('local');
                    $fallbackDest = $this->ensureDefaultLocalDestination();
                    $localDriver->delete($fallbackDest, $remotePath);
                } catch (Throwable) {
                    // Ignore fallback failure
                }
            }
        }

        // 1. Delete primary local file recorded on backup
        if (! empty($backup->file_path)) {
            $localFullPath = storage_path('app/'.ltrim(str_replace('\\', '/', $backup->file_path), '/'));
            if (File::exists($localFullPath)) {
                @unlink($localFullPath);
            }
        }

        // 2. Delete standard root backup archive if still present
        if (! empty($backup->name)) {
            $rootArchivePath = storage_path("app/backups/{$backup->name}.zip");
            if (File::exists($rootArchivePath)) {
                @unlink($rootArchivePath);
            }
        }

        // 3. Delete temporary cached archive from restore or inspection
        if (! empty($backup->uuid)) {
            $tempCachedArchive = storage_path("app/backups/.temp/{$backup->uuid}.zip");
            if (File::exists($tempCachedArchive)) {
                @unlink($tempCachedArchive);
            }

            $tempDir = storage_path("app/backups/.temp/{$backup->uuid}");
            if (File::isDirectory($tempDir)) {
                File::deleteDirectory($tempDir);
            }
        }
    }

    /**
     * Ensure a local backup archive is available locally on disk (downloads from remote if needed).
     */
    public function resolveLocalArchive(SystemBackup $backup): string
    {
        // 1. Check if primary file_path exists locally
        if (! empty($backup->file_path)) {
            $localFullPath = storage_path('app/'.ltrim($backup->file_path, '/\\'));
            if (File::exists($localFullPath)) {
                return $localFullPath;
            }
        }

        // 2. Otherwise download from first available destination in destinations array
        $destinationsData = $backup->destinations ?: [];
        $tempDownloadPath = storage_path('app/backups/.temp/'.$backup->uuid.'.zip');
        File::ensureDirectoryExists(dirname($tempDownloadPath));

        foreach ($destinationsData as $destInfo) {
            if (empty($destInfo['success']) || empty($destInfo['remote_path'])) {
                continue;
            }

            $dest = BackupDestination::find($destInfo['destination_id']);
            if (! $dest) {
                continue;
            }

            $driver = $this->getDriver($dest->driver);
            if ($driver->downloadToLocal($dest, $destInfo['remote_path'], $tempDownloadPath)) {
                return $tempDownloadPath;
            }
        }

        throw new \RuntimeException("Could not find or retrieve backup archive for backup #{$backup->id} ({$backup->name})");
    }

    /**
     * Ensure at least one default local storage destination is registered in DB.
     */
    public function ensureDefaultLocalDestination(): BackupDestination
    {
        return BackupDestination::firstOrCreate(
            ['driver' => 'local'],
            [
                'name' => 'Default Local Storage',
                'is_active' => true,
                'is_default' => true,
                'root_path' => storage_path('app/backups'),
            ]
        );
    }
}
