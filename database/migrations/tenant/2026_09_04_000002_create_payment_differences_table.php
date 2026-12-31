<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_differences', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('payment_id')->index();
            $table->unsignedBigInteger('customer_id')->index();
            // The difference amount (always positive).
            $table->decimal('amount', 18, 2);
            // 'under_paid' = customer paid less, 'over_paid' = customer paid more.
            $table->string('type', 20)->default('under_paid');
            // Invoice this difference relates to (if allocated).
            $table->unsignedBigInteger('invoice_id')->nullable()->index();
            // Account head used for the ledger entry.
            $table->unsignedBigInteger('ledger_account_id')->nullable();
            // Status: 'pending' | 'consumed' | 'refunded'
            $table->string('status', 20)->default('pending');
            // Amount consumed by a subsequent return/refund.
            $table->decimal('consumed_amount', 18, 2)->default(0.00);
            $table->timestamps();

            $table->foreign('payment_id')->references('id')->on('payments')->cascadeOnDelete();
            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();
            $table->index(['tenant_id', 'customer_id', 'status']);
            $table->index(['tenant_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_differences');
    }
};
