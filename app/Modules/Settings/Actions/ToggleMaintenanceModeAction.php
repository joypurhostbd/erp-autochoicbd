<?php

declare(strict_types=1);

namespace App\Modules\Settings\Actions;

use App\Ship\Abstracts\Actions\Action;
use Illuminate\Contracts\Foundation\Application;

class ToggleMaintenanceModeAction extends Action
{
    public function run(bool $enable): array
    {
        if ($enable) {
            app()->make(Application::class)->isDownForMaintenance()
                ? null
                : \Artisan::call('down', ['--retry' => 60]);
        } else {
            \Artisan::call('up');
        }

        return [
            'maintenance_mode' => $enable,
            'is_down' => $enable,
        ];
    }

    public function rules(): array
    {
        return [
            'enable' => ['required', 'boolean'],
        ];
    }

    public function htmlResponse($result = null)
    {
        $msg = $result['is_down'] ? 'Maintenance mode enabled.' : 'Maintenance mode disabled.';

        return redirect()
            ->route('settings.system')
            ->with('success', $msg);
    }

    public function jsonResponse($result = null, $status = 200)
    {
        return response()->json([
            'message' => 'Maintenance mode toggled.',
            'data' => $result,
        ]);
    }
}
