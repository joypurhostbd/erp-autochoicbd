<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('sales_orders', 'fulfillment_status')) {
                $table->string('fulfillment_status', 30)->default('fulfilled')->after('status');
            }
        });

        Schema::table('sales_order_items', function (Blueprint $table) {
            if (! Schema::hasColumn('sales_order_items', 'delivered_quantity')) {
                $table->decimal('delivered_quantity', 10, 2)->default(0)->after('quantity');
            }
            if (! Schema::hasColumn('sales_order_items', 'backorder_quantity')) {
                $table->decimal('backorder_quantity', 10, 2)->default(0)->after('delivered_quantity');
            }
        });

        // For existing completed orders, initialize delivered_quantity to match ordered quantity
        DB::table('sales_order_items')
            ->where('delivered_quantity', 0)
            ->where('backorder_quantity', 0)
            ->update([
                'delivered_quantity' => DB::raw('quantity'),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales_order_items', function (Blueprint $table) {
            if (Schema::hasColumn('sales_order_items', 'backorder_quantity')) {
                $table->dropColumn('backorder_quantity');
            }
            if (Schema::hasColumn('sales_order_items', 'delivered_quantity')) {
                $table->dropColumn('delivered_quantity');
            }
        });

        Schema::table('sales_orders', function (Blueprint $table) {
            if (Schema::hasColumn('sales_orders', 'fulfillment_status')) {
                $table->dropColumn('fulfillment_status');
            }
        });
    }
};
