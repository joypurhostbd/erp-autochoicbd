<?php

declare(strict_types=1);

namespace App\Ship\Storage\Adapters;

use Aws\S3\S3Client;
use DateTimeInterface;
use Illuminate\Support\Facades\Log;

class S3TenantStorage extends AbstractTenantStorageAdapter
{
    public function temporaryUrl(string $path, DateTimeInterface $expiration, array $options = []): string
    {
        $normalized = $this->normalizePath($path);

        return $this->disk()->temporaryUrl($normalized, $expiration, $options);
    }

    public function publicUrl(string $path): string
    {
        $normalized = $this->normalizePath($path);

        return $this->disk()->url($normalized);
    }

    public function supportsVersioning(): bool
    {
        return true;
    }

    public function supportsObjectLock(): bool
    {
        return true;
    }

    public function supportsRetention(): bool
    {
        return true;
    }

    public function supportsLegalHold(): bool
    {
        return true;
    }

    public function supportsSSE(): bool
    {
        return true;
    }

    public function applyWormLock(string $path, DateTimeInterface $until): bool
    {
        $normalized = $this->normalizePath($path);

        try {
            // AWS S3 PutObjectRetention via S3Client if configured
            $adapter = $this->disk()->getAdapter();
            if (method_exists($adapter, 'getClient')) {
                /** @var S3Client $client */
                $client = $adapter->getClient();
                $bucket = (string) ($this->config['bucket'] ?? '');

                if ($bucket !== '') {
                    $client->putObjectRetention([
                        'Bucket' => $bucket,
                        'Key' => $normalized,
                        'Retention' => [
                            'Mode' => 'COMPLIANCE',
                            'RetainUntilDate' => $until->format('c'),
                        ],
                    ]);

                    return true;
                }
            }
        } catch (\Throwable $e) {
            Log::warning("S3 applyWormLock failed for {$normalized}: ".$e->getMessage());
        }

        return false;
    }

    public function getProviderName(): string
    {
        return 's3';
    }
}
