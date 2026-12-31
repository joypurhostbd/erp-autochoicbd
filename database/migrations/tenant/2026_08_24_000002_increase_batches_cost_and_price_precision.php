<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->alterDecimalColumns('batches', [
            'total_cost' => 'DECIMAL(18,2)',
            'unit_cost' => 'DECIMAL(18,4)',
            'selling_price' => 'DECIMAL(18,2)',
        ]);
    }

    public function down(): void
    {
        $this->alterDecimalColumns('batches', [
            'total_cost' => 'DECIMAL(10,2)',
            'unit_cost' => 'DECIMAL(10,2)',
            'selling_price' => 'DECIMAL(10,2)',
        ]);
    }

    protected function alterDecimalColumns(string $table, array $columns): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $driver = DB::getDriverName();

        foreach ($columns as $column => $type) {
            if (! Schema::hasColumn($table, $column)) {
                continue;
            }

            if ($driver === 'pgsql') {
                DB::statement("ALTER TABLE \"{$table}\" ALTER COLUMN \"{$column}\" TYPE {$type}");
            } elseif ($driver === 'mysql') {
                DB::statement("ALTER TABLE `{$table}` MODIFY `{$column}` {$type}");
            }
        }
    }
};
