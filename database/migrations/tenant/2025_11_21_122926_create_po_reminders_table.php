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
        Schema::create('po_reminders', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index(); // Multi-tenant support
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->onDelete('cascade');
            $table->string('user_id')->nullable(); // User ID (can be nullable, no foreign key constraint)
            $table->string('reminder_type')->default('email'); // email, sms, in_app, all
            $table->text('message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->string('sent_to')->nullable(); // Email, phone, or user ID
            $table->boolean('is_sent')->default(false);
            $table->integer('days_pending')->default(0); // Days since PO creation
            $table->text('notes')->nullable();
            $table->timestamps();

            // Indexes
            $table->index(['tenant_id', 'purchase_order_id']);
            $table->index(['tenant_id', 'is_sent']);
            $table->index(['tenant_id', 'sent_at']);
            $table->index(['tenant_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('po_reminders');
    }
};
