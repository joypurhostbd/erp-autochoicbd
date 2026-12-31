<?php

declare(strict_types=1);

namespace App\Modules\Settings\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class BackupRestoreService
{
    public const BACKUP_VERSION = 2;

    /** Tables to exclude from backup (sessions, jobs, cache, migrations, etc.) */
    protected array $excludeTables = [
        'sessions',
        'migrations',
        'jobs',
        'job_batches',
        'failed_jobs',
        'cache',
        'cache_locks',
        'password_reset_tokens',
        'personal_access_tokens',
    ];

    /** Tables in dependency order for restore (parents before children) */
    protected array $tableOrder = [
        'account_groups',
        'ledger_accounts',
        'sub_ledgers',
        'accounting_years',
        'accounting_audit_logs',
        'roles',
        'permissions',
        'role_permission',
        'users',
        'user_role',
        'categories',
        'brands',
        'warehouses',
        'banks',
        'payment_gateways',
        'customers',
        'suppliers',
        'employees',
        'products',
        'product_variants',
        'product_attributes',
        'product_attribute_values',
        'product_variant_attribute_value',
        'product_price_tiers',
        'composite_products',
        'composite_product_items',
        'batches',
        'stock_ledgers',
        'product_serials',
        'coupons',
        'purchase_orders',
        'purchase_order_items',
        'purchase_order_returns',
        'purchase_order_return_items',
        'purchase_order_refunds',
        'purchase_order_payments',
        'sales_orders',
        'sales_order_items',
        'sales_order_refunds',
        'payments',
        'expense_categories',
        'expenses',
        'vouchers',
        'voucher_entries',
        'ledger_transactions',
        'settings',
        'manager_pin_overrides',
        'api_keys',
        'accounting_sync_config',
        'accounting_sync_logs',
        'accounting_sync_records',
        'audit_logs',
        'scheduled_reports',
        'webhooks',
        'po_reminders',
        'customer_store_credit_transactions',
        'customer_due_transactions',
        'customer_loyalty_points',
        'receipt_templates',
        'shifts',
        'attendance',
        'attendance_records',
        'product_warranties',
        'emi_plans',
        'emi_plan_bank_rates',
        'emi_installments',
        'incomes',
        'capital_amounts',
        'cash_register_sessions',
        'customer_refund_payouts',
        'customer_communication_logs',
        'employee_activity_logs',
    ];

    /**
     * Transaction-style tables where date filtering can apply.
     */
    protected array $dateFilterColumns = [
        'sales_orders' => 'order_date',
        'sales_order_items' => 'created_at',
        'sales_order_refunds' => 'created_at',
        'payments' => 'paid_at',
        'purchase_orders' => 'order_date',
        'purchase_order_items' => 'created_at',
        'purchase_order_returns' => 'return_date',
        'purchase_order_return_items' => 'created_at',
        'purchase_order_refunds' => 'refund_date',
        'purchase_order_payments' => 'paid_at',
        'stock_ledgers' => 'transaction_date',
        'expenses' => 'expense_date',
        'vouchers' => 'date',
        'voucher_entries' => 'created_at',
        'ledger_transactions' => 'transaction_date',
        'incomes' => 'date',
        'capital_amounts' => 'date',
        'attendance_records' => 'date',
        'shifts' => 'started_at',
        'cash_register_sessions' => 'opened_at',
        'customer_refund_payouts' => 'payout_date',
        'customer_communication_logs' => 'created_at',
        'employee_activity_logs' => 'created_at',
        'accounting_sync_logs' => 'created_at',
    ];

    /**
     * Get system storage, database, and health diagnostics for disaster recovery monitoring.
     */
    public function getSystemDiagnostics(): array
    {
        $driver = DB::connection()->getDriverName();
        $dbSize = 'N/A';
        $totalTables = 0;
        $totalRecords = 0;

        try {
            $tables = $this->getExportableTables();
            $totalTables = count($tables);

            foreach ($tables as $table) {
                if (Schema::hasTable($table)) {
                    $totalRecords += (int) DB::table($table)->count();
                }
            }

            if ($driver === 'pgsql') {
                $dbName = DB::connection()->getDatabaseName();
                $sizeResult = DB::selectOne('SELECT pg_size_pretty(pg_database_size(?)) as size', [$dbName]);
                if ($sizeResult) {
                    $dbSize = $sizeResult->size;
                }
            } elseif ($driver === 'mysql') {
                $dbName = DB::connection()->getDatabaseName();
                $sizeResult = DB::selectOne('
                    SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb 
                    FROM information_schema.tables 
                    WHERE table_schema = ?
                ', [$dbName]);
                if ($sizeResult && isset($sizeResult->size_mb)) {
                    $dbSize = $sizeResult->size_mb.' MB';
                }
            } elseif ($driver === 'sqlite') {
                $path = config('database.connections.sqlite.database');
                if (file_exists($path)) {
                    $dbSize = $this->formatBytes(filesize($path));
                }
            }
        } catch (\Throwable $e) {
            Log::warning('BackupRestoreService: Failed getting DB size', ['error' => $e->getMessage()]);
        }

        // Storage / Media directory size
        $storageDisk = Storage::disk('public');
        $mediaSizeBytes = 0;
        $mediaFilesCount = 0;
        try {
            $files = $storageDisk->allFiles();
            $mediaFilesCount = count($files);
            foreach ($files as $file) {
                $mediaSizeBytes += $storageDisk->size($file);
            }
        } catch (\Throwable $e) {
            Log::warning('BackupRestoreService: Failed scanning media files', ['error' => $e->getMessage()]);
        }

        // Backups folder check
        $backupsDir = storage_path('app/backups');
        $latestSafetySnapshot = null;
        if (File::isDirectory($backupsDir)) {
            $snapshotFiles = File::files($backupsDir);
            if (! empty($snapshotFiles)) {
                usort($snapshotFiles, fn ($a, $b) => $b->getMTime() - $a->getMTime());
                $latestSafetySnapshot = [
                    'filename' => $snapshotFiles[0]->getFilename(),
                    'size' => $this->formatBytes($snapshotFiles[0]->getSize()),
                    'date' => date('Y-m-d H:i:s', $snapshotFiles[0]->getMTime()),
                ];
            }
        }

        return [
            'db_driver' => strtoupper($driver),
            'db_size' => $dbSize,
            'total_tables' => $totalTables,
            'total_records' => $totalRecords,
            'media_size' => $this->formatBytes($mediaSizeBytes),
            'media_files_count' => $mediaFilesCount,
            'latest_snapshot' => $latestSafetySnapshot,
            'tenant_id' => tenant('id') ?? 'standalone',
        ];
    }

    /**
     * Export raw database table data array.
     */
    public function exportData(?string $filterDate = null): array
    {
        $tables = $this->getExportableTables();
        $data = [
            '_meta' => [
                'version' => self::BACKUP_VERSION,
                'tenant_id' => tenant('id'),
                'exported_at' => now()->toIso8601String(),
                'app' => 'maccpro_erp',
                'filter_date' => $filterDate,
                'driver' => DB::connection()->getDriverName(),
            ],
            'tables' => [],
        ];

        foreach ($tables as $table) {
            try {
                if (! Schema::hasTable($table)) {
                    continue;
                }

                $query = DB::table($table);

                if ($filterDate) {
                    $dateColumn = $this->resolveDateFilterColumn($table);
                    if ($dateColumn) {
                        $query->whereDate($dateColumn, $filterDate);
                    }
                }

                $rows = $query->get()->map(fn ($row) => (array) $row)->toArray();
                $data['tables'][$table] = $rows;
            } catch (\Throwable $e) {
                Log::warning("BackupRestoreService: Could not export table {$table}", ['error' => $e->getMessage()]);
            }
        }

        return $data;
    }

    /**
     * Create a full Disaster Recovery archive (ZIP containing database.json, manifest.json, and media storage files).
     */
    public function createFullDisasterRecoveryArchive(?string $filterDate = null): string
    {
        $tempDir = storage_path('app/temp/backup_'.uniqid());
        File::ensureDirectoryExists($tempDir);
        File::ensureDirectoryExists(storage_path('app/backups'));

        $zipFilename = 'disaster-recovery-'.(tenant('id') ?? 'tenant').'-'.now()->format('Y-m-d-His').'.zip';
        $zipPath = storage_path('app/backups/'.$zipFilename);

        $data = $this->exportData($filterDate);
        $dbJsonContent = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        file_put_contents($tempDir.'/database.json', $dbJsonContent);

        $manifest = [
            'type' => 'full_disaster_recovery',
            'version' => self::BACKUP_VERSION,
            'tenant_id' => tenant('id'),
            'created_at' => now()->toIso8601String(),
            'database_records_count' => array_sum(array_map('count', $data['tables'])),
            'database_tables_count' => count($data['tables']),
            'database_sha256' => hash('sha256', (string) $dbJsonContent),
            'system_info' => [
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
                'database_driver' => DB::connection()->getDriverName(),
            ],
        ];
        file_put_contents($tempDir.'/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT));

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            File::deleteDirectory($tempDir);
            throw new \RuntimeException('Failed creating Disaster Recovery ZIP archive.');
        }

        $zip->addFile($tempDir.'/database.json', 'database.json');
        $zip->addFile($tempDir.'/manifest.json', 'manifest.json');

        // Add public storage media files to the archive
        $tenantDiskName = config('filesystems.tenant_disk', 'public');
        $storageDisk = Storage::disk($tenantDiskName);
        $mediaFiles = $storageDisk->allFiles();
        foreach ($mediaFiles as $mediaFile) {
            try {
                $content = $storageDisk->get($mediaFile);
                if ($content !== null) {
                    $zip->addFromString('media/'.$mediaFile, $content);
                }
            } catch (\Throwable $e) {
                Log::warning("BackupRestoreService: Could not read media file {$mediaFile}: ".$e->getMessage());
            }
        }

        $zip->close();
        File::deleteDirectory($tempDir);

        return $zipPath;
    }

    /**
     * Create a standalone media archive (ZIP of public uploads).
     */
    public function createMediaArchive(): string
    {
        File::ensureDirectoryExists(storage_path('app/backups'));
        $zipFilename = 'media-backup-'.(tenant('id') ?? 'tenant').'-'.now()->format('Y-m-d-His').'.zip';
        $zipPath = storage_path('app/backups/'.$zipFilename);

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Failed creating Media ZIP archive.');
        }

        $tenantDiskName = config('filesystems.tenant_disk', 'public');
        $storageDisk = Storage::disk($tenantDiskName);
        $mediaFiles = $storageDisk->allFiles();
        foreach ($mediaFiles as $mediaFile) {
            try {
                $content = $storageDisk->get($mediaFile);
                if ($content !== null) {
                    $zip->addFromString($mediaFile, $content);
                }
            } catch (\Throwable $e) {
                Log::warning("BackupRestoreService: Could not read media file {$mediaFile}: ".$e->getMessage());
            }
        }

        $zip->close();

        return $zipPath;
    }

    /**
     * Create an automated pre-restore rollback snapshot file before performing destructive operations.
     */
    public function createPreRestoreSnapshot(): string
    {
        File::ensureDirectoryExists(storage_path('app/backups'));
        $snapshotFilename = 'prerestore-snapshot-'.(tenant('id') ?? 'tenant').'-'.now()->format('Y-m-d-His').'.json';
        $snapshotPath = storage_path('app/backups/'.$snapshotFilename);

        $data = $this->exportData();
        file_put_contents($snapshotPath, json_encode($data, JSON_UNESCAPED_UNICODE));

        return $snapshotPath;
    }

    /**
     * Import and restore from an uploaded file (supports both .zip full package and .json database file).
     */
    public function importUploadedBackup(UploadedFile $file, bool $replace = true): array
    {
        $extension = strtolower($file->getClientOriginalExtension());

        // Always create a pre-restore safety snapshot first
        try {
            $this->createPreRestoreSnapshot();
        } catch (\Throwable $e) {
            Log::warning('BackupRestoreService: Failed creating pre-restore snapshot', ['error' => $e->getMessage()]);
        }

        if ($extension === 'json') {
            $content = file_get_contents($file->getRealPath());

            return $this->importData($content, $replace);
        }

        if ($extension === 'zip') {
            return $this->importZipArchive($file->getRealPath(), $replace);
        }

        throw new \InvalidArgumentException('Unsupported file format. Please provide a .zip or .json backup file.');
    }

    /**
     * Import a full Disaster Recovery ZIP package.
     */
    public function importZipArchive(string $zipFilePath, bool $replace = true): array
    {
        $tempDir = storage_path('app/temp/restore_'.uniqid());
        File::ensureDirectoryExists($tempDir);

        $zip = new ZipArchive;
        if ($zip->open($zipFilePath) !== true) {
            File::deleteDirectory($tempDir);
            throw new \InvalidArgumentException('Could not open ZIP archive. File may be corrupted.');
        }

        $zip->extractTo($tempDir);
        $zip->close();

        $databaseFile = $tempDir.'/database.json';
        if (! file_exists($databaseFile)) {
            File::deleteDirectory($tempDir);
            throw new \InvalidArgumentException('Invalid Disaster Recovery archive: database.json is missing.');
        }

        $jsonContent = file_get_contents($databaseFile);
        $results = $this->importData($jsonContent, $replace);

        // Restore media files if present
        $extractedMediaDir = $tempDir.'/media';
        if (File::isDirectory($extractedMediaDir)) {
            $storageDisk = Storage::disk('public');
            $files = File::allFiles($extractedMediaDir);
            $restoredFiles = 0;

            foreach ($files as $mediaFile) {
                $relativePath = substr($mediaFile->getPathname(), strlen($extractedMediaDir) + 1);
                $relativePath = str_replace('\\', '/', $relativePath);
                $storageDisk->put($relativePath, file_get_contents($mediaFile->getPathname()));
                $restoredFiles++;
            }
            $results['restored_media_files'] = $restoredFiles;
        }

        File::deleteDirectory($tempDir);

        return $results;
    }

    /**
     * Import database JSON string.
     */
    public function importData(string $json, bool $replace = true): array
    {
        $data = json_decode($json, true, 512, JSON_BIGINT_AS_STRING);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \InvalidArgumentException('Invalid backup file: not valid JSON.');
        }

        $meta = $data['_meta'] ?? [];
        if (! isset($meta['tenant_id'], $meta['exported_at'], $data['tables'])) {
            throw new \InvalidArgumentException('Invalid backup structure: must have tenant_id, exported_at, and tables.');
        }

        $version = (int) ($meta['version'] ?? 0);
        if ($version !== 1 && $version !== self::BACKUP_VERSION) {
            throw new \InvalidArgumentException("Unsupported backup version ({$version}).");
        }

        $tenantId = tenant('id');
        $backupTenantId = $meta['tenant_id'] ?? null;
        if ($tenantId && $backupTenantId && $backupTenantId !== $tenantId) {
            throw new \InvalidArgumentException('Backup was created for a different tenant ID ('.$backupTenantId.'). Cannot restore.');
        }

        $tables = $data['tables'] ?? [];
        if (empty($tables)) {
            throw new \InvalidArgumentException('No table data to restore.');
        }

        return $this->performImport($data, $tables, $replace);
    }

    /**
     * Execute transactional table import in dependency order.
     */
    protected function performImport(array $data, array $tables, bool $replace): array
    {
        $driver = DB::connection()->getDriverName();
        $results = ['imported' => 0, 'errors' => []];

        $ordered = $this->getRestoreOrder($tables);
        $existingOrdered = array_values(array_filter(
            $ordered,
            fn ($table) => $this->isValidTableName($table) && Schema::hasTable($table)
        ));

        try {
            if ($driver === 'pgsql') {
                DB::statement('SET session_replication_role = replica');
                if ($replace && ! empty($existingOrdered)) {
                    $quoted = array_map(fn ($t) => "\"{$t}\"", $existingOrdered);
                    DB::statement('TRUNCATE TABLE '.implode(', ', $quoted).' RESTART IDENTITY CASCADE');
                }
            } elseif ($driver === 'mysql') {
                DB::statement('SET FOREIGN_KEY_CHECKS = 0');
            } elseif ($driver === 'sqlite') {
                DB::statement('PRAGMA foreign_keys = OFF');
            }

            foreach ($ordered as $table) {
                if (! $this->isValidTableName($table)) {
                    $results['errors'][] = "Table {$table} has an invalid name.";

                    continue;
                }

                if (! Schema::hasTable($table)) {
                    $results['errors'][] = "Table {$table} does not exist in schema.";

                    continue;
                }

                $rows = $tables[$table] ?? [];
                $columns = $this->getTableColumns($table);

                try {
                    if ($replace && $driver !== 'pgsql') {
                        if ($driver === 'sqlite') {
                            DB::statement('DELETE FROM "'.$table.'"');
                        } else {
                            DB::table($table)->truncate();
                        }
                    }

                    if (empty($rows)) {
                        continue;
                    }

                    foreach (array_chunk($rows, 100) as $chunk) {
                        $filtered = array_map(fn ($row) => $this->filterRowForTable($row, $columns), $chunk);
                        $filtered = array_filter($filtered, fn ($r) => ! empty($r));
                        if (empty($filtered)) {
                            continue;
                        }
                        DB::table($table)->insert($filtered);
                        $results['imported'] += count($filtered);
                    }
                } catch (\Throwable $e) {
                    $results['errors'][] = "{$table}: {$e->getMessage()}";
                    Log::warning("BackupRestoreService: Import failed for table {$table}", ['error' => $e->getMessage()]);
                }
            }

            if ($driver === 'pgsql') {
                $this->resetPgSequences($ordered);
            }
        } finally {
            try {
                if ($driver === 'pgsql') {
                    DB::statement('SET session_replication_role = DEFAULT');
                } elseif ($driver === 'mysql') {
                    DB::statement('SET FOREIGN_KEY_CHECKS = 1');
                } elseif ($driver === 'sqlite') {
                    DB::statement('PRAGMA foreign_keys = ON');
                }
            } catch (\Throwable $e) {
                Log::debug('BackupRestoreService: Reset foreign keys completed with notice');
            }
        }

        return $results;
    }

    protected function getExportableTables(): array
    {
        $driver = DB::connection()->getDriverName();
        if ($driver === 'pgsql') {
            $all = collect(DB::select("SELECT tablename FROM pg_tables WHERE schemaname = 'public'"))
                ->pluck('tablename')
                ->toArray();
        } elseif ($driver === 'mysql') {
            $db = DB::connection()->getDatabaseName();
            $all = collect(DB::select("SHOW TABLES FROM `{$db}`"))
                ->map(fn ($r) => array_values((array) $r)[0])
                ->toArray();
        } elseif ($driver === 'sqlite') {
            $all = collect(DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'"))
                ->pluck('name')
                ->toArray();
        } else {
            $all = [];
        }

        $allowed = array_values(array_diff($all, $this->excludeTables));

        return array_values(array_unique(array_merge(
            array_intersect($this->tableOrder, $allowed),
            $allowed
        )));
    }

    protected function getTableColumns(string $table): array
    {
        return Schema::getColumnListing($table);
    }

    protected function filterRowForTable(array $row, array $allowedColumns): array
    {
        $allowed = array_flip($allowedColumns);

        return array_intersect_key($row, $allowed);
    }

    protected function resetPgSequences(array $tables): void
    {
        foreach ($tables as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            if (! preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
                continue;
            }
            try {
                $result = DB::selectOne("SELECT pg_get_serial_sequence(?, 'id') as seq", ['public.'.$table]);
                if ($result && ! empty($result->seq)) {
                    $maxId = DB::table($table)->max('id');
                    if ($maxId === null) {
                        DB::statement('SELECT setval(?, 1, false)', [$result->seq]);
                    } else {
                        DB::statement('SELECT setval(?, ?, true)', [$result->seq, (int) $maxId]);
                    }
                }
            } catch (\Throwable $e) {
                Log::debug("BackupRestoreService: Could not reset sequence for {$table}", ['error' => $e->getMessage()]);
            }
        }
    }

    protected function getRestoreOrder(array $tables): array
    {
        $order = [];
        foreach ($this->tableOrder as $t) {
            if (isset($tables[$t])) {
                $order[] = $t;
            }
        }
        foreach (array_keys($tables) as $t) {
            if (! in_array($t, $order, true)) {
                $order[] = $t;
            }
        }

        return $order;
    }

    protected function isValidTableName(string $table): bool
    {
        return (bool) preg_match('/^[a-zA-Z0-9_]+$/', $table);
    }

    protected function resolveDateFilterColumn(string $table): ?string
    {
        $preferred = $this->dateFilterColumns[$table] ?? null;
        if ($preferred && Schema::hasColumn($table, $preferred)) {
            return $preferred;
        }

        foreach (['date', 'order_date', 'payment_date', 'transaction_date', 'created_at'] as $candidate) {
            if (Schema::hasColumn($table, $candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    protected function formatBytes(int|float $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);

        return round($bytes, $precision).' '.$units[$pow];
    }
}
