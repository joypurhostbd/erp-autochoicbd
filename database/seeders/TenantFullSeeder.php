<?php

namespace Database\Seeders;

use App\Ship\Tenancy\Resolvers\StandaloneDomainTenantResolver;
use Database\Seeders\tenant\AccountingDataSeeder;
use Database\Seeders\tenant\DefaultAccountGroupsSeeder;
use Database\Seeders\tenant\LoyaltyPointsSettingsSeeder;
use Illuminate\Database\Seeder;

/**
 * Run all tenant seeders in one command.
 * Usage: php artisan tenants:seed {tenant_id} --class=Database\\Seeders\\TenantFullSeeder
 */
class TenantFullSeeder extends Seeder
{
    public function run(): void
    {
        if (config('tenancy.standalone_mode', false) && (! function_exists('tenant') || ! tenant())) {
            $standaloneTenant = StandaloneDomainTenantResolver::createStandaloneTenant();
            tenancy()->initialize($standaloneTenant);
        }

        $this->call([
            PermissionSeeder::class,
            TenantDatabaseSeeder::class,
            ReceiptTemplateSeeder::class,
            DefaultAccountGroupsSeeder::class,
            AccountingDataSeeder::class,
            LoyaltyPointsSettingsSeeder::class,
        ]);

        $this->command?->info('All tenant seeders completed.');
    }
}
