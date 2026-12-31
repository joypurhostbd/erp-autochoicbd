<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Services\Backup\Drivers;

use App\Modules\SuperAdmin\Contracts\StorageDriverInterface;
use App\Modules\SuperAdmin\Models\BackupDestination;
use Illuminate\Support\Facades\File;
use Throwable;

class LocalStorageDriver implements StorageDriverInterface
{
    protected function resolveRootPath(?string $configuredPath): string
    {
        if (empty($configuredPath) || $configuredPath === '/') {
            return storage_path('app/backups');
        }

        // If absolute path provided, use it directly
        if (str_starts_with($configuredPath, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $configuredPath)) {
            return rtrim($configuredPath, '/\\');
        }

        // Otherwise relative to storage/app
        return storage_path('app/'.ltrim($configuredPath, '/\\'));
    }

    public function upload(string $localFilePath, BackupDestination $destination, string $remoteFileName, ?string $subDirectory = null): array
    {
        $start = microtime(true);
        $root = $this->resolveRootPath($destination->root_path);

        $targetDir = $subDirectory ? $root.DIRECTORY_SEPARATOR.str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $subDirectory) : $root;

        try {
            if (! File::isDirectory($targetDir)) {
                File::makeDirectory($targetDir, 0755, true, true);
            }

            $sourceSize = filesize($localFilePath);
            $freeSpace = @disk_free_space($targetDir);
            if ($freeSpace !== false && $freeSpace < ($sourceSize * 1.5)) {
                return [
                    'success' => false,
                    'remote_path' => '',
                    'latency_ms' => (int) ((microtime(true) - $start) * 1000),
                    'message' => 'Insufficient disk space on local destination disk.',
                ];
            }

            $finalPath = $targetDir.DIRECTORY_SEPARATOR.$remoteFileName;
            $tempPath = $finalPath.'.part';

            // Copy to .part then atomic rename
            if (! copy($localFilePath, $tempPath)) {
                throw new \RuntimeException("Failed copying backup file to {$tempPath}");
            }

            rename($tempPath, $finalPath);

            $appPath = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, storage_path('app')), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
            $normalizedFinal = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $finalPath);
            $relative = str_starts_with($normalizedFinal, $appPath)
                ? substr($normalizedFinal, strlen($appPath))
                : $normalizedFinal;

            return [
                'success' => true,
                'remote_path' => $relative,
                'latency_ms' => (int) ((microtime(true) - $start) * 1000),
                'message' => 'Successfully saved to local disk storage.',
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'remote_path' => '',
                'latency_ms' => (int) ((microtime(true) - $start) * 1000),
                'message' => 'Local storage error: '.$e->getMessage(),
            ];
        }
    }

    public function testConnection(BackupDestination $destination): array
    {
        $start = microtime(true);
        $root = $this->resolveRootPath($destination->root_path);

        try {
            if (! File::isDirectory($root)) {
                File::makeDirectory($root, 0755, true, true);
            }

            // Probe write test
            $probeFile = $root.DIRECTORY_SEPARATOR.'.probe_'.uniqid();
            file_put_contents($probeFile, 'health-check');
            unlink($probeFile);

            $latency = (int) ((microtime(true) - $start) * 1000);
            $freeSpaceMb = round((@disk_free_space($root) ?: 0) / (1024 * 1024), 1);

            return [
                'success' => true,
                'latency_ms' => $latency,
                'message' => "Directory accessible & writable ({$freeSpaceMb} MB free space, {$latency}ms).",
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'latency_ms' => (int) ((microtime(true) - $start) * 1000),
                'message' => 'Local directory test failed: '.$e->getMessage(),
            ];
        }
    }

    public function delete(BackupDestination $destination, string $remotePath): bool
    {
        $root = $this->resolveRootPath($destination->root_path);

        $candidates = [
            $remotePath,
            str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $remotePath),
            $root.DIRECTORY_SEPARATOR.ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $remotePath), DIRECTORY_SEPARATOR),
            storage_path('app'.DIRECTORY_SEPARATOR.ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $remotePath), DIRECTORY_SEPARATOR)),
        ];

        foreach ($candidates as $candidate) {
            if (File::exists($candidate) && File::isFile($candidate)) {
                File::delete($candidate);
            }
        }

        return true;
    }

    public function downloadToLocal(BackupDestination $destination, string $remotePath, string $targetLocalPath): bool
    {
        $root = $this->resolveRootPath($destination->root_path);
        $candidates = [
            $remotePath,
            str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $remotePath),
            $root.DIRECTORY_SEPARATOR.ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $remotePath), DIRECTORY_SEPARATOR),
            storage_path('app'.DIRECTORY_SEPARATOR.ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $remotePath), DIRECTORY_SEPARATOR)),
        ];

        $fullPath = null;
        foreach ($candidates as $candidate) {
            if (File::exists($candidate) && File::isFile($candidate)) {
                $fullPath = $candidate;
                break;
            }
        }

        if (! $fullPath) {
            return false;
        }

        if ($fullPath === $targetLocalPath) {
            return true;
        }

        return copy($fullPath, $targetLocalPath);
    }
}
