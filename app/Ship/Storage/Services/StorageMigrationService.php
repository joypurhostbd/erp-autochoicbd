<?php

declare(strict_types=1);

namespace App\Ship\Storage\Services;

use App\Modules\SuperAdmin\Models\BackupDestination;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Storage\Adapters\LocalTenantStorage;
use App\Ship\Storage\Adapters\R2TenantStorage;
use App\Ship\Storage\Adapters\S3TenantStorage;
use App\Ship\Storage\Adapters\TenantByosStorage;
use App\Ship\Storage\Contracts\TenantStorageInterface;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;

class StorageMigrationService
{
    public function __construct(
        protected TenantStorageManager $storageManager
    ) {}

    /**
     * Migrate tenant files bi-directionally between storage drivers.
     *
     * @param  Tenant  $tenant  Target tenant instance
     * @param  string  $targetDriver  Target driver ('local', 'platform_remote', 'custom_remote')
     * @param  array  $options  Configuration options (verify_only, delete_source, dry_run)
     * @return array Migration result report
     */
    public function migrate(Tenant $tenant, string|int|BackupDestination $target, array $options = []): array
    {
        $startTime = microtime(true);

        $targetDestination = null;
        if ($target instanceof BackupDestination) {
            $targetDestination = $target;
        } elseif (is_numeric($target)) {
            $targetDestination = BackupDestination::findOrFail((int) $target);
        }

        if ($targetDestination) {
            $normalizedTarget = $targetDestination->driver === 'local'
                ? Tenant::STORAGE_LOCAL
                : Tenant::STORAGE_PLATFORM_REMOTE;
            $targetAdapter = $this->resolveAdapterForDestination($tenant, $targetDestination);
        } else {
            $normalizedTarget = match (strtolower((string) $target)) {
                'local' => Tenant::STORAGE_LOCAL,
                'remote', 'platform_remote', 'r2', 's3' => Tenant::STORAGE_PLATFORM_REMOTE,
                'custom', 'custom_remote', 'byos' => Tenant::STORAGE_CUSTOM_REMOTE,
                default => throw new InvalidArgumentException("Invalid target storage driver: [{$target}]"),
            };
            $targetAdapter = $this->resolveAdapterForDriver($tenant, $normalizedTarget);
            if ($normalizedTarget === Tenant::STORAGE_LOCAL) {
                try {
                    $targetDestination = BackupDestination::where('driver', 'local')->first();
                } catch (\Throwable) {
                    $targetDestination = null;
                }
            } elseif ($normalizedTarget === Tenant::STORAGE_PLATFORM_REMOTE) {
                try {
                    $targetDestination = BackupDestination::whereIn('driver', ['r2', 's3'])
                        ->where('is_active', true)
                        ->orderByDesc('is_default')
                        ->first();
                } catch (\Throwable) {
                    $targetDestination = null;
                }
            }
        }

        $currentDriver = (string) ($tenant->storage_driver ?: Tenant::STORAGE_LOCAL);
        $currentDestinationId = $tenant->storage_destination_id;
        $isSameDestination = $targetDestination && $currentDestinationId && (int) $currentDestinationId === (int) $targetDestination->id;
        $isSameDriver = $currentDriver === $normalizedTarget;

        if (($isSameDestination || (! $targetDestination && $isSameDriver)) && empty($options['force'])) {
            return [
                'success' => true,
                'status' => 'already_current',
                'message' => "Tenant {$tenant->id} is already configured with [{$normalizedTarget}] storage.",
                'source_driver' => $currentDriver,
                'target_driver' => $normalizedTarget,
                'files_total' => 0,
                'files_transferred' => 0,
                'bytes_transferred' => 0,
                'duration_seconds' => 0,
            ];
        }

        // Resolve source and target storage adapters scoped to the tenant
        $sourceAdapter = $this->resolveCurrentSourceAdapter($tenant, $currentDriver);

        $isVerifyOnly = ! empty($options['verify_only']);
        $isDeleteSource = ! empty($options['delete_source']);
        $isDryRun = ! empty($options['dry_run']);

        // Index all files in source storage
        $files = $sourceAdapter->allFiles();
        $totalFiles = count($files);
        $transferredCount = 0;
        $skippedCount = 0;
        $failedFiles = [];
        $totalBytes = 0;

        foreach ($files as $filePath) {
            try {
                $fileSize = $sourceAdapter->size($filePath);
                $totalBytes += $fileSize;

                // Check if target already has file with matching size and SHA-256 hash
                if ($targetAdapter->exists($filePath) && $targetAdapter->size($filePath) === $fileSize) {
                    $sourceHash = $this->calculateStreamHash($sourceAdapter, $filePath);
                    $targetHash = $this->calculateStreamHash($targetAdapter, $filePath);

                    if ($sourceHash !== null && $sourceHash === $targetHash) {
                        $skippedCount++;

                        continue;
                    }
                }

                if ($isVerifyOnly) {
                    $failedFiles[] = [
                        'file' => $filePath,
                        'reason' => 'Target file missing or checksum mismatch',
                    ];

                    continue;
                }

                if ($isDryRun) {
                    $transferredCount++;

                    continue;
                }

                // Transfer file using memory-safe stream piping
                $readStream = $sourceAdapter->readStream($filePath);
                if ($readStream === null || ! is_resource($readStream)) {
                    throw new RuntimeException("Cannot open read stream for source file: {$filePath}");
                }

                if (method_exists($targetAdapter, 'withoutImmutability')) {
                    $written = $targetAdapter->withoutImmutability(fn () => $targetAdapter->writeStream($filePath, $readStream));
                } else {
                    $written = $targetAdapter->writeStream($filePath, $readStream);
                }

                if (is_resource($readStream)) {
                    fclose($readStream);
                }

                if (! $written) {
                    throw new RuntimeException("Write stream returned false on target storage for: {$filePath}");
                }

                // Verify SHA-256 hash
                $sourceHash = $this->calculateStreamHash($sourceAdapter, $filePath);
                $targetHash = $this->calculateStreamHash($targetAdapter, $filePath);

                if ($sourceHash !== $targetHash) {
                    throw new RuntimeException("SHA-256 Checksum mismatch after transfer for: {$filePath}");
                }

                $transferredCount++;
            } catch (\Throwable $e) {
                $failedFiles[] = [
                    'file' => $filePath,
                    'reason' => $e->getMessage(),
                ];
                Log::error("StorageMigration error for tenant {$tenant->id} on file {$filePath}: ".$e->getMessage());
            }
        }

        $duration = round(microtime(true) - $startTime, 2);
        $hasErrors = count($failedFiles) > 0;

        // If not dry-run and no errors occurred, update tenant record
        if (! $isDryRun && ! $isVerifyOnly && ! $hasErrors) {
            $tenant->storage_driver = $normalizedTarget;
            if ($targetDestination) {
                $tenant->storage_destination_id = $targetDestination->id;
            }
            $tenant->storage_migrated_at = now();
            $tenant->storage_bytes_used = $totalBytes;
            $tenant->save();

            // Reset cached adapter in manager
            $this->storageManager->purge();

            // Optionally prune source files
            if ($isDeleteSource) {
                foreach ($files as $filePath) {
                    try {
                        if (method_exists($sourceAdapter, 'withoutImmutability')) {
                            $sourceAdapter->withoutImmutability(fn () => $sourceAdapter->delete($filePath));
                        } else {
                            $sourceAdapter->delete($filePath);
                        }
                    } catch (\Throwable $e) {
                        Log::warning("StorageMigration: Failed to delete source file {$filePath}: ".$e->getMessage());
                    }
                }
            }
        }

        return [
            'success' => ! $hasErrors,
            'status' => $hasErrors ? 'completed_with_errors' : 'completed',
            'tenant_id' => $tenant->id,
            'source_driver' => $currentDriver,
            'target_driver' => $normalizedTarget,
            'target_destination_id' => $targetDestination?->id,
            'files_total' => $totalFiles,
            'files_transferred' => $transferredCount,
            'files_skipped' => $skippedCount,
            'files_failed' => count($failedFiles),
            'failed_files' => $failedFiles,
            'bytes_total' => $totalBytes,
            'duration_seconds' => $duration,
            'dry_run' => $isDryRun,
            'source_deleted' => $isDeleteSource && ! $hasErrors,
        ];
    }

    /**
     * Resolve current source adapter with destination awareness.
     */
    public function resolveCurrentSourceAdapter(Tenant $tenant, string $currentDriver): TenantStorageInterface
    {
        if ($tenant->storage_destination_id && $tenant->storageDestination) {
            return $this->resolveAdapterForDestination($tenant, $tenant->storageDestination);
        }

        return $this->resolveAdapterForDriver($tenant, $currentDriver);
    }

    /**
     * Resolve scoped adapter for a centralized BackupDestination.
     */
    public function resolveAdapterForDestination(Tenant $tenant, BackupDestination $destination): TenantStorageInterface
    {
        $tenantKey = (string) $tenant->getTenantKey();

        if ($destination->driver === 'local') {
            return $this->resolveLocalAdapter($tenant);
        }

        if (in_array($destination->driver, ['r2', 's3'], true)) {
            $region = ! empty($destination->port) ? (string) $destination->port : ($destination->driver === 's3' ? (config('filesystems.disks.s3.region') ?: 'us-east-1') : 'auto');
            $endpoint = ! empty($destination->host) ? (str_starts_with($destination->host, 'http') ? $destination->host : 'https://'.$destination->host) : null;
            $bucket = $destination->root_path ?: 'maccpro-backups';

            $diskConfig = [
                'driver' => 's3',
                'key' => $destination->username ?: (string) config('filesystems.disks.s3.key', ''),
                'secret' => $destination->decrypted_password ?: (string) config('filesystems.disks.s3.secret', ''),
                'region' => $region,
                'bucket' => $bucket,
                'endpoint' => $endpoint,
                'use_path_style_endpoint' => true,
                'root' => "tenants/{$tenantKey}/app/public",
                'throw' => false,
            ];

            $diskName = "tenant_dest_{$destination->id}";
            Config::set("filesystems.disks.{$diskName}", $diskConfig);
            Storage::forgetDisk($diskName);

            if ($destination->driver === 'r2') {
                return new R2TenantStorage($diskName, $diskConfig);
            }

            return new S3TenantStorage($diskName, $diskConfig);
        }

        return $this->resolveLocalAdapter($tenant);
    }

    /**
     * Resolve scoped adapter for a specific driver without mutating global state.
     */
    public function resolveAdapterForDriver(Tenant $tenant, string $driver): TenantStorageInterface
    {
        return match ($driver) {
            Tenant::STORAGE_LOCAL, 'local' => $this->resolveLocalAdapter($tenant),
            Tenant::STORAGE_PLATFORM_REMOTE, 'platform_remote', 'remote' => $this->resolvePlatformRemoteAdapter($tenant),
            Tenant::STORAGE_CUSTOM_REMOTE, 'custom_remote', 'byos' => $this->resolveCustomRemoteAdapter($tenant),
            default => $this->resolveLocalAdapter($tenant),
        };
    }

    /**
     * Resolve tenant-isolated local storage adapter scoped to tenancy folder.
     */
    public function resolveLocalAdapter(Tenant $tenant): TenantStorageInterface
    {
        $tenantKey = (string) $tenant->getTenantKey();
        $suffixBase = config('tenancy.filesystem.suffix_base', 'tenant');

        $isAlreadyInTenancy = function_exists('tenancy')
            && tenancy()->initialized
            && (string) tenancy()->tenant?->getTenantKey() === $tenantKey;

        $tenantLocalPath = $isAlreadyInTenancy
            ? storage_path('app/public')
            : storage_path("{$suffixBase}{$tenantKey}/app/public");

        if (! is_dir($tenantLocalPath)) {
            @mkdir($tenantLocalPath, 0755, true);
        }

        $diskConfig = [
            'driver' => 'local',
            'root' => $tenantLocalPath,
            'url' => url("/storage/{$suffixBase}{$tenantKey}"),
            'visibility' => 'public',
            'throw' => false,
        ];

        $diskName = "tenant_local_{$tenantKey}";
        Config::set("filesystems.disks.{$diskName}", $diskConfig);
        Storage::forgetDisk($diskName);

        return new LocalTenantStorage($diskName, $diskConfig);
    }

    protected function resolvePlatformRemoteAdapter(Tenant $tenant): TenantStorageInterface
    {
        // 1. If tenant has an active central destination bound or available in DB
        $centralDestination = method_exists($tenant, 'getActiveStorageDestination') ? $tenant->getActiveStorageDestination() : null;
        if ($centralDestination && in_array($centralDestination->driver, ['r2', 's3'], true)) {
            return $this->resolveAdapterForDestination($tenant, $centralDestination);
        }

        // 2. Fallback to filesystems config
        $platformDisk = config('filesystems.tenant_remote_disk', 'r2');
        if ($platformDisk === 'public') {
            $platformDisk = 'r2';
        }
        $endpoint = (string) config("filesystems.disks.{$platformDisk}.endpoint", '');
        $isR2 = str_contains($endpoint, 'r2.cloudflarestorage.com') || $platformDisk === 'r2';

        $config = config("filesystems.disks.{$platformDisk}", []);
        $config['root'] = "tenants/{$tenant->id}/app/public";

        if ($isR2) {
            return new R2TenantStorage($platformDisk, $config);
        }

        return new S3TenantStorage($platformDisk, $config);
    }

    protected function resolveCustomRemoteAdapter(Tenant $tenant): TenantStorageInterface
    {
        $storageConfig = (array) ($tenant->storage_config ?? []);
        $decrypted = $this->decryptConfig($storageConfig);
        $decrypted['root'] = "tenants/{$tenant->id}/app/public";

        $diskName = 'tenant_byos';
        Config::set("filesystems.disks.{$diskName}", array_merge([
            'driver' => 's3',
            'region' => 'auto',
            'use_path_style_endpoint' => true,
            'throw' => false,
        ], $decrypted));
        Storage::forgetDisk($diskName);

        return new TenantByosStorage($diskName, $decrypted);
    }

    protected function calculateStreamHash(TenantStorageInterface $storage, string $path): ?string
    {
        $stream = $storage->readStream($path);
        if ($stream === null || ! is_resource($stream)) {
            return null;
        }

        $ctx = hash_init('sha256');
        while (! feof($stream)) {
            $buffer = fread($stream, 65536);
            if ($buffer !== false && $buffer !== '') {
                hash_update($ctx, $buffer);
            }
        }
        fclose($stream);

        return hash_final($ctx);
    }

    protected function decryptConfig(array $config): array
    {
        if (! empty($config['secret'])) {
            try {
                $config['secret'] = Crypt::decryptString($config['secret']);
            } catch (\Throwable $e) {
                // Retain value
            }
        }
        if (! empty($config['password'])) {
            try {
                $config['password'] = Crypt::decryptString($config['password']);
            } catch (\Throwable $e) {
                // Retain value
            }
        }

        return $config;
    }

    /**
     * Inspect and normalize any legacy nested path prefixes in tenant storage.
     *
     * @param  array  $options  ['dry_run' => bool, 'prune_legacy' => bool]
     */
    public function normalizeLegacyTenantPaths(Tenant $tenant, array $options = []): array
    {
        $dryRun = ! empty($options['dry_run']);
        $pruneLegacy = ! empty($options['prune_legacy']);
        $currentDriver = (string) ($tenant->storage_driver ?: Tenant::STORAGE_LOCAL);
        $adapter = $this->resolveCurrentSourceAdapter($tenant, $currentDriver);

        $allFiles = $adapter->allFiles();
        $normalizedCount = 0;
        $prunedCount = 0;
        $actions = [];

        foreach ($allFiles as $file) {
            $fileClean = ltrim(str_replace(['\\'], ['/'], $file), '/');
            $targetPath = $fileClean;

            // Strip any accidental nested legacy prefixes
            $tenantKey = (string) $tenant->getTenantKey();
            if (str_starts_with($targetPath, "tenants/{$tenantKey}/app/public/")) {
                $targetPath = substr($targetPath, strlen("tenants/{$tenantKey}/app/public/"));
            } elseif (str_starts_with($targetPath, "storage/tenant{$tenantKey}/app/public/")) {
                $targetPath = substr($targetPath, strlen("storage/tenant{$tenantKey}/app/public/"));
            } elseif (str_starts_with($targetPath, 'storage/')) {
                $targetPath = substr($targetPath, 8);
            } elseif (str_starts_with($targetPath, 'public/')) {
                $targetPath = substr($targetPath, 7);
            }

            $targetPath = ltrim($targetPath, '/');

            if ($targetPath !== '' && $targetPath !== $fileClean) {
                $actions[] = [
                    'legacy_path' => $fileClean,
                    'normalized_path' => $targetPath,
                ];

                if (! $dryRun) {
                    if (! $adapter->exists($targetPath)) {
                        $adapter->copy($fileClean, $targetPath);
                    }
                    $normalizedCount++;

                    if ($pruneLegacy && $adapter->exists($targetPath)) {
                        $adapter->delete($fileClean);
                        $prunedCount++;
                    }
                } else {
                    $normalizedCount++;
                }
            }
        }

        return [
            'tenant_id' => $tenant->getTenantKey(),
            'storage_driver' => $currentDriver,
            'dry_run' => $dryRun,
            'files_checked' => count($allFiles),
            'normalized_count' => $normalizedCount,
            'pruned_count' => $prunedCount,
            'actions' => $actions,
        ];
    }
}
