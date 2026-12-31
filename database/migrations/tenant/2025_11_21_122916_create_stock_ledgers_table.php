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
        Schema::create('stock_ledgers', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index(); // Multi-tenant support
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->foreignId('warehouse_id')->constrained('warehouses')->onDelete('cascade');
            $table->foreignId('batch_id')->nullable()->constrained('batches')->onDelete('set null');
            $table->date('expiry_date')->nullable();
            $table->string('transaction_type'); // in, out, adjustment, transfer
            $table->string('reference_type')->nullable(); // PurchaseOrder, SalesOrder, Adjustment, Transfer
            $table->unsignedBigInteger('reference_id')->nullable(); // ID of the reference
            $table->decimal('quantity', 10, 2); // Positive for in, negative for out
            $table->decimal('unit_cost', 10, 2)->default(0); // Cost per unit for FIFO/LIFO
            $table->decimal('total_cost', 10, 2)->default(0); // Total cost
            $table->decimal('balance_quantity', 10, 2)->default(0); // Running balance
            $table->decimal('balance_cost', 10, 2)->default(0); // Running balance cost
            $table->string('inventory_method')->default('fifo'); // fifo, lifo, average
            $table->date('transaction_date');
            $table->text('notes')->nullable();
            $table->string('created_by')->nullable(); // User who created the transaction
            $table->timestamps();

            // Indexes
            $table->index(['tenant_id', 'product_id']);
            $table->index(['tenant_id', 'warehouse_id']);
            $table->index(['tenant_id', 'batch_id']);
            $table->index(['tenant_id', 'transaction_type']);
            $table->index(['tenant_id', 'transaction_date']);
            $table->index(['reference_type', 'reference_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_ledgers');
    }
};
