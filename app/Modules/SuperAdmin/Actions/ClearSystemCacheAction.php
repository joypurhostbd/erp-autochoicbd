<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class ClearSystemCacheAction extends Action
{
    /**
     * Clear or optimize specified cache component.
     *
     * @return array{success: bool, command: string, output: string, message: string}
     */
    public function run(string $type): array
    {
        $type = strtolower(trim($type));

        $commandMap = [
            'config' => 'config:clear',
            'route' => 'route:clear',
            'view' => 'view:clear',
            'cache' => 'cache:clear',
            'all' => 'optimize:clear',
            'optimize' => 'optimize',
        ];

        if (! isset($commandMap[$type])) {
            return [
                'success' => false,
                'command' => '',
                'output' => '',
                'message' => "Unsupported cache operation: '{$type}'.",
            ];
        }

        $cmd = $commandMap[$type];

        try {
            $exitCode = Artisan::call($cmd);
            $output = trim(Artisan::output());

            $label = match ($type) {
                'config' => 'Configuration Cache',
                'route' => 'Route Cache',
                'view' => 'Compiled View Cache',
                'cache' => 'Application Data Cache',
                'all' => 'All System Caches',
                'optimize' => 'System Optimization & Cache Pre-generation',
                default => ucfirst($type),
            };

            $success = ($exitCode === 0);

            return [
                'success' => $success,
                'command' => "php artisan {$cmd}",
                'output' => $output,
                'message' => $success
                    ? "{$label} processed successfully."
                    : "Command 'php artisan {$cmd}' finished with non-zero exit code ({$exitCode}).",
            ];
        } catch (\Throwable $e) {
            Log::error("Failed to run cache command [{$cmd}]: ".$e->getMessage(), [
                'exception' => $e,
            ]);

            return [
                'success' => false,
                'command' => "php artisan {$cmd}",
                'output' => $e->getMessage(),
                'message' => "Failed to execute 'php artisan {$cmd}': ".$e->getMessage(),
            ];
        }
    }
}
