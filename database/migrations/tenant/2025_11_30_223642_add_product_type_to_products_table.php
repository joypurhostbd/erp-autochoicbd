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
        Schema::table('products', function (Blueprint $table) {
            $table->string('product_type')->default('simple')->after('sku'); // simple, variable, composite, service
            $table->boolean('is_variable')->default(false)->after('product_type');
            $table->boolean('is_composite')->default(false)->after('is_variable');
            $table->boolean('is_service')->default(false)->after('is_composite');
            $table->boolean('manage_stock')->default(true)->after('is_service'); // For service products
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['product_type', 'is_variable', 'is_composite', 'is_service', 'manage_stock']);
        });
    }
};
