<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class GetSystemEnvironmentInfoAction extends Action
{
    /**
     * Aggregate detailed system, database, runtime, and server environment metrics.
     *
     * @return array<string, mixed>
     */
    public function run(): array
    {
        // 1. Application info
        $app = [
            'name' => config('app.name', 'MAccPro ERP'),
            'env' => config('app.env', 'production'),
            'debug' => config('app.debug', false),
            'url' => config('app.url', 'http://localhost'),
            'timezone' => config('app.timezone', 'UTC'),
            'locale' => config('app.locale', 'en'),
            'laravel_ver' => app()->version(),
            'php_ver' => PHP_VERSION,
        ];

        // 2. Database & PostgreSQL info
        $dbConnection = config('database.default', 'pgsql');
        $dbHost = config("database.connections.{$dbConnection}.host", 'localhost');
        $dbPort = config("database.connections.{$dbConnection}.port", '5432');
        $dbDatabase = config("database.connections.{$dbConnection}.database", 'maccpro');
        $dbStatus = 'connected';
        $dbServerVersion = 'Unknown';
        $dbError = null;

        try {
            $pdo = DB::connection()->getPdo();
            $versionResult = DB::select('SELECT version() as ver');
            if (! empty($versionResult) && isset($versionResult[0]->ver)) {
                $dbServerVersion = (string) $versionResult[0]->ver;
                // Clean version string: take first part (e.g. "PostgreSQL 16.2...")
                if (preg_match('/(PostgreSQL\s+[0-9]+(?:\.[0-9]+)*)/i', $dbServerVersion, $matches)) {
                    $dbServerVersion = $matches[1];
                }
            }
        } catch (\Throwable $e) {
            $dbStatus = 'error';
            $dbError = $e->getMessage();
        }

        $database = [
            'default_connection' => $dbConnection,
            'host' => $dbHost,
            'port' => $dbPort,
            'database' => $dbDatabase,
            'status' => $dbStatus,
            'server_version' => $dbServerVersion,
            'error' => $dbError,
            'tenant_db_prefix' => config('tenancy.database.prefix', 'tenant'),
        ];

        // 3. Tenancy metrics
        $tenantsCount = 0;
        $activeTenantsCount = 0;
        try {
            if (Schema::connection('central')->hasTable('tenants')) {
                $tenantsCount = Tenant::count();
                $activeTenantsCount = Tenant::where('is_active', true)->where('is_suspended', false)->count();
            }
        } catch (\Throwable) {
            // Ignore if tenants table is unavailable
        }

        $tenancy = [
            'enabled' => true,
            'strategy' => 'Multi-Database (Stancl Tenancy)',
            'total_tenants' => $tenantsCount,
            'active_tenants' => $activeTenantsCount,
        ];

        // 4. Server & PHP Runtime Metrics
        $memoryLimit = ini_get('memory_limit') ?: 'N/A';
        $memoryUsageBytes = memory_get_usage(true);
        $memoryUsageFormatted = $this->formatBytes($memoryUsageBytes);
        $maxExecutionTime = ini_get('max_execution_time') ?: 'N/A';
        $uploadMaxFilesize = ini_get('upload_max_filesize') ?: 'N/A';
        $postMaxSize = ini_get('post_max_size') ?: 'N/A';
        $os = PHP_OS_FAMILY.' ('.php_uname('s').' '.php_uname('r').')';

        $server = [
            'os' => $os,
            'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? (PHP_SAPI === 'cli' ? 'CLI / Artisan Server' : 'Web Server'),
            'php_sapi' => PHP_SAPI,
            'memory_limit' => $memoryLimit,
            'memory_usage' => $memoryUsageFormatted,
            'max_execution_time' => $maxExecutionTime.'s',
            'upload_max_filesize' => $uploadMaxFilesize,
            'post_max_size' => $postMaxSize,
            'opcache_enabled' => function_exists('opcache_get_status') && ! empty(opcache_get_status()),
            'extensions' => [
                'pdo_pgsql' => extension_loaded('pdo_pgsql'),
                'bcmath' => extension_loaded('bcmath'),
                'mbstring' => extension_loaded('mbstring'),
                'curl' => extension_loaded('curl'),
                'openssl' => extension_loaded('openssl'),
                'sodium' => extension_loaded('sodium'),
                'gd' => extension_loaded('gd') || extension_loaded('imagick'),
            ],
        ];

        // 5. Disk space metrics
        $diskPath = base_path();
        $diskFree = @disk_free_space($diskPath);
        $diskTotal = @disk_total_space($diskPath);
        $diskUsed = ($diskTotal !== false && $diskFree !== false) ? ($diskTotal - $diskFree) : 0;
        $diskPercent = ($diskTotal > 0) ? round(($diskUsed / $diskTotal) * 100, 1) : 0;

        $storage = [
            'free_space' => $diskFree !== false ? $this->formatBytes((int) $diskFree) : 'N/A',
            'total_space' => $diskTotal !== false ? $this->formatBytes((int) $diskTotal) : 'N/A',
            'used_space' => $diskUsed > 0 ? $this->formatBytes((int) $diskUsed) : 'N/A',
            'used_percent' => $diskPercent,
        ];

        // 6. Drivers & Infrastructure
        $drivers = [
            'cache' => config('cache.default', 'file'),
            'session' => config('session.driver', 'file'),
            'queue' => config('queue.default', 'sync'),
            'mail' => config('mail.default', 'smtp'),
        ];

        return compact('app', 'database', 'tenancy', 'server', 'storage', 'drivers');
    }

    /**
     * Format bytes to human readable string.
     */
    protected function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * (int) $pow));

        return round($bytes, $precision).' '.$units[$pow];
    }
}
