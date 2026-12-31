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
        Schema::table('purchase_order_items', function (Blueprint $table) {
            if (! Schema::hasColumn('purchase_order_items', 'wholesale_selling_price')) {
                $table->decimal('wholesale_selling_price', 10, 2)->nullable()->after('selling_price');
            }
        });

        Schema::table('batches', function (Blueprint $table) {
            if (! Schema::hasColumn('batches', 'wholesale_selling_price')) {
                $table->decimal('wholesale_selling_price', 10, 2)->nullable()->after('selling_price');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchase_order_items', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_order_items', 'wholesale_selling_price')) {
                $table->dropColumn('wholesale_selling_price');
            }
        });

        Schema::table('batches', function (Blueprint $table) {
            if (Schema::hasColumn('batches', 'wholesale_selling_price')) {
                $table->dropColumn('wholesale_selling_price');
            }
        });
    }
};
