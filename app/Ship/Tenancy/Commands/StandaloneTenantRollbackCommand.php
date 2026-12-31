<?php

declare(strict_types=1);

namespace App\Ship\Tenancy\Commands;

use Stancl\Tenancy\Commands\Rollback as BaseRollbackCommand;

class StandaloneTenantRollbackCommand extends BaseRollbackCommand
{
    /**
     * The console command description.
     */
    protected $description = 'Rollback migrations for tenant (Standalone VPS mode aware)';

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
            $this->line('Executing tenant schema rollback directly on dedicated database...');

            $options = [
                '--path' => 'database/migrations/tenant',
                '--force' => true,
            ];

            if ($this->option('step')) {
                $options['--step'] = (int) $this->option('step');
            }
            if ($this->option('pretend')) {
                $options['--pretend'] = true;
            }

            return $this->call('migrate:rollback', $options);
        }

        return parent::handle();
    }
}
