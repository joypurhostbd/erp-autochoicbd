<?php

declare(strict_types=1);

namespace App\Ship\Storage\Services;

use App\Ship\Storage\Exceptions\DocumentTamperedException;
use App\Ship\Storage\Models\ArchivedDocument;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentAccessService
{
    public function __construct(
        protected TenantStorageManager $storageManager
    ) {}

    /**
     * Authorize whether the given user has permission to access the archived document.
     */
    public function canAccess(ArchivedDocument $document, ?Authenticatable $user = null): bool
    {
        if (! $user) {
            return false;
        }

        // Super admins have universal access
        if (isset($user->is_super_admin) && $user->is_super_admin) {
            return true;
        }

        // Tenant users with permission or role
        if (method_exists($user, 'hasPermissionTo') && $user->hasPermissionTo('sales-orders.view')) {
            return true;
        }

        if (isset($user->role) && in_array($user->role, ['admin', 'manager', 'owner', 'super_admin'])) {
            return true;
        }

        // Customer portal scoping
        $customerId = $document->metadata['customer_id'] ?? null;
        if ($customerId !== null && isset($user->customer_id) && (int) $user->customer_id === (int) $customerId) {
            return true;
        }

        return false;
    }

    /**
     * Generate a tamper-proof short-lived signed access URL for this document.
     *
     * @param  int  $ttlMinutes  Lifetime in minutes (default: 15)
     * @param  bool  $isDownload  Whether the URL triggers browser download instead of inline view
     */
    public function getSignedUrl(ArchivedDocument $document, int $ttlMinutes = 15, bool $isDownload = false): string
    {
        $adapter = $this->storageManager->adapter();
        $expiration = now()->addMinutes($ttlMinutes);

        // If remote cloud storage supports native signed URLs (e.g. AWS S3)
        if ($adapter->getProviderName() === 's3') {
            try {
                return $adapter->temporaryUrl($document->storage_path, $expiration, [
                    'ResponseContentDisposition' => ($isDownload ? 'attachment' : 'inline').'; filename="'.basename($document->storage_path).'"',
                ]);
            } catch (\Throwable $e) {
                // Fallback to local signed route if remote signing is not configured
            }
        }

        // Standard Laravel HMAC-signed route
        return URL::temporarySignedRoute(
            'tenant.storage.secure-document',
            $expiration,
            [
                'document' => $document->id,
                'download' => $isDownload ? 1 : 0,
            ]
        );
    }

    /**
     * Stream the verified document to HTTP response.
     *
     * @throws DocumentTamperedException
     */
    public function streamDocument(ArchivedDocument $document, bool $asDownload = false): StreamedResponse
    {
        $adapter = $this->storageManager->adapter();

        // Cryptographic integrity check prior to streaming
        $document->assertIntegrity($adapter);

        $filename = basename($document->storage_path);
        $disposition = $asDownload ? 'attachment' : 'inline';

        return $adapter->stream($document->storage_path, $filename, [
            'Content-Disposition' => "{$disposition}; filename=\"{$filename}\"",
            'X-Document-Integrity-SHA256' => $document->sha256_hash,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Get direct public CDN or edge URL for public assets.
     */
    public function getPublicUrl(string $path): string
    {
        return $this->storageManager->adapter()->publicUrl($path);
    }

    /**
     * Get a short-lived download URL for an invoice (TTL: 10 minutes).
     */
    public function getInvoiceDownloadUrl(ArchivedDocument $document): string
    {
        return $this->getSignedUrl($document, 10, true);
    }

    /**
     * Get ultra-short-lived signed URL for high sensitivity files (HR, KYC, Bank slips - TTL: 3 minutes).
     */
    public function getHighSensitivityUrl(ArchivedDocument $document): string
    {
        return $this->getSignedUrl($document, 3, false);
    }

    /**
     * Get download URL for temporary reports and data exports (TTL: 15 minutes).
     */
    public function getExportDownloadUrl(ArchivedDocument $document): string
    {
        return $this->getSignedUrl($document, 15, true);
    }

    /**
     * Stream download response for an archived document.
     */
    public function streamDownload(ArchivedDocument $document): StreamedResponse
    {
        return $this->streamDocument($document, true);
    }
}
