<?php

declare(strict_types=1);

namespace App\Ship\Storage\Adapters;

use DateTimeInterface;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;

class LocalTenantStorage extends AbstractTenantStorageAdapter
{
    public function temporaryUrl(string $path, DateTimeInterface $expiration, array $options = []): string
    {
        $normalized = $this->normalizePath($path);

        if (Route::has('stancl.tenancy.asset')) {
            return URL::temporarySignedRoute(
                'stancl.tenancy.asset',
                $expiration,
                ['path' => $normalized]
            );
        }

        if (function_exists('tenant_asset') && function_exists('tenant') && tenant()) {
            return tenant_asset($normalized);
        }

        return url('/tenancy/assets/'.$normalized);
    }

    public function publicUrl(string $path): string
    {
        $normalized = $this->normalizePath($path);

        if (function_exists('tenant_asset') && function_exists('tenant') && tenant()) {
            return tenant_asset($normalized);
        }

        return url('/tenancy/assets/'.$normalized);
    }

    public function supportsVersioning(): bool
    {
        return false;
    }

    public function supportsObjectLock(): bool
    {
        return false;
    }

    public function supportsRetention(): bool
    {
        return false;
    }

    public function supportsLegalHold(): bool
    {
        return false;
    }

    public function supportsSSE(): bool
    {
        return false;
    }

    public function applyWormLock(string $path, DateTimeInterface $until): bool
    {
        // Local NVMe software-level immutability marker
        return false;
    }

    public function getProviderName(): string
    {
        return 'local';
    }
}
