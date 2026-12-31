<?php

declare(strict_types=1);

namespace App\Ship\Tenancy\Bootstrappers;

use App\Ship\Storage\Services\TenantStorageManager;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Stancl\Tenancy\Contracts\TenancyBootstrapper;
use Stancl\Tenancy\Contracts\Tenant;

class DynamicTenantStorageBootstrapper implements TenancyBootstrapper
{
    protected Application $app;

    protected array $originalDisksConfig = [];

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    public function bootstrap(Tenant $tenant)
    {
        // 1. Invalidate any cached adapter in TenantStorageManager
        if ($this->app->bound(TenantStorageManager::class)) {
            $this->app->make(TenantStorageManager::class)->purge();
        }

        $tenantKey = (string) $tenant->getTenantKey();

        // 2. Configure prefix and credentials for platform cloud disks (R2 / S3) if configured
        $centralDestination = method_exists($tenant, 'getActiveStorageDestination') ? $tenant->getActiveStorageDestination() : null;
        if ($centralDestination && in_array($centralDestination->driver, ['r2', 's3'], true)) {
            $destDriver = $centralDestination->driver;
            $cloudConfig = [
                'driver' => 's3',
                'key' => $centralDestination->username ?: (string) Config::get("filesystems.disks.{$destDriver}.key", ''),
                'secret' => $centralDestination->decrypted_password ?: (string) Config::get("filesystems.disks.{$destDriver}.secret", ''),
                'region' => ! empty($centralDestination->port) ? (string) $centralDestination->port : (string) Config::get("filesystems.disks.{$destDriver}.region", 'auto'),
                'bucket' => $centralDestination->root_path ?: 'maccpro-backups',
                'endpoint' => $centralDestination->host ?: Config::get("filesystems.disks.{$destDriver}.endpoint"),
                'url' => (string) ($tenant->storage_public_url ?: Config::get("filesystems.disks.{$destDriver}.url", '')),
                'use_path_style_endpoint' => true,
                'root' => "tenants/{$tenantKey}/app/public",
                'throw' => false,
            ];

            $this->originalDisksConfig[$destDriver] = Config::get("filesystems.disks.{$destDriver}");
            Config::set("filesystems.disks.{$destDriver}", $cloudConfig);
            Storage::forgetDisk($destDriver);

            // Dynamically scope 'public' disk to this cloud storage so standard $file->store('...', 'public')
            // writes directly to the tenant's Cloudflare R2 / S3 bucket!
            $this->originalDisksConfig['public'] = Config::get('filesystems.disks.public');
            Config::set('filesystems.disks.public', array_merge($cloudConfig, [
                'visibility' => 'public',
            ]));
            Storage::forgetDisk('public');

            $this->originalDisksConfig['tenant_disk'] = Config::get('filesystems.tenant_disk');
            Config::set('filesystems.tenant_disk', $destDriver);
        } else {
            $platformDisk = config('filesystems.tenant_disk', 'public');
            if (in_array($platformDisk, ['r2', 's3'], true)) {
                $this->originalDisksConfig[$platformDisk] = Config::get("filesystems.disks.{$platformDisk}");
                $tenantPrefix = "tenants/{$tenantKey}/app/public";
                Config::set("filesystems.disks.{$platformDisk}.root", $tenantPrefix);
                Storage::forgetDisk($platformDisk);
            }
        }

        // 3. Configure Bring-Your-Own-Storage (BYOS) if tenant has custom credentials
        $storageDriver = (string) ($tenant->storage_driver ?? 'local');
        $storageConfig = (array) ($tenant->storage_config ?? []);

        if ($storageDriver === 'custom_remote' && ! empty($storageConfig)) {
            $config = $this->decryptConfig($storageConfig);

            $byosConfig = [
                'driver' => 's3',
                'key' => $config['key'] ?? '',
                'secret' => $config['secret'] ?? '',
                'region' => $config['region'] ?? 'auto',
                'bucket' => $config['bucket'] ?? '',
                'url' => $config['url'] ?? null,
                'endpoint' => $config['endpoint'] ?? null,
                'use_path_style_endpoint' => filter_var($config['use_path_style_endpoint'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'root' => $config['root'] ?? "tenants/{$tenantKey}/app/public",
                'throw' => false,
            ];

            Config::set('filesystems.disks.tenant_byos', $byosConfig);
            Storage::forgetDisk('tenant_byos');

            $this->originalDisksConfig['public'] = Config::get('filesystems.disks.public');
            Config::set('filesystems.disks.public', array_merge($byosConfig, [
                'visibility' => 'public',
            ]));
            Storage::forgetDisk('public');

            $this->originalDisksConfig['tenant_disk'] = Config::get('filesystems.tenant_disk');
            Config::set('filesystems.tenant_disk', 'tenant_byos');
        }
    }

    public function revert()
    {
        // 1. Invalidate cached adapter in TenantStorageManager
        if ($this->app->bound(TenantStorageManager::class)) {
            $this->app->make(TenantStorageManager::class)->purge();
        }

        // 2. Restore platform disks config
        foreach ($this->originalDisksConfig as $key => $originalConfig) {
            if ($key === 'tenant_disk') {
                Config::set('filesystems.tenant_disk', $originalConfig);
            } else {
                Config::set("filesystems.disks.{$key}", $originalConfig);
                Storage::forgetDisk($key);
            }
        }
        $this->originalDisksConfig = [];

        // 3. Remove temporary BYOS disk if set
        if (Config::has('filesystems.disks.tenant_byos')) {
            Config::set('filesystems.disks.tenant_byos', null);
            Storage::forgetDisk('tenant_byos');
        }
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
}
