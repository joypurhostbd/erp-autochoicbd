<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id');
            $table->string('loan_number')->unique();
            $table->string('lender_name');
            $table->string('lender_type')->default('bank'); // bank, nbfi, personal, investor
            $table->decimal('principal_amount', 15, 2);
            $table->decimal('interest_rate', 8, 2)->default(0); // Annual percentage rate
            $table->string('interest_type')->default('flat'); // flat, reducing, fixed
            $table->decimal('total_interest', 15, 2)->default(0);
            $table->decimal('total_payable', 15, 2)->default(0);
            $table->decimal('total_paid', 15, 2)->default(0);
            $table->decimal('outstanding_balance', 15, 2)->default(0);
            $table->date('disbursed_date');
            $table->date('maturity_date')->nullable();
            $table->string('repayment_frequency')->default('monthly'); // monthly, quarterly, one_time
            $table->integer('total_installments')->default(1);
            $table->string('deposit_type')->default('bank'); // cash, bank
            $table->foreignId('deposit_bank_id')->nullable()->constrained('banks')->onDelete('set null');
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->onDelete('set null');
            $table->foreignId('loan_account_id')->nullable()->constrained('ledger_accounts')->onDelete('set null');
            $table->foreignId('interest_account_id')->nullable()->constrained('ledger_accounts')->onDelete('set null');
            $table->foreignId('voucher_id')->nullable()->constrained('vouchers')->onDelete('set null');
            $table->foreignId('cashbank_movement_id')->nullable()->constrained('cash_bank_movements')->onDelete('set null');
            $table->string('status')->default('active'); // active, partially_paid, paid, overdue, cancelled
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'disbursed_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
