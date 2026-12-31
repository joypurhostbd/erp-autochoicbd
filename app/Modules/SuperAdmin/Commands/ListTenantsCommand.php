<?php

namespace App\Modules\SuperAdmin\Commands;

use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Console\Command;

class ListTenantsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenant:list';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'List all tenants and their domains';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $tenants = Tenant::with('domains')->get();

        if ($tenants->isEmpty()) {
            $this->info('No tenants found.');

            return 0;
        }

        $this->info('Tenants:');
        $this->newLine();

        $headers = ['ID', 'Domains', 'Database', 'Created At'];
        $rows = [];

        foreach ($tenants as $tenant) {
            $domains = $tenant->domains->pluck('domain')->join(', ');
            $dbPrefix = config('tenancy.database.prefix');
            $dbName = $dbPrefix.$tenant->id;

            // For SQLite, check if database file exists
            $dbDriver = config('tenancy.database.central_connection') === 'central'
                ? config('database.connections.central.driver')
                : 'mysql';

            if ($dbDriver === 'sqlite') {
                $dbPath = database_path($dbName.'.sqlite');
                $dbStatus = file_exists($dbPath) ? '✓' : '✗';
                $dbName = $dbStatus.' '.$dbName.'.sqlite';
            } else {
                $dbName = $dbName;
            }

            $rows[] = [
                $tenant->id,
                $domains ?: '(no domains)',
                $dbName,
                $tenant->created_at->format('Y-m-d H:i:s'),
            ];
        }

        $this->table($headers, $rows);

        return 0;
    }
}
