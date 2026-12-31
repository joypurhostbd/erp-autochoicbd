<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Selling price belongs to the batch, next to the unit_cost that is already there.
     * Without it every batch of a product shares one product-level price, so receiving a
     * second batch at a new price retroactively reprices the units of the first one.
     *
     * Nullable on purpose: a null batch price falls back to products.selling_price, which
     * keeps products that have no batch tracking behaving exactly as before.
     */
    public function up(): void
    {
        Schema::table('batches', function (Blueprint $table) {
            if (! Schema::hasColumn('batches', 'selling_price')) {
                $table->decimal('selling_price', 10, 2)->nullable()->after('unit_cost');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('batches', function (Blueprint $table) {
            if (Schema::hasColumn('batches', 'selling_price')) {
                $table->dropColumn('selling_price');
            }
        });
    }
};
