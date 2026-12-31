<?php

declare(strict_types=1);

use App\Ship\Storage\Contracts\TenantStorageInterface;

if (! function_exists('tenant_storage_url')) {
    /**
     * Resolve the public URL for a tenant-isolated storage asset.
     *
     * Seamlessly handles:
     * - Local NVMe tenants (routes through Stancl Tenancy asset route: /tenancy/assets/{path})
     * - Cloud object storage tenants (direct Cloudflare R2 / AWS S3 public CDN URL)
     * - Absolute URLs & Data URIs (returned unchanged)
     * - Legacy paths with leading "storage/" or "tenancy/assets/"
     *
     * @param  string|null  $path  Relative path to asset in tenant storage
     * @param  string|null  $fallback  Fallback URL if path is empty or null
     */
    function tenant_storage_url(?string $path, ?string $fallback = null): ?string
    {
        if ($path === null || trim($path) === '') {
            return $fallback;
        }

        $path = trim($path);

        // Passthrough for already fully-qualified URLs or inline data URIs
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, 'data:')) {
            return $path;
        }

        // Normalize path by stripping leading slashes and legacy prefixes
        $cleanPath = ltrim(str_replace(['\\'], ['/'], $path), '/');

        if (str_starts_with($cleanPath, 'storage/')) {
            $cleanPath = substr($cleanPath, 8);
        } elseif (str_starts_with($cleanPath, 'tenancy/assets/')) {
            $cleanPath = substr($cleanPath, 15);
        }

        $cleanPath = ltrim($cleanPath, '/');
        if ($cleanPath === '') {
            return $fallback;
        }

        // If TenantStorageInterface is bound in container, use it
        if (app()->bound(TenantStorageInterface::class)) {
            try {
                return app(TenantStorageInterface::class)->publicUrl($cleanPath);
            } catch (Throwable) {
                // Fallback gracefully below if adapter throws
            }
        }

        // Fallback for direct Stancl Tenancy asset helper
        if (function_exists('tenant_asset') && function_exists('tenant') && tenant()) {
            return tenant_asset($cleanPath);
        }

        return url('/tenancy/assets/'.$cleanPath);
    }
}
