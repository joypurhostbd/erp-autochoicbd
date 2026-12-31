<?php

namespace App\Modules\Identity\Commands;

use App\Modules\Settings\Models\Setting;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class SetManagerPin extends Command
{
    protected $signature = 'manager-pin:set {pin} {--tenant= : Tenant ID}';

    protected $description = 'Set manager PIN for a tenant';

    public function handle()
    {
        $pin = $this->argument('pin');
        $tenantId = $this->option('tenant');

        if (! $tenantId) {
            $this->error('Tenant ID is required. Use --tenant=tenant_id');

            return 1;
        }

        $tenant = Tenant::find($tenantId);
        if (! $tenant) {
            $this->error("Tenant '{$tenantId}' not found.");

            return 1;
        }

        $tenant->run(function () use ($pin) {
            Setting::setValue(
                'manager_pin',
                Hash::make($pin),
                'string',
                'security',
                'Manager PIN for override actions'
            );
        });

        $this->info("Manager PIN set successfully for tenant '{$tenantId}'.");

        return 0;
    }
}
