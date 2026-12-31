<?php

declare(strict_types=1);

namespace App\Ship\Storage\Adapters;

use DateTimeInterface;

class R2TenantStorage extends AbstractTenantStorageAdapter
{
    public function temporaryUrl(string $path, DateTimeInterface $expiration, array $options = []): string
    {
        $normalized = $this->normalizePath($path);

        return $this->disk()->temporaryUrl($normalized, $expiration, $options);
    }

    public function publicUrl(string $path): string
    {
        $normalized = $this->normalizePath($path);
        $baseUrl = rtrim((string) ($this->config['url'] ?? config("filesystems.disks.{$this->diskName}.url", '')), '/');

        if (! empty($baseUrl)) {
            return $baseUrl.'/'.$normalized;
        }

        return $this->disk()->url($normalized);
    }

    public function supportsVersioning(): bool
    {
        return true;
    }

    public function supportsObjectLock(): bool
    {
        // Cloudflare R2 does not support native S3 Object Lock compliance mode yet
        return false;
    }

    public function supportsRetention(): bool
    {
        return true;
    }

    public function supportsLegalHold(): bool
    {
        return false;
    }

    public function supportsSSE(): bool
    {
        return true;
    }

    public function applyWormLock(string $path, DateTimeInterface $until): bool
    {
        // R2 uses software immutability enforcement
        return false;
    }

    public function getProviderName(): string
    {
        return 'r2';
    }
}
