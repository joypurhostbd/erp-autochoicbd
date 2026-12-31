<?php

namespace App\Modules\SuperAdmin\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Events\DatabaseMigrated;

class MigrateTenantDatabase implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public TenantWithDatabase $tenant
    ) {}

    public function handle(): void
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(300);
        }

        $this->tenant->run(function () {
            // Run migrations for tenant database
            // Using the path format that works with Laravel's migrate command
            Artisan::call('migrate', [
                '--path' => 'database/migrations/tenant',
                '--force' => true,
            ]);
        });

        event(new DatabaseMigrated($this->tenant));
    }
}
