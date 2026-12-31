<?php

namespace Database\Seeders\tenant;

use App\Modules\Settings\Models\Setting;
use Illuminate\Database\Seeder;

class ManagerPinSeeder extends Seeder
{
    /**
     * Seed default manager PIN settings for the tenant.
     */
    public function run(): void
    {
        $tenantId = (string) tenant('id');

        // Default PIN: 1234
        Setting::updateOrCreate(
            [
                'tenant_id' => $tenantId,
                'key' => 'manager_pin',
            ],
            [
                'value' => '1234',
                'type' => 'string',
                'group' => 'security',
                'description' => 'Manager PIN for financial visibility and override actions',
            ]
        );

        // Default timeout: -2 (Always show / PIN disabled) or -1 (Unlocked for session)
        Setting::updateOrCreate(
            [
                'tenant_id' => $tenantId,
                'key' => 'manager_pin_lock_timeout',
            ],
            [
                'value' => '-2',
                'type' => 'string',
                'group' => 'security',
                'description' => 'Seconds of inactivity before financial data auto-locks (-2 = always show, -1 = session, 15 = 15s)',
            ]
        );
    }
}
