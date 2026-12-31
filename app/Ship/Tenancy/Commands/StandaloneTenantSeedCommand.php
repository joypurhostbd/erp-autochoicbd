<?php

declare(strict_types=1);

namespace App\Ship\Tenancy\Commands;

use Stancl\Tenancy\Commands\Seed as BaseSeedCommand;

class StandaloneTenantSeedCommand extends BaseSeedCommand
{
    /**
     * The console command description.
     */
    protected $description = 'Seed database for tenant (Standalone VPS mode aware)';

    /**
     * Execute the console command.
     *
     * @return int|void
     */
    public function handle()
    {
        if (config('tenancy.standalone_mode')) {
            $tenantId = (string) (config('tenancy.standalone_tenant_id') ?: 'dedicated');
            $this->info("Dedicated Standalone Mode active for tenant [{$tenantId}].");
            $this->line('Executing database seeding directly on dedicated database...');

            if (! function_exists('tenant') || ! tenant()) {
                $standaloneTenant = StandaloneDomainTenantResolver::createStandaloneTenant();
                tenancy()->initialize($standaloneTenant);
            }

            $options = [
                '--force' => true,
            ];
            if ($this->option('class')) {
                $options['--class'] = (string) $this->option('class');
            }

            return $this->call('db:seed', $options);
        }

        return parent::handle();
    }
}
