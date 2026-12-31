<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Link serial/IMEI to batch so serials added under a batch on PO receive appear in Product Edit Batch section.
     */
    public function up(): void
    {
        Schema::table('product_serials', function (Blueprint $table) {
            if (! Schema::hasColumn('product_serials', 'batch_id')) {
                $table->foreignId('batch_id')->nullable()->after('warehouse_id')->constrained('batches')->onDelete('set null');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_serials', function (Blueprint $table) {
            if (Schema::hasColumn('product_serials', 'batch_id')) {
                $table->dropForeign(['batch_id']);
            }
        });
    }
};
