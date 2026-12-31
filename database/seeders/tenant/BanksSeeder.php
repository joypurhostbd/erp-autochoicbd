<?php

namespace Database\Seeders\tenant;

use App\Modules\Banking\Models\Bank;
use Illuminate\Database\Seeder;

class BanksSeeder extends Seeder
{
    /**
     * Seed POS bank names (used on POS tender/payment section).
     * Run in tenant context: php artisan tenants:seed --tenants=demo --class=Database\Seeders\tenant\BanksSeeder
     */
    public function run(): void
    {
        $banks = [
            ['name' => 'Brac Bank', 'code' => 'BRAC'],
            ['name' => 'DBBL Mobile Banking', 'code' => 'DBBL'],
            ['name' => 'Eastern Bank', 'code' => 'EBL'],
            ['name' => 'eCom Cash', 'code' => 'ECOMCASH'],
            ['name' => 'eCom Online', 'code' => 'ECOMONLINE'],
            ['name' => 'MTB Card', 'code' => 'MTBCARD'],
            ['name' => 'MTB QR', 'code' => 'MTBQR'],
            ['name' => 'Nagad', 'code' => 'NAGAD'],
            ['name' => 'UCBL', 'code' => 'UCBL'],
        ];

        foreach ($banks as $data) {
            Bank::firstOrCreate(
                [
                    'tenant_id' => tenant('id'),
                    'name' => $data['name'],
                ],
                [
                    'code' => $data['code'] ?? null,
                    'branch_name' => null,
                    'account_number' => null,
                    'account_holder_name' => null,
                    'opening_balance' => 0,
                    'is_active' => true,
                    'notes' => null,
                ]
            );
        }
    }
}
