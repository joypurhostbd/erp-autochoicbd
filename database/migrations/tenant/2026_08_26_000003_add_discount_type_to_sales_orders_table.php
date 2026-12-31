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
        if (Schema::hasTable('sales_orders') && ! Schema::hasColumn('sales_orders', 'discount_type')) {
            Schema::table('sales_orders', function (Blueprint $table) {
                $table->enum('discount_type', ['percentage', 'flat'])->default('flat')->after('discount_rate');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('sales_orders') && Schema::hasColumn('sales_orders', 'discount_type')) {
            Schema::table('sales_orders', function (Blueprint $table) {
                $table->dropColumn('discount_type');
            });
        }
    }
};
