<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Services\Backup;

use App\Modules\SuperAdmin\Dtos\ManifestDTO;
use Illuminate\Support\Facades\File;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use ZipArchive;

class FileBackupEngine
{
    /**
     * Exclusion patterns (matches against normalized relative paths).
     */
    protected array $excludedSubstrings = [
        DIRECTORY_SEPARATOR.'framework'.DIRECTORY_SEPARATOR,
        DIRECTORY_SEPARATOR.'logs'.DIRECTORY_SEPARATOR,
        DIRECTORY_SEPARATOR.'debugbar'.DIRECTORY_SEPARATOR,
        DIRECTORY_SEPARATOR.'cache'.DIRECTORY_SEPARATOR,
        DIRECTORY_SEPARATOR.'sessions'.DIRECTORY_SEPARATOR,
        DIRECTORY_SEPARATOR.'views'.DIRECTORY_SEPARATOR,
        DIRECTORY_SEPARATOR.'testing'.DIRECTORY_SEPARATOR,
        DIRECTORY_SEPARATOR.'backups'.DIRECTORY_SEPARATOR,
        DIRECTORY_SEPARATOR.'.git'.DIRECTORY_SEPARATOR,
        DIRECTORY_SEPARATOR.'node_modules'.DIRECTORY_SEPARATOR,
        DIRECTORY_SEPARATOR.'vendor'.DIRECTORY_SEPARATOR,
        '.temp',
        '.part',
    ];

    /**
     * Resolve root scan directories for a given scope.
     *
     * @param  string  $scope  system_wide, central_only, single_tenant
     * @return array Array of absolute directory paths to scan
     */
    public function resolveScanDirectories(string $scope, ?string $tenantId = null): array
    {
        $dirs = [];
        $storageRoot = base_path('storage');

        if ($scope === 'single_tenant' && $tenantId) {
            $candidatePaths = [
                "{$storageRoot}/tenant{$tenantId}/app",
                "{$storageRoot}/tenant_{$tenantId}/app",
                "{$storageRoot}/tenant{$tenantId}",
                "{$storageRoot}/tenant_{$tenantId}",
                storage_path("app/public/tenant{$tenantId}"),
                storage_path("app/public/tenants/{$tenantId}"),
                storage_path("app/tenant{$tenantId}"),
                storage_path("app/tenants/{$tenantId}"),
            ];

            foreach ($candidatePaths as $path) {
                if (File::isDirectory($path) && ! in_array($path, $dirs, true)) {
                    $dirs[] = $path;
                }
            }

            if (empty($dirs)) {
                $defaultTenantPath = "{$storageRoot}/tenant{$tenantId}/app/public";
                File::ensureDirectoryExists($defaultTenantPath);
                $dirs[] = $defaultTenantPath;
            }

            return $dirs;
        }

        // System-wide: Central app storage + ALL tenant storages
        $centralPublic = storage_path('app/public');
        $centralPrivate = storage_path('app/private');

        if (File::isDirectory($centralPublic)) {
            $dirs[] = $centralPublic;
        }
        if (File::isDirectory($centralPrivate)) {
            $dirs[] = $centralPrivate;
        }

        // Dynamically find all tenant directories in storage/
        $tenantDirs = glob("{$storageRoot}/tenant*", GLOB_ONLYDIR);
        if (! empty($tenantDirs)) {
            foreach ($tenantDirs as $td) {
                $appSubDir = "{$td}/app";
                if (File::isDirectory($appSubDir)) {
                    $dirs[] = $appSubDir;
                } else {
                    $dirs[] = $td;
                }
            }
        }

        // Also check if any tenants exist in storage/app/tenants or storage/app/public/tenants
        $subTenants = glob(storage_path('app/tenants/*'), GLOB_ONLYDIR);
        if (! empty($subTenants)) {
            foreach ($subTenants as $std) {
                $dirs[] = $std;
            }
        }

        // Legacy / direct public uploads if present
        $publicUploads = public_path('uploads');
        if (File::isDirectory($publicUploads)) {
            $dirs[] = $publicUploads;
        }

        return array_values(array_unique($dirs));
    }

    /**
     * Perform differential scan and archive creation.
     *
     * @param  array  $scanDirs  Absolute directory paths to scan
     * @param  string  $outputZipPath  Target archive .zip path
     * @param  string  $mode  'full' or 'incremental'
     * @param  array  $parentFilesIndex  Array of [relative_path => [size, mtime, hash]]
     * @param  string|null  $archivePassword  Optional AES-256 archive password
     * @return array [archive_path, files_count, files_added, files_modified, files_deleted, uncompressed_size, compressed_size, files_index]
     */
    public function packageFiles(
        array $scanDirs,
        string $outputZipPath,
        string $mode = 'full',
        array $parentFilesIndex = [],
        ?ManifestDTO $manifestTemplate = null,
        ?string $archivePassword = null
    ): array {
        File::ensureDirectoryExists(dirname($outputZipPath));

        $zip = new ZipArchive;
        if ($zip->open($outputZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException("Cannot create zip archive at: {$outputZipPath}");
        }

        if (! empty($archivePassword)) {
            $zip->setPassword($archivePassword);
        }

        $filesCount = 0;
        $filesAdded = 0;
        $filesModified = 0;
        $uncompressedSize = 0;
        $currentFilesIndex = [];
        $scannedRelativePaths = [];

        $storageRoot = base_path('storage');
        $publicRoot = public_path();

        foreach ($scanDirs as $scanDir) {
            if (! File::isDirectory($scanDir)) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($scanDir, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::LEAVES_ONLY
            );

            /** @var SplFileInfo $file */
            foreach ($iterator as $file) {
                if (! $file->isFile()) {
                    continue;
                }

                $realPath = $file->getRealPath();
                if ($this->isExcluded($realPath)) {
                    continue;
                }

                $filesCount++;
                $fileSize = (int) $file->getSize();
                $mtime = (int) $file->getMTime();

                if (str_starts_with($realPath, $storageRoot)) {
                    $relPath = ltrim(substr($realPath, strlen($storageRoot)), '/\\');
                } elseif (str_starts_with($realPath, $publicRoot)) {
                    $relPath = 'public/'.ltrim(substr($realPath, strlen($publicRoot)), '/\\');
                } else {
                    $relPath = basename(dirname($realPath)).'/'.basename($realPath);
                }
                $relPath = str_replace('\\', '/', $relPath);
                $scannedRelativePaths[$relPath] = true;

                // Check diff against parent manifest
                $shouldInclude = true;
                $isNew = false;
                $isModified = false;

                if ($mode === 'incremental' && ! empty($parentFilesIndex)) {
                    if (! isset($parentFilesIndex[$relPath])) {
                        // New file
                        $shouldInclude = true;
                        $isNew = true;
                    } else {
                        $parentInfo = $parentFilesIndex[$relPath];
                        $parentSize = (int) ($parentInfo['size'] ?? 0);
                        $parentMtime = (int) ($parentInfo['mtime'] ?? 0);

                        if ($fileSize === $parentSize && $mtime === $parentMtime) {
                            // Unchanged, reuse parent hash
                            $currentFilesIndex[$relPath] = [
                                'size' => $fileSize,
                                'mtime' => $mtime,
                                'hash' => $parentInfo['hash'] ?? '',
                            ];

                            continue; // Skip adding to incremental archive!
                        }

                        // Size or mtime differs, calculate SHA-256
                        $currentHash = $this->calculateChunkedSha256($realPath);
                        if ($currentHash === ($parentInfo['hash'] ?? '')) {
                            // Touch only, content is identical
                            $currentFilesIndex[$relPath] = [
                                'size' => $fileSize,
                                'mtime' => $mtime,
                                'hash' => $currentHash,
                            ];

                            continue;
                        }

                        $shouldInclude = true;
                        $isModified = true;
                    }
                } else {
                    $isNew = true;
                }

                $hash = $this->calculateChunkedSha256($realPath);
                $currentFilesIndex[$relPath] = [
                    'size' => $fileSize,
                    'mtime' => $mtime,
                    'hash' => $hash,
                ];

                if ($shouldInclude) {
                    $zip->addFile($realPath, "files/{$relPath}");
                    if (! empty($archivePassword)) {
                        $zip->setEncryptionName("files/{$relPath}", ZipArchive::EM_AES_256);
                    }
                    $uncompressedSize += $fileSize;

                    if ($isNew) {
                        $filesAdded++;
                    }
                    if ($isModified) {
                        $filesModified++;
                    }
                }
            }
        }

        // Calculate deleted files (files present in parent but missing now)
        $deletedFiles = [];
        if ($mode === 'incremental' && ! empty($parentFilesIndex)) {
            foreach ($parentFilesIndex as $parentRelPath => $info) {
                if (! isset($scannedRelativePaths[$parentRelPath])) {
                    $deletedFiles[] = $parentRelPath;
                }
            }
        }

        // Add manifest.json to zip archive
        if ($manifestTemplate) {
            $manifestData = array_merge($manifestTemplate->toArray(), [
                'files_count' => $filesCount,
                'files_added_count' => $filesAdded,
                'files_modified_count' => $filesModified,
                'files_deleted_count' => count($deletedFiles),
                'files_index' => $currentFilesIndex,
                'deleted_files' => $deletedFiles,
            ]);

            $manifestJson = json_encode($manifestData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            $zip->addFromString('manifest.json', $manifestJson);
        }

        $zip->close();

        return [
            'archive_path' => $outputZipPath,
            'files_count' => $filesCount,
            'files_added' => $filesAdded,
            'files_modified' => $filesModified,
            'files_deleted' => count($deletedFiles),
            'deleted_files' => $deletedFiles,
            'uncompressed_size' => $uncompressedSize,
            'compressed_size' => (int) filesize($outputZipPath),
            'files_index' => $currentFilesIndex,
        ];
    }

    /**
     * Restore files from a backup archive to the storage directory.
     *
     * @return array [restored_count => int, deleted_count => int]
     */
    public function restoreFiles(string $archivePath, ?string $archivePassword = null): array
    {
        $zip = new ZipArchive;
        if ($zip->open($archivePath) !== true) {
            throw new \RuntimeException("Cannot open archive for restore: {$archivePath}");
        }

        if (! empty($archivePassword)) {
            $zip->setPassword($archivePassword);
        }

        $manifestContent = $zip->getFromName('manifest.json');
        $manifest = $manifestContent ? json_decode($manifestContent, true) : [];

        $storageRoot = base_path('storage');
        $publicRoot = public_path();
        $restoredCount = 0;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryName = $zip->getNameIndex($i);

            if (! str_starts_with($entryName, 'files/')) {
                continue;
            }

            $relPath = substr($entryName, 6); // remove 'files/' prefix
            if (str_starts_with($relPath, 'public/')) {
                $targetPath = $publicRoot.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, substr($relPath, 7));
            } else {
                $targetPath = $storageRoot.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relPath);
            }

            File::ensureDirectoryExists(dirname($targetPath));

            $stream = $zip->getStream($entryName);
            if ($stream) {
                $outFp = fopen($targetPath, 'wb');
                stream_copy_to_stream($stream, $outFp);
                fclose($outFp);
                fclose($stream);
                $restoredCount++;
            }
        }

        $zip->close();

        // Remove files marked in deleted_files manifest
        $deletedCount = 0;
        if (! empty($manifest['deleted_files']) && is_array($manifest['deleted_files'])) {
            foreach ($manifest['deleted_files'] as $delRelPath) {
                if (str_starts_with($delRelPath, 'public/')) {
                    $targetDel = $publicRoot.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, substr($delRelPath, 7));
                } else {
                    $targetDel = $storageRoot.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $delRelPath);
                }
                if (File::exists($targetDel)) {
                    @unlink($targetDel);
                    $deletedCount++;
                }
            }
        }

        return [
            'restored_count' => $restoredCount,
            'deleted_count' => $deletedCount,
        ];
    }

    protected function isExcluded(string $path): bool
    {
        foreach ($this->excludedSubstrings as $sub) {
            if (str_contains($path, $sub)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Compute SHA-256 hash using 64KB buffer without loading full file into memory.
     */
    protected function calculateChunkedSha256(string $filePath): string
    {
        $ctx = hash_init('sha256');
        $fh = @fopen($filePath, 'rb');
        if (! $fh) {
            return '';
        }

        while (! feof($fh)) {
            hash_update($ctx, fread($fh, 65536));
        }

        fclose($fh);

        return hash_final($ctx);
    }
}
