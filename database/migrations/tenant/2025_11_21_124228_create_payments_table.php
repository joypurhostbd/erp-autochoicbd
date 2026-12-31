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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index(); // Multi-tenant support
            $table->foreignId('sales_order_id')->constrained('sales_orders')->onDelete('cascade');
            $table->string('payment_number')->unique(); // Payment/Transaction Number
            $table->enum('payment_method', ['cash', 'card', 'bkash', 'nagad', 'rocket', 'sslcommerz', 'credit'])->default('cash');
            $table->decimal('amount', 10, 2);
            $table->enum('status', ['pending', 'processing', 'completed', 'failed', 'refunded', 'cancelled'])->default('pending');
            $table->string('transaction_id')->nullable(); // Gateway transaction ID
            $table->string('gateway_response')->nullable(); // Gateway response data (JSON)
            $table->text('notes')->nullable();
            $table->string('reference_number')->nullable(); // Check number, card last 4 digits, etc.
            $table->timestamp('paid_at')->nullable();
            $table->string('processed_by')->nullable();
            $table->timestamps();

            // Indexes
            $table->index(['tenant_id', 'sales_order_id']);
            $table->index(['tenant_id', 'payment_method']);
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'paid_at']);
            $table->index('payment_number');
            $table->index('transaction_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
