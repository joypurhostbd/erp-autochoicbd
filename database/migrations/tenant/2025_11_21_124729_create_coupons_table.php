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
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index(); // Multi-tenant support
            $table->string('code')->unique(); // Coupon code
            $table->string('name'); // Coupon name/description
            $table->text('description')->nullable();
            $table->enum('type', ['percentage', 'fixed'])->default('percentage'); // Discount type
            $table->decimal('discount_value', 10, 2); // Discount amount or percentage
            $table->decimal('minimum_purchase', 10, 2)->default(0); // Minimum purchase amount
            $table->unsignedInteger('minimum_quantity')->nullable(); // Minimum item quantity
            $table->decimal('maximum_discount', 10, 2)->nullable(); // Maximum discount for percentage
            $table->integer('usage_limit')->nullable(); // Total usage limit (null = unlimited)
            $table->integer('usage_count')->default(0); // Current usage count
            $table->integer('usage_limit_per_customer')->default(1); // Per customer limit
            $table->date('valid_from')->nullable(); // Start date
            $table->date('valid_until')->nullable(); // End date
            $table->boolean('is_active')->default(true);
            $table->json('applicable_categories')->nullable(); // Specific categories only
            $table->json('applicable_products')->nullable(); // Specific products only
            $table->json('excluded_categories')->nullable(); // Excluded categories
            $table->json('excluded_products')->nullable(); // Excluded products
            $table->boolean('first_order_only')->default(false); // Only for first order
            $table->boolean('loyalty_only')->default(false); // Only for loyalty customers
            $table->string('loyalty_level')->nullable(); // Required loyalty level
            $table->json('applicable_customer_groups')->nullable(); // retail, wholesale, vip
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index(['tenant_id', 'code']);
            $table->index(['tenant_id', 'is_active']);
            $table->index(['tenant_id', 'valid_from', 'valid_until']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coupons');
    }
};
