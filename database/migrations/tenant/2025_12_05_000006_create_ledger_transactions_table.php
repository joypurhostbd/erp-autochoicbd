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
        Schema::create('ledger_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id');
            $table->foreignId('voucher_id')->constrained('vouchers')->onDelete('cascade');
            $table->foreignId('voucher_entry_id')->nullable()->constrained('voucher_entries')->onDelete('set null');
            $table->foreignId('ledger_account_id')->constrained('ledger_accounts')->onDelete('restrict');
            $table->foreignId('sub_ledger_id')->nullable()->constrained('sub_ledgers')->onDelete('set null');
            $table->date('transaction_date');
            $table->enum('entry_type', ['debit', 'credit']);
            $table->decimal('amount', 15, 2);
            $table->decimal('balance_after', 15, 2)->default(0);
            $table->text('narration')->nullable();
            $table->string('reference')->nullable();
            $table->foreignId('created_by')->constrained('users')->onDelete('restrict');
            $table->timestamps();

            $table->index(['tenant_id', 'ledger_account_id', 'transaction_date']);
            $table->index(['tenant_id', 'sub_ledger_id', 'transaction_date']);
            $table->index(['tenant_id', 'voucher_id']);
            $table->index(['tenant_id', 'transaction_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ledger_transactions');
    }
};
