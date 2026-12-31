<?php

namespace App\Modules\Purchase\Services;

use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Accounting\Models\LedgerTransaction;
use App\Modules\Accounting\Models\Voucher;
use App\Modules\Accounting\Models\VoucherEntry;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Modules\Purchase\Models\PurchaseOrderPayment;
use App\Modules\Purchase\Models\PurchaseOrderRefund;
use App\Modules\Purchase\Models\PurchaseOrderReturn;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PurchaseAccountingService
{
    /**
     * Post purchase order receipt to ledger accounts (Debit: Inventory, Credit: Accounts Payable).
     */
    public function postPurchaseOrderReceive(PurchaseOrder $order): void
    {
        if ($order->total_amount <= 0) {
            return;
        }

        DB::transaction(function () use ($order) {
            $tenantId = (string) (tenant('id') ?: ($order->tenant_id ?: ''));
            if ($tenantId === '') {
                return;
            }

            // Prevent duplicate posting
            $existingVoucher = Voucher::where('tenant_id', $tenantId)
                ->where('reference_number', $order->po_number)
                ->where('voucher_type', 'journal')
                ->first();

            if ($existingVoucher) {
                return;
            }

            $inventoryAccount = LedgerAccount::getPrimaryInventoryAccount($tenantId);
            $payableAccount = LedgerAccount::getPrimaryPayableAccount($tenantId);

            if (! $inventoryAccount || ! $payableAccount) {
                Log::warning('Ledger accounts missing for purchase receive posting', [
                    'po_id' => $order->id,
                    'tenant_id' => $tenantId,
                ]);

                return;
            }

            $voucher = Voucher::create([
                'tenant_id' => $tenantId,
                'voucher_number' => $this->generateVoucherNumber('journal'),
                'voucher_type' => 'journal',
                'voucher_date' => $order->order_date ?? now(),
                'reference_number' => $order->po_number,
                'narration' => "Purchase Order Received: {$order->po_number}",
                'total_amount' => (float) $order->total_amount,
                'status' => 'posted',
                'posted_at' => now(),
                'posted_by' => auth()->id() ?? $order->created_by,
            ]);

            // 1. Debit: Inventory (+Asset)
            $vEntry1 = VoucherEntry::create([
                'tenant_id' => $tenantId,
                'voucher_id' => $voucher->id,
                'ledger_account_id' => $inventoryAccount->id,
                'entry_type' => 'debit',
                'amount' => (float) $order->total_amount,
                'narration' => "Inventory Inflow for PO: {$order->po_number}",
            ]);
            $inventoryAccount->updateBalance((float) $order->total_amount, 'debit');
            LedgerTransaction::create([
                'tenant_id' => $tenantId,
                'voucher_id' => $voucher->id,
                'voucher_entry_id' => $vEntry1->id,
                'ledger_account_id' => $inventoryAccount->id,
                'transaction_date' => $order->order_date ?? now(),
                'entry_type' => 'debit',
                'amount' => (float) $order->total_amount,
                'balance_after' => $inventoryAccount->fresh()->current_balance,
                'narration' => "Inventory Inflow for PO: {$order->po_number}",
                'reference' => $order->po_number,
                'created_by' => auth()->id() ?? $order->created_by,
            ]);

            // 2. Credit: Accounts Payable (+Liability)
            $vEntry2 = VoucherEntry::create([
                'tenant_id' => $tenantId,
                'voucher_id' => $voucher->id,
                'ledger_account_id' => $payableAccount->id,
                'entry_type' => 'credit',
                'amount' => (float) $order->total_amount,
                'narration' => "Payable for PO: {$order->po_number}",
            ]);
            $payableAccount->updateBalance((float) $order->total_amount, 'credit');
            LedgerTransaction::create([
                'tenant_id' => $tenantId,
                'voucher_id' => $voucher->id,
                'voucher_entry_id' => $vEntry2->id,
                'ledger_account_id' => $payableAccount->id,
                'transaction_date' => $order->order_date ?? now(),
                'entry_type' => 'credit',
                'amount' => (float) $order->total_amount,
                'balance_after' => $payableAccount->fresh()->current_balance,
                'narration' => "Payable for PO: {$order->po_number}",
                'reference' => $order->po_number,
                'created_by' => auth()->id() ?? $order->created_by,
            ]);
        });
    }

    /**
     * Post purchase order payment to ledger accounts (Debit: Accounts Payable, Credit: Cash/Bank).
     */
    public function postPurchasePayment(PurchaseOrderPayment $payment): void
    {
        if ($payment->amount <= 0) {
            return;
        }

        DB::transaction(function () use ($payment) {
            $tenantId = (string) (tenant('id') ?: ($payment->tenant_id ?: ''));
            if ($tenantId === '') {
                return;
            }

            $order = $payment->purchaseOrder;
            $refNumber = $payment->payment_number ?? ('POP-'.$payment->id);

            // Prevent duplicate posting
            $existingVoucher = Voucher::where('tenant_id', $tenantId)
                ->where('reference_number', $refNumber)
                ->where('voucher_type', 'payment')
                ->first();

            if ($existingVoucher) {
                return;
            }

            $payableAccount = LedgerAccount::getPrimaryPayableAccount($tenantId);

            if ($payment->payment_method === 'cash') {
                $cashBankAccount = LedgerAccount::getPrimaryCashAccount($tenantId);
            } else {
                $cashBankAccount = LedgerAccount::where('tenant_id', $tenantId)
                    ->where('code', 'BANK001')
                    ->where('type', 'asset')
                    ->where('is_active', true)
                    ->first()
                    ?? LedgerAccount::where('tenant_id', $tenantId)
                        ->where('type', 'asset')
                        ->where('name', 'like', '%Bank%')
                        ->where('is_active', true)
                        ->first();
            }

            if (! $payableAccount || ! $cashBankAccount) {
                Log::warning('Ledger accounts missing for purchase payment posting', [
                    'payment_id' => $payment->id,
                    'tenant_id' => $tenantId,
                ]);

                return;
            }

            $voucher = Voucher::create([
                'tenant_id' => $tenantId,
                'voucher_number' => $this->generateVoucherNumber('payment'),
                'voucher_type' => 'payment',
                'voucher_date' => $payment->paid_at ?? ($payment->payment_date ?? now()),
                'reference_number' => $refNumber,
                'narration' => 'Purchase Payment for PO: '.($order?->po_number ?? $refNumber),
                'total_amount' => (float) $payment->amount,
                'status' => 'posted',
                'posted_at' => now(),
                'posted_by' => auth()->id() ?? $payment->processed_by,
            ]);

            // 1. Debit: Accounts Payable (-Liability)
            $vEntry1 = VoucherEntry::create([
                'tenant_id' => $tenantId,
                'voucher_id' => $voucher->id,
                'ledger_account_id' => $payableAccount->id,
                'entry_type' => 'debit',
                'amount' => (float) $payment->amount,
                'narration' => 'Payment against Payable for PO: '.($order?->po_number ?? $refNumber),
            ]);
            $payableAccount->updateBalance((float) $payment->amount, 'debit');
            LedgerTransaction::create([
                'tenant_id' => $tenantId,
                'voucher_id' => $voucher->id,
                'voucher_entry_id' => $vEntry1->id,
                'ledger_account_id' => $payableAccount->id,
                'transaction_date' => $payment->paid_at ?? ($payment->payment_date ?? now()),
                'entry_type' => 'debit',
                'amount' => (float) $payment->amount,
                'balance_after' => $payableAccount->fresh()->current_balance,
                'narration' => 'Payment against Payable for PO: '.($order?->po_number ?? $refNumber),
                'reference' => $refNumber,
                'created_by' => auth()->id() ?? $payment->processed_by,
            ]);

            // 2. Credit: Cash / Bank (-Asset)
            $vEntry2 = VoucherEntry::create([
                'tenant_id' => $tenantId,
                'voucher_id' => $voucher->id,
                'ledger_account_id' => $cashBankAccount->id,
                'entry_type' => 'credit',
                'amount' => (float) $payment->amount,
                'narration' => 'Payment from '.$cashBankAccount->name.' for PO: '.($order?->po_number ?? $refNumber),
            ]);
            $cashBankAccount->updateBalance((float) $payment->amount, 'credit');
            LedgerTransaction::create([
                'tenant_id' => $tenantId,
                'voucher_id' => $voucher->id,
                'voucher_entry_id' => $vEntry2->id,
                'ledger_account_id' => $cashBankAccount->id,
                'transaction_date' => $payment->paid_at ?? ($payment->payment_date ?? now()),
                'entry_type' => 'credit',
                'amount' => (float) $payment->amount,
                'balance_after' => $cashBankAccount->fresh()->current_balance,
                'narration' => 'Payment from '.$cashBankAccount->name.' for PO: '.($order?->po_number ?? $refNumber),
                'reference' => $refNumber,
                'created_by' => auth()->id() ?? $payment->processed_by,
            ]);
        });
    }

    /**
     * Post purchase return to ledger accounts (Debit: Accounts Payable, Credit: Inventory).
     */
    public function postPurchaseReturn(PurchaseOrderReturn $return): void
    {
        if ((float) $return->total_amount <= 0) {
            return;
        }

        DB::transaction(function () use ($return) {
            $tenantId = (string) (tenant('id') ?: ($return->tenant_id ?: ''));
            if ($tenantId === '') {
                return;
            }

            $order = $return->purchaseOrder;
            $refNumber = $return->return_number ?? ('POR-'.$return->id);

            // Prevent duplicate posting
            $existingVoucher = Voucher::where('tenant_id', $tenantId)
                ->where('reference_number', $refNumber)
                ->where('voucher_type', 'journal')
                ->first();

            if ($existingVoucher) {
                return;
            }

            $inventoryAccount = LedgerAccount::getPrimaryInventoryAccount($tenantId);
            $payableAccount = LedgerAccount::getPrimaryPayableAccount($tenantId);

            if (! $inventoryAccount || ! $payableAccount) {
                Log::warning('Ledger accounts missing for purchase return posting', [
                    'return_id' => $return->id,
                    'tenant_id' => $tenantId,
                ]);

                return;
            }

            $voucher = Voucher::create([
                'tenant_id' => $tenantId,
                'voucher_number' => $this->generateVoucherNumber('journal'),
                'voucher_type' => 'journal',
                'voucher_date' => $return->return_date ?? now(),
                'reference_number' => $refNumber,
                'narration' => "Purchase Return #{$refNumber} for PO: ".($order?->po_number ?? '—'),
                'total_amount' => (float) $return->total_amount,
                'status' => 'posted',
                'posted_at' => now(),
                'posted_by' => auth()->id() ?? $return->created_by,
            ]);

            // 1. Debit: Accounts Payable (-Liability, reducing what we owe)
            $vEntry1 = VoucherEntry::create([
                'tenant_id' => $tenantId,
                'voucher_id' => $voucher->id,
                'ledger_account_id' => $payableAccount->id,
                'entry_type' => 'debit',
                'amount' => (float) $return->total_amount,
                'narration' => "Debit Payable for Return #{$refNumber}",
            ]);
            $payableAccount->updateBalance((float) $return->total_amount, 'debit');
            LedgerTransaction::create([
                'tenant_id' => $tenantId,
                'voucher_id' => $voucher->id,
                'voucher_entry_id' => $vEntry1->id,
                'ledger_account_id' => $payableAccount->id,
                'transaction_date' => $return->return_date ?? now(),
                'entry_type' => 'debit',
                'amount' => (float) $return->total_amount,
                'balance_after' => $payableAccount->fresh()->current_balance,
                'narration' => "Debit Payable for Return #{$refNumber}",
                'reference' => $order?->po_number ?? $refNumber,
                'created_by' => auth()->id() ?? $return->created_by,
            ]);

            // 2. Credit: Inventory (-Asset, stock returned)
            $vEntry2 = VoucherEntry::create([
                'tenant_id' => $tenantId,
                'voucher_id' => $voucher->id,
                'ledger_account_id' => $inventoryAccount->id,
                'entry_type' => 'credit',
                'amount' => (float) $return->total_amount,
                'narration' => "Credit Inventory for Return #{$refNumber}",
            ]);
            $inventoryAccount->updateBalance((float) $return->total_amount, 'credit');
            LedgerTransaction::create([
                'tenant_id' => $tenantId,
                'voucher_id' => $voucher->id,
                'voucher_entry_id' => $vEntry2->id,
                'ledger_account_id' => $inventoryAccount->id,
                'transaction_date' => $return->return_date ?? now(),
                'entry_type' => 'credit',
                'amount' => (float) $return->total_amount,
                'balance_after' => $inventoryAccount->fresh()->current_balance,
                'narration' => "Credit Inventory for Return #{$refNumber}",
                'reference' => $order?->po_number ?? $refNumber,
                'created_by' => auth()->id() ?? $return->created_by,
            ]);
        });
    }

    /**
     * Post purchase refund received from supplier (Debit: Cash/Bank, Credit: Accounts Payable).
     */
    public function postPurchaseRefund(PurchaseOrderRefund $refund): void
    {
        if ((float) $refund->amount <= 0) {
            return;
        }

        DB::transaction(function () use ($refund) {
            $tenantId = (string) (tenant('id') ?: ($refund->tenant_id ?: ''));
            if ($tenantId === '') {
                return;
            }

            $order = $refund->purchaseOrder;
            $refNumber = $refund->refund_number ?? ('PORF-'.$refund->id);

            // Prevent duplicate posting
            $existingVoucher = Voucher::where('tenant_id', $tenantId)
                ->where('reference_number', $refNumber)
                ->where('voucher_type', 'receipt')
                ->first();

            if ($existingVoucher) {
                return;
            }

            $payableAccount = LedgerAccount::getPrimaryPayableAccount($tenantId);

            if ($refund->refund_method === 'cash') {
                $cashBankAccount = LedgerAccount::getPrimaryCashAccount($tenantId);
            } else {
                $cashBankAccount = LedgerAccount::where('tenant_id', $tenantId)
                    ->where('code', 'BANK001')
                    ->where('type', 'asset')
                    ->where('is_active', true)
                    ->first()
                    ?? LedgerAccount::where('tenant_id', $tenantId)
                        ->where('type', 'asset')
                        ->where('name', 'like', '%Bank%')
                        ->where('is_active', true)
                        ->first();
            }

            if (! $payableAccount || ! $cashBankAccount) {
                Log::warning('Ledger accounts missing for purchase refund posting', [
                    'refund_id' => $refund->id,
                    'tenant_id' => $tenantId,
                ]);

                return;
            }

            $voucher = Voucher::create([
                'tenant_id' => $tenantId,
                'voucher_number' => $this->generateVoucherNumber('receipt'),
                'voucher_type' => 'receipt',
                'voucher_date' => $refund->refunded_at ?? now(),
                'reference_number' => $refNumber,
                'narration' => "Supplier Refund #{$refNumber} received for PO: ".($order?->po_number ?? '—'),
                'total_amount' => (float) $refund->amount,
                'status' => 'posted',
                'posted_at' => now(),
                'posted_by' => auth()->id() ?? $refund->processed_by,
            ]);

            // 1. Debit: Cash / Bank (+Asset, money received into account)
            $vEntry1 = VoucherEntry::create([
                'tenant_id' => $tenantId,
                'voucher_id' => $voucher->id,
                'ledger_account_id' => $cashBankAccount->id,
                'entry_type' => 'debit',
                'amount' => (float) $refund->amount,
                'narration' => "Refund receipt into {$cashBankAccount->name} for PO: ".($order?->po_number ?? $refNumber),
            ]);
            $cashBankAccount->updateBalance((float) $refund->amount, 'debit');
            LedgerTransaction::create([
                'tenant_id' => $tenantId,
                'voucher_id' => $voucher->id,
                'voucher_entry_id' => $vEntry1->id,
                'ledger_account_id' => $cashBankAccount->id,
                'transaction_date' => $refund->refunded_at ?? now(),
                'entry_type' => 'debit',
                'amount' => (float) $refund->amount,
                'balance_after' => $cashBankAccount->fresh()->current_balance,
                'narration' => "Refund receipt into {$cashBankAccount->name} for PO: ".($order?->po_number ?? $refNumber),
                'reference' => $order?->po_number ?? $refNumber,
                'created_by' => auth()->id() ?? $refund->processed_by,
            ]);

            // 2. Credit: Accounts Payable (+Liability, balancing the refund received)
            $vEntry2 = VoucherEntry::create([
                'tenant_id' => $tenantId,
                'voucher_id' => $voucher->id,
                'ledger_account_id' => $payableAccount->id,
                'entry_type' => 'credit',
                'amount' => (float) $refund->amount,
                'narration' => "Payable adjustment for supplier refund #{$refNumber}",
            ]);
            $payableAccount->updateBalance((float) $refund->amount, 'credit');
            LedgerTransaction::create([
                'tenant_id' => $tenantId,
                'voucher_id' => $voucher->id,
                'voucher_entry_id' => $vEntry2->id,
                'ledger_account_id' => $payableAccount->id,
                'transaction_date' => $refund->refunded_at ?? now(),
                'entry_type' => 'credit',
                'amount' => (float) $refund->amount,
                'balance_after' => $payableAccount->fresh()->current_balance,
                'narration' => "Payable adjustment for supplier refund #{$refNumber}",
                'reference' => $order?->po_number ?? $refNumber,
                'created_by' => auth()->id() ?? $refund->processed_by,
            ]);
        });
    }

    protected function generateVoucherNumber(string $type): string
    {
        $prefix = strtoupper(substr($type, 0, 3));
        $date = date('Ymd');
        $count = Voucher::where('voucher_type', $type)
            ->whereDate('created_at', today())
            ->count() + 1;

        return "{$prefix}-{$date}-".str_pad($count, 4, '0', STR_PAD_LEFT);
    }
}
