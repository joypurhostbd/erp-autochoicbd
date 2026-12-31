<?php

declare(strict_types=1);

namespace App\Ship\Storage\Adapters;

use App\Ship\Storage\Contracts\TenantStorageInterface;
use App\Ship\Storage\Exceptions\ImmutableDocumentException;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

abstract class AbstractTenantStorageAdapter implements TenantStorageInterface
{
    protected string $diskName;

    protected array $config;

    public function __construct(string $diskName, array $config = [])
    {
        $this->diskName = $diskName;
        $this->config = $config;
    }

    /**
     * Get underlying Laravel filesystem disk.
     */
    protected function disk(): Filesystem
    {
        return Storage::disk($this->diskName);
    }

    /**
     * Sanitize and normalize relative path to prevent path traversal attacks.
     */
    public function normalizePath(string $path): string
    {
        $clean = ltrim(str_replace(['\\', '..'], ['/', ''], $path), '/');
        if ($clean === '') {
            throw new InvalidArgumentException('Storage path cannot be empty.');
        }

        return $clean;
    }

    public const ARCHIVED_DOCUMENTS_DIR = 'archived_documents/';

    protected bool $immutabilityEnforced = true;

    /**
     * Check if a given path belongs to the protected immutable directory.
     */
    public function isImmutablePath(string $path): bool
    {
        return str_starts_with($this->normalizePath($path), self::ARCHIVED_DOCUMENTS_DIR);
    }

    /**
     * Temporarily execute a callback bypassing immutability protection (e.g. migration sync).
     */
    public function withoutImmutability(callable $callback)
    {
        $previous = $this->immutabilityEnforced;
        $this->immutabilityEnforced = false;
        try {
            return $callback($this);
        } finally {
            $this->immutabilityEnforced = $previous;
        }
    }

    public function put(string $path, $contents, array $options = []): bool
    {
        $normalized = $this->normalizePath($path);
        if ($this->immutabilityEnforced && $this->isImmutablePath($normalized) && $this->disk()->exists($normalized)) {
            throw new ImmutableDocumentException("Cannot overwrite immutable document at: {$normalized}");
        }

        return $this->disk()->put($normalized, $contents, $options);
    }

    public function get(string $path): ?string
    {
        $normalized = $this->normalizePath($path);
        if (! $this->disk()->exists($normalized)) {
            return null;
        }

        return $this->disk()->get($normalized);
    }

    public function delete(string $path): bool
    {
        $normalized = $this->normalizePath($path);
        if ($this->immutabilityEnforced && $this->isImmutablePath($normalized)) {
            throw new ImmutableDocumentException("Cannot delete immutable document at: {$normalized}");
        }

        return $this->disk()->delete($normalized);
    }

    public function exists(string $path): bool
    {
        $normalized = $this->normalizePath($path);

        return $this->disk()->exists($normalized);
    }

    public function copy(string $from, string $to): bool
    {
        return $this->disk()->copy($this->normalizePath($from), $this->normalizePath($to));
    }

    public function move(string $from, string $to): bool
    {
        $fromNorm = $this->normalizePath($from);
        $toNorm = $this->normalizePath($to);
        if ($this->immutabilityEnforced && ($this->isImmutablePath($fromNorm) || ($this->isImmutablePath($toNorm) && $this->disk()->exists($toNorm)))) {
            throw new ImmutableDocumentException("Cannot move or overwrite immutable document at: {$fromNorm}");
        }

        return $this->disk()->move($fromNorm, $toNorm);
    }

    public function size(string $path): int
    {
        return $this->disk()->size($this->normalizePath($path));
    }

    public function mimeType(string $path): string
    {
        $mime = $this->disk()->mimeType($this->normalizePath($path));

        return $mime ?: 'application/octet-stream';
    }

    public function readStream(string $path)
    {
        return $this->disk()->readStream($this->normalizePath($path));
    }

    public function writeStream(string $path, $resource, array $options = []): bool
    {
        $normalized = $this->normalizePath($path);
        if ($this->immutabilityEnforced && $this->isImmutablePath($normalized) && $this->disk()->exists($normalized)) {
            throw new ImmutableDocumentException("Cannot overwrite immutable document at: {$normalized}");
        }

        return $this->disk()->writeStream($normalized, $resource, $options);
    }

    public function allFiles(?string $directory = null): array
    {
        $dir = $directory ? $this->normalizePath($directory) : '';

        return $this->disk()->allFiles($dir);
    }

    public function stream(string $path, ?string $filename = null, array $headers = []): StreamedResponse
    {
        $normalized = $this->normalizePath($path);
        $name = $filename ?: basename($normalized);
        $mime = $this->mimeType($normalized);

        $defaultHeaders = [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.addslashes($name).'"',
        ];

        return response()->stream(
            function () use ($normalized) {
                $stream = $this->readStream($normalized);
                if ($stream === null || ! is_resource($stream)) {
                    return;
                }
                fpassthru($stream);
                if (is_resource($stream)) {
                    fclose($stream);
                }
            },
            200,
            array_merge($defaultHeaders, $headers)
        );
    }

    public function getDiskName(): string
    {
        return $this->diskName;
    }
}
