<?php

declare(strict_types=1);

namespace App\Ship\Storage\Services;

use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Storage\Adapters\LocalTenantStorage;
use App\Ship\Storage\Adapters\R2TenantStorage;
use App\Ship\Storage\Adapters\S3TenantStorage;
use App\Ship\Storage\Adapters\TenantByosStorage;
use App\Ship\Storage\Contracts\TenantStorageInterface;
use DateTimeInterface;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantStorageManager implements TenantStorageInterface
{
    protected Application $app;

    protected ?TenantStorageInterface $resolvedAdapter = null;

    protected ?TenantStorageInterface $fallbackAdapter = null;

    protected bool $dualReadEnabled = true;

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    /**
     * Resolve the active storage adapter for the current execution context.
     */
    public function adapter(): TenantStorageInterface
    {
        if ($this->resolvedAdapter !== null) {
            return $this->resolvedAdapter;
        }

        $tenant = function_exists('tenant') ? tenant() : null;

        if ($tenant) {
            $storageDriver = (string) ($tenant->storage_driver ?? 'local');
            $storageConfig = (array) ($tenant->storage_config ?? []);

            if ($storageDriver === 'custom_remote' && ! empty($storageConfig)) {
                $decryptedConfig = $this->decryptConfig($storageConfig);
                $this->resolvedAdapter = new TenantByosStorage('tenant_byos', $decryptedConfig);

                return $this->resolvedAdapter;
            }

            if ($storageDriver === 'platform_remote' || in_array($storageDriver, ['r2', 's3'], true)) {
                $destination = method_exists($tenant, 'getActiveStorageDestination') ? $tenant->getActiveStorageDestination() : null;
                if ($destination && in_array($destination->driver, ['r2', 's3'], true)) {
                    $tenantKey = (string) $tenant->getTenantKey();
                    $diskConfig = [
                        'driver' => 's3',
                        'key' => $destination->username ?: (string) config('filesystems.disks.s3.key', ''),
                        'secret' => $destination->decrypted_password ?: (string) config('filesystems.disks.s3.secret', ''),
                        'region' => ! empty($destination->port) ? (string) $destination->port : ($destination->driver === 's3' ? (config('filesystems.disks.s3.region') ?: 'us-east-1') : 'auto'),
                        'bucket' => $destination->root_path ?: 'maccpro-backups',
                        'endpoint' => $destination->host ?: null,
                        'use_path_style_endpoint' => true,
                        'root' => "tenants/{$tenantKey}/app/public",
                        'throw' => false,
                    ];
                    $diskName = "tenant_dest_{$destination->id}";
                    Config::set("filesystems.disks.{$diskName}", $diskConfig);
                    Storage::forgetDisk($diskName);

                    $this->resolvedAdapter = $destination->driver === 'r2'
                        ? new R2TenantStorage($diskName, $diskConfig)
                        : new S3TenantStorage($diskName, $diskConfig);

                    return $this->resolvedAdapter;
                }

                $platformDisk = config('filesystems.tenant_remote_disk', 'r2');
                if ($platformDisk === 'public') {
                    $platformDisk = 'r2';
                }
                $this->resolvedAdapter = $this->resolveRemoteAdapter($platformDisk);

                return $this->resolvedAdapter;
            }

            if ($storageDriver === 'local') {
                $this->resolvedAdapter = new LocalTenantStorage('public', config('filesystems.disks.public', []));

                return $this->resolvedAdapter;
            }
        }

        // Platform-level fallback when outside tenant context or when tenant storage_driver is default
        $defaultDisk = config('filesystems.tenant_disk', 'public');
        $driver = config("filesystems.disks.{$defaultDisk}.driver", 'local');

        $this->resolvedAdapter = match ($driver) {
            's3' => $this->resolveRemoteAdapter($defaultDisk),
            default => new LocalTenantStorage($defaultDisk, config("filesystems.disks.{$defaultDisk}", [])),
        };

        return $this->resolvedAdapter;
    }

    /**
     * Resolve remote S3 or R2 adapter.
     */
    protected function resolveRemoteAdapter(string $diskName): TenantStorageInterface
    {
        $endpoint = (string) config("filesystems.disks.{$diskName}.endpoint", '');
        $isR2 = str_contains($endpoint, 'r2.cloudflarestorage.com') || $diskName === 'r2';

        if ($isR2) {
            return new R2TenantStorage($diskName, config("filesystems.disks.{$diskName}", []));
        }

        return new S3TenantStorage($diskName, config("filesystems.disks.{$diskName}", []));
    }

    /**
     * Resolve fallback adapter for dual-read zero downtime operations.
     */
    public function getFallbackAdapter(): ?TenantStorageInterface
    {
        if ($this->fallbackAdapter !== null) {
            return $this->fallbackAdapter;
        }

        $active = $this->adapter();
        if ($active instanceof LocalTenantStorage) {
            $platformDisk = config('filesystems.tenant_disk', 'r2');
            $this->fallbackAdapter = $this->resolveRemoteAdapter($platformDisk);
        } else {
            $this->fallbackAdapter = new LocalTenantStorage('public', config('filesystems.disks.public', []));
        }

        return $this->fallbackAdapter;
    }

    /**
     * Reset cached adapter on tenant switch or request end.
     */
    public function purge(): void
    {
        $this->resolvedAdapter = null;
        $this->fallbackAdapter = null;
    }

    /**
     * Purge all storage assets belonging to a specific tenant upon deletion or deprovisioning.
     */
    public function purgeTenantStorage(Tenant $tenant): int
    {
        $migrationService = $this->app->make(StorageMigrationService::class);
        $adapter = $migrationService->resolveAdapterForDriver($tenant, $tenant->storage_driver ?? 'local');

        $files = $adapter->allFiles();
        $deletedCount = 0;

        foreach ($files as $filePath) {
            try {
                if (method_exists($adapter, 'withoutImmutability')) {
                    $adapter->withoutImmutability(fn () => $adapter->delete($filePath));
                } else {
                    $adapter->delete($filePath);
                }
                $deletedCount++;
            } catch (\Throwable $e) {
                Log::warning("Failed to purge tenant file {$filePath} for tenant {$tenant->id}: {$e->getMessage()}");
            }
        }

        $this->purge();

        Log::info("Purged {$deletedCount} storage files for tenant {$tenant->id}.");

        return $deletedCount;
    }

    /**
     * Decrypt sensitive credentials from storage config array.
     */
    protected function decryptConfig(array $config): array
    {
        if (! empty($config['secret'])) {
            try {
                $config['secret'] = Crypt::decryptString($config['secret']);
            } catch (\Throwable $e) {
                // If not encrypted or decryption fails, retain value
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

    /*
    |--------------------------------------------------------------------------
    | TenantStorageInterface Delegations (With Dual-Read Fallback)
    |--------------------------------------------------------------------------
    */

    public function put(string $path, $contents, array $options = []): bool
    {
        return $this->adapter()->put($path, $contents, $options);
    }

    public function get(string $path): ?string
    {
        $content = $this->adapter()->get($path);
        if ($content !== null) {
            return $content;
        }

        if ($this->dualReadEnabled) {
            $fallback = $this->getFallbackAdapter();
            if ($fallback && $fallback->exists($path)) {
                return $fallback->get($path);
            }
        }

        return null;
    }

    public function delete(string $path): bool
    {
        return $this->adapter()->delete($path);
    }

    public function exists(string $path): bool
    {
        if ($this->adapter()->exists($path)) {
            return true;
        }

        if ($this->dualReadEnabled) {
            $fallback = $this->getFallbackAdapter();

            return $fallback ? $fallback->exists($path) : false;
        }

        return false;
    }

    public function temporaryUrl(string $path, DateTimeInterface $expiration, array $options = []): string
    {
        return $this->adapter()->temporaryUrl($path, $expiration, $options);
    }

    public function publicUrl(string $path): string
    {
        return $this->adapter()->publicUrl($path);
    }

    public function copy(string $from, string $to): bool
    {
        return $this->adapter()->copy($from, $to);
    }

    public function move(string $from, string $to): bool
    {
        return $this->adapter()->move($from, $to);
    }

    public function size(string $path): int
    {
        if ($this->adapter()->exists($path)) {
            return $this->adapter()->size($path);
        }

        if ($this->dualReadEnabled) {
            $fallback = $this->getFallbackAdapter();
            if ($fallback && $fallback->exists($path)) {
                return $fallback->size($path);
            }
        }

        return 0;
    }

    public function mimeType(string $path): string
    {
        return $this->adapter()->mimeType($path);
    }

    public function readStream(string $path)
    {
        $stream = $this->adapter()->readStream($path);
        if ($stream !== null) {
            return $stream;
        }

        if ($this->dualReadEnabled) {
            $fallback = $this->getFallbackAdapter();
            if ($fallback && $fallback->exists($path)) {
                return $fallback->readStream($path);
            }
        }

        return null;
    }

    public function writeStream(string $path, $resource, array $options = []): bool
    {
        return $this->adapter()->writeStream($path, $resource, $options);
    }

    public function allFiles(?string $directory = null): array
    {
        return $this->adapter()->allFiles($directory);
    }

    public function stream(string $path, ?string $filename = null, array $headers = []): StreamedResponse
    {
        if ($this->adapter()->exists($path)) {
            return $this->adapter()->stream($path, $filename, $headers);
        }

        if ($this->dualReadEnabled) {
            $fallback = $this->getFallbackAdapter();
            if ($fallback && $fallback->exists($path)) {
                return $fallback->stream($path, $filename, $headers);
            }
        }

        return $this->adapter()->stream($path, $filename, $headers);
    }

    public function supportsVersioning(): bool
    {
        return $this->adapter()->supportsVersioning();
    }

    public function supportsObjectLock(): bool
    {
        return $this->adapter()->supportsObjectLock();
    }

    public function supportsRetention(): bool
    {
        return $this->adapter()->supportsRetention();
    }

    public function supportsLegalHold(): bool
    {
        return $this->adapter()->supportsLegalHold();
    }

    public function supportsSSE(): bool
    {
        return $this->adapter()->supportsSSE();
    }

    public function applyWormLock(string $path, DateTimeInterface $until): bool
    {
        return $this->adapter()->applyWormLock($path, $until);
    }

    public function getProviderName(): string
    {
        return $this->adapter()->getProviderName();
    }

    public function getDiskName(): string
    {
        return $this->adapter()->getDiskName();
    }
}
