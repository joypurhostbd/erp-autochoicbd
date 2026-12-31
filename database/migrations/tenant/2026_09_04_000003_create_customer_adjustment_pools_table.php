<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_adjustment_pools', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->unsignedBigInteger('customer_id')->index();
            // Total under-paid amount from all payments.
            $table->decimal('total_amount', 18, 2)->default(0.00);
            // Amount consumed by returns/refunds.
            $table->decimal('consumed_amount', 18, 2)->default(0.00);
            // Available = total_amount - consumed_amount.
            $table->decimal('available_amount', 18, 2)->default(0.00);
            // Status: 'active' | 'fully_consumed' | 'refunded'
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();
            // One active pool per customer per tenant.
            $table->unique(['tenant_id', 'customer_id']);
            $table->index(['tenant_id', 'customer_id', 'status']);
        });

        // Backfill the foreign key on payments now that the pool table exists.
        Schema::table('payments', function (Blueprint $table) {
            $table->foreign('customer_adjustment_id')
                ->references('id')
                ->on('customer_adjustment_pools')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['customer_adjustment_id']);
        });

        Schema::dropIfExists('customer_adjustment_pools');
    }
};
