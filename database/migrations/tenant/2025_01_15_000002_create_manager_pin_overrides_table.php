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
        Schema::create('manager_pin_overrides', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index(); // Multi-tenant support
            $table->string('action_type'); // discount, refund, delete_item, price_change, force_checkout, etc.
            $table->string('reference_type')->nullable(); // SalesOrder, Product, Payment, etc.
            $table->unsignedBigInteger('reference_id')->nullable(); // ID of the reference
            $table->string('user_id')->nullable(); // User who requested the override
            $table->string('manager_id')->nullable(); // Manager who authorized with PIN
            $table->string('pin_used')->nullable(); // Last 4 digits of PIN (for security)
            $table->text('reason')->nullable(); // Reason for override
            $table->json('old_values')->nullable(); // Old values before override
            $table->json('new_values')->nullable(); // New values after override
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();

            // Indexes
            $table->index(['tenant_id', 'action_type']);
            $table->index(['tenant_id', 'user_id']);
            $table->index(['tenant_id', 'manager_id']);
            $table->index(['tenant_id', 'created_at']);
            $table->index(['reference_type', 'reference_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('manager_pin_overrides');
    }
};
