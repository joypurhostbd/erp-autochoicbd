<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * One serial/IMEI per unit - allow more units (e.g. 50 × ~25 chars).
     */
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();
        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE purchase_order_items ALTER COLUMN serial_imei TYPE VARCHAR(2000)');
        } else {
            DB::statement('ALTER TABLE purchase_order_items MODIFY serial_imei VARCHAR(2000) NULL');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::connection()->getDriverName();
        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE purchase_order_items ALTER COLUMN serial_imei TYPE VARCHAR(500)');
        } else {
            DB::statement('ALTER TABLE purchase_order_items MODIFY serial_imei VARCHAR(500) NULL');
        }
    }
};
