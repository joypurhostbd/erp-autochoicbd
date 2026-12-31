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
        Schema::create('product_attribute_values', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('attribute_id')->constrained('product_attributes')->onDelete('cascade');
            $table->string('value'); // e.g., "Red", "Large", "Cotton"
            $table->string('display_value')->nullable(); // For display purposes
            $table->string('color_code')->nullable(); // For color attributes (hex code)
            $table->string('image')->nullable(); // For image attributes
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['tenant_id', 'attribute_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_attribute_values');
    }
};
