<?php

declare(strict_types=1);

namespace App\Ship\Deployment\Services;

use App\Ship\Deployment\Exceptions\DeploymentLockException;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Dual-layer atomic deployment lock (Cache::lock + local flock file) to prevent
 * overlapping Git deployments across concurrent HTTP, Webhook, and CLI triggers.
 */
class DeploymentLockManager
{
    private const string CACHE_LOCK_KEY = 'git_deploy:global_lock';

    private const string META_CACHE_KEY = 'git_deploy:lock_meta';

    private ?Lock $cacheLock = null;

    /** @var resource|null */
    private $fileHandle = null;

    private string $lockFilePath;

    public function __construct(?string $lockFilePath = null)
    {
        $this->lockFilePath = $lockFilePath ?: storage_path('framework/git-deploy.lock');
    }

    /**
     * Acquire the exclusive deployment lock without blocking.
     */
    public function acquire(?int $ttlSeconds = null, ?string $owner = null): bool
    {
        $ttl = max(30, $ttlSeconds ?? (int) config('git_deploy.lock_ttl_seconds', 600));

        // 1. Atomic cache lock
        $lock = Cache::lock(self::CACHE_LOCK_KEY, $ttl);
        if (! $lock->get()) {
            return false;
        }

        // 2. Filesystem flock fallback (protects even when cache driver is 'array')
        $dir = dirname($this->lockFilePath);
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $handle = @fopen($this->lockFilePath, 'c+');
        if ($handle === false) {
            $lock->release();

            return false;
        }

        if (! @flock($handle, LOCK_EX | LOCK_NB)) {
            @fclose($handle);
            $lock->release();

            return false;
        }

        @ftruncate($handle, 0);
        @fwrite($handle, json_encode([
            'owner' => $owner ?? 'system',
            'acquired_at' => now()->toIso8601String(),
            'pid' => getmypid(),
        ]) ?: '{}');
        @fflush($handle);

        $this->cacheLock = $lock;
        $this->fileHandle = $handle;

        Cache::put(self::META_CACHE_KEY, [
            'owner' => $owner ?? 'system',
            'acquired_at' => now()->toIso8601String(),
        ], $ttl);

        return true;
    }

    /**
     * Release the currently held deployment lock.
     */
    public function release(): void
    {
        if (is_resource($this->fileHandle)) {
            @flock($this->fileHandle, LOCK_UN);
            @fclose($this->fileHandle);
            $this->fileHandle = null;
        }

        if ($this->cacheLock !== null) {
            try {
                $this->cacheLock->release();
            } catch (Throwable) {
                // Lock may already have expired naturally.
            }
            $this->cacheLock = null;
            Cache::forget(self::META_CACHE_KEY);
        }
    }

    /**
     * Check non-invasively whether a deployment lock is currently held by any process.
     * Never acquires CACHE_LOCK_KEY during status probes to avoid blocking real deployments.
     */
    public function isLocked(): bool
    {
        if (is_array(Cache::get(self::META_CACHE_KEY))) {
            return true;
        }

        if (is_file($this->lockFilePath)) {
            $handle = @fopen($this->lockFilePath, 'c+');
            if ($handle !== false) {
                $canLock = @flock($handle, LOCK_EX | LOCK_NB);
                if ($canLock) {
                    @flock($handle, LOCK_UN);
                }
                @fclose($handle);

                return ! $canLock;
            }
        }

        return false;
    }

    /**
     * Return lock metadata for status displays.
     *
     * @return array{locked: bool, owner: ?string, acquired_at: ?string}
     */
    public function lockInfo(): array
    {
        $locked = $this->isLocked();
        if (! $locked) {
            return ['locked' => false, 'owner' => null, 'acquired_at' => null];
        }

        $meta = Cache::get(self::META_CACHE_KEY);
        if (! is_array($meta) && is_file($this->lockFilePath)) {
            $raw = @file_get_contents($this->lockFilePath);
            $decoded = $raw ? json_decode($raw, true) : null;
            if (is_array($decoded)) {
                $meta = $decoded;
            }
        }

        return [
            'locked' => true,
            'owner' => isset($meta['owner']) ? (string) $meta['owner'] : null,
            'acquired_at' => isset($meta['acquired_at']) ? (string) $meta['acquired_at'] : null,
        ];
    }

    /**
     * Execute a callback exclusively under the deployment lock.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     *
     * @throws DeploymentLockException
     */
    public function runExclusive(callable $callback, ?int $ttlSeconds = null, ?string $owner = null): mixed
    {
        if (! $this->acquire($ttlSeconds, $owner)) {
            throw new DeploymentLockException('Another deployment is already in progress. Please wait for it to finish.');
        }

        try {
            return $callback();
        } finally {
            $this->release();
        }
    }
}
