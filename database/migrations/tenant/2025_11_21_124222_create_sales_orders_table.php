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
        Schema::create('sales_orders', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index(); // Multi-tenant support
            $table->foreignId('customer_id')->nullable()->constrained('customers')->onDelete('set null');
            $table->foreignId('warehouse_id')->constrained('warehouses')->onDelete('restrict');
            $table->string('order_number')->unique(); // Sales Order Number / Invoice Number
            $table->date('order_date');
            $table->enum('order_type', ['pos', 'online', 'wholesale', 'retail'])->default('pos');
            $table->enum('status', ['draft', 'pending', 'confirmed', 'processing', 'completed', 'cancelled', 'refunded'])->default('draft');
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->decimal('discount_rate', 5, 2)->default(0); // Percentage
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0); // Percentage
            $table->decimal('tax_amount', 10, 2)->default(0);
            $table->decimal('shipping_cost', 10, 2)->default(0);
            $table->decimal('loyalty_points_used', 10, 2)->default(0);
            $table->decimal('loyalty_points_earned', 10, 2)->default(0);
            $table->decimal('coupon_discount', 10, 2)->default(0);
            $table->string('coupon_code')->nullable();
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->decimal('paid_amount', 10, 2)->default(0);
            $table->decimal('due_amount', 10, 2)->default(0);
            $table->string('payment_status')->default('pending'); // pending, partial, paid, refunded
            $table->enum('payment_method', ['cash', 'card', 'bkash', 'nagad', 'rocket', 'sslcommerz', 'credit', 'mixed'])->nullable();
            $table->string('salesperson')->nullable(); // Salesperson name/ID
            $table->text('notes')->nullable();
            $table->text('customer_notes')->nullable();
            $table->boolean('is_loyalty_eligible')->default(true);
            $table->string('created_by')->nullable();
            $table->string('manager_pin')->nullable(); // Manager PIN if override used
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index(['tenant_id', 'customer_id']);
            $table->index(['tenant_id', 'warehouse_id']);
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'order_date']);
            $table->index(['tenant_id', 'payment_status']);
            $table->index('order_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_orders');
    }
};
