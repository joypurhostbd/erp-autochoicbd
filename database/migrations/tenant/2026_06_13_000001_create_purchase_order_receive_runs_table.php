<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_order_receive_runs', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id');
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->string('status', 32)->default('pending');
            $table->json('payload');
            $table->unsignedBigInteger('total_serial_units')->default(0);
            $table->unsignedBigInteger('processed_serial_units')->default(0);
            $table->unsignedInteger('pending_chunks')->default(0);
            $table->unsignedInteger('completed_chunks')->default(0);
            $table->text('error_message')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'purchase_order_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_receive_runs');
    }
};
