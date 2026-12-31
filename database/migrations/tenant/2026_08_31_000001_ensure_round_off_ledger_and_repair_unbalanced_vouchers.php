<?php

use App\Modules\Accounting\Models\AccountGroup;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Accounting\Models\LedgerTransaction;
use App\Modules\Accounting\Models\Voucher;
use App\Modules\Accounting\Models\VoucherEntry;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tenantId = function_exists('tenant') ? tenant('id') : null;
        if (! $tenantId) {
            return;
        }

        // 1. Ensure ROUND001 account exists
        $group = AccountGroup::where('tenant_id', $tenantId)
            ->where(function ($q) {
                $q->where('code', 'OP_EXPENSE')
                    ->orWhere('code', 'EXPENSE')
                    ->orWhere('type', 'expense');
            })
            ->first();

        if (! $group) {
            $group = AccountGroup::firstOrCreate(
                [
                    'tenant_id' => $tenantId,
                    'code' => 'OP_EXPENSE',
                ],
                [
                    'name' => 'Operating Expenses',
                    'type' => 'expense',
                    'is_system' => true,
                    'is_active' => true,
                    'sort_order' => 42,
                ]
            );
        }

        $roundAccount = LedgerAccount::firstOrCreate(
            [
                'tenant_id' => $tenantId,
                'code' => 'ROUND001',
            ],
            [
                'account_group_id' => $group->id,
                'name' => 'Round Off Adjustment',
                'type' => 'expense',
                'balance_type' => 'debit',
                'opening_balance' => 0.00,
                'current_balance' => 0.00,
                'is_active' => true,
                'is_system' => false,
                'is_control_account' => false,
                'sort_order' => 99,
            ]
        );

        // 2. Repair any unbalanced vouchers (Debits != Credits)
        $vouchers = Voucher::where('tenant_id', $tenantId)
            ->with('entries')
            ->get();

        foreach ($vouchers as $voucher) {
            $debits = (float) $voucher->entries->where('entry_type', 'debit')->sum('amount');
            $credits = (float) $voucher->entries->where('entry_type', 'credit')->sum('amount');
            $diff = round($debits - $credits, 2);

            if (abs($diff) >= 0.01) {
                $missingEntryType = $diff < 0 ? 'debit' : 'credit';
                $adjustAmount = abs($diff);

                $entry = VoucherEntry::create([
                    'tenant_id' => $tenantId,
                    'voucher_id' => $voucher->id,
                    'ledger_account_id' => $roundAccount->id,
                    'sub_ledger_id' => null,
                    'entry_type' => $missingEntryType,
                    'amount' => $adjustAmount,
                    'narration' => "Round Off Adjustment: {$voucher->reference_number}",
                ]);

                $roundAccount->updateBalance($adjustAmount, $missingEntryType);

                LedgerTransaction::create([
                    'tenant_id' => $tenantId,
                    'voucher_id' => $voucher->id,
                    'voucher_entry_id' => $entry->id,
                    'ledger_account_id' => $roundAccount->id,
                    'sub_ledger_id' => null,
                    'transaction_date' => $voucher->voucher_date ?? now(),
                    'entry_type' => $missingEntryType,
                    'amount' => $adjustAmount,
                    'balance_after' => $roundAccount->fresh()->current_balance,
                    'narration' => "Round Off Adjustment: {$voucher->reference_number}",
                    'reference' => $voucher->reference_number,
                    'created_by' => $voucher->posted_by ?? $voucher->created_by,
                ]);
            }
        }

        // 3. Remove zero-entry dummy sync vouchers if any
        Voucher::where('tenant_id', $tenantId)
            ->where('voucher_number', 'like', 'VOU-SALES-%')
            ->doesntHave('entries')
            ->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Additive migration
    }
};
