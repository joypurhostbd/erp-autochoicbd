<?php

declare(strict_types=1);

namespace App\Ship\Storage\Contracts;

use DateTimeInterface;
use Symfony\Component\HttpFoundation\StreamedResponse;

interface TenantStorageInterface
{
    /**
     * Store raw file content at the given path.
     *
     * @param  string  $path  Target relative path within tenant namespace
     * @param  mixed  $contents  Raw content (string) or stream resource
     * @param  array  $options  Driver-specific upload options (e.g. visibility, mimetype)
     */
    public function put(string $path, $contents, array $options = []): bool;

    /**
     * Retrieve file content as a string.
     *
     * @param  string  $path  Relative path
     */
    public function get(string $path): ?string;

    /**
     * Delete a file at the given path.
     *
     * @param  string  $path  Relative path
     */
    public function delete(string $path): bool;

    /**
     * Determine if a file exists at the given path.
     *
     * @param  string  $path  Relative path
     */
    public function exists(string $path): bool;

    /**
     * Generate a secure, short-lived signed URL for private documents.
     *
     * @param  string  $path  Relative path
     * @param  DateTimeInterface  $expiration  Expiration time
     * @param  array  $options  Driver-specific signing options
     */
    public function temporaryUrl(string $path, DateTimeInterface $expiration, array $options = []): string;

    /**
     * Generate a publicly accessible URL (direct CDN or storage URL) for public assets.
     *
     * @param  string  $path  Relative path
     */
    public function publicUrl(string $path): string;

    /**
     * Copy a file from one path to another within the tenant namespace.
     *
     * @param  string  $from  Source relative path
     * @param  string  $to  Destination relative path
     */
    public function copy(string $from, string $to): bool;

    /**
     * Move a file from one path to another within the tenant namespace.
     *
     * @param  string  $from  Source relative path
     * @param  string  $to  Destination relative path
     */
    public function move(string $from, string $to): bool;

    /**
     * Get file size in bytes.
     *
     * @param  string  $path  Relative path
     */
    public function size(string $path): int;

    /**
     * Get file MIME type.
     *
     * @param  string  $path  Relative path
     */
    public function mimeType(string $path): string;

    /**
     * Get read stream resource for large files (avoids loading full file into memory).
     *
     * @param  string  $path  Relative path
     * @return mixed Stream resource or null
     */
    public function readStream(string $path);

    /**
     * Write a stream resource directly to storage.
     *
     * @param  string  $path  Target relative path
     * @param  mixed  $resource  Stream resource
     * @param  array  $options  Upload options
     */
    public function writeStream(string $path, $resource, array $options = []): bool;

    /**
     * List all files in a given directory (recursive).
     *
     * @param  string|null  $directory  Target directory (or root if null)
     * @return array<string> Array of relative paths
     */
    public function allFiles(?string $directory = null): array;

    /**
     * Stream a file response directly to the HTTP client with headers.
     *
     * @param  string  $path  Relative path
     * @param  string|null  $filename  Custom download filename
     * @param  array  $headers  Extra HTTP headers
     */
    public function stream(string $path, ?string $filename = null, array $headers = []): StreamedResponse;

    /*
    |--------------------------------------------------------------------------
    | Provider Capabilities (WORM / Security / Encryption)
    |--------------------------------------------------------------------------
    */

    /**
     * Whether the storage provider natively supports object versioning.
     */
    public function supportsVersioning(): bool;

    /**
     * Whether the storage provider supports native WORM Object Lock (e.g. AWS S3 Compliance Mode).
     */
    public function supportsObjectLock(): bool;

    /**
     * Whether the storage provider supports native lifecycle/retention configurations.
     */
    public function supportsRetention(): bool;

    /**
     * Whether the storage provider supports legal hold flags.
     */
    public function supportsLegalHold(): bool;

    /**
     * Whether the storage provider supports Server-Side Encryption (SSE-S3, SSE-KMS, or SSE-C).
     */
    public function supportsSSE(): bool;

    /**
     * Apply WORM immutability lock to a private document until a specified date.
     *
     * @param  string  $path  Relative path
     * @param  DateTimeInterface  $until  Immutability retention expiration date
     * @return bool True if provider lock applied, false if software-enforced lock applied
     */
    public function applyWormLock(string $path, DateTimeInterface $until): bool;

    /**
     * Get canonical provider identifier (e.g. 's3', 'r2', 'local', 'byos').
     */
    public function getProviderName(): string;

    /**
     * Get active underlying Laravel Filesystem disk name.
     */
    public function getDiskName(): string;
}
