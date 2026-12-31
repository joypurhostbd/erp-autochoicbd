<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Allow unlimited serial/IMEI storage (e.g. 500+ serials per order line).
     */
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE sales_order_items ALTER COLUMN serial_imei TYPE TEXT');
            DB::statement('ALTER TABLE purchase_order_items ALTER COLUMN serial_imei TYPE TEXT');
            if (Schema::hasTable('sales_return_items') && Schema::hasColumn('sales_return_items', 'serial_imei')) {
                DB::statement('ALTER TABLE sales_return_items ALTER COLUMN serial_imei TYPE TEXT');
            }
        } elseif ($driver === 'mysql') {
            DB::statement('ALTER TABLE sales_order_items MODIFY serial_imei LONGTEXT NULL');
            DB::statement('ALTER TABLE purchase_order_items MODIFY serial_imei LONGTEXT NULL');
            if (Schema::hasTable('sales_return_items') && Schema::hasColumn('sales_return_items', 'serial_imei')) {
                DB::statement('ALTER TABLE sales_return_items MODIFY serial_imei LONGTEXT NULL');
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE sales_order_items ALTER COLUMN serial_imei TYPE VARCHAR(2000)');
            DB::statement('ALTER TABLE purchase_order_items ALTER COLUMN serial_imei TYPE VARCHAR(2000)');
        } elseif ($driver === 'mysql') {
            DB::statement('ALTER TABLE sales_order_items MODIFY serial_imei VARCHAR(2000) NULL');
            DB::statement('ALTER TABLE purchase_order_items MODIFY serial_imei VARCHAR(2000) NULL');
        }
    }
};
