<?php

declare(strict_types=1);

namespace App\Modules\Settings\Actions;

use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\DB;

class GetSystemStatusAction extends Action
{
    public function run(): array
    {
        $diskFree = function_exists('disk_free_space')
            ? round(disk_free_space(base_path()) / 1024 / 1024 / 1024, 2)
            : 0;

        $diskTotal = function_exists('disk_total_space')
            ? round(disk_total_space(base_path()) / 1024 / 1024 / 1024, 2)
            : 0;

        return [
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'database' => DB::connection()->getDatabaseName(),
            'disk_free_gb' => $diskFree,
            'disk_total_gb' => $diskTotal,
            'disk_usage_percent' => $diskTotal > 0 ? round(($diskTotal - $diskFree) / $diskTotal * 100, 1) : 0,
            'server_time' => now()->toDateTimeString(),
            'timezone' => config('app.timezone'),
        ];
    }

    public function htmlResponse($status = null)
    {
        return view('settings::system.index', compact('status'));
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json($data, $status);
    }
}
