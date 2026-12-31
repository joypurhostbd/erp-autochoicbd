<?php

declare(strict_types=1);

namespace App\Ship\Tenancy\Commands;

use Stancl\Tenancy\Commands\Migrate as BaseMigrateCommand;

class StandaloneTenantMigrateCommand extends BaseMigrateCommand
{
    /**
     * The console command description.
     */
    protected $description = 'Run migrations for tenant (Standalone VPS mode aware)';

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
            $this->line('Executing tenant schema migrations directly on dedicated database...');

            $options = [
                '--path' => 'database/migrations/tenant',
                '--force' => true,
            ];

            if ($this->option('pretend')) {
                $options['--pretend'] = true;
            }
            if ($this->option('step')) {
                $options['--step'] = true;
            }

            return $this->call('migrate', $options);
        }

        return parent::handle();
    }
}
