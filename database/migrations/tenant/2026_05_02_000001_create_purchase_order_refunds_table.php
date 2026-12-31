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
        Schema::create('purchase_order_refunds', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->onDelete('cascade');
            $table->foreignId('purchase_order_return_id')->nullable()->constrained('purchase_order_returns')->onDelete('set null');
            $table->decimal('amount', 10, 2);
            $table->string('refund_number')->unique();
            $table->enum('refund_method', ['cash', 'card', 'bkash', 'nagad', 'rocket', 'bank_transfer', 'cheque'])->default('cash');
            $table->timestamp('refunded_at')->nullable();
            $table->text('notes')->nullable();
            $table->string('reference_number')->nullable();
            $table->unsignedBigInteger('processed_by')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'purchase_order_id']);
            $table->index(['tenant_id', 'refund_method']);
            $table->index(['tenant_id', 'refunded_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_order_refunds');
    }
};
