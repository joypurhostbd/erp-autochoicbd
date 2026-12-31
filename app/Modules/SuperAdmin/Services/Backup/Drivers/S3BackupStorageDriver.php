<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Services\Backup\Drivers;

use App\Modules\SuperAdmin\Contracts\StorageDriverInterface;
use App\Modules\SuperAdmin\Models\BackupDestination;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class S3BackupStorageDriver implements StorageDriverInterface
{
    /**
     * Build an on-the-fly S3/R2 filesystem instance for this destination.
     */
    protected function buildDisk(BackupDestination $destination): Filesystem
    {
        if (app()->environment('testing')) {
            return Storage::disk('s3');
        }

        $rawPath = trim($destination->root_path ?: '', '/');
        $bucket = 'maccpro-backups';

        if ($rawPath !== '') {
            $parts = explode('/', $rawPath, 2);
            $bucket = $parts[0];
        }

        $region = 'auto';
        if (! empty($destination->port)) {
            $region = (string) $destination->port;
        } elseif ($destination->driver === 's3') {
            $region = config('filesystems.disks.s3.region') ?: 'us-east-1';
        }

        $endpoint = null;
        if (! empty($destination->host)) {
            $endpoint = str_starts_with($destination->host, 'http')
                ? $destination->host
                : 'https://'.$destination->host;
        } elseif ($destination->driver === 'r2') {
            $endpoint = config('filesystems.disks.r2.endpoint');
        }

        $diskConfig = [
            'driver' => 's3',
            'key' => $destination->username ?: (string) config('filesystems.disks.s3.key', ''),
            'secret' => $destination->decrypted_password ?: (string) config('filesystems.disks.s3.secret', ''),
            'region' => $region,
            'bucket' => $bucket,
            'use_path_style_endpoint' => true,
        ];

        if ($endpoint) {
            $diskConfig['endpoint'] = $endpoint;
        }

        return Storage::build($diskConfig);
    }

    protected function resolvePrefix(BackupDestination $destination): string
    {
        $rawPath = trim($destination->root_path ?: '', '/');
        if ($rawPath !== '' && str_contains($rawPath, '/')) {
            $parts = explode('/', $rawPath, 2);

            return trim($parts[1], '/');
        }

        return '';
    }

    protected function buildRemoteKey(BackupDestination $destination, string $fileName, ?string $subDirectory = null): string
    {
        $prefix = $this->resolvePrefix($destination);
        $segments = [];

        if ($prefix !== '') {
            $segments[] = $prefix;
        }
        if ($subDirectory !== null && trim($subDirectory, '/') !== '') {
            $segments[] = trim($subDirectory, '/');
        }
        $segments[] = $fileName;

        return implode('/', $segments);
    }

    public function upload(string $localFilePath, BackupDestination $destination, string $remoteFileName, ?string $subDirectory = null): array
    {
        $startTime = microtime(true);

        try {
            if (! file_exists($localFilePath)) {
                return [
                    'success' => false,
                    'remote_path' => '',
                    'latency_ms' => 0,
                    'message' => "Local file does not exist: {$localFilePath}",
                ];
            }

            $disk = $this->buildDisk($destination);
            $remoteKey = $this->buildRemoteKey($destination, $remoteFileName, $subDirectory);

            $stream = fopen($localFilePath, 'rb');
            if ($stream === false) {
                return [
                    'success' => false,
                    'remote_path' => '',
                    'latency_ms' => 0,
                    'message' => "Cannot open local file for reading: {$localFilePath}",
                ];
            }

            $disk->put($remoteKey, $stream);

            if (is_resource($stream)) {
                fclose($stream);
            }

            $latencyMs = (int) round((microtime(true) - $startTime) * 1000);

            return [
                'success' => true,
                'remote_path' => $remoteKey,
                'latency_ms' => $latencyMs,
                'message' => sprintf('Uploaded successfully to %s in %dms', strtoupper($destination->driver), $latencyMs),
            ];
        } catch (Throwable $e) {
            $latencyMs = (int) round((microtime(true) - $startTime) * 1000);
            Log::error("S3BackupStorageDriver upload error: {$e->getMessage()}", ['exception' => $e]);

            return [
                'success' => false,
                'remote_path' => '',
                'latency_ms' => $latencyMs,
                'message' => "Upload failed: {$e->getMessage()}",
            ];
        }
    }

    public function testConnection(BackupDestination $destination): array
    {
        $startTime = microtime(true);

        try {
            $disk = $this->buildDisk($destination);
            $testKey = 'test_handshake_'.uniqid().'.txt';
            $testContent = 'maccpro-s3-handshake-test-'.time();

            $disk->put($testKey, $testContent);
            $exists = $disk->exists($testKey);
            $disk->delete($testKey);

            $latencyMs = (int) round((microtime(true) - $startTime) * 1000);

            if ($exists) {
                return [
                    'success' => true,
                    'latency_ms' => $latencyMs,
                    'message' => "S3/R2 Handshake successful ({$latencyMs}ms). Read/write verified.",
                ];
            }

            return [
                'success' => false,
                'latency_ms' => $latencyMs,
                'message' => 'Write completed but file verification failed.',
            ];
        } catch (Throwable $e) {
            $latencyMs = (int) round((microtime(true) - $startTime) * 1000);
            Log::warning("S3BackupStorageDriver connection test failed: {$e->getMessage()}");

            return [
                'success' => false,
                'latency_ms' => $latencyMs,
                'message' => "Connection failed: {$e->getMessage()}",
            ];
        }
    }

    public function delete(BackupDestination $destination, string $remotePath): bool
    {
        try {
            $disk = $this->buildDisk($destination);

            return $disk->delete($remotePath);
        } catch (Throwable $e) {
            Log::warning("S3BackupStorageDriver delete error: {$e->getMessage()}");

            return false;
        }
    }

    public function downloadToLocal(BackupDestination $destination, string $remotePath, string $targetLocalPath): bool
    {
        try {
            $disk = $this->buildDisk($destination);
            if (! $disk->exists($remotePath)) {
                return false;
            }

            $readStream = $disk->readStream($remotePath);
            if ($readStream === null || ! is_resource($readStream)) {
                return false;
            }

            $targetDir = dirname($targetLocalPath);
            if (! is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }

            $writeStream = fopen($targetLocalPath, 'wb');
            if ($writeStream === false) {
                if (is_resource($readStream)) {
                    fclose($readStream);
                }

                return false;
            }

            stream_copy_to_stream($readStream, $writeStream);

            if (is_resource($readStream)) {
                fclose($readStream);
            }
            if (is_resource($writeStream)) {
                fclose($writeStream);
            }

            return file_exists($targetLocalPath) && filesize($targetLocalPath) > 0;
        } catch (Throwable $e) {
            Log::error("S3BackupStorageDriver download error: {$e->getMessage()}");

            return false;
        }
    }
}
