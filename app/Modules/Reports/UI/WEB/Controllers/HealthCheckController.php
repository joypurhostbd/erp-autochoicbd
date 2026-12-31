<?php

declare(strict_types=1);

namespace App\Modules\Reports\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Standalone /health endpoint for load balancer and monitoring probes.
 *
 * This endpoint:
 *  - Does NOT require authentication
 *  - Does NOT require tenant context
 *  - Returns a simple JSON payload with status, timestamp, and version
 *  - Optionally checks database and cache connectivity
 */
class HealthCheckController extends Controller
{
    /**
     * Handle a health-check request.
     *
     * @return JsonResponse
     */
    public function check()
    {
        $checks = [];
        $overallOk = true;

        // --- Database connectivity ---
        try {
            DB::connection()->getPdo();
            $checks['database'] = 'ok';
        } catch (\Throwable $e) {
            $checks['database'] = 'unreachable';
            $overallOk = false;
        }

        // --- Cache connectivity ---
        try {
            $key = '__health_check_'.uniqid();
            Cache::put($key, 'ok', 10);
            $value = Cache::get($key);
            Cache::forget($key);
            $checks['cache'] = $value === 'ok' ? 'ok' : 'unreachable';
            if ($checks['cache'] !== 'ok') {
                $overallOk = false;
            }
        } catch (\Throwable $e) {
            $checks['cache'] = 'unreachable';
            $overallOk = false;
        }

        $status = $overallOk ? 'ok' : 'degraded';

        return response()->json([
            'status' => $status,
            'timestamp' => now()->toIso8601String(),
            'version' => config('app.version', '1.0.0'),
            'checks' => $checks,
        ], $overallOk ? 200 : 503);
    }
}
