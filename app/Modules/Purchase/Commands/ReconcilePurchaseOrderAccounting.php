<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Commands;

use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Accounting\Models\Voucher;
use App\Modules\Accounting\Models\VoucherEntry;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Services\PurchaseAccountingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReconcilePurchaseOrderAccounting extends Command
{
    protected $signature = 'purchase:reconcile-accounting
                            {po_id? : Optional Purchase Order ID to reconcile}';

    protected $description = 'Reconcile purchase order accounting vouchers, ledger transactions, and order balances';

    public function handle(PurchaseAccountingService $accountingService): int
    {
        $poId = $this->argument('po_id');

        $query = PurchaseOrder::with(['items', 'returns', 'payments', 'refunds']);
        if ($poId) {
            $query->where('id', $poId);
        }

        $orders = $query->get();

        if ($orders->isEmpty()) {
            $this->warn('No purchase orders found to reconcile.');

            return Command::SUCCESS;
        }

        $tenantId = (string) (tenant('id') ?: '');
        $payableAccount = LedgerAccount::getPrimaryPayableAccount($tenantId);
        $inventoryAccount = LedgerAccount::getPrimaryInventoryAccount($tenantId);

        if (! $payableAccount || ! $inventoryAccount) {
            $this->error('Primary payable or inventory ledger account not found.');

            return Command::FAILURE;
        }

        $this->info("Reconciling accounting for {$orders->count()} purchase order(s)...");

        foreach ($orders as $po) {
            DB::transaction(function () use ($po, $payableAccount, $accountingService) {
                // 1. Check and correct Receive Voucher if misallocated
                $receiveVoucher = Voucher::where('reference_number', $po->po_number)
                    ->where('voucher_type', 'journal')
                    ->first();

                if ($receiveVoucher) {
                    $creditEntry = VoucherEntry::where('voucher_id', $receiveVoucher->id)
                        ->where('entry_type', 'credit')
                        ->first();

                    if ($creditEntry && $creditEntry->ledger_account_id !== $payableAccount->id) {
                        $oldAccount = LedgerAccount::find($creditEntry->ledger_account_id);
                        $this->warn("PO #{$po->po_number}: Correcting voucher credit from [{$oldAccount?->code}] {$oldAccount?->name} to [{$payableAccount->code}] {$payableAccount->name}");

                        $creditEntry->update([
                            'ledger_account_id' => $payableAccount->id,
                            'narration' => "Payable for PO: {$po->po_number}",
                        ]);

                        DB::table('ledger_transactions')
                            ->where('voucher_entry_id', $creditEntry->id)
                            ->update([
                                'ledger_account_id' => $payableAccount->id,
                                'narration' => "Payable for PO: {$po->po_number}",
                            ]);

                        if ($oldAccount) {
                            $oldAccount->updateBalance((float) $creditEntry->amount, 'debit');
                        }
                        $payableAccount->updateBalance((float) $creditEntry->amount, 'credit');
                    }
                } elseif (in_array($po->status, [PurchaseOrder::STATUS_RECEIVED, PurchaseOrder::STATUS_PARTIALLY_RECEIVED], true)) {
                    $accountingService->postPurchaseOrderReceive($po);
                    $this->info("PO #{$po->po_number}: Generated missing receive voucher.");
                }

                // 2. Ensure return vouchers exist
                foreach ($po->returns as $return) {
                    $refNumber = $return->return_number ?? ('POR-'.$return->id);
                    $existingReturnVoucher = Voucher::where('reference_number', $refNumber)
                        ->where('voucher_type', 'journal')
                        ->first();

                    if (! $existingReturnVoucher && (float) $return->total_amount > 0) {
                        $accountingService->postPurchaseReturn($return);
                        $this->info("PO #{$po->po_number}: Posted missing return voucher for {$refNumber}.");
                    }
                }

                // 3. Ensure refund vouchers exist
                foreach ($po->refunds as $refund) {
                    $refNumber = $refund->refund_number ?? ('PORF-'.$refund->id);
                    $existingRefundVoucher = Voucher::where('reference_number', $refNumber)
                        ->where('voucher_type', 'receipt')
                        ->first();

                    if (! $existingRefundVoucher && (float) $refund->amount > 0) {
                        $accountingService->postPurchaseRefund($refund);
                        $this->info("PO #{$po->po_number}: Posted missing refund voucher for {$refNumber}.");
                    }
                }

                // 4. Recalculate PO due amount
                $po->calculateTotals();
            });

            $this->info("PO #{$po->po_number} (ID: {$po->id}) reconciled successfully. Total: {$po->total_amount}, Due: {$po->due_amount}.");
        }

        return Command::SUCCESS;
    }
}
