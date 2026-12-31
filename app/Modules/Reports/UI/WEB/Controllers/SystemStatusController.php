<?php

declare(strict_types=1);

namespace App\Modules\Reports\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SystemStatusController extends Controller
{
    /**
     * System status page (uptime, maintenance).
     */
    public function index()
    {
        $maintenanceFile = storage_path('framework/down');
        $maintenanceMode = file_exists($maintenanceFile);
        $maintenanceData = null;
        if ($maintenanceMode && is_readable($maintenanceFile)) {
            $maintenanceData = json_decode(file_get_contents($maintenanceFile), true);
        }

        $dbStatus = 'unknown';
        $dbError = null;
        try {
            DB::connection()->getPdo();
            DB::connection()->getDatabaseName();
            $dbStatus = 'connected';
        } catch (\Throwable $e) {
            $dbStatus = 'error';
            $dbError = $e->getMessage();
        }

        $cacheStatus = 'unknown';
        try {
            $key = 'system_status_check_'.time();
            Cache::put($key, true, 10);
            $cacheStatus = Cache::get($key) ? 'ok' : 'error';
            Cache::forget($key);
        } catch (\Throwable $e) {
            $cacheStatus = 'error';
        }

        $phpVersion = PHP_VERSION;
        $laravelVersion = Application::VERSION;
        $serverTime = now()->format('Y-m-d H:i:s T');
        $memoryUsage = round(memory_get_usage(true) / 1024 / 1024, 2).' MB';

        $status = $maintenanceMode ? 'maintenance' : 'operational';

        return view('settings.system-status', compact(
            'status',
            'maintenanceMode',
            'maintenanceData',
            'dbStatus',
            'dbError',
            'cacheStatus',
            'phpVersion',
            'laravelVersion',
            'serverTime',
            'memoryUsage'
        ));
    }
}
