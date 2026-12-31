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
        // Check if required tables exist
        if (! Schema::hasTable('warehouses')) {
            throw new Exception('warehouses table must exist before creating cash_register_sessions table');
        }

        // Check if table already exists
        if (Schema::hasTable('cash_register_sessions')) {
            return;
        }

        Schema::create('cash_register_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->foreignId('warehouse_id')->constrained('warehouses')->onDelete('restrict');
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('session_number')->unique();
            $table->decimal('opening_cash', 10, 2)->default(0); // Starting cash in register
            $table->decimal('expected_cash', 10, 2)->default(0); // Expected cash (opening + cash sales)
            $table->decimal('actual_cash', 10, 2)->nullable(); // Actual cash counted at close
            $table->decimal('cash_difference', 10, 2)->default(0); // Difference between expected and actual
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->enum('status', ['open', 'closed'])->default('open');
            $table->text('notes')->nullable();
            $table->timestamps();

            // Indexes
            $table->index(['tenant_id', 'warehouse_id']);
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cash_register_sessions');
    }
};
