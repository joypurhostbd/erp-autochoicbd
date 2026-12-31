<?php

declare(strict_types=1);

namespace App\Modules\Settings\Actions;

use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use SplFileInfo;

/**
 * Enterprise Log Rotation Action
 *
 * Responsibilities:
 * 1. Scans application and tenant log directories for files older than retention days (default: 30 days) and prunes them.
 * 2. Identifies active un-rotated single log files (e.g., cron.log, po-reminders.log) exceeding size limits and rotates them.
 * 3. Provides dry-run simulation and structured execution statistics.
 */
class RotateLogsAction
{
    /**
     * Default retention window in days.
     */
    public const DEFAULT_RETENTION_DAYS = 30;

    /**
     * Default maximum file size in bytes before active rotation (10 MB).
     */
    public const DEFAULT_MAX_SIZE_BYTES = 10 * 1024 * 1024;

    /**
     * Execute log rotation and cleanup.
     *
     * @param  int  $days  Retention period in days (files older than this will be deleted)
     * @param  int  $maxSizeBytes  Max file size in bytes before rotating active logs
     * @param  bool  $dryRun  If true, only simulate without deleting or moving files
     * @param  string|null  $customLogsPath  Custom logs directory path (for testing or specific storage)
     * @return array<string, mixed> Structured result report
     */
    public function execute(
        int $days = self::DEFAULT_RETENTION_DAYS,
        int $maxSizeBytes = self::DEFAULT_MAX_SIZE_BYTES,
        bool $dryRun = false,
        ?string $customLogsPath = null
    ): array {
        $days = max(1, $days);
        $cutoffDate = Carbon::now()->subDays($days);
        $baseLogDir = $customLogsPath ?? storage_path('logs');

        $report = [
            'retention_days' => $days,
            'cutoff_date' => $cutoffDate->toIso8601String(),
            'dry_run' => $dryRun,
            'scanned_files_count' => 0,
            'rotated_files' => [],
            'pruned_files' => [],
            'freed_bytes' => 0,
            'errors' => [],
        ];

        if (! File::isDirectory($baseLogDir)) {
            $report['errors'][] = "Logs directory does not exist: {$baseLogDir}";

            return $report;
        }

        $logDirectories = $this->collectLogDirectories($baseLogDir);

        foreach ($logDirectories as $dir) {
            $this->processDirectory($dir, $cutoffDate, $maxSizeBytes, $dryRun, $report);
        }

        if (! $dryRun) {
            Log::info('Logs rotation executed', [
                'retention_days' => $days,
                'rotated_count' => count($report['rotated_files']),
                'pruned_count' => count($report['pruned_files']),
                'freed_bytes' => $report['freed_bytes'],
            ]);
        }

        return $report;
    }

    /**
     * Collect base log directory and any tenant log subdirectories.
     *
     * @return array<string>
     */
    protected function collectLogDirectories(string $baseLogDir): array
    {
        $directories = [$baseLogDir];

        try {
            $subDirs = File::directories($baseLogDir);
            foreach ($subDirs as $subDir) {
                $directories[] = $subDir;
            }
        } catch (\Throwable $e) {
            // If unable to list subdirectories, continue with base dir
        }

        return $directories;
    }

    /**
     * Process single directory for rotation and pruning.
     *
     * @param  array<string, mixed>  $report
     */
    protected function processDirectory(
        string $dir,
        Carbon $cutoffDate,
        int $maxSizeBytes,
        bool $dryRun,
        array &$report
    ): void {
        try {
            /** @var SplFileInfo[] $files */
            $files = File::files($dir);
        } catch (\Throwable $e) {
            $report['errors'][] = "Failed to read directory [{$dir}]: ".$e->getMessage();

            return;
        }

        foreach ($files as $file) {
            $report['scanned_files_count']++;
            $filePath = $file->getRealPath();
            $fileName = $file->getFilename();
            $fileSize = $file->getSize();
            $lastModified = Carbon::createFromTimestamp($file->getMTime());

            // Skip hidden or non-log/non-archive files (.gitignore, etc.)
            if ($fileName === '.gitignore' || str_starts_with($fileName, '.')) {
                continue;
            }

            // 1. Check if file is older than cutoff date -> Prune
            if ($lastModified->lessThan($cutoffDate)) {
                $this->pruneFile($filePath, $fileSize, $lastModified, $dryRun, $report);

                continue;
            }

            // 2. For active logs that are not already date-stamped, check if rotation is needed
            if ($this->shouldRotateActiveFile($fileName, $fileSize, $maxSizeBytes)) {
                $this->rotateActiveFile($filePath, $dir, $fileName, $dryRun, $report);
            }
        }
    }

    /**
     * Determine whether an active log file needs rotation.
     */
    protected function shouldRotateActiveFile(string $fileName, int $fileSize, int $maxSizeBytes): bool
    {
        // If file already has a dated suffix (e.g. laravel-2026-08-24.log or cron-2026-08-24-123456.log), don't re-rotate
        if (preg_match('/-\d{4}-\d{2}-\d{2}/', $fileName)) {
            return false;
        }

        // Only rotate standard log files (.log) exceeding max size
        return str_ends_with(strtolower($fileName), '.log') && $fileSize >= $maxSizeBytes;
    }

    /**
     * Rotate an active log file by archiving it with current date/timestamp.
     */
    protected function rotateActiveFile(
        string $filePath,
        string $dir,
        string $fileName,
        bool $dryRun,
        array &$report
    ): void {
        $baseName = pathinfo($fileName, PATHINFO_FILENAME);
        $extension = pathinfo($fileName, PATHINFO_EXTENSION);
        $rotatedName = sprintf('%s-%s-%s.%s', $baseName, Carbon::now()->format('Y-m-d'), Carbon::now()->format('His'), $extension);
        $rotatedPath = $dir.DIRECTORY_SEPARATOR.$rotatedName;

        if ($dryRun) {
            $report['rotated_files'][] = [
                'original' => $filePath,
                'target' => $rotatedPath,
                'dry_run' => true,
            ];

            return;
        }

        try {
            // Rename active file to rotated name and recreate an empty active log file
            File::move($filePath, $rotatedPath);
            File::put($filePath, '');
            @chmod($filePath, 0664);

            $report['rotated_files'][] = [
                'original' => $filePath,
                'target' => $rotatedPath,
                'dry_run' => false,
            ];
        } catch (\Throwable $e) {
            $report['errors'][] = "Failed to rotate log file [{$filePath}]: ".$e->getMessage();
        }
    }

    /**
     * Delete an expired log file.
     */
    protected function pruneFile(
        string $filePath,
        int $fileSize,
        Carbon $lastModified,
        bool $dryRun,
        array &$report
    ): void {
        if ($dryRun) {
            $report['pruned_files'][] = [
                'path' => $filePath,
                'size_bytes' => $fileSize,
                'last_modified' => $lastModified->toIso8601String(),
                'dry_run' => true,
            ];
            $report['freed_bytes'] += $fileSize;

            return;
        }

        try {
            File::delete($filePath);
            $report['pruned_files'][] = [
                'path' => $filePath,
                'size_bytes' => $fileSize,
                'last_modified' => $lastModified->toIso8601String(),
                'dry_run' => false,
            ];
            $report['freed_bytes'] += $fileSize;
        } catch (\Throwable $e) {
            $report['errors'][] = "Failed to delete old log file [{$filePath}]: ".$e->getMessage();
        }
    }
}
