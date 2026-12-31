<?php

namespace Database\Seeders\tenant;

use App\Modules\Settings\Models\Setting;
use Illuminate\Database\Seeder;

class LoyaltyPointsSettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tenantId = tenant('id');

        // Points earning rate: disabled by default
        Setting::setValue(
            'loyalty_points_earn_rate',
            0.00,
            'float',
            'loyalty',
            'Loyalty points earned per 100 BDT spent (default: 0.00)'
        );

        // Points redemption rate: disabled by default
        Setting::setValue(
            'loyalty_points_redeem_rate',
            0.00,
            'float',
            'loyalty',
            'BDT value per loyalty point when redeeming (default: 0.00)'
        );
    }
}
