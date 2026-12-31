<?php

namespace App\Modules\SuperAdmin\Services;

use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schema;
use PragmaRX\Google2FA\Google2FA;

class SystemMonitoringService
{
    /**
     * Get all system monitoring metrics including full tenant & remote DB diagnostics.
     */
    public function getSystemMetrics(): array
    {
        $tenantDbs = $this->getTenantDatabaseMetrics();

        return [
            'overall_status' => $this->getOverallStatus($tenantDbs),
            'server' => $this->getServerInfo(),
            'memory' => $this->getMemoryUsage(),
            'disk' => $this->getDiskUsage(),
            'cpu' => $this->getCpuAndLoadInfo(),
            'database' => $this->getDatabaseHealth(),
            'tenants' => $this->getTenantSummary(),
            'tenant_databases' => $tenantDbs,
            'queue' => $this->getQueueMetrics(),
            'cache' => $this->getCacheHealth(),
            'storage_permissions' => $this->getStoragePermissions(),
            'php_environment' => $this->getPhpEnvironmentInfo(),
            'extensions' => $this->getPhpExtensionsStatus(),
            'security' => $this->getSecurityAndMaintenanceStatus(),
            'timestamp' => now()->format('Y-m-d H:i:s T'),
            'timestamp_human' => now()->diffForHumans(),
        ];
    }

    /**
     * Determine overall system health status.
     */
    public function getOverallStatus(?array $tenantDbs = null): array
    {
        $dbOk = $this->isDatabaseConnected();
        $cacheOk = $this->isCacheWorking();
        $disk = $this->getDiskUsage();
        $diskOk = ($disk['percent_used'] ?? 0) < 95;

        if (! $dbOk) {
            return [
                'status' => 'critical',
                'label' => 'Critical Database Error',
                'badge_class' => 'bg-red-500 text-white',
                'border_class' => 'border-red-500',
                'bg_class' => 'bg-red-50',
                'message' => 'Central Database connection is offline or failing.',
            ];
        }

        if ($tenantDbs && ($tenantDbs['offline_count'] ?? 0) > 0) {
            $offline = $tenantDbs['offline_count'];

            return [
                'status' => 'warning',
                'label' => "{$offline} Tenant DB Unreachable",
                'badge_class' => 'bg-amber-500 text-white',
                'border_class' => 'border-amber-500',
                'bg_class' => 'bg-amber-50',
                'message' => "{$offline} tenant database(s) or remote host(s) could not be reached.",
            ];
        }

        if (! $cacheOk || ! $diskOk) {
            return [
                'status' => 'warning',
                'label' => 'Degraded',
                'badge_class' => 'bg-amber-500 text-white',
                'border_class' => 'border-amber-500',
                'bg_class' => 'bg-amber-50',
                'message' => ! $diskOk ? 'Disk storage is almost full (>= 95%).' : 'Cache driver is not responding properly.',
            ];
        }

        if (app()->isDownForMaintenance()) {
            return [
                'status' => 'maintenance',
                'label' => 'Maintenance Mode Active',
                'badge_class' => 'bg-indigo-500 text-white',
                'border_class' => 'border-indigo-500',
                'bg_class' => 'bg-indigo-50',
                'message' => 'System is in maintenance mode for public users.',
            ];
        }

        return [
            'status' => 'healthy',
            'label' => 'All Systems & Databases Healthy',
            'badge_class' => 'bg-emerald-500 text-white',
            'border_class' => 'border-emerald-500',
            'bg_class' => 'bg-emerald-50',
            'message' => 'Central DB, Remote Tenant DBs, and application infrastructure are operational.',
        ];
    }

    /**
     * Inspect all Tenant databases including remote/custom DB instances.
     */
    public function getTenantDatabaseMetrics(): array
    {
        if (! $this->isDatabaseConnected() || ! Schema::connection('central')->hasTable('tenants')) {
            return [
                'total_dbs' => 0,
                'online_count' => 0,
                'offline_count' => 0,
                'remote_count' => 0,
                'local_count' => 0,
                'total_size' => '0 MB',
                'total_size_bytes' => 0,
                'avg_latency_ms' => 0,
                'tenants' => [],
            ];
        }

        try {
            $tenants = Tenant::with('domains')->get();
            $list = [];
            $totalDbs = $tenants->count();
            $onlineCount = 0;
            $remoteCount = 0;
            $totalSizeBytes = 0;
            $totalLatencyMs = 0;
            $measuredLatencyCount = 0;

            foreach ($tenants as $tenant) {
                $dbInfo = $this->inspectTenantDatabase($tenant);
                if ($dbInfo['is_remote']) {
                    $remoteCount++;
                }
                if ($dbInfo['connected']) {
                    $onlineCount++;
                    $totalSizeBytes += $dbInfo['size_bytes'];
                    $totalLatencyMs += $dbInfo['latency_ms'];
                    $measuredLatencyCount++;
                }
                $list[] = $dbInfo;
            }

            $avgLatency = $measuredLatencyCount > 0 ? round($totalLatencyMs / $measuredLatencyCount, 2) : 0;

            return [
                'total_dbs' => $totalDbs,
                'online_count' => $onlineCount,
                'offline_count' => $totalDbs - $onlineCount,
                'remote_count' => $remoteCount,
                'local_count' => $totalDbs - $remoteCount,
                'total_size' => $this->formatBytes($totalSizeBytes),
                'total_size_bytes' => $totalSizeBytes,
                'avg_latency_ms' => $avgLatency,
                'tenants' => $list,
            ];
        } catch (\Throwable $e) {
            return [
                'total_dbs' => 0,
                'online_count' => 0,
                'offline_count' => 0,
                'remote_count' => 0,
                'local_count' => 0,
                'total_size' => '0 MB',
                'total_size_bytes' => 0,
                'avg_latency_ms' => 0,
                'tenants' => [],
            ];
        }
    }

    /**
     * Inspect a single tenant database connection and health.
     */
    public function inspectTenantDatabase(Tenant $tenant): array
    {
        $tenantId = $tenant->id;
        $primaryDomain = $tenant->domains->first()?->domain ?? $tenant->id;
        $plan = $tenant->plan ?? 'Standard';

        // Resolve connection credentials
        $creds = $this->resolveTenantCredentials($tenant);
        $host = $creds['host'];
        $port = $creds['port'];
        $dbName = $creds['database'];
        $username = $creds['username'];
        $password = $creds['password'];
        $isRemote = $creds['is_remote'];

        $connected = false;
        $latencyMs = 0;
        $error = null;
        $pgVersion = 'Unknown';
        $dbSize = '0 MB';
        $dbSizeBytes = 0;
        $activeConns = 0;
        $tablesCount = 0;
        $migrationsCount = 0;
        $usersCount = 0;
        $ordersCount = 0;
        $productsCount = 0;

        try {
            $start = microtime(true);
            $dsn = "pgsql:host={$host};port={$port};dbname={$dbName};connect_timeout=3";
            $pdo = new \PDO($dsn, $username, $password, [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_TIMEOUT => 3,
            ]);
            $latencyMs = round((microtime(true) - $start) * 1000, 2);
            $connected = true;

            // Fetch DB size & bytes
            try {
                $stmt = $pdo->query('SELECT pg_size_pretty(pg_database_size(current_database())) as size, pg_database_size(current_database()) as bytes');
                if ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                    $dbSize = $row['size'] ?? '0 MB';
                    $dbSizeBytes = (int) ($row['bytes'] ?? 0);
                }
            } catch (\Throwable $e) {
                $dbSize = 'N/A';
            }

            // Fetch active PostgreSQL connections
            try {
                $stmt = $pdo->query('SELECT count(*) as cnt FROM pg_stat_activity WHERE datname = current_database()');
                if ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                    $activeConns = (int) ($row['cnt'] ?? 1);
                }
            } catch (\Throwable $e) {
                $activeConns = 1;
            }

            // Fetch table count in public schema
            try {
                $stmt = $pdo->query("SELECT count(*) as cnt FROM information_schema.tables WHERE table_schema = 'public'");
                if ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                    $tablesCount = (int) ($row['cnt'] ?? 0);
                }
            } catch (\Throwable $e) {
                $tablesCount = 0;
            }

            // Fetch migrations count
            try {
                $stmt = $pdo->query('SELECT count(*) as cnt FROM migrations');
                if ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                    $migrationsCount = (int) ($row['cnt'] ?? 0);
                }
            } catch (\Throwable $e) {
                $migrationsCount = 0;
            }

            // Fetch sample entity counts
            try {
                $stmt = $pdo->query('SELECT count(*) as cnt FROM users');
                if ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                    $usersCount = (int) ($row['cnt'] ?? 0);
                }
            } catch (\Throwable $e) {
            }

            try {
                $stmt = $pdo->query('SELECT count(*) as cnt FROM products WHERE deleted_at IS NULL');
                if ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                    $productsCount = (int) ($row['cnt'] ?? 0);
                }
            } catch (\Throwable $e) {
            }

            try {
                $stmt = $pdo->query('SELECT count(*) as cnt FROM sales_orders WHERE deleted_at IS NULL');
                if ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                    $ordersCount = (int) ($row['cnt'] ?? 0);
                }
            } catch (\Throwable $e) {
            }

            // Fetch PG version
            try {
                $stmt = $pdo->query('SELECT version() as ver');
                if ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                    $pgVersion = explode(' on ', $row['ver'] ?? '')[0] ?? 'PostgreSQL';
                }
            } catch (\Throwable $e) {
            }

        } catch (\Throwable $e) {
            $connected = false;
            $error = $e->getMessage();
        }

        return [
            'tenant_id' => $tenantId,
            'domain' => $primaryDomain,
            'plan' => $plan,
            'is_active' => (bool) $tenant->is_active,
            'is_suspended' => (bool) $tenant->is_suspended,
            'created_at' => $tenant->created_at?->format('Y-m-d H:i') ?? 'N/A',
            'is_remote' => $isRemote,
            'host' => $host,
            'port' => $port,
            'database' => $dbName,
            'username' => $username,
            'connected' => $connected,
            'latency_ms' => $latencyMs,
            'error' => $error,
            'size' => $dbSize,
            'size_bytes' => $dbSizeBytes,
            'active_connections' => $activeConns,
            'tables_count' => $tablesCount,
            'migrations_count' => $migrationsCount,
            'users_count' => $usersCount,
            'products_count' => $productsCount,
            'orders_count' => $ordersCount,
            'pg_version' => $pgVersion,
        ];
    }

    /**
     * Resolve database credentials for a tenant model.
     */
    public function resolveTenantCredentials(Tenant $tenant): array
    {
        $defaultHost = config('database.connections.tenant_template.host', config('database.connections.central.host', '127.0.0.1'));
        $defaultPort = config('database.connections.tenant_template.port', 5432);
        $defaultUser = config('database.connections.tenant_template.username', 'postgres');
        $defaultPass = config('database.connections.tenant_template.password', '');

        $useCustom = (bool) ($tenant->getAttribute('use_custom_db') ?? false);
        $customHost = $tenant->getAttribute('tenancy_db_host');
        $customPort = $tenant->getAttribute('tenancy_db_port');
        $customDb = $tenant->getAttribute('tenancy_db_name');
        $customUser = $tenant->getAttribute('tenancy_db_username');
        $customPass = $tenant->getAttribute('tenancy_db_password');

        $host = $customHost ?: $defaultHost;
        $port = (int) ($customPort ?: $defaultPort);
        $dbName = $customDb ?: $tenant->getDatabaseName();
        $username = $customUser ?: $defaultUser;
        $password = $customPass !== null ? (string) $customPass : (string) $defaultPass;

        $isRemote = $useCustom || ($host !== '127.0.0.1' && $host !== 'localhost' && $host !== '::1' && ! empty($customHost));

        return [
            'host' => $host,
            'port' => $port,
            'database' => $dbName,
            'username' => $username,
            'password' => $password,
            'is_remote' => $isRemote,
        ];
    }

    /**
     * Ping a specific tenant database by ID.
     */
    public function pingTenantDatabase(string $tenantId): array
    {
        $tenant = Tenant::with('domains')->find($tenantId);
        if (! $tenant) {
            return [
                'success' => false,
                'message' => "Tenant '{$tenantId}' not found.",
            ];
        }

        $info = $this->inspectTenantDatabase($tenant);

        return [
            'success' => $info['connected'],
            'data' => $info,
            'message' => $info['connected']
                ? "Connected to '{$info['database']}' on {$info['host']}:{$info['port']} ({$info['latency_ms']} ms)"
                : "Failed to connect: {$info['error']}",
        ];
    }

    /**
     * Server hardware and platform metadata.
     */
    public function getServerInfo(): array
    {
        $ip = request()->server('SERVER_ADDR') ?? gethostbyname(gethostname() ?: 'localhost');
        if (! $ip || $ip === '127.0.0.1') {
            $ip = $_SERVER['SERVER_ADDR'] ?? '127.0.0.1';
        }

        return [
            'os' => PHP_OS.' ('.PHP_OS_FAMILY.')',
            'os_full' => php_uname('s').' '.php_uname('r').' ('.php_uname('m').')',
            'hostname' => gethostname() ?: 'Unknown',
            'server_ip' => $ip,
            'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'PHP CLI / Built-in Server',
            'app_env' => config('app.env', 'production'),
            'app_debug' => (bool) config('app.debug', false),
            'app_url' => config('app.url'),
            'timezone' => config('app.timezone', 'UTC'),
            'laravel_version' => Application::VERSION,
            'php_version' => PHP_VERSION,
            'uptime' => $this->getSystemUptime(),
        ];
    }

    /**
     * RAM / PHP memory usage.
     */
    public function getMemoryUsage(): array
    {
        $currentBytes = memory_get_usage(true);
        $peakBytes = memory_get_peak_usage(true);
        $limitStr = ini_get('memory_limit') ?: '128M';
        $limitBytes = $this->parseSizeToBytes($limitStr);

        $percent = $limitBytes > 0 ? round(($currentBytes / $limitBytes) * 100, 1) : 0;
        $peakPercent = $limitBytes > 0 ? round(($peakBytes / $limitBytes) * 100, 1) : 0;

        return [
            'current' => $this->formatBytes($currentBytes),
            'current_bytes' => $currentBytes,
            'peak' => $this->formatBytes($peakBytes),
            'peak_bytes' => $peakBytes,
            'limit' => $limitStr === '-1' ? 'Unlimited' : $limitStr,
            'limit_bytes' => $limitBytes,
            'percent_used' => min($percent, 100),
            'peak_percent_used' => min($peakPercent, 100),
        ];
    }

    /**
     * Storage / Disk usage metrics.
     */
    public function getDiskUsage(): array
    {
        $path = base_path();
        $totalBytes = @disk_total_space($path) ?: 0;
        $freeBytes = @disk_free_space($path) ?: 0;
        $usedBytes = max(0, $totalBytes - $freeBytes);

        $percentUsed = $totalBytes > 0 ? round(($usedBytes / $totalBytes) * 100, 1) : 0;
        $percentFree = $totalBytes > 0 ? round(($freeBytes / $totalBytes) * 100, 1) : 0;

        return [
            'path' => $path,
            'total' => $this->formatBytes($totalBytes),
            'total_bytes' => $totalBytes,
            'free' => $this->formatBytes($freeBytes),
            'free_bytes' => $freeBytes,
            'used' => $this->formatBytes($usedBytes),
            'used_bytes' => $usedBytes,
            'percent_used' => $percentUsed,
            'percent_free' => $percentFree,
        ];
    }

    /**
     * CPU load, model, cores, and real-time usage percentage info.
     */
    public function getCpuAndLoadInfo(): array
    {
        $cores = $this->getCpuCoresCount();
        $model = $this->getCpuModelName();
        $rawLoad = $this->getSystemLoadAverages();
        $usagePercent = $this->getCpuUsagePercentage($cores, $rawLoad);
        $load = $this->resolveNormalizedLoadAverages($cores, $usagePercent, $rawLoad);

        return [
            'usage_percent' => $usagePercent,
            'cores' => $cores,
            'model' => $model,
            'load_1min' => $load[0],
            'load_5min' => $load[1],
            'load_15min' => $load[2],
            'load_percent' => $cores > 0 ? min(100, round(($load[0] / $cores) * 100, 1)) : $usagePercent,
            'architecture' => php_uname('m'),
            'status' => $usagePercent >= 90 ? 'critical' : ($usagePercent >= 75 ? 'warning' : 'healthy'),
        ];
    }

    /**
     * Get system CPU core count across OS environments.
     */
    private function getCpuCoresCount(): int
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return (int) (getenv('NUMBER_OF_PROCESSORS') ?: 1);
        }

        if (PHP_OS_FAMILY === 'Linux') {
            if (is_readable('/proc/cpuinfo')) {
                $cpuinfo = @file_get_contents('/proc/cpuinfo');
                if ($cpuinfo) {
                    $matches = [];
                    preg_match_all('/^processor\s*:\s*\d+/m', $cpuinfo, $matches);
                    if (! empty($matches[0])) {
                        return count($matches[0]);
                    }
                }
            }

            if (is_readable('/sys/devices/system/cpu/online')) {
                $online = @file_get_contents('/sys/devices/system/cpu/online');
                if ($online && preg_match('/(\d+)-(\d+)/', trim($online), $m)) {
                    return ((int) $m[2] - (int) $m[1]) + 1;
                }
            }
        }

        return (int) (getenv('NUMBER_OF_PROCESSORS') ?: 1);
    }

    /**
     * Get CPU processor model name.
     */
    private function getCpuModelName(): string
    {
        return Cache::remember('sys_monitor_cpu_model_name', 86400, function () {
            if (PHP_OS_FAMILY === 'Linux' && is_readable('/proc/cpuinfo')) {
                $cpuinfo = @file_get_contents('/proc/cpuinfo');
                if ($cpuinfo) {
                    if (preg_match('/^model name\s*:\s*(.+)$/m', $cpuinfo, $matches)) {
                        return trim($matches[1]);
                    }
                    if (preg_match('/^Hardware\s*:\s*(.+)$/m', $cpuinfo, $matches)) {
                        return trim($matches[1]);
                    }
                    if (preg_match('/^Processor\s*:\s*(.+)$/m', $cpuinfo, $matches)) {
                        return trim($matches[1]);
                    }
                }
            }

            if (PHP_OS_FAMILY === 'Windows') {
                try {
                    $output = @shell_exec('wmic cpu get Name /value 2>nul');
                    if ($output && preg_match('/Name=(.+)/i', $output, $matches)) {
                        $name = trim($matches[1]);
                        if (! empty($name)) {
                            return $name;
                        }
                    }
                } catch (\Throwable $e) {
                }

                $procId = getenv('PROCESSOR_IDENTIFIER');
                if ($procId) {
                    return trim($procId);
                }
            }

            return php_uname('m').' Processor';
        });
    }

    /**
     * Get system load averages.
     */
    private function getSystemLoadAverages(): array
    {
        if (function_exists('sys_getloadavg')) {
            $sysLoad = sys_getloadavg();
            if (is_array($sysLoad) && count($sysLoad) >= 3) {
                return [
                    round($sysLoad[0], 2),
                    round($sysLoad[1], 2),
                    round($sysLoad[2], 2),
                ];
            }
        }

        return [0.0, 0.0, 0.0];
    }

    /**
     * Resolve system load averages, computing Unix-equivalent load if sys_getloadavg is unavailable (e.g. Windows).
     */
    private function resolveNormalizedLoadAverages(int $cores, float $usagePercent, array $rawLoad): array
    {
        // If system natively returned valid load averages (Linux/Unix)
        if (($rawLoad[0] > 0 || $rawLoad[1] > 0 || $rawLoad[2] > 0) && PHP_OS_FAMILY === 'Linux') {
            return $rawLoad;
        }

        // On Windows or environments without sys_getloadavg: calculate Unix-equivalent load based on active usage & cores
        $instantLoad = round(($usagePercent / 100) * max(1, $cores), 2);

        // Keep rolling smoothed averages in cache
        $history = Cache::get('sys_monitor_load_history', []);
        $now = microtime(true);

        // Append current sample
        $history[] = ['time' => $now, 'load' => $instantLoad];

        // Retain only last 15 minutes of samples
        $history = array_values(array_filter($history, function ($item) use ($now) {
            return ($now - $item['time']) <= 900;
        }));

        Cache::put('sys_monitor_load_history', $history, 900);

        // Compute 1m, 5m, 15m averages from history
        $load1m = $this->calculateWindowAverage($history, $now, 60, $instantLoad);
        $load5m = $this->calculateWindowAverage($history, $now, 300, $instantLoad);
        $load15m = $this->calculateWindowAverage($history, $now, 900, $instantLoad);

        return [
            round($load1m, 2),
            round($load5m, 2),
            round($load15m, 2),
        ];
    }

    /**
     * Calculate average load in a time window.
     */
    private function calculateWindowAverage(array $history, float $now, int $windowSeconds, float $fallback): float
    {
        $samples = array_filter($history, function ($item) use ($now, $windowSeconds) {
            return ($now - $item['time']) <= $windowSeconds;
        });

        if (empty($samples)) {
            return $fallback;
        }

        $sum = array_sum(array_column($samples, 'load'));

        return $sum / count($samples);
    }

    /**
     * Calculate real-time CPU usage percentage.
     */
    private function getCpuUsagePercentage(int $cores, array $load): float
    {
        // On Linux, use /proc/stat delta calculation (fastest & most accurate)
        if (PHP_OS_FAMILY === 'Linux' && is_readable('/proc/stat')) {
            $statContent = @file_get_contents('/proc/stat');
            if ($statContent && preg_match('/^cpu\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)\s+(\d+)/m', $statContent, $m)) {
                $user = (int) $m[1];
                $nice = (int) $m[2];
                $sys = (int) $m[3];
                $idle = (int) $m[4];
                $iowait = (int) $m[5];
                $irq = (int) $m[6];
                $softirq = (int) $m[7];

                $total = $user + $nice + $sys + $idle + $iowait + $irq + $softirq;
                $idleTotal = $idle + $iowait;

                $prev = Cache::get('sys_monitor_cpu_stat_prev');
                Cache::put('sys_monitor_cpu_stat_prev', [
                    'total' => $total,
                    'idle' => $idleTotal,
                    'time' => microtime(true),
                ], 30);

                if (is_array($prev) && isset($prev['total'], $prev['idle'])) {
                    $diffTotal = $total - $prev['total'];
                    $diffIdle = $idleTotal - $prev['idle'];
                    if ($diffTotal > 0) {
                        $usage = (1 - ($diffIdle / $diffTotal)) * 100;

                        return round(max(0, min(100, $usage)), 1);
                    }
                }
            }

            // Fallback to load average calculation on Linux
            if (! empty($load[0]) && $cores > 0) {
                return round(min(100, max(0, ($load[0] / $cores) * 100)), 1);
            }
        }

        // On Windows, retrieve load percentage with short cache TTL to prevent command lag
        if (PHP_OS_FAMILY === 'Windows') {
            return (float) Cache::remember('sys_monitor_cpu_usage_win', 2, function () {
                try {
                    $output = @shell_exec('wmic cpu get loadpercentage /value 2>nul');
                    if ($output && preg_match('/LoadPercentage=(\d+)/i', $output, $matches)) {
                        return (float) $matches[1];
                    }
                } catch (\Throwable $e) {
                }

                return 0.0;
            });
        }

        if (! empty($load[0]) && $cores > 0) {
            return round(min(100, max(0, ($load[0] / $cores) * 100)), 1);
        }

        return 0.0;
    }

    /**
     * Database health, connection latency, PostgreSQL statistics for Central DB.
     */
    public function getDatabaseHealth(): array
    {
        $connected = false;
        $latencyMs = 0;
        $error = null;
        $version = 'Unknown';
        $dbName = config('database.connections.central.database', 'maccpro_test');
        $dbHost = config('database.connections.central.host', '127.0.0.1');
        $dbPort = config('database.connections.central.port', '5432');
        $activeConnections = 0;
        $dbSize = 'Unknown';

        try {
            $start = microtime(true);
            $pdo = DB::connection('central')->getPdo();
            $latencyMs = round((microtime(true) - $start) * 1000, 2);
            $connected = true;

            // Fetch PostgreSQL Version
            $verResult = DB::connection('central')->select('SELECT version() as ver');
            if (! empty($verResult)) {
                $version = explode(' on ', $verResult[0]->ver)[0] ?? $verResult[0]->ver;
            }

            // Fetch active connections on the central database
            try {
                $connResult = DB::connection('central')->select(
                    'SELECT count(*) as count FROM pg_stat_activity WHERE datname = current_database()'
                );
                $activeConnections = (int) ($connResult[0]->count ?? 1);
            } catch (\Throwable $e) {
                $activeConnections = 1;
            }

            // Fetch central database size
            try {
                $sizeResult = DB::connection('central')->select(
                    'SELECT pg_size_pretty(pg_database_size(current_database())) as size'
                );
                $dbSize = $sizeResult[0]->size ?? 'Unknown';
            } catch (\Throwable $e) {
                $dbSize = 'N/A';
            }

        } catch (\Throwable $e) {
            $connected = false;
            $error = $e->getMessage();
        }

        return [
            'connected' => $connected,
            'latency_ms' => $latencyMs,
            'host' => $dbHost,
            'port' => $dbPort,
            'database' => $dbName,
            'driver' => config('database.connections.central.driver', 'pgsql'),
            'version' => $version,
            'active_connections' => $activeConnections,
            'size' => $dbSize,
            'error' => $error,
        ];
    }

    /**
     * Tenant summary statistics.
     */
    public function getTenantSummary(): array
    {
        if (! $this->isDatabaseConnected()) {
            return [
                'total' => 0,
                'active' => 0,
                'suspended' => 0,
                'trial' => 0,
            ];
        }

        try {
            if (! Schema::connection('central')->hasTable('tenants')) {
                return [
                    'total' => 0,
                    'active' => 0,
                    'suspended' => 0,
                    'trial' => 0,
                ];
            }

            $total = Tenant::count();
            $active = Tenant::where('is_active', true)->where('is_suspended', false)->count();
            $suspended = Tenant::where('is_suspended', true)->count();
            $trial = Tenant::whereNotNull('trial_ends_at')->where('trial_ends_at', '>', now())->count();

            return [
                'total' => $total,
                'active' => $active,
                'suspended' => $suspended,
                'trial' => $trial,
            ];
        } catch (\Throwable $e) {
            return [
                'total' => 0,
                'active' => 0,
                'suspended' => 0,
                'trial' => 0,
            ];
        }
    }

    /**
     * Queue & Background jobs metrics.
     */
    public function getQueueMetrics(): array
    {
        $driver = config('queue.default', 'sync');
        $pendingJobs = 0;
        $failedJobs = 0;

        if ($this->isDatabaseConnected()) {
            try {
                if (Schema::connection('central')->hasTable('failed_jobs')) {
                    $failedJobs = DB::connection('central')->table('failed_jobs')->count();
                }

                if ($driver === 'database' && Schema::connection('central')->hasTable('jobs')) {
                    $pendingJobs = DB::connection('central')->table('jobs')->count();
                } elseif ($driver === 'redis') {
                    try {
                        $redis = Redis::connection(config('queue.connections.redis.connection', 'default'));
                        $queues = ['default', 'outbox', 'notifications', 'high', 'low'];
                        foreach ($queues as $q) {
                            $pendingJobs += (int) $redis->llen('queues:'.$q);
                        }
                    } catch (\Throwable $e) {
                        $pendingJobs = 0;
                    }
                }
            } catch (\Throwable $e) {
                // Ignore queue table query errors
            }
        }

        return [
            'driver' => $driver,
            'pending_jobs' => $pendingJobs,
            'failed_jobs' => $failedJobs,
            'is_sync' => $driver === 'sync',
        ];
    }

    /**
     * Get the list of pending queue jobs across Redis or Database.
     */
    public function getPendingJobsList(int $limit = 50): array
    {
        $driver = config('queue.default', 'sync');
        $list = [];

        if ($driver === 'database' && $this->isDatabaseConnected() && Schema::connection('central')->hasTable('jobs')) {
            try {
                $rows = DB::connection('central')
                    ->table('jobs')
                    ->orderBy('id')
                    ->limit($limit)
                    ->get();

                foreach ($rows as $row) {
                    $payload = json_decode($row->payload, true) ?: [];
                    $jobName = $payload['displayName'] ?? ($payload['data']['commandName'] ?? 'Unknown Job');

                    $tenantId = null;
                    if (! empty($payload['data']['command'])) {
                        try {
                            $unserialized = @unserialize($payload['data']['command']);
                            if (is_object($unserialized) && property_exists($unserialized, 'tenantId')) {
                                $tenantId = $unserialized->tenantId;
                            }
                        } catch (\Throwable $e) {
                        }
                    }

                    $list[] = [
                        'id' => (string) $row->id,
                        'queue' => $row->queue,
                        'job_name' => class_basename($jobName),
                        'job_full_class' => $jobName,
                        'tenant_id' => $tenantId,
                        'attempts' => (int) $row->attempts,
                        'created_at' => date('Y-m-d H:i:s', (int) $row->created_at),
                        'reserved_at' => $row->reserved_at ? date('Y-m-d H:i:s', (int) $row->reserved_at) : null,
                    ];
                }
            } catch (\Throwable $e) {
            }
        } elseif ($driver === 'redis') {
            try {
                $redis = Redis::connection(config('queue.connections.redis.connection', 'default'));
                $queues = ['default', 'outbox', 'notifications', 'high', 'low'];

                foreach ($queues as $q) {
                    $items = $redis->lrange('queues:'.$q, 0, $limit - count($list));
                    if (! empty($items)) {
                        foreach ($items as $raw) {
                            if (count($list) >= $limit) {
                                break;
                            }
                            $payload = json_decode($raw, true) ?: [];
                            $jobName = $payload['displayName'] ?? ($payload['data']['commandName'] ?? 'Unknown Job');

                            $tenantId = null;
                            if (! empty($payload['data']['command'])) {
                                try {
                                    $unserialized = @unserialize($payload['data']['command']);
                                    if (is_object($unserialized) && property_exists($unserialized, 'tenantId')) {
                                        $tenantId = $unserialized->tenantId;
                                    }
                                } catch (\Throwable $e) {
                                }
                            }

                            $createdAt = isset($payload['pushedAt']) ? date('Y-m-d H:i:s', (int) $payload['pushedAt']) : now()->format('Y-m-d H:i:s');

                            $list[] = [
                                'id' => (string) ($payload['id'] ?? uniqid()),
                                'queue' => $q,
                                'job_name' => class_basename($jobName),
                                'job_full_class' => $jobName,
                                'tenant_id' => $tenantId,
                                'attempts' => (int) ($payload['attempts'] ?? 0),
                                'created_at' => $createdAt,
                                'reserved_at' => null,
                            ];
                        }
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        return $list;
    }

    /**
     * Process pending jobs in background queue (runs a batch).
     */
    public function processPendingQueue(?string $queue = null, int $maxJobs = 50): array
    {
        try {
            $params = [
                '--stop-when-empty' => true,
                '--max-jobs' => $maxJobs,
            ];
            if ($queue) {
                $params['--queue'] = $queue;
            } else {
                $params['--queue'] = 'outbox,default,notifications,high,low';
            }

            Artisan::call('queue:work', $params);
            $output = trim(Artisan::output());

            return [
                'success' => true,
                'message' => 'Processed pending queue batch successfully.',
                'output' => $output,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Error processing queue: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Purge all pending jobs from queues.
     */
    public function purgePendingQueue(?string $queue = null): array
    {
        $driver = config('queue.default', 'sync');

        try {
            if ($driver === 'database' && $this->isDatabaseConnected() && Schema::connection('central')->hasTable('jobs')) {
                if ($queue) {
                    DB::connection('central')->table('jobs')->where('queue', $queue)->delete();
                } else {
                    DB::connection('central')->table('jobs')->truncate();
                }
            } elseif ($driver === 'redis') {
                $redis = Redis::connection(config('queue.connections.redis.connection', 'default'));
                $queues = $queue ? [$queue] : ['default', 'outbox', 'notifications', 'high', 'low'];
                foreach ($queues as $q) {
                    $redis->del('queues:'.$q);
                    $redis->del('queues:'.$q.':notify');
                    $redis->del('queues:'.$q.':delayed');
                    $redis->del('queues:'.$q.':reserved');
                }
            }

            return [
                'success' => true,
                'message' => 'Pending queue purged successfully.',
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Error purging pending queue: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Get the list of failed queue jobs from central database.
     */
    public function getFailedJobsList(): array
    {
        if (! $this->isDatabaseConnected() || ! Schema::connection('central')->hasTable('failed_jobs')) {
            return [];
        }

        try {
            $rows = DB::connection('central')
                ->table('failed_jobs')
                ->orderByDesc('id')
                ->limit(100)
                ->get();

            $list = [];
            foreach ($rows as $row) {
                $payload = json_decode($row->payload, true) ?: [];
                $jobName = $payload['displayName'] ?? ($payload['data']['commandName'] ?? 'Unknown Job');

                // Extract tenant id if present in serialized command
                $tenantId = null;
                if (! empty($payload['data']['command'])) {
                    try {
                        $unserialized = @unserialize($payload['data']['command']);
                        if (is_object($unserialized) && property_exists($unserialized, 'tenantId')) {
                            $tenantId = $unserialized->tenantId;
                        }
                    } catch (\Throwable $e) {
                    }
                }

                $lines = explode("\n", (string) $row->exception);
                $exceptionSummary = trim($lines[0] ?? 'Unknown exception');

                $list[] = [
                    'id' => $row->id,
                    'uuid' => $row->uuid,
                    'connection' => $row->connection,
                    'queue' => $row->queue,
                    'job_name' => class_basename($jobName),
                    'job_full_class' => $jobName,
                    'tenant_id' => $tenantId,
                    'failed_at' => $row->failed_at,
                    'exception_summary' => $exceptionSummary,
                    'exception_full' => $row->exception,
                ];
            }

            return $list;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Retry a specific failed job.
     */
    public function retryFailedJob(string|int $id): array
    {
        try {
            $exitCode = Artisan::call('queue:retry', ['id' => [(string) $id]]);
            $output = trim(Artisan::output());

            return [
                'success' => $exitCode === 0,
                'message' => $output ?: "Retried failed job #{$id}.",
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Error retrying job: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Delete / forget a specific failed job.
     */
    public function deleteFailedJob(string|int $id): array
    {
        try {
            if ($this->isDatabaseConnected() && Schema::connection('central')->hasTable('failed_jobs')) {
                DB::connection('central')->table('failed_jobs')->where('id', $id)->delete();
            }
            Artisan::call('queue:forget', ['id' => (string) $id]);

            return [
                'success' => true,
                'message' => "Failed job #{$id} deleted successfully.",
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Error deleting failed job: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Flush all failed queue jobs.
     */
    public function flushAllFailedJobs(): array
    {
        try {
            Artisan::call('queue:flush');
            if ($this->isDatabaseConnected() && Schema::connection('central')->hasTable('failed_jobs')) {
                DB::connection('central')->table('failed_jobs')->truncate();
            }

            return [
                'success' => true,
                'message' => 'All failed queue jobs flushed successfully.',
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Error flushing failed jobs: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Cache system health and latency check.
     */
    public function getCacheHealth(): array
    {
        $driver = config('cache.default', 'file');
        $working = false;
        $latencyMs = 0;

        try {
            $testKey = 'sys_monitor_ping_'.microtime(true);
            $start = microtime(true);
            Cache::put($testKey, 'ok', 10);
            $val = Cache::get($testKey);
            $latencyMs = round((microtime(true) - $start) * 1000, 2);
            Cache::forget($testKey);

            $working = ((string) $val === 'ok');
        } catch (\Throwable $e) {
            $working = false;
        }

        return [
            'driver' => $driver,
            'working' => $working,
            'latency_ms' => $latencyMs,
        ];
    }

    /**
     * Check storage write permissions for critical directories.
     */
    public function getStoragePermissions(): array
    {
        $paths = [
            'storage' => storage_path(),
            'storage_logs' => storage_path('logs'),
            'storage_framework' => storage_path('framework'),
            'storage_views' => storage_path('framework/views'),
            'bootstrap_cache' => base_path('bootstrap/cache'),
        ];

        $results = [];
        foreach ($paths as $name => $path) {
            $exists = file_exists($path);
            $writable = $exists && is_writable($path);
            $results[$name] = [
                'path' => $path,
                'exists' => $exists,
                'writable' => $writable,
                'permissions' => $exists ? substr(sprintf('%o', fileperms($path)), -4) : 'N/A',
            ];
        }

        return $results;
    }

    /**
     * PHP environment and execution details.
     */
    public function getPhpEnvironmentInfo(): array
    {
        return [
            'php_version' => PHP_VERSION,
            'sapi' => PHP_SAPI,
            'max_execution_time' => ini_get('max_execution_time').'s',
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size' => ini_get('post_max_size'),
            'display_errors' => ini_get('display_errors') ? 'On' : 'Off',
            'opcache_enabled' => function_exists('opcache_get_status') && (bool) ini_get('opcache.enable'),
            'allow_url_fopen' => ini_get('allow_url_fopen') ? 'On' : 'Off',
        ];
    }

    /**
     * Check required and recommended PHP extensions.
     */
    public function getPhpExtensionsStatus(): array
    {
        $extensions = [
            'pdo_pgsql' => ['required' => true, 'label' => 'PostgreSQL PDO'],
            'pgsql' => ['required' => true, 'label' => 'PostgreSQL Native'],
            'bcmath' => ['required' => true, 'label' => 'BCMath (Financial Precision)'],
            'openssl' => ['required' => true, 'label' => 'OpenSSL'],
            'mbstring' => ['required' => true, 'label' => 'Multibyte String'],
            'curl' => ['required' => true, 'label' => 'cURL'],
            'gd' => ['required' => true, 'label' => 'GD Library (Images)'],
            'fileinfo' => ['required' => true, 'label' => 'FileInfo'],
            'zip' => ['required' => true, 'label' => 'ZipArchive'],
            'xml' => ['required' => true, 'label' => 'XML'],
            'redis' => ['required' => false, 'label' => 'Redis (Optional)'],
        ];

        $status = [];
        foreach ($extensions as $ext => $meta) {
            $loaded = extension_loaded($ext);
            $status[$ext] = [
                'label' => $meta['label'],
                'required' => $meta['required'],
                'loaded' => $loaded,
                'status_class' => $loaded ? 'text-emerald-700 bg-emerald-50' : ($meta['required'] ? 'text-red-700 bg-red-50' : 'text-gray-600 bg-gray-50'),
            ];
        }

        return $status;
    }

    /**
     * Security and maintenance summary.
     */
    public function getSecurityAndMaintenanceStatus(): array
    {
        $auditLogsCount = 0;
        if ($this->isDatabaseConnected()) {
            try {
                if (Schema::connection('central')->hasTable('super_admin_audit_logs')) {
                    $auditLogsCount = DB::connection('central')->table('super_admin_audit_logs')->count();
                }
            } catch (\Throwable $e) {
                // Ignore
            }
        }

        return [
            'maintenance_mode' => app()->isDownForMaintenance(),
            'read_only_mode' => (bool) config('app.super_admin_read_only_compliance_mode', false),
            'two_factor_available' => class_exists(Google2FA::class),
            'audit_logs_total' => $auditLogsCount,
            'https_active' => request()->isSecure(),
        ];
    }

    /**
     * Clear all application caches safely.
     */
    public function clearApplicationCache(): bool
    {
        try {
            Artisan::call('optimize:clear');

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function isDatabaseConnected(): bool
    {
        try {
            DB::connection('central')->getPdo();

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function isCacheWorking(): bool
    {
        try {
            $k = 'sys_check_'.microtime(true);
            Cache::put($k, 'ok', 10);
            $val = Cache::get($k);
            Cache::forget($k);

            return (string) $val === 'ok';
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function getSystemUptime(): string
    {
        if (PHP_OS_FAMILY === 'Linux' && is_readable('/proc/uptime')) {
            $uptimeData = file_get_contents('/proc/uptime');
            if ($uptimeData) {
                $seconds = (int) explode(' ', $uptimeData)[0];
                $days = floor($seconds / 86400);
                $hours = floor(($seconds % 86400) / 3600);
                $minutes = floor(($seconds % 3600) / 60);

                return "{$days}d {$hours}h {$minutes}m";
            }
        }

        return 'Online';
    }

    private function parseSizeToBytes(string $size): int
    {
        $size = trim($size);
        $unit = strtolower(substr($size, -1));
        $val = (int) $size;

        switch ($unit) {
            case 'g':
                return $val * 1024 * 1024 * 1024;
            case 'm':
                return $val * 1024 * 1024;
            case 'k':
                return $val * 1024;
            default:
                return $val;
        }
    }

    private function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));

        return round($bytes, $precision).' '.$units[$pow];
    }
}
