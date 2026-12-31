<?php

namespace App\Modules\SuperAdmin\Commands;

use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CheckDatabaseStructure extends Command
{
    protected $signature = 'db:structure {--tenant= : Check specific tenant} {--central : Check central database only}';

    protected $description = 'Display database structure for central and tenant databases';

    public function handle()
    {
        if ($this->option('central')) {
            $this->checkCentral();

            return 0;
        }

        if ($tenantId = $this->option('tenant')) {
            $this->checkTenant($tenantId);

            return 0;
        }

        $this->checkCentral();
        $this->newLine();
        $this->checkAllTenants();

        return 0;
    }

    private function checkCentral()
    {
        $this->info('=== CENTRAL DATABASE STRUCTURE ===');
        $this->newLine();

        try {
            $tables = DB::connection('central')->select("
                SELECT table_name 
                FROM information_schema.tables 
                WHERE table_schema = 'public' 
                AND table_type = 'BASE TABLE'
                ORDER BY table_name
            ");

            if (empty($tables)) {
                $this->warn('No tables found in central database.');

                return;
            }

            $tableData = [];
            foreach ($tables as $table) {
                $tableName = $table->table_name;
                $columns = DB::connection('central')->select("
                    SELECT COUNT(*) as count
                    FROM information_schema.columns
                    WHERE table_name = ? AND table_schema = 'public'
                ", [$tableName]);

                $rowCount = DB::connection('central')->table($tableName)->count();

                $tableData[] = [
                    $tableName,
                    $columns[0]->count ?? 0,
                    number_format($rowCount),
                ];
            }

            $this->table(['Table Name', 'Columns', 'Rows'], $tableData);
            $this->info('Total Tables: '.count($tables));
        } catch (\Exception $e) {
            $this->error('Error: '.$e->getMessage());
        }
    }

    private function checkTenant($tenantId)
    {
        $tenant = Tenant::find($tenantId);
        if (! $tenant) {
            $this->error("Tenant '{$tenantId}' not found");

            return;
        }

        $this->info("=== TENANT DATABASE: {$tenant->id} ===");
        $this->newLine();

        $tenant->run(function () {
            try {
                $tables = DB::select("
                    SELECT table_name 
                    FROM information_schema.tables 
                    WHERE table_schema = 'public' 
                    AND table_type = 'BASE TABLE'
                    ORDER BY table_name
                ");

                if (empty($tables)) {
                    $this->warn('No tables found in tenant database.');

                    return;
                }

                $tableData = [];
                foreach ($tables as $table) {
                    $tableName = $table->table_name;
                    $columns = DB::select("
                        SELECT COUNT(*) as count
                        FROM information_schema.columns
                        WHERE table_name = ? AND table_schema = 'public'
                    ", [$tableName]);

                    try {
                        $rowCount = DB::table($tableName)->count();
                    } catch (\Exception $e) {
                        $rowCount = 'N/A';
                    }

                    $tableData[] = [
                        $tableName,
                        $columns[0]->count ?? 0,
                        is_numeric($rowCount) ? number_format($rowCount) : $rowCount,
                    ];
                }

                $this->table(['Table Name', 'Columns', 'Rows'], $tableData);
                $this->info('Total Tables: '.count($tables));
            } catch (\Exception $e) {
                $this->error('Error: '.$e->getMessage());
            }
        });
    }

    private function checkAllTenants()
    {
        $tenants = Tenant::all();

        if ($tenants->isEmpty()) {
            $this->warn('No tenants found.');

            return;
        }

        foreach ($tenants as $tenant) {
            $this->checkTenant($tenant->id);
            $this->newLine();
        }
    }
}
