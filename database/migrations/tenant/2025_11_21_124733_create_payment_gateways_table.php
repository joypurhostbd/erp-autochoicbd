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
        Schema::create('payment_gateways', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index(); // Multi-tenant support
            $table->enum('gateway_name', ['bkash', 'nagad', 'rocket', 'sslcommerz'])->unique();
            $table->string('display_name'); // Display name
            $table->boolean('is_active')->default(false);
            $table->enum('environment', ['sandbox', 'production'])->default('sandbox');

            // Gateway credentials (encrypted)
            $table->text('merchant_id')->nullable();
            $table->text('merchant_key')->nullable();
            $table->text('merchant_secret')->nullable();
            $table->text('store_id')->nullable();
            $table->text('api_url')->nullable();
            $table->text('callback_url')->nullable();
            $table->text('success_url')->nullable();
            $table->text('fail_url')->nullable();
            $table->text('cancel_url')->nullable();

            // Gateway-specific settings (JSON)
            $table->json('settings')->nullable();

            // Commission/Fees
            $table->decimal('commission_rate', 5, 2)->default(0); // Percentage
            $table->decimal('fixed_fee', 10, 2)->default(0); // Fixed fee per transaction

            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index(['tenant_id', 'gateway_name']);
            $table->index(['tenant_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_gateways');
    }
};
