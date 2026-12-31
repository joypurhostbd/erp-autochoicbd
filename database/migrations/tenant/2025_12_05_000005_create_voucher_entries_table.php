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
        Schema::create('voucher_entries', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id');
            $table->foreignId('voucher_id')->constrained('vouchers')->onDelete('cascade');
            $table->foreignId('ledger_account_id')->constrained('ledger_accounts')->onDelete('restrict');
            $table->foreignId('sub_ledger_id')->nullable()->constrained('sub_ledgers')->onDelete('set null');
            $table->enum('entry_type', ['debit', 'credit']);
            $table->decimal('amount', 15, 2);
            $table->text('narration')->nullable();
            $table->string('reference')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['tenant_id', 'voucher_id']);
            $table->index(['tenant_id', 'ledger_account_id']);
            $table->index(['tenant_id', 'sub_ledger_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('voucher_entries');
    }
};
