<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Services\Backup\Drivers;

/**
 * S3StorageDriver handles Cloudflare R2 and AWS S3 destinations.
 * Canonical alias for S3BackupStorageDriver adhering to master architecture spec.
 */
class S3StorageDriver extends S3BackupStorageDriver {}
