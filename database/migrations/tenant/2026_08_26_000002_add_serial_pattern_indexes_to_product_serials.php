<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('product_serials')) {
            DB::statement('CREATE INDEX IF NOT EXISTS product_serials_serial_pattern_idx ON product_serials (serial_number varchar_pattern_ops)');
            DB::statement('CREATE INDEX IF NOT EXISTS product_serials_prod_stat_wh_idx ON product_serials (product_id, status, warehouse_id)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('product_serials')) {
            DB::statement('DROP INDEX IF EXISTS product_serials_serial_pattern_idx');
            DB::statement('DROP INDEX IF EXISTS product_serials_prod_stat_wh_idx');
        }
    }
};
