<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Services\Backup;

use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use PDO;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

class DatabaseBackupEngine
{
    /**
     * Resolve database credentials for central database.
     */
    public function resolveCentralCredentials(): array
    {
        $defaultConn = config('database.default', 'central');
        $conn = config("database.connections.{$defaultConn}", []);

        return [
            'driver' => $conn['driver'] ?? 'pgsql',
            'host' => $conn['host'] ?? '127.0.0.1',
            'port' => (int) ($conn['port'] ?? ($conn['driver'] === 'mysql' ? 3306 : 5432)),
            'database' => (string) ($conn['database'] ?? 'maccpro_test'),
            'username' => (string) ($conn['username'] ?? 'postgres'),
            'password' => (string) ($conn['password'] ?? ''),
        ];
    }

    /**
     * Resolve database credentials for a specific tenant.
     */
    public function resolveTenantCredentials(Tenant $tenant): array
    {
        $dbName = $tenant->getDatabaseName();

        $centralConn = config('database.default', 'central');
        $centralDriver = config("database.connections.{$centralConn}.driver", config('database.connections.central.driver', 'pgsql'));
        if (in_array($centralDriver, ['central', 'tenant', 'tenant_template'], true)) {
            $centralDriver = 'pgsql';
        }

        // Dynamic fallback driver: If central is mysql/mariadb, default tenant driver matches central
        $template = config('database.connections.tenant_template', []);
        $resolvedDriver = $template['driver'] ?? $centralDriver;
        if (in_array($centralDriver, ['mysql', 'mariadb'], true) && ($resolvedDriver === 'pgsql' || empty($resolvedDriver))) {
            $resolvedDriver = $centralDriver;
        }

        $defaultPort = in_array($resolvedDriver, ['mysql', 'mariadb'], true) ? 3306 : 5432;
        $defaultHost = $template['host'] ?? config('database.connections.central.host', '127.0.0.1');
        $defaultUser = $template['username'] ?? config('database.connections.central.username', ($resolvedDriver === 'pgsql' ? 'postgres' : 'root'));
        $defaultPass = $template['password'] ?? config('database.connections.central.password', '');

        // Check explicit or virtual custom DB attributes
        $tenantHost = $tenant->getAttribute('tenancy_db_host') ?: (method_exists($tenant, 'getInternal') ? $tenant->getInternal('db_host') : null);
        $tenantPort = $tenant->getAttribute('tenancy_db_port') ?: (method_exists($tenant, 'getInternal') ? $tenant->getInternal('db_port') : null);
        $tenantUser = $tenant->getAttribute('tenancy_db_username') ?: (method_exists($tenant, 'getInternal') ? $tenant->getInternal('db_username') : null);
        $tenantPass = $tenant->getAttribute('tenancy_db_password') ?: (method_exists($tenant, 'getInternal') ? $tenant->getInternal('db_password') : null);

        if (! empty($tenantHost) || $tenant->use_custom_db) {
            $connName = $tenant->tenancy_db_connection ?: config('database.default', 'central');
            $customDriver = config("database.connections.{$connName}.driver") ?: $resolvedDriver;

            return [
                'driver' => $customDriver ?: $resolvedDriver,
                'host' => $tenantHost ?: $defaultHost,
                'port' => (int) ($tenantPort ?: $defaultPort),
                'database' => $dbName,
                'username' => (string) ($tenantUser ?: $defaultUser),
                'password' => (string) ($tenantPass ?: $defaultPass),
            ];
        }

        return [
            'driver' => $resolvedDriver,
            'host' => $defaultHost,
            'port' => (int) ($template['port'] ?? config('database.connections.central.port', $defaultPort)),
            'database' => $dbName,
            'username' => (string) ($defaultUser),
            'password' => (string) ($defaultPass),
        ];
    }

    /**
     * Dump a database to a compressed .sql.gz file.
     *
     * @param  string  $outputFilePath  Path to .sql.gz file
     * @param  string  $mode  'full' or 'incremental'
     * @param  string|null  $parentTimestamp  ISO timestamp of previous backup if incremental
     * @return array [success => bool, tables_count => int, rows_count => int, file_size => int, schema_hashes => array]
     */
    public function dumpDatabase(array $creds, string $outputFilePath, string $mode = 'full', ?string $parentTimestamp = null): array
    {
        File::ensureDirectoryExists(dirname($outputFilePath));

        // If incremental mode and parentTimestamp provided, export delta
        if ($mode === 'incremental' && $parentTimestamp) {
            return $this->dumpIncrementalDelta($creds, $outputFilePath, $parentTimestamp);
        }

        // Full dump: Try CLI first for maximum speed and zero memory spike
        $cliResult = $this->dumpViaCli($creds, $outputFilePath);
        if ($cliResult['success']) {
            return $cliResult;
        }

        Log::info("Database CLI dump not available or failed ({$cliResult['message']}), using resilient PHP PDO stream dumper.");

        // Fallback to resilient PHP PDO dumper
        return $this->dumpViaPdo($creds, $outputFilePath);
    }

    /**
     * Dump database using native CLI utilities (pg_dump, mysqldump, sqlite3).
     */
    protected function dumpViaCli(array $creds, string $outputFilePath): array
    {
        $driver = $creds['driver'];
        $process = null;

        try {
            if ($driver === 'pgsql') {
                $process = new Process([
                    'pg_dump',
                    '-h', (string) $creds['host'],
                    '-p', (string) $creds['port'],
                    '-U', (string) $creds['username'],
                    '-d', (string) $creds['database'],
                    '--clean',
                    '--if-exists',
                    '--no-owner',
                    '--no-privileges',
                    '--file='.str_replace('.gz', '', $outputFilePath),
                ], null, [
                    'PGPASSWORD' => $creds['password'],
                ]);
            } elseif ($driver === 'mysql') {
                $process = new Process([
                    'mysqldump',
                    '-h', (string) $creds['host'],
                    '-P', (string) $creds['port'],
                    '-u', (string) $creds['username'],
                    "-p{$creds['password']}",
                    '--single-transaction',
                    '--quick',
                    '--skip-lock-tables',
                    '--routines',
                    '--triggers',
                    '--result-file='.str_replace('.gz', '', $outputFilePath),
                    (string) $creds['database'],
                ]);
            } elseif ($driver === 'sqlite') {
                $rawSqlFile = str_replace('.gz', '', $outputFilePath);
                $process = new Process([
                    'sqlite3',
                    (string) $creds['database'],
                    ".output {$rawSqlFile}",
                    '.dump',
                ]);
            } else {
                return ['success' => false, 'message' => "Unsupported CLI driver: {$driver}"];
            }

            $process->setTimeout(1800);
            $process->run();

            $rawSqlFile = str_replace('.gz', '', $outputFilePath);

            if (! $process->isSuccessful() || ! File::exists($rawSqlFile) || filesize($rawSqlFile) === 0) {
                if (File::exists($rawSqlFile)) {
                    @unlink($rawSqlFile);
                }

                return ['success' => false, 'message' => $process->getErrorOutput() ?: 'CLI dump execution failed.'];
            }

            // Gzip the raw SQL file
            $this->gzipFile($rawSqlFile, $outputFilePath);
            @unlink($rawSqlFile);

            $meta = $this->inspectDatabaseMetadata($creds);

            return [
                'success' => true,
                'tables_count' => $meta['tables_count'],
                'rows_count' => $meta['rows_count'],
                'file_size' => filesize($outputFilePath),
                'schema_hashes' => $meta['schema_hashes'],
                'message' => 'Dumped via native CLI.',
            ];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Resilient PHP PDO chunked dumper (works when CLI tools are not installed or restricted).
     */
    protected function dumpViaPdo(array $creds, string $outputFilePath): array
    {
        $pdo = $this->createPdoConnection($creds);
        $gz = gzopen($outputFilePath, 'wb9');
        if (! $gz) {
            throw new RuntimeException("Cannot open {$outputFilePath} for gzip writing.");
        }

        $tablesCount = 0;
        $rowsCount = 0;
        $schemaHashes = [];

        try {
            gzwrite($gz, "-- Maccpro Enterprise Database Dump\n");
            gzwrite($gz, '-- Generated At: '.now()->toIso8601String()."\n");
            gzwrite($gz, "-- Database: {$creds['database']} (Driver: {$creds['driver']})\n\n");

            if ($creds['driver'] === 'pgsql') {
                gzwrite($gz, "SET session_replication_role = 'replica';\n\n");
            } elseif ($creds['driver'] === 'mysql') {
                gzwrite($gz, "SET FOREIGN_KEY_CHECKS=0;\n\n");
            }

            $tables = $this->getTablesList($pdo, $creds['driver']);
            $tablesCount = count($tables);

            foreach ($tables as $table) {
                // Table schema DDL
                $createSql = $this->getTableCreateSql($pdo, $creds['driver'], $table);
                gzwrite($gz, "-- --------------------------------------------------------\n");
                gzwrite($gz, "-- Table structure for `{$table}`\n");
                gzwrite($gz, "-- --------------------------------------------------------\n");
                $escapedTable = $creds['driver'] === 'mysql' ? "`{$table}`" : "\"{$table}\"";
                gzwrite($gz, "DROP TABLE IF EXISTS {$escapedTable} CASCADE;\n");
                gzwrite($gz, $createSql.";\n\n");

                $schemaHashes[$table] = md5($createSql);

                // Table rows dump in chunks
                gzwrite($gz, "-- Dumping data for `{$table}`\n");
                $stmt = $pdo->query("SELECT * FROM {$escapedTable}");

                $chunk = [];
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $rowsCount++;
                    $chunk[] = $row;
                    if (count($chunk) >= 500) {
                        gzwrite($gz, $this->buildInsertSql($table, $chunk, $creds['driver'], $pdo));
                        $chunk = [];
                    }
                }

                if (! empty($chunk)) {
                    gzwrite($gz, $this->buildInsertSql($table, $chunk, $creds['driver'], $pdo));
                }

                // If PostgreSQL, synchronize sequence values to current max IDs
                if ($creds['driver'] === 'pgsql') {
                    $serialCols = $this->getTableSerialColumns($pdo, $table);
                    foreach ($serialCols as $sc) {
                        gzwrite($gz, "SELECT setval(pg_get_serial_sequence('{$table}', '{$sc}'), coalesce(max(\"{$sc}\"), 1), max(\"{$sc}\") IS NOT NULL) FROM {$escapedTable};\n");
                    }
                }

                gzwrite($gz, "\n");
            }

            if ($creds['driver'] === 'pgsql') {
                gzwrite($gz, "\nSET session_replication_role = 'origin';\n");
            } elseif ($creds['driver'] === 'mysql') {
                gzwrite($gz, "\nSET FOREIGN_KEY_CHECKS=1;\n");
            }

            gzclose($gz);

            return [
                'success' => true,
                'tables_count' => $tablesCount,
                'rows_count' => $rowsCount,
                'file_size' => filesize($outputFilePath),
                'schema_hashes' => $schemaHashes,
                'message' => 'Dumped via PHP PDO chunker.',
            ];
        } catch (Throwable $e) {
            gzclose($gz);
            if (File::exists($outputFilePath)) {
                @unlink($outputFilePath);
            }
            throw $e;
        }
    }

    /**
     * Dump incremental delta for database (rows created/updated after parent timestamp).
     */
    protected function dumpIncrementalDelta(array $creds, string $outputFilePath, string $parentTimestamp): array
    {
        $pdo = $this->createPdoConnection($creds);
        $gz = gzopen($outputFilePath, 'wb9');
        if (! $gz) {
            throw new RuntimeException("Cannot open {$outputFilePath} for delta gzip writing.");
        }

        $tables = $this->getTablesList($pdo, $creds['driver']);
        $tablesCount = count($tables);
        $deltaRowsCount = 0;
        $schemaHashes = [];

        try {
            gzwrite($gz, "-- Maccpro Enterprise Incremental Database Delta\n");
            gzwrite($gz, "-- Parent Timestamp: {$parentTimestamp}\n");
            gzwrite($gz, '-- Generated At: '.now()->toIso8601String()."\n\n");

            $unixTimestamp = strtotime($parentTimestamp);

            foreach ($tables as $table) {
                // Check which timestamp columns exist on table and their type ('integer' vs 'datetime')
                $timestampCols = $this->getTimestampColumns($pdo, $creds['driver'], $table);

                $conditions = [];
                $bindings = [];

                if (isset($timestampCols['updated_at'])) {
                    $conditions[] = ($creds['driver'] === 'mysql' ? '`updated_at`' : '"updated_at"').' > ?';
                    $bindings[] = ($timestampCols['updated_at'] === 'integer') ? $unixTimestamp : $parentTimestamp;
                }

                if (isset($timestampCols['created_at'])) {
                    $conditions[] = ($creds['driver'] === 'mysql' ? '`created_at`' : '"created_at"').' > ?';
                    $bindings[] = ($timestampCols['created_at'] === 'integer') ? $unixTimestamp : $parentTimestamp;
                }

                if (! empty($conditions)) {
                    $whereClause = implode(' OR ', $conditions);
                    $tableIdentifier = ($creds['driver'] === 'mysql') ? "`{$table}`" : "\"{$table}\"";
                    $query = "SELECT * FROM {$tableIdentifier} WHERE {$whereClause}";
                    $stmt = $pdo->prepare($query);
                    $stmt->execute($bindings);
                } else {
                    // For static / configuration tables without timestamps, query full table
                    $tableIdentifier = ($creds['driver'] === 'mysql') ? "`{$table}`" : "\"{$table}\"";
                    $stmt = $pdo->query("SELECT * FROM {$tableIdentifier}");
                }

                $chunk = [];
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $deltaRowsCount++;
                    $chunk[] = $row;
                    if (count($chunk) >= 500) {
                        gzwrite($gz, $this->buildUpsertSql($table, $chunk, $creds['driver'], $pdo));
                        $chunk = [];
                    }
                }

                if (! empty($chunk)) {
                    gzwrite($gz, $this->buildUpsertSql($table, $chunk, $creds['driver'], $pdo));
                }
            }

            gzclose($gz);

            return [
                'success' => true,
                'tables_count' => $tablesCount,
                'rows_count' => $deltaRowsCount,
                'file_size' => filesize($outputFilePath),
                'schema_hashes' => $schemaHashes,
                'message' => "Delta dumped ({$deltaRowsCount} modified records).",
            ];
        } catch (Throwable $e) {
            gzclose($gz);
            if (File::exists($outputFilePath)) {
                @unlink($outputFilePath);
            }
            throw $e;
        }
    }

    /**
     * Restore database from .sql.gz file.
     */
    public function restoreDatabase(array $creds, string $sqlGzPath): bool
    {
        if (! File::exists($sqlGzPath)) {
            throw new RuntimeException("Backup file not found: {$sqlGzPath}");
        }

        $rawSqlFile = sys_get_temp_dir().DIRECTORY_SEPARATOR.'restore_'.uniqid().'.sql';
        $this->gunzipFile($sqlGzPath, $rawSqlFile);

        try {
            // Try CLI restore first
            $driver = $creds['driver'];
            $cliSuccess = false;

            if ($driver === 'pgsql') {
                $process = new Process([
                    'psql',
                    '-h', (string) $creds['host'],
                    '-p', (string) $creds['port'],
                    '-U', (string) $creds['username'],
                    '-d', (string) $creds['database'],
                    '-f', $rawSqlFile,
                ], null, [
                    'PGPASSWORD' => $creds['password'],
                ]);
                $process->setTimeout(1800);
                $process->run();
                $cliSuccess = $process->isSuccessful();
            } elseif ($driver === 'mysql') {
                $process = new Process([
                    'mysql',
                    '-h', (string) $creds['host'],
                    '-P', (string) $creds['port'],
                    '-u', (string) $creds['username'],
                    "-p{$creds['password']}",
                    (string) $creds['database'],
                    '-e', "source {$rawSqlFile}",
                ]);
                $process->setTimeout(1800);
                $process->run();
                $cliSuccess = $process->isSuccessful();
            }

            if ($cliSuccess) {
                @unlink($rawSqlFile);

                return true;
            }

            // Fallback to PDO execution
            $pdo = $this->createPdoConnection($creds);
            $sqlContent = file_get_contents($rawSqlFile);
            @unlink($rawSqlFile);

            if ($driver === 'pgsql') {
                $pdo->exec("SET session_replication_role = 'replica';");
            } elseif ($driver === 'mysql') {
                $pdo->exec('SET FOREIGN_KEY_CHECKS=0;');
            }

            $pdo->exec($sqlContent);

            if ($driver === 'pgsql') {
                $pdo->exec("SET session_replication_role = 'origin';");
            } elseif ($driver === 'mysql') {
                $pdo->exec('SET FOREIGN_KEY_CHECKS=1;');
            }

            return true;
        } catch (Throwable $e) {
            if (File::exists($rawSqlFile)) {
                @unlink($rawSqlFile);
            }
            throw $e;
        }
    }

    protected function createPdoConnection(array $creds): PDO
    {
        $driver = $creds['driver'];
        $host = $creds['host'];
        $port = $creds['port'];
        $db = $creds['database'];

        if ($driver === 'pgsql') {
            $dsn = "pgsql:host={$host};port={$port};dbname={$db}";
        } elseif ($driver === 'mysql') {
            $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";
        } elseif ($driver === 'sqlite') {
            $dsn = "sqlite:{$db}";
        } else {
            throw new RuntimeException("Unsupported PDO driver: {$driver}");
        }

        $pdo = new PDO($dsn, $creds['username'] ?? null, $creds['password'] ?? null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 15,
        ]);

        return $pdo;
    }

    protected function getTablesList(PDO $pdo, string $driver): array
    {
        if ($driver === 'pgsql') {
            $stmt = $pdo->query("SELECT tablename FROM pg_tables WHERE schemaname = 'public' ORDER BY tablename");

            return $stmt->fetchAll(PDO::FETCH_COLUMN);
        }

        if ($driver === 'mysql') {
            $stmt = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");

            return $stmt->fetchAll(PDO::FETCH_COLUMN);
        }

        if ($driver === 'sqlite') {
            $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");

            return $stmt->fetchAll(PDO::FETCH_COLUMN);
        }

        return [];
    }

    protected function getTableCreateSql(PDO $pdo, string $driver, string $table): string
    {
        if ($driver === 'mysql') {
            $stmt = $pdo->query("SHOW CREATE TABLE `{$table}`");
            $row = $stmt->fetch(PDO::FETCH_NUM);

            return $row[1] ?? '';
        }

        if ($driver === 'pgsql') {
            // Reconstruct table columns
            $stmt = $pdo->prepare("
                SELECT 
                    column_name, 
                    CASE 
                        WHEN data_type = 'USER-DEFINED' THEN udt_name
                        WHEN data_type = 'character varying' AND character_maximum_length IS NOT NULL 
                            THEN 'varchar(' || character_maximum_length || ')'
                        WHEN data_type = 'character' AND character_maximum_length IS NOT NULL 
                            THEN 'char(' || character_maximum_length || ')'
                        WHEN data_type = 'numeric' AND numeric_precision IS NOT NULL AND numeric_scale IS NOT NULL 
                            THEN 'numeric(' || numeric_precision || ',' || numeric_scale || ')'
                        ELSE data_type 
                    END as data_type,
                    is_nullable, 
                    column_default 
                FROM information_schema.columns 
                WHERE table_name = ? AND table_schema = 'public'
                ORDER BY ordinal_position
            ");
            $stmt->execute([$table]);
            $cols = $stmt->fetchAll();

            $colDefs = [];
            foreach ($cols as $col) {
                $dataType = $col['data_type'];
                $default = $col['column_default'];

                // In PostgreSQL, columns with DEFAULT nextval(...) are sequence-backed (SERIAL/BIGSERIAL/SMALLSERIAL).
                // Dropping table drops its owned sequence, so recreating with DEFAULT nextval(...) fails.
                // Declaring as serial / bigserial / smallserial creates and attaches the sequence cleanly.
                if ($default !== null && str_contains($default, 'nextval(')) {
                    if (str_starts_with($dataType, 'bigint')) {
                        $dataType = 'bigserial';
                        $default = null;
                    } elseif (str_starts_with($dataType, 'smallint')) {
                        $dataType = 'smallserial';
                        $default = null;
                    } else {
                        $dataType = 'serial';
                        $default = null;
                    }
                }

                $def = "\"{$col['column_name']}\" {$dataType}";
                if ($col['is_nullable'] === 'NO' && ! in_array($dataType, ['serial', 'bigserial', 'smallserial'], true)) {
                    $def .= ' NOT NULL';
                }
                if ($default !== null) {
                    $def .= " DEFAULT {$default}";
                }
                $colDefs[] = $def;
            }

            // Append primary key constraint if any
            try {
                $pkCols = $this->getTablePrimaryKeys($pdo, 'pgsql', $table);
                if (! empty($pkCols)) {
                    $escapedPkCols = array_map(fn ($c) => "\"{$c}\"", $pkCols);
                    $colDefs[] = 'PRIMARY KEY ('.implode(', ', $escapedPkCols).')';
                }
            } catch (Throwable) {
                // Ignore PK lookup error
            }

            // Append unique constraints if any
            try {
                $uqStmt = $pdo->prepare("
                    SELECT tc.constraint_name, kcu.column_name
                    FROM information_schema.table_constraints tc
                    JOIN information_schema.key_column_usage kcu 
                      ON tc.constraint_name = kcu.constraint_name 
                     AND tc.constraint_schema = kcu.constraint_schema
                    WHERE tc.constraint_type = 'UNIQUE' 
                      AND tc.table_name = ? 
                      AND tc.table_schema = 'public'
                    ORDER BY tc.constraint_name, kcu.ordinal_position
                ");
                $uqStmt->execute([$table]);
                $uqGroups = [];
                while ($uq = $uqStmt->fetch(PDO::FETCH_ASSOC)) {
                    $uqGroups[$uq['constraint_name']][] = "\"{$uq['column_name']}\"";
                }
                foreach ($uqGroups as $cName => $cCols) {
                    $colDefs[] = "CONSTRAINT \"{$cName}\" UNIQUE (".implode(', ', $cCols).')';
                }
            } catch (Throwable) {
                // Ignore UQ lookup error
            }

            return "CREATE TABLE IF NOT EXISTS \"{$table}\" (\n  ".implode(",\n  ", $colDefs)."\n)";
        }

        if ($driver === 'sqlite') {
            $stmt = $pdo->prepare("SELECT sql FROM sqlite_master WHERE type='table' AND name = ?");
            $stmt->execute([$table]);

            return (string) $stmt->fetchColumn();
        }

        return '';
    }

    protected function tableHasTimestampColumn(PDO $pdo, string $driver, string $table): bool
    {
        try {
            if ($driver === 'pgsql') {
                $stmt = $pdo->prepare("SELECT column_name FROM information_schema.columns WHERE table_name = ? AND column_name IN ('updated_at', 'created_at')");
                $stmt->execute([$table]);

                return ! empty($stmt->fetch());
            }

            if ($driver === 'mysql') {
                $stmt = $pdo->prepare("SHOW COLUMNS FROM `{$table}` LIKE 'updated_at'");
                $stmt->execute();

                return ! empty($stmt->fetch());
            }
        } catch (Throwable) {
            return false;
        }

        return false;
    }

    protected function buildInsertSql(string $table, array $rows, string $driver, ?PDO $pdo = null): string
    {
        if (empty($rows)) {
            return '';
        }

        $cols = array_keys($rows[0]);
        $escapedCols = array_map(fn ($c) => $driver === 'pgsql' ? "\"{$c}\"" : "`{$c}`", $cols);
        $colStr = implode(', ', $escapedCols);

        $valuesSql = [];
        foreach ($rows as $row) {
            $vals = [];
            foreach ($cols as $col) {
                $vals[] = $this->escapeSqlValue($row[$col], $driver, $pdo);
            }
            $valuesSql[] = '('.implode(', ', $vals).')';
        }

        $tableName = $driver === 'pgsql' ? "\"{$table}\"" : "`{$table}`";

        return "INSERT INTO {$tableName} ({$colStr}) VALUES\n".implode(",\n", $valuesSql).";\n";
    }

    protected function buildUpsertSql(string $table, array $rows, string $driver, PDO $pdo): string
    {
        if (empty($rows)) {
            return '';
        }

        $cols = array_keys($rows[0]);
        $escapedCols = array_map(fn ($c) => $driver === 'pgsql' ? "\"{$c}\"" : "`{$c}`", $cols);
        $colStr = implode(', ', $escapedCols);

        $tableName = $driver === 'pgsql' ? "\"{$table}\"" : "`{$table}`";
        $sql = '';

        $pkCols = ($driver === 'pgsql') ? $this->getTablePrimaryKeys($pdo, $driver, $table) : ['id'];

        foreach ($rows as $row) {
            $vals = [];
            foreach ($cols as $col) {
                $vals[] = $this->escapeSqlValue($row[$col], $driver, $pdo);
            }
            $valStr = implode(', ', $vals);

            if ($driver === 'pgsql') {
                if (! empty($pkCols)) {
                    $conflictTarget = implode(', ', array_map(fn ($c) => "\"{$c}\"", $pkCols));
                    $updates = [];
                    foreach ($cols as $col) {
                        if (! in_array($col, $pkCols, true)) {
                            $updates[] = "\"{$col}\" = EXCLUDED.\"{$col}\"";
                        }
                    }
                    if (! empty($updates)) {
                        $updateStr = implode(', ', $updates);
                        $sql .= "INSERT INTO {$tableName} ({$colStr}) VALUES ({$valStr}) ON CONFLICT ({$conflictTarget}) DO UPDATE SET {$updateStr};\n";
                    } else {
                        $sql .= "INSERT INTO {$tableName} ({$colStr}) VALUES ({$valStr}) ON CONFLICT ({$conflictTarget}) DO NOTHING;\n";
                    }
                } else {
                    $sql .= "INSERT INTO {$tableName} ({$colStr}) VALUES ({$valStr});\n";
                }
            } elseif ($driver === 'mysql') {
                $updates = [];
                foreach ($cols as $col) {
                    if ($col !== 'id') {
                        $updates[] = "`{$col}` = VALUES(`{$col}`)";
                    }
                }
                $updateStr = ! empty($updates) ? implode(', ', $updates) : 'id = id';
                $sql .= "INSERT INTO {$tableName} ({$colStr}) VALUES ({$valStr}) ON DUPLICATE KEY UPDATE {$updateStr};\n";
            } else {
                $sql .= "INSERT OR REPLACE INTO {$tableName} ({$colStr}) VALUES ({$valStr});\n";
            }
        }

        return $sql;
    }

    protected function getTablePrimaryKeys(PDO $pdo, string $driver, string $table): array
    {
        try {
            if ($driver === 'pgsql') {
                $pkStmt = $pdo->prepare("
                    SELECT ccu.column_name
                    FROM information_schema.table_constraints tc
                    JOIN information_schema.constraint_column_usage ccu 
                      ON tc.constraint_name = ccu.constraint_name 
                     AND tc.constraint_schema = ccu.constraint_schema
                    WHERE tc.constraint_type = 'PRIMARY KEY' 
                      AND tc.table_name = ? 
                      AND tc.table_schema = 'public'
                ");
                $pkStmt->execute([$table]);

                return $pkStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
            }
        } catch (Throwable) {
            // Ignore PK lookup error
        }

        return ['id'];
    }

    protected function getTableSerialColumns(PDO $pdo, string $table): array
    {
        try {
            $stmt = $pdo->prepare("
                SELECT column_name 
                FROM information_schema.columns 
                WHERE table_schema = 'public' 
                  AND table_name = ? 
                  AND column_default LIKE '%nextval%'
            ");
            $stmt->execute([$table]);

            return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
        } catch (Throwable) {
            return [];
        }
    }

    protected function escapeSqlValue(mixed $val, string $driver, ?PDO $pdo = null): string
    {
        if ($val === null) {
            return 'NULL';
        }
        if (is_int($val) || is_float($val)) {
            return (string) $val;
        }
        if (is_bool($val)) {
            return $val ? 'TRUE' : 'FALSE';
        }
        if ($pdo) {
            return $pdo->quote((string) $val);
        }
        if ($driver === 'pgsql') {
            return "'".str_replace("'", "''", (string) $val)."'";
        }

        return "'".addslashes((string) $val)."'";
    }

    protected function inspectDatabaseMetadata(array $creds): array
    {
        try {
            $pdo = $this->createPdoConnection($creds);
            $tables = $this->getTablesList($pdo, $creds['driver']);
            $tablesCount = count($tables);
            $rowsCount = 0;
            $schemaHashes = [];

            foreach ($tables as $table) {
                $stmt = $pdo->query("SELECT COUNT(*) FROM \"{$table}\"");
                $rowsCount += (int) $stmt->fetchColumn();
                $schemaHashes[$table] = $table;
            }

            return [
                'tables_count' => $tablesCount,
                'rows_count' => $rowsCount,
                'schema_hashes' => $schemaHashes,
            ];
        } catch (Throwable) {
            return [
                'tables_count' => 0,
                'rows_count' => 0,
                'schema_hashes' => [],
            ];
        }
    }

    protected function gzipFile(string $sourceFile, string $targetGzFile): void
    {
        $src = fopen($sourceFile, 'rb');
        $dst = gzopen($targetGzFile, 'wb9');
        while (! feof($src)) {
            gzwrite($dst, fread($src, 65536));
        }
        fclose($src);
        gzclose($dst);
    }

    protected function gunzipFile(string $sourceGzFile, string $targetFile): void
    {
        $src = gzopen($sourceGzFile, 'rb');
        $dst = fopen($targetFile, 'wb');
        while (! gzeof($src)) {
            fwrite($dst, gzread($src, 65536));
        }
        gzclose($src);
        fclose($dst);
    }

    /**
     * Inspect whether a given table contains 'updated_at' or 'created_at' timestamp columns,
     * and their data type category ('integer' for unix timestamps, 'datetime' for ISO/SQL timestamps).
     *
     * @return array<string, string> e.g. ['updated_at' => 'datetime', 'created_at' => 'integer']
     */
    protected function getTimestampColumns(PDO $pdo, string $driver, string $table): array
    {
        $result = [];

        try {
            if ($driver === 'pgsql') {
                $stmt = $pdo->prepare("
                    SELECT column_name, data_type 
                    FROM information_schema.columns 
                    WHERE table_name = ? 
                      AND table_schema = 'public' 
                      AND column_name IN ('updated_at', 'created_at')
                ");
                $stmt->execute([$table]);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

                foreach ($rows as $row) {
                    $type = strtolower((string) ($row['data_type'] ?? ''));
                    $isInteger = in_array($type, ['integer', 'bigint', 'smallint'], true);
                    $result[$row['column_name']] = $isInteger ? 'integer' : 'datetime';
                }

                return $result;
            }

            if ($driver === 'mysql') {
                $stmt = $pdo->prepare("SHOW COLUMNS FROM `{$table}` WHERE Field IN ('updated_at', 'created_at')");
                $stmt->execute();
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

                foreach ($rows as $row) {
                    $type = strtolower((string) ($row['Type'] ?? ''));
                    $isInteger = str_contains($type, 'int');
                    $result[$row['Field']] = $isInteger ? 'integer' : 'datetime';
                }

                return $result;
            }

            if ($driver === 'sqlite') {
                $stmt = $pdo->query("PRAGMA table_info('{$table}')");
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $col = $row['name'] ?? '';
                    if (in_array($col, ['updated_at', 'created_at'], true)) {
                        $type = strtoupper((string) ($row['type'] ?? ''));
                        $isInteger = str_contains($type, 'INT');
                        $result[$col] = $isInteger ? 'integer' : 'datetime';
                    }
                }

                return $result;
            }
        } catch (Throwable) {
            return [];
        }

        return $result;
    }
}
