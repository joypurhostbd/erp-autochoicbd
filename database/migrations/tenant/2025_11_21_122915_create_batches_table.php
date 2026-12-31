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
        Schema::create('batches', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index(); // Multi-tenant support
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->foreignId('warehouse_id')->constrained('warehouses')->onDelete('cascade');
            $table->string('batch_number'); // Batch/Lot number
            $table->date('manufacturing_date')->nullable(); // Manufacturing date
            $table->date('expiry_date')->nullable(); // Expiry date
            $table->decimal('quantity', 10, 2)->default(0); // Current quantity in this batch
            $table->decimal('unit_cost', 10, 2)->default(0); // Cost per unit for this batch
            $table->decimal('total_cost', 10, 2)->default(0); // Total cost for this batch
            $table->string('reference_type')->nullable(); // PurchaseOrder, Adjustment, etc.
            $table->unsignedBigInteger('reference_id')->nullable(); // ID of the reference
            $table->date('received_date')->nullable(); // When batch was received
            $table->text('notes')->nullable();
            $table->timestamps();

            // Indexes
            $table->index(['tenant_id', 'product_id']);
            $table->index(['tenant_id', 'warehouse_id']);
            $table->index(['tenant_id', 'batch_number']);
            $table->index(['tenant_id', 'expiry_date']);
            $table->index(['reference_type', 'reference_id']);
            $table->unique(['tenant_id', 'product_id', 'warehouse_id', 'batch_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('batches');
    }
};
