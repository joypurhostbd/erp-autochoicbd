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
        Schema::create('product_price_tiers', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->string('tier_type'); // 'customer_group' or 'quantity'
            $table->string('tier_name'); // 'retail', 'wholesale', 'vip', 'qty_10', 'qty_50', etc.
            $table->string('tier_key')->nullable(); // For customer groups: 'retail', 'wholesale', 'vip'. For quantity: '10', '50', '100'
            $table->decimal('price', 15, 2);
            $table->decimal('min_quantity', 10, 2)->nullable(); // For quantity-based tiers
            $table->decimal('max_quantity', 10, 2)->nullable(); // For quantity-based tiers (null = unlimited)
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'product_id']);
            $table->index(['tenant_id', 'tier_type', 'tier_key']);
            $table->index(['product_id', 'tier_type', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_price_tiers');
    }
};
