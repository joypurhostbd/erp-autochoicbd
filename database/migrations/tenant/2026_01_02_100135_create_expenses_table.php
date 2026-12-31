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
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->index();
            $table->string('expense_number')->unique();
            $table->date('expense_date');
            $table->foreignId('ledger_account_id')->nullable()->constrained('ledger_accounts')->onDelete('set null');
            $table->string('category')->nullable(); // e.g., Office Supplies, Travel, Utilities, etc.
            $table->string('vendor_name')->nullable();
            $table->string('vendor_contact')->nullable();
            $table->decimal('amount', 15, 2);
            $table->enum('payment_method', ['cash', 'bank_transfer', 'bkash', 'nagad', 'rocket', 'card', 'check', 'other'])->default('cash');
            $table->string('payment_reference')->nullable();
            $table->enum('status', ['pending', 'paid', 'cancelled'])->default('pending');
            $table->text('description')->nullable();
            $table->text('notes')->nullable();
            $table->string('receipt_file')->nullable(); // File path for receipt/document
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'expense_date']);
            $table->index(['tenant_id', 'category']);
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'ledger_account_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
