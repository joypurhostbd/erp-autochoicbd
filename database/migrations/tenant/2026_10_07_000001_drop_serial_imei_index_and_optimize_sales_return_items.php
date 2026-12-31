<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Drop the obsolete B-Tree index on (tenant_id, serial_imei) in sales_return_items.
     * The serial_imei column holds TEXT data containing comma-separated lists of
     * serial numbers (e.g. 400+ units) which exceeds PostgreSQL's 2704-byte B-tree row limit.
     */
    public function up(): void
    {
        if (! Schema::hasTable('sales_return_items')) {
            return;
        }

        $driver = DB::connection()->getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS sales_return_items_tenant_id_serial_imei_index');
        } elseif ($driver === 'mysql') {
            $indexes = DB::select("SHOW INDEX FROM sales_return_items WHERE Key_name = 'sales_return_items_tenant_id_serial_imei_index'");
            if (! empty($indexes)) {
                DB::statement('ALTER TABLE sales_return_items DROP INDEX sales_return_items_tenant_id_serial_imei_index');
            }
        } else {
            DB::statement('DROP INDEX IF EXISTS sales_return_items_tenant_id_serial_imei_index');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('sales_return_items')) {
            return;
        }

        $driver = DB::connection()->getDriverName();

        try {
            if ($driver === 'pgsql') {
                DB::statement('CREATE INDEX IF NOT EXISTS sales_return_items_tenant_id_serial_imei_index ON sales_return_items (tenant_id, serial_imei)');
            } elseif ($driver === 'mysql') {
                DB::statement('ALTER TABLE sales_return_items ADD INDEX sales_return_items_tenant_id_serial_imei_index (tenant_id, serial_imei(255))');
            } else {
                DB::statement('CREATE INDEX IF NOT EXISTS sales_return_items_tenant_id_serial_imei_index ON sales_return_items (tenant_id, serial_imei)');
            }
        } catch (Throwable $e) {
            // Silently ignore if existing TEXT rows exceed index limit on rollback
        }
    }
};
