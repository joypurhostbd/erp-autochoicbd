<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Contracts;

use App\Modules\SuperAdmin\Models\BackupDestination;

interface StorageDriverInterface
{
    /**
     * Upload an archive file to the destination.
     *
     * @param  string  $localFilePath  Absolute path to local file
     * @param  BackupDestination  $destination  Destination record
     * @param  string  $remoteFileName  Target filename on destination
     * @param  string|null  $subDirectory  Optional sub-directory (e.g. 'tenants/pos')
     * @return array [success => bool, remote_path => string, latency_ms => int, message => string]
     */
    public function upload(string $localFilePath, BackupDestination $destination, string $remoteFileName, ?string $subDirectory = null): array;

    /**
     * Test connection handshake and directory writeability.
     *
     * @return array [success => bool, latency_ms => int, message => string]
     */
    public function testConnection(BackupDestination $destination): array;

    /**
     * Delete a remote backup archive.
     */
    public function delete(BackupDestination $destination, string $remotePath): bool;

    /**
     * Download or read stream from destination to a local destination file.
     */
    public function downloadToLocal(BackupDestination $destination, string $remotePath, string $targetLocalPath): bool;
}
