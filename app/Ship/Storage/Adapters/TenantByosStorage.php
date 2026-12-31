<?php

declare(strict_types=1);

namespace App\Ship\Storage\Adapters;

use DateTimeInterface;

class TenantByosStorage extends AbstractTenantStorageAdapter
{
    public function temporaryUrl(string $path, DateTimeInterface $expiration, array $options = []): string
    {
        $normalized = $this->normalizePath($path);

        return $this->disk()->temporaryUrl($normalized, $expiration, $options);
    }

    public function publicUrl(string $path): string
    {
        $normalized = $this->normalizePath($path);
        $baseUrl = rtrim((string) ($this->config['url'] ?? ''), '/');

        if (! empty($baseUrl)) {
            return $baseUrl.'/'.$normalized;
        }

        return $this->disk()->url($normalized);
    }

    public function supportsVersioning(): bool
    {
        return (bool) ($this->config['versioning'] ?? false);
    }

    public function supportsObjectLock(): bool
    {
        return (bool) ($this->config['object_lock'] ?? false);
    }

    public function supportsRetention(): bool
    {
        return (bool) ($this->config['retention'] ?? false);
    }

    public function supportsLegalHold(): bool
    {
        return (bool) ($this->config['legal_hold'] ?? false);
    }

    public function supportsSSE(): bool
    {
        return true;
    }

    public function applyWormLock(string $path, DateTimeInterface $until): bool
    {
        return false;
    }

    public function getProviderName(): string
    {
        return 'byos';
    }
}
