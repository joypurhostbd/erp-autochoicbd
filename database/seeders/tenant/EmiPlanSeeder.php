<?php

namespace Database\Seeders\tenant;

use App\Modules\Sales\Models\EmiPlan;
use Illuminate\Database\Seeder;

class EmiPlanSeeder extends Seeder
{
    public function run(): void
    {
        $tenantId = (string) tenant('id');

        $plans = [
            ['name' => '3 Months', 'months' => 3, 'interest_rate' => 0],
            ['name' => '6 Months', 'months' => 6, 'interest_rate' => 0],
            ['name' => '12 Months', 'months' => 12, 'interest_rate' => 0],
            ['name' => '18 Months', 'months' => 18, 'interest_rate' => 0],
            ['name' => '24 Months', 'months' => 24, 'interest_rate' => 0],
        ];

        foreach ($plans as $plan) {
            EmiPlan::firstOrCreate(
                [
                    'name' => $plan['name'],
                    'months' => $plan['months'],
                ],
                [
                    'tenant_id' => $tenantId,
                    'interest_rate' => $plan['interest_rate'],
                    'is_active' => true,
                ]
            );
        }
    }
}
