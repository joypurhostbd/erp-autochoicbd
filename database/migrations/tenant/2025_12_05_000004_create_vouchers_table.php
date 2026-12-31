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
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id');
            $table->string('voucher_number')->unique();
            $table->enum('voucher_type', ['payment', 'receipt', 'journal', 'contra', 'opening_balance']);
            $table->date('voucher_date');
            $table->string('reference_number')->nullable();
            $table->text('narration')->nullable();
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->enum('payment_mode', ['cash', 'bank', 'cheque', 'online', 'other'])->nullable();
            $table->foreignId('bank_account_id')->nullable()->constrained('ledger_accounts')->onDelete('set null');
            $table->foreignId('cash_account_id')->nullable()->constrained('ledger_accounts')->onDelete('set null');
            $table->enum('status', ['draft', 'posted', 'cancelled'])->default('draft');
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('approved_at')->nullable();
            $table->string('attachment')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'voucher_type']);
            $table->index(['tenant_id', 'voucher_date']);
            $table->index(['tenant_id', 'status']);
            $table->index('voucher_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vouchers');
    }
};
