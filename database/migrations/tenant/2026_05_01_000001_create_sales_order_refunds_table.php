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
        Schema::create('sales_order_refunds', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('sales_order_id')->constrained('sales_orders')->onDelete('cascade');
            $table->string('refund_type', 32); // full, partial, product_return
            $table->decimal('amount', 12, 2);
            $table->text('reason')->nullable();
            $table->string('return_disposition', 32)->nullable(); // restore, damaged, other
            $table->json('details')->nullable(); // for product_return: [{ item_id, product_id, product_name, quantity, unit_price, restored_to_stock }]
            $table->unsignedBigInteger('processed_by')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'sales_order_id']);
            $table->index(['tenant_id', 'processed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_order_refunds');
    }
};
