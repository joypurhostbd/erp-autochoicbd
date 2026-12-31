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
        Schema::create('sub_ledgers', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id');
            $table->foreignId('ledger_account_id')->constrained('ledger_accounts')->onDelete('cascade');
            $table->enum('sub_ledger_type', ['customer', 'supplier', 'employee', 'bank', 'cash']);
            $table->unsignedBigInteger('reference_id')->nullable(); // ID from customers, suppliers, employees, etc.
            $table->string('reference_type')->nullable(); // Model class name
            $table->string('name');
            $table->string('code', 50)->nullable();
            $table->text('description')->nullable();
            $table->decimal('opening_balance', 15, 2)->default(0);
            $table->decimal('current_balance', 15, 2)->default(0);
            $table->enum('balance_type', ['debit', 'credit'])->default('debit');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'ledger_account_id']);
            $table->index(['tenant_id', 'sub_ledger_type']);
            $table->index(['tenant_id', 'reference_id', 'reference_type']);
            $table->index(['tenant_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sub_ledgers');
    }
};
