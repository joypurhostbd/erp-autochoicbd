<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The selling price typed on a purchase order line was previously discarded after being
     * copied onto the product, so there was no record of what a given PO priced at and
     * nothing for the receive step to stamp onto the batch it creates.
     *
     * Nullable: older PO lines have no stored price and fall back to the product price.
     */
    public function up(): void
    {
        Schema::table('purchase_order_items', function (Blueprint $table) {
            if (! Schema::hasColumn('purchase_order_items', 'selling_price')) {
                $table->decimal('selling_price', 10, 2)->nullable()->after('unit_cost');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchase_order_items', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_order_items', 'selling_price')) {
                $table->dropColumn('selling_price');
            }
        });
    }
};
