<?php

declare(strict_types=1);

use App\Modules\Accounting\Models\Voucher;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Models\CustomerDueTransaction;
use App\Modules\Sales\Services\SalesAccountingService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Synchronize any existing unvouched customer opening dues (from customer_due_transactions)
     * into the General Ledger as balanced double-entry journal vouchers:
     * - Debit: Accounts Receivable (REC001)
     * - Credit: Owner's Capital / Opening Balance Equity (CAP001 / EQ001)
     */
    public function up(): void
    {
        if (! Schema::hasTable('customer_due_transactions') || ! Schema::hasTable('vouchers')) {
            return;
        }

        if (! class_exists(SalesAccountingService::class)) {
            return;
        }

        $accountingService = app(SalesAccountingService::class);

        $directDebits = CustomerDueTransaction::where('type', 'debit')
            ->where('amount', '>', 0)
            ->orderBy('id', 'asc')
            ->get();

        foreach ($directDebits as $tx) {
            $customer = Customer::find($tx->customer_id);
            if (! $customer) {
                continue;
            }

            $ref = 'CUST-OP-'.$customer->id;
            // Check if voucher already exists for this customer opening balance
            $exists = Voucher::where('reference_number', 'LIKE', "CUST-OP-{$customer->id}%")
                ->orWhere('reference_number', 'LIKE', "CUST-DUE-{$customer->id}%")
                ->exists();

            if (! $exists) {
                $note = $tx->note ?: 'Opening / Initial due balance';
                $accountingService->postCustomerOpeningBalance(
                    $customer,
                    (float) $tx->amount,
                    $note,
                    $tx->created_at,
                    $ref
                );
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('vouchers') || ! Schema::hasTable('voucher_entries')) {
            return;
        }

        $vouchers = Voucher::where('voucher_type', 'journal')
            ->where('reference_number', 'LIKE', 'CUST-OP-%')
            ->get();

        foreach ($vouchers as $voucher) {
            foreach ($voucher->entries as $entry) {
                $account = $entry->ledgerAccount;
                if ($account) {
                    $reverseType = $entry->entry_type === 'debit' ? 'credit' : 'debit';
                    $account->updateBalance((float) $entry->amount, $reverseType);
                }
            }
            $voucher->entries()->delete();
            $voucher->delete();
        }
    }
};
