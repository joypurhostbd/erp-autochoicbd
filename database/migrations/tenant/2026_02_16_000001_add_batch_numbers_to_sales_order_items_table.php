<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('sales_order_items', function (Blueprint $table) {
            if (! Schema::hasColumn('sales_order_items', 'batch_numbers')) {
                $table->json('batch_numbers')->nullable()->after('serial_imei');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('sales_order_items', 'batch_numbers')) {
            Schema::table('sales_order_items', function (Blueprint $table) {
                $table->dropColumn('batch_numbers');
            });
        }
    }
};
