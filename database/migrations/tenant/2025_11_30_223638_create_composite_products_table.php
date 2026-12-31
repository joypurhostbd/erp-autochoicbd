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
        Schema::create('composite_products', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->string('name'); // Bundle/Kit name
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2)->default(0); // Bundle price (can override component prices)
            $table->boolean('use_component_prices')->default(true); // Calculate from components
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'product_id']);
            $table->index(['tenant_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('composite_products');
    }
};
