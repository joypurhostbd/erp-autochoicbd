<?php

namespace App\Modules\Sales\Services;

use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Models\AccountGroup;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Models\Income;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Accounting\Models\LedgerTransaction;
use App\Modules\Accounting\Models\Voucher;
use App\Modules\Accounting\Models\VoucherEntry;
use App\Modules\Banking\Models\Bank;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Models\CustomerDueTransaction;
use App\Modules\Crm\Services\CustomerService;
use App\Modules\Sales\Models\EmiInstallment;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderRefund;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class SalesAccountingService
{
    /**
     * Post sales order to ledger accounts.
     */
    public function postSalesOrder(SalesOrder $salesOrder): void
    {
        // Skip if already posted
        if ($salesOrder->ledger_posted_at) {
            return;
        }

        $total = (float) $salesOrder->total_amount;
        if ($total <= 0) {
            return;
        }

        DB::transaction(function () use ($salesOrder, $total) {
            $tenantId = (string) (tenant('id') ?: ($salesOrder->tenant_id ?: ''));
            if ($tenantId === '') {
                return;
            }

            // Get or create required ledger accounts
            $accounts = $this->getLedgerAccounts($tenantId);

            if (! $accounts) {
                Log::warning('Ledger accounts not configured for sales posting', [
                    'sales_order_id' => $salesOrder->id,
                    'tenant_id' => $tenantId,
                ]);

                return;
            }

            // Create voucher for this sales order
            $voucher = Voucher::create([
                'tenant_id' => $tenantId,
                'voucher_number' => $this->generateVoucherNumber('receipt'),
                'voucher_type' => 'receipt',
                'voucher_date' => $salesOrder->order_date ?? now(),
                'reference_number' => $salesOrder->order_number,
                'narration' => "Sales Order: {$salesOrder->order_number}",
                'total_amount' => $total,
                'status' => 'posted',
                'posted_at' => now(),
                'posted_by' => auth()->id() ?? $salesOrder->created_by,
            ]);

            $entries = [];

            $rawPaid = max(0.0, (float) ($salesOrder->paid_amount ?? 0));
            // Cap the paid portion allocated to the sales invoice to total amount (change is returned or handled separately)
            $paid = min($total, $rawPaid);
            $due = max(0.0, round($total - $paid, 2));

            // 1a. Debit: Cash/Bank for the paid portion
            if ($paid > 0) {
                $payments = $salesOrder->relationLoaded('payments') ? $salesOrder->payments : $salesOrder->payments()->where('status', 'completed')->get();
                if ($payments->count() > 1) {
                    $accumulated = 0.0;
                    foreach ($payments as $payment) {
                        $pAmount = (float) $payment->amount;
                        if ($pAmount <= 0) {
                            continue;
                        }
                        $allocAmount = min($pAmount, round($paid - $accumulated, 2));
                        if ($allocAmount <= 0) {
                            break;
                        }

                        $pMethod = (string) $payment->payment_method;
                        if ($pMethod === Payment::METHOD_STORE_CREDIT || $pMethod === 'store_credit') {
                            $acc = $accounts['store_credit'] ?? null;
                            $narration = "Store Credit applied for: {$salesOrder->order_number}";
                        } else {
                            $isBank = in_array($pMethod, ['bkash', 'nagad', 'rocket', 'sslcommerz', 'bank'], true) || str_starts_with($pMethod, 'bank_');
                            $acc = $isBank ? ($accounts['bank'] ?? $accounts['cash']) : ($accounts['cash'] ?? $accounts['bank']);
                            $narration = "Sales Payment ({$pMethod}) received for: {$salesOrder->order_number}";
                        }
                        if ($acc) {
                            $entries[] = [
                                'ledger_account_id' => $acc->id,
                                'entry_type' => 'debit',
                                'amount' => $allocAmount,
                                'narration' => $narration,
                            ];
                            $accumulated += $allocAmount;
                        }
                    }

                    if (round($paid - $accumulated, 2) > 0) {
                        $paymentAccount = $this->getPaymentAssetAccount($salesOrder, $accounts);
                        if ($paymentAccount) {
                            $entries[] = [
                                'ledger_account_id' => $paymentAccount->id,
                                'entry_type' => 'debit',
                                'amount' => round($paid - $accumulated, 2),
                                'narration' => "Sales Payment received for: {$salesOrder->order_number}",
                            ];
                        }
                    }
                } else {
                    $paymentAccount = $this->getPaymentAssetAccount($salesOrder, $accounts);
                    if ($paymentAccount) {
                        $entries[] = [
                            'ledger_account_id' => $paymentAccount->id,
                            'entry_type' => 'debit',
                            'amount' => $paid,
                            'narration' => "Sales Payment received for: {$salesOrder->order_number}",
                        ];
                    }
                }
            }

            // 1b. Debit: Accounts Receivable for the unpaid/due portion
            if ($due > 0 && isset($accounts['receivable']) && $accounts['receivable']) {
                $entries[] = [
                    'ledger_account_id' => $accounts['receivable']->id,
                    'entry_type' => 'debit',
                    'amount' => $due,
                    'narration' => "Accounts Receivable for: {$salesOrder->order_number}",
                ];
            }

            // 2. Credit: Sales Account
            if ($accounts['sales']) {
                $lineDiscountTotal = (float) ($salesOrder->relationLoaded('items')
                    ? $salesOrder->items->sum('discount_amount')
                    : $salesOrder->items()->sum('discount_amount'));
                $netSalesAmount = max(
                    0,
                    (float) $salesOrder->subtotal
                    - $lineDiscountTotal
                    - (float) ($salesOrder->discount_amount ?? 0)
                    - (float) ($salesOrder->coupon_discount ?? 0)
                );
                $entries[] = [
                    'ledger_account_id' => $accounts['sales']->id,
                    'entry_type' => 'credit',
                    'amount' => round($netSalesAmount, 2),
                    'narration' => "Sales Revenue: {$salesOrder->order_number}",
                ];
            }

            // 3. Credit: Tax Account (if tax applicable)
            if ($salesOrder->tax_amount > 0 && isset($accounts['tax_payable'])) {
                $entries[] = [
                    'ledger_account_id' => $accounts['tax_payable']->id,
                    'entry_type' => 'credit',
                    'amount' => round((float) $salesOrder->tax_amount, 2),
                    'narration' => "Tax on Sales: {$salesOrder->order_number}",
                ];
            }

            // 4. Credit: Shipping Revenue / Sales (if shipping cost applicable)
            if ($salesOrder->shipping_cost > 0 && $accounts['sales']) {
                $entries[] = [
                    'ledger_account_id' => $accounts['sales']->id,
                    'entry_type' => 'credit',
                    'amount' => round((float) $salesOrder->shipping_cost, 2),
                    'narration' => "Shipping Charge on Sales: {$salesOrder->order_number}",
                ];
            }

            // 5. Debit/Credit: Round Off Adjustment
            $roundOffAmount = (float) ($salesOrder->round_off_amount ?? 0);
            if (abs($roundOffAmount) >= 0.001 && ! empty($accounts['round_off'])) {
                $entries[] = [
                    'ledger_account_id' => $accounts['round_off']->id,
                    'entry_type' => $roundOffAmount > 0 ? 'debit' : 'credit',
                    'amount' => round(abs($roundOffAmount), 2),
                    'narration' => "Round Off Adjustment for Sales Order: {$salesOrder->order_number}",
                ];
            }

            // 6. Debit: COGS Account
            // 7. Credit: Inventory Account
            $this->postInventoryEntries($salesOrder, $accounts, $voucher, $entries, 1.0);

            // Verify Double Entry Invariant (Total Debits == Total Credits)
            $totalDebitCents = 0;
            $totalCreditCents = 0;
            foreach ($entries as $e) {
                $cents = (int) round(((float) $e['amount']) * 100);
                if ($e['entry_type'] === 'debit') {
                    $totalDebitCents += $cents;
                } else {
                    $totalCreditCents += $cents;
                }
            }

            // If a slight fraction difference exists from independent rounding, balance on round off or sales
            $diffCents = $totalDebitCents - $totalCreditCents;
            if ($diffCents !== 0 && abs($diffCents) <= 5 && ! empty($accounts['round_off'])) {
                $entries[] = [
                    'ledger_account_id' => $accounts['round_off']->id,
                    'entry_type' => $diffCents < 0 ? 'debit' : 'credit',
                    'amount' => round(abs($diffCents) / 100, 2),
                    'narration' => "Penny Rounding Balancing Adjustment: {$salesOrder->order_number}",
                ];
            }

            // Create voucher entries
            foreach ($entries as $entryData) {
                $voucherEntry = VoucherEntry::create([
                    'tenant_id' => $tenantId,
                    'voucher_id' => $voucher->id,
                    'ledger_account_id' => $entryData['ledger_account_id'],
                    'sub_ledger_id' => null,
                    'entry_type' => $entryData['entry_type'],
                    'amount' => $entryData['amount'],
                    'narration' => $entryData['narration'] ?? null,
                ]);

                // Update ledger account balance
                $ledgerAccount = LedgerAccount::find($entryData['ledger_account_id']);
                if ($ledgerAccount) {
                    $ledgerAccount->updateBalance($entryData['amount'], $entryData['entry_type']);

                    // Create ledger transaction
                    LedgerTransaction::create([
                        'tenant_id' => $tenantId,
                        'voucher_id' => $voucher->id,
                        'voucher_entry_id' => $voucherEntry->id,
                        'ledger_account_id' => $ledgerAccount->id,
                        'sub_ledger_id' => null,
                        'transaction_date' => $salesOrder->order_date ?? now(),
                        'entry_type' => $entryData['entry_type'],
                        'amount' => $entryData['amount'],
                        'balance_after' => $ledgerAccount->fresh()->current_balance,
                        'narration' => $entryData['narration'] ?? null,
                        'reference' => $salesOrder->order_number,
                        'created_by' => auth()->id() ?? $salesOrder->created_by,
                    ]);
                }
            }

            // Mark sales order as posted
            $salesOrder->update([
                'ledger_posted_at' => now(),
                'ledger_posted_by' => auth()->id() ?? $salesOrder->created_by,
            ]);
        });
    }

    /**
     * Get or create required ledger accounts.
     */
    protected function getLedgerAccounts(?string $tenantId): ?array
    {
        if (! $tenantId) {
            return null;
        }

        $accounts = [];

        // Sales Account (Income)
        $accounts['sales'] = LedgerAccount::where('tenant_id', $tenantId)
            ->where(function ($q) {
                $q->where('code', 'SALES001')
                    ->orWhere('name', 'like', '%Product Sales%')
                    ->orWhere('name', 'like', '%Sales%');
            })
            ->where('type', 'income')
            ->where('is_active', true)
            ->first();

        // COGS Account (Expense)
        $accounts['cogs'] = LedgerAccount::where('tenant_id', $tenantId)
            ->where(function ($q) {
                $q->where('code', 'COGS001')
                    ->orWhere('name', 'like', '%Cost of Goods Sold%')
                    ->orWhere('name', 'like', '%COGS%');
            })
            ->where('type', 'expense')
            ->where('is_active', true)
            ->first();

        // Inventory Account (Asset) - Strictly Target Finished Goods for Sales
        $accounts['inventory'] = LedgerAccount::where('tenant_id', $tenantId)
            ->where('type', 'asset')
            ->where('is_active', true)
            ->where(function ($q) {
                $q->where('code', 'INV001')
                    ->orWhere('name', 'like', '%Finished Goods%')
                    ->orWhere('name', 'like', '%Finished%')
                    ->orWhere(function ($sub) {
                        $sub->where('name', 'like', '%Inventory%')
                            ->where('code', '!=', 'INV002')
                            ->where('name', 'not like', '%Raw%')
                            ->where('name', 'not like', '%WIP%')
                            ->where('name', 'not like', '%Work in Progress%');
                    });
            })
            ->orderBy('sort_order', 'asc')
            ->orderBy('code', 'asc')
            ->first();

        // Cash Account (Asset) - Strictly target Primary Cash (CASH001 / Main Cash), never Petty Cash
        $accounts['cash'] = LedgerAccount::getPrimaryCashAccount($tenantId);

        // Bank Account (Asset)
        $accounts['bank'] = LedgerAccount::where('tenant_id', $tenantId)
            ->where(function ($q) {
                $q->where('code', 'BANK001')
                    ->orWhere('name', 'like', '%Bank%')
                    ->orWhere('name', 'like', '%Primary Bank%');
            })
            ->where('type', 'asset')
            ->where('is_active', true)
            ->first();

        // Accounts Receivable (Asset - Control Account)
        $accounts['receivable'] = LedgerAccount::where('tenant_id', $tenantId)
            ->where(function ($q) {
                $q->where('code', 'REC001')
                    ->orWhere('name', 'like', '%Accounts Receivable%')
                    ->orWhere('name', 'like', '%Receivable%');
            })
            ->where('type', 'asset')
            ->where('is_active', true)
            ->first();

        // Tax Payable (Liability)
        $accounts['tax_payable'] = app(AccountingRepositoryInterface::class)->findOrCreateTaxPayableAccount($tenantId);

        // Customer Store Credit Liability (Liability)
        $accounts['store_credit'] = app(AccountingRepositoryInterface::class)->findOrCreateStoreCreditAccount($tenantId);

        // Round Off Adjustment (Expense)
        $accounts['round_off'] = LedgerAccount::where('tenant_id', $tenantId)
            ->where(function ($q) {
                $q->where('code', 'ROUND001')
                    ->orWhere('code', 'EXP_ROUND001')
                    ->orWhere('name', 'like', '%Round Off%')
                    ->orWhere('name', 'like', '%Rounding%');
            })
            ->where('is_active', true)
            ->first();

        if (! $accounts['round_off']) {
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

            $accounts['round_off'] = LedgerAccount::firstOrCreate(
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
        }

        // Payment Difference Expense (Contra Revenue / Expense) — follows the ROUND001 pattern.
        $accounts['payment_difference'] = LedgerAccount::where('tenant_id', $tenantId)
            ->where(function ($q) {
                $q->where('code', 'PDIFF001')
                    ->orWhere('name', 'like', '%Payment Difference%');
            })
            ->where('is_active', true)
            ->first();

        if (! $accounts['payment_difference']) {
            $accounts['payment_difference'] = $this->getOrCreatePaymentDifferenceAccount($tenantId);
        }

        // Equity Account (Capital / Retained Earnings / Opening Balance Equity)
        $accounts['equity'] = LedgerAccount::where('tenant_id', $tenantId)
            ->where('type', 'equity')
            ->where('is_active', true)
            ->where(function ($q) {
                $q->where('code', 'EQ001')
                    ->orWhere('code', 'RET001')
                    ->orWhere('code', 'CAP001')
                    ->orWhere('name', 'like', '%Opening Balance Equity%')
                    ->orWhere('name', 'like', '%Retained Earnings%')
                    ->orWhere('name', 'like', '%Owner%')
                    ->orWhere('name', 'like', '%Capital%');
            })
            ->orderByRaw("CASE WHEN code = 'EQ001' THEN 1 WHEN code = 'CAP001' THEN 2 WHEN code = 'RET001' THEN 3 ELSE 4 END")
            ->first();

        if (! $accounts['equity']) {
            $group = AccountGroup::where('tenant_id', $tenantId)
                ->where(function ($q) {
                    $q->where('code', 'CAPITAL')
                        ->orWhere('code', 'EQUITY')
                        ->orWhere('type', 'equity');
                })
                ->first();

            if (! $group) {
                $group = AccountGroup::firstOrCreate(
                    ['tenant_id' => $tenantId, 'code' => 'CAPITAL'],
                    ['name' => 'Capital & Equity', 'type' => 'equity', 'is_system' => true, 'is_active' => true, 'sort_order' => 30]
                );
            }

            $accounts['equity'] = LedgerAccount::firstOrCreate(
                ['tenant_id' => $tenantId, 'code' => 'CAP001'],
                [
                    'account_group_id' => $group->id,
                    'name' => "Owner's Capital",
                    'type' => 'equity',
                    'balance_type' => 'credit',
                    'opening_balance' => 0.00,
                    'current_balance' => 0.00,
                    'is_active' => true,
                    'is_system' => true,
                    'sort_order' => 10,
                ]
            );
        }

        // Return null if essential accounts are missing
        if (! $accounts['sales'] || ! $accounts['cogs'] || ! $accounts['inventory']) {
            return null;
        }

        return $accounts;
    }

    /**
     * Get or create the Payment Difference Expense ledger account (PDIFF001).
     */
    protected function getOrCreatePaymentDifferenceAccount(?string $tenantId): ?LedgerAccount
    {
        if (! $tenantId) {
            return null;
        }

        $account = LedgerAccount::where('tenant_id', $tenantId)
            ->where(function ($q) {
                $q->where('code', 'PDIFF001')
                    ->orWhere('name', 'like', '%Payment Difference%');
            })
            ->where('is_active', true)
            ->first();

        if ($account) {
            return $account;
        }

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

        return LedgerAccount::firstOrCreate(
            [
                'tenant_id' => $tenantId,
                'code' => 'PDIFF001',
            ],
            [
                'account_group_id' => $group->id,
                'name' => 'Payment Difference Expense',
                'type' => 'expense',
                'balance_type' => 'debit',
                'opening_balance' => 0.00,
                'current_balance' => 0.00,
                'is_active' => true,
                'is_system' => false,
                'is_control_account' => false,
                'sort_order' => 98,
            ]
        );
    }

    /**
     * Get payment asset account (Cash / Bank) based on payment method.
     */
    protected function getPaymentAssetAccount(SalesOrder $salesOrder, array $accounts): ?LedgerAccount
    {
        $paymentMethod = (string) $salesOrder->payment_method;

        if ($paymentMethod === Payment::METHOD_STORE_CREDIT || $paymentMethod === 'store_credit') {
            return $accounts['store_credit'] ?? null;
        }

        if (in_array($paymentMethod, ['cash', 'card', 'mixed'], true) || empty($paymentMethod)) {
            return $accounts['cash'] ?? $accounts['bank'] ?? null;
        } elseif (
            in_array($paymentMethod, ['bkash', 'nagad', 'rocket', 'sslcommerz', 'bank'], true)
            || str_starts_with($paymentMethod, 'bank_')
        ) {
            return $accounts['bank'] ?? $accounts['cash'] ?? null;
        }

        return $accounts['cash'] ?? $accounts['bank'] ?? null;
    }

    /**
     * Get receivable account based on payment method.
     */
    protected function getReceivableAccount(SalesOrder $salesOrder, array $accounts): ?LedgerAccount
    {
        // If fully paid, use cash/bank based on payment method
        if ($salesOrder->payment_status === 'paid') {
            $paymentMethod = (string) $salesOrder->payment_method;

            if (in_array($paymentMethod, ['cash', 'card'], true)) {
                return $accounts['cash'] ?? $accounts['bank'] ?? ($accounts['receivable'] ?? null);
            } elseif (
                in_array($paymentMethod, ['bkash', 'nagad', 'rocket', 'sslcommerz', 'bank'], true)
                || str_starts_with($paymentMethod, 'bank_')
            ) {
                return $accounts['bank'] ?? $accounts['cash'] ?? ($accounts['receivable'] ?? null);
            }
        }

        // If not fully paid or store credit, use accounts receivable control account
        return $accounts['receivable'] ?? $accounts['cash'] ?? null;
    }

    /**
     * Post inventory and COGS entries.
     */
    protected function postInventoryEntries(
        SalesOrder $salesOrder,
        array $accounts,
        Voucher $voucher,
        array &$entries,
        float $collectionFactor = 1.0
    ): void {
        $totalCogs = 0;
        $totalInventory = 0;

        foreach ($salesOrder->items as $item) {
            $unitCost = (float) ($item->unit_cost ?? 0);
            $deliveredQty = (float) ($item->delivered_quantity ?? $item->quantity);
            if ($deliveredQty <= 0) {
                continue;
            }
            $cogsAmount = $unitCost * $deliveredQty;
            $totalCogs += $cogsAmount;
            $totalInventory += $cogsAmount;
        }

        $totalCogs = round($totalCogs * $collectionFactor, 2);
        $totalInventory = round($totalInventory * $collectionFactor, 2);

        if ($totalCogs > 0 && $accounts['cogs'] && $accounts['inventory']) {
            // Debit COGS
            $entries[] = [
                'ledger_account_id' => $accounts['cogs']->id,
                'entry_type' => 'debit',
                'amount' => $totalCogs,
                'narration' => "COGS for Sales Order: {$salesOrder->order_number}",
            ];

            // Credit Inventory
            $entries[] = [
                'ledger_account_id' => $accounts['inventory']->id,
                'entry_type' => 'credit',
                'amount' => $totalInventory,
                'narration' => "Inventory Reduction for Sales Order: {$salesOrder->order_number}",
            ];
        }
    }

    /**
     * Generate voucher number.
     */
    protected function generateVoucherNumber(string $type): string
    {
        $prefix = strtoupper(substr($type, 0, 3));
        $date = date('Ymd');
        $count = Voucher::where('voucher_type', $type)
            ->whereDate('created_at', today())
            ->count() + 1;

        return "{$prefix}-{$date}-".str_pad($count, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Post a journal voucher for backorder fulfillment (COGS debit, Inventory credit).
     *
     * @param  array<int, array{item_id: int, product_name?: string, quantity: float, unit_cost: float}>  $fulfilledDetails
     */
    public function postBackorderFulfillment(SalesOrder $salesOrder, array $fulfilledDetails): ?Voucher
    {
        if (empty($fulfilledDetails)) {
            return null;
        }

        $totalFulfilledCost = 0.0;
        foreach ($fulfilledDetails as $detail) {
            $qty = (float) ($detail['quantity'] ?? 0);
            $cost = (float) ($detail['unit_cost'] ?? 0);
            if ($qty > 0 && $cost > 0) {
                $totalFulfilledCost += ($qty * $cost);
            }
        }

        $totalFulfilledCost = round($totalFulfilledCost, 2);
        if ($totalFulfilledCost <= 0) {
            return null;
        }

        $tenantId = function_exists('tenant') ? tenant('id') : ($salesOrder->tenant_id ?? null);
        $accounts = $this->getLedgerAccounts($tenantId);
        if (! $accounts || empty($accounts['cogs']) || empty($accounts['inventory'])) {
            Log::warning('Ledger accounts for COGS/Inventory not configured for backorder fulfillment', [
                'sales_order_id' => $salesOrder->id,
                'order_number' => $salesOrder->order_number,
            ]);

            return null;
        }

        return DB::transaction(function () use ($salesOrder, $accounts, $tenantId, $totalFulfilledCost) {
            $referenceNumber = $salesOrder->order_number.'-BO-'.now()->format('YmdHis');
            $narration = "Backorder Fulfillment COGS/Inventory for Order: {$salesOrder->order_number}";

            $voucher = Voucher::create([
                'tenant_id' => $tenantId,
                'voucher_number' => $this->generateVoucherNumber('journal'),
                'voucher_type' => 'journal',
                'voucher_date' => now(),
                'reference_number' => $referenceNumber,
                'narration' => $narration,
                'total_amount' => $totalFulfilledCost,
                'status' => 'posted',
                'posted_at' => now(),
                'posted_by' => auth()->id() ?? $salesOrder->created_by,
            ]);

            $entries = [
                [
                    'ledger_account_id' => $accounts['cogs']->id,
                    'entry_type' => 'debit',
                    'amount' => $totalFulfilledCost,
                    'narration' => "COGS for Backorder Fulfillment: {$salesOrder->order_number}",
                ],
                [
                    'ledger_account_id' => $accounts['inventory']->id,
                    'entry_type' => 'credit',
                    'amount' => $totalFulfilledCost,
                    'narration' => "Inventory Reduction for Backorder Fulfillment: {$salesOrder->order_number}",
                ],
            ];

            foreach ($entries as $entryData) {
                $voucherEntry = VoucherEntry::create([
                    'tenant_id' => $tenantId,
                    'voucher_id' => $voucher->id,
                    'ledger_account_id' => $entryData['ledger_account_id'],
                    'sub_ledger_id' => null,
                    'entry_type' => $entryData['entry_type'],
                    'amount' => $entryData['amount'],
                    'narration' => $entryData['narration'] ?? null,
                ]);

                $ledgerAccount = LedgerAccount::find($entryData['ledger_account_id']);
                if ($ledgerAccount) {
                    $ledgerAccount->updateBalance($entryData['amount'], $entryData['entry_type']);

                    LedgerTransaction::create([
                        'tenant_id' => $tenantId,
                        'voucher_id' => $voucher->id,
                        'voucher_entry_id' => $voucherEntry->id,
                        'ledger_account_id' => $ledgerAccount->id,
                        'sub_ledger_id' => null,
                        'transaction_date' => now(),
                        'entry_type' => $entryData['entry_type'],
                        'amount' => $entryData['amount'],
                        'balance_after' => $ledgerAccount->fresh()->current_balance,
                        'narration' => $entryData['narration'] ?? null,
                        'reference' => $referenceNumber,
                        'created_by' => auth()->id() ?? $salesOrder->created_by,
                    ]);
                }
            }

            return $voucher;
        });
    }

    /**
     * Reverse sales order ledger entries (for void/cancel).
     */
    public function reverseSalesOrder(SalesOrder $salesOrder): void
    {
        if (! $salesOrder->ledger_posted_at) {
            return;
        }

        // Find the original receipt voucher and any backorder fulfillment vouchers
        $vouchers = Voucher::where(function ($q) use ($salesOrder) {
            $q->where('reference_number', $salesOrder->order_number)
                ->orWhere('reference_number', 'like', $salesOrder->order_number.'-BO-%');
        })
            ->whereIn('voucher_type', ['receipt', 'journal'])
            ->where('status', 'posted')
            ->get();

        if ($vouchers->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($salesOrder, $vouchers) {
            $tenantId = function_exists('tenant') ? tenant('id') : ($salesOrder->tenant_id ?? null);

            foreach ($vouchers as $voucher) {
                // Create reversal voucher
                $reversalVoucher = Voucher::create([
                    'tenant_id' => $tenantId,
                    'voucher_number' => $this->generateVoucherNumber('journal'),
                    'voucher_type' => 'journal',
                    'voucher_date' => now(),
                    'reference_number' => $voucher->reference_number.'-REV',
                    'narration' => "Reversal of Voucher: {$voucher->voucher_number} ({$voucher->reference_number})",
                    'total_amount' => $voucher->total_amount,
                    'status' => 'posted',
                    'posted_at' => now(),
                    'posted_by' => auth()->id(),
                ]);

                // Reverse all entries
                foreach ($voucher->entries as $originalEntry) {
                    $reversedEntryType = $originalEntry->entry_type === 'debit' ? 'credit' : 'debit';

                    $voucherEntry = VoucherEntry::create([
                        'tenant_id' => $tenantId,
                        'voucher_id' => $reversalVoucher->id,
                        'ledger_account_id' => $originalEntry->ledger_account_id,
                        'sub_ledger_id' => $originalEntry->sub_ledger_id,
                        'entry_type' => $reversedEntryType,
                        'amount' => $originalEntry->amount,
                        'narration' => "Reversal: {$originalEntry->narration}",
                    ]);

                    // Update ledger account balance
                    $ledgerAccount = $originalEntry->ledgerAccount;
                    if ($ledgerAccount) {
                        $ledgerAccount->updateBalance($originalEntry->amount, $reversedEntryType);

                        // Create ledger transaction
                        LedgerTransaction::create([
                            'tenant_id' => $tenantId,
                            'voucher_id' => $reversalVoucher->id,
                            'voucher_entry_id' => $voucherEntry->id,
                            'ledger_account_id' => $ledgerAccount->id,
                            'sub_ledger_id' => $originalEntry->sub_ledger_id,
                            'transaction_date' => now(),
                            'entry_type' => $reversedEntryType,
                            'amount' => $originalEntry->amount,
                            'balance_after' => $ledgerAccount->fresh()->current_balance,
                            'narration' => "Reversal: {$originalEntry->narration}",
                            'reference' => $salesOrder->order_number,
                            'created_by' => auth()->id(),
                        ]);
                    }
                }
            }

            // Clear ledger posted flag
            $salesOrder->update([
                'ledger_posted_at' => null,
                'ledger_posted_by' => null,
            ]);
        });
    }

    /**
     * Post a SalesOrderRefund record to ledger accounts.
     */
    public function postSalesOrderRefund(SalesOrderRefund $refund): void
    {
        $salesOrder = $refund->salesOrder;
        if (! $salesOrder) {
            return;
        }

        $amount = (float) $refund->amount;
        if ($amount <= 0) {
            return;
        }

        DB::transaction(function () use ($refund, $salesOrder, $amount) {
            $tenantId = tenant('id');
            $accounts = $this->getLedgerAccounts($tenantId);

            if (! $accounts) {
                Log::warning('Ledger accounts not configured for refund posting', [
                    'refund_id' => $refund->id,
                    'sales_order_id' => $salesOrder->id,
                    'tenant_id' => $tenantId,
                ]);

                return;
            }

            // Create journal/payment voucher for this refund
            $voucher = Voucher::create([
                'tenant_id' => $tenantId,
                'voucher_number' => $this->generateVoucherNumber('payment'),
                'voucher_type' => 'payment',
                'voucher_date' => $refund->processed_at ?? now(),
                'reference_number' => $salesOrder->order_number.'-REF-'.$refund->id,
                'narration' => "Sales Refund for Order: {$salesOrder->order_number}".($refund->reason ? " ({$refund->reason})" : ''),
                'total_amount' => $amount,
                'status' => 'posted',
                'posted_at' => now(),
                'posted_by' => auth()->id() ?? $refund->processed_by,
            ]);

            $entries = [];

            // 1. Debit: Sales / Return Account (reversing sales revenue)
            if ($accounts['sales']) {
                $entries[] = [
                    'ledger_account_id' => $accounts['sales']->id,
                    'entry_type' => 'debit',
                    'amount' => $amount,
                    'narration' => "Sales Revenue Reversal: {$salesOrder->order_number}",
                ];
            }

            // 2. Credit: Cash / Bank / Accounts Receivable (reversing payment/due)
            $receivableAccount = $this->getReceivableAccount($salesOrder, $accounts);
            if ($receivableAccount) {
                $entries[] = [
                    'ledger_account_id' => $receivableAccount->id,
                    'entry_type' => 'credit',
                    'amount' => $amount,
                    'narration' => "Refund Payout: {$salesOrder->order_number}",
                ];
            }

            // 3. Inventory & COGS reversal for returned products (if restored to stock)
            $returnedCogs = 0.0;
            $details = $refund->details;
            if (is_array($details)) {
                foreach ($details as $detail) {
                    if (! empty($detail['restored_to_stock'])) {
                        $retQty = (float) ($detail['quantity'] ?? 0);
                        $unitCost = (float) ($detail['unit_cost'] ?? 0);
                        if ($unitCost <= 0 && ! empty($detail['item_id'])) {
                            $item = $salesOrder->items->firstWhere('id', $detail['item_id']);
                            if ($item) {
                                $unitCost = (float) ($item->unit_cost ?? 0);
                            }
                        }
                        $returnedCogs += ($retQty * $unitCost);
                    }
                }
            }

            $returnedCogs = round($returnedCogs, 2);
            if ($returnedCogs > 0 && $accounts['inventory'] && $accounts['cogs']) {
                // Debit: Inventory Account (restoring asset value)
                $entries[] = [
                    'ledger_account_id' => $accounts['inventory']->id,
                    'entry_type' => 'debit',
                    'amount' => $returnedCogs,
                    'narration' => "Inventory Restored for Sales Order Refund: {$salesOrder->order_number}",
                ];

                // Credit: COGS Account (reversing cost expense)
                $entries[] = [
                    'ledger_account_id' => $accounts['cogs']->id,
                    'entry_type' => 'credit',
                    'amount' => $returnedCogs,
                    'narration' => "COGS Reversal for Sales Order Refund: {$salesOrder->order_number}",
                ];
            }

            // Post entries & update ledger balances
            foreach ($entries as $entryData) {
                $voucherEntry = VoucherEntry::create([
                    'tenant_id' => $tenantId,
                    'voucher_id' => $voucher->id,
                    'ledger_account_id' => $entryData['ledger_account_id'],
                    'sub_ledger_id' => null,
                    'entry_type' => $entryData['entry_type'],
                    'amount' => $entryData['amount'],
                    'narration' => $entryData['narration'] ?? null,
                ]);

                $ledgerAccount = LedgerAccount::find($entryData['ledger_account_id']);
                if ($ledgerAccount) {
                    $ledgerAccount->updateBalance($entryData['amount'], $entryData['entry_type']);

                    LedgerTransaction::create([
                        'tenant_id' => $tenantId,
                        'voucher_id' => $voucher->id,
                        'voucher_entry_id' => $voucherEntry->id,
                        'ledger_account_id' => $ledgerAccount->id,
                        'sub_ledger_id' => null,
                        'transaction_date' => $refund->processed_at ?? now(),
                        'entry_type' => $entryData['entry_type'],
                        'amount' => $entryData['amount'],
                        'balance_after' => $ledgerAccount->fresh()->current_balance,
                        'narration' => $entryData['narration'] ?? null,
                        'reference' => $salesOrder->order_number,
                        'created_by' => auth()->id() ?? $refund->processed_by,
                    ]);
                }
            }
        });
    }

    /**
     * Post Customer Due Payment Receipt Voucher.
     *
     * When $settlementAdjustment > 0, the customer paid LESS than the total due.
     * The shortfall is posted as "Payment Difference Expense" (debit) while the
     * Accounts Receivable is credited for the FULL amount (payment + difference).
     */
    public function postCustomerDuePayment(Customer $customer, float $amount, string $paymentMethod, ?int $bankId, string $note, float $settlementAdjustment = 0.00, array $splitPayments = []): ?Voucher
    {
        if ($amount <= 0) {
            return null;
        }

        $settlementAdjustment = max(0.0, (float) $settlementAdjustment);

        $tenantId = (function_exists('tenant') && tenant('id')) ? tenant('id') : ($customer->tenant_id ?? null);
        $accounts = $this->getLedgerAccounts($tenantId);

        if (! $accounts || ! $accounts['receivable']) {
            return null;
        }

        // Determine Payment Debit Account for single method fallback
        $paymentAccount = null;
        if ($paymentMethod === 'store_credit') {
            $paymentAccount = $accounts['store_credit'] ?? null;
        } elseif (in_array($paymentMethod, ['cash', 'card'])) {
            $paymentAccount = $accounts['cash'] ?? $accounts['bank'];
        } elseif (in_array($paymentMethod, ['bkash', 'nagad', 'rocket', 'sslcommerz']) || $bankId) {
            $paymentAccount = $accounts['bank'] ?? $accounts['cash'];
        }

        if (! $paymentAccount) {
            $paymentAccount = $accounts['cash'] ?? $accounts['bank'];
        }

        if (! $paymentAccount) {
            return null;
        }

        $reference = 'CUST-PAY-'.$customer->id.'-'.date('YmdHis');
        // Full amount credited to receivable = actual cash + settlement difference.
        $totalReceivable = round($amount + $settlementAdjustment, 2);

        return DB::transaction(function () use ($tenantId, $customer, $amount, $settlementAdjustment, $totalReceivable, $paymentAccount, $accounts, $reference, $note, $paymentMethod, $splitPayments) {
            $voucher = Voucher::create([
                'tenant_id' => $tenantId,
                'voucher_number' => $this->generateVoucherNumber('receipt'),
                'voucher_type' => 'receipt',
                'voucher_date' => now(),
                'reference_number' => $reference,
                'narration' => "Customer Due Payment: {$customer->name}".($note ? " ({$note})" : ''),
                'total_amount' => $totalReceivable,
                'status' => 'posted',
                'posted_at' => now(),
                'posted_by' => auth()->id() ?? ($customer->created_by ?? 1),
            ]);

            $entries = [];

            // 1. Debit Cash/Bank/Store Credit (+Asset / -Liability) for received funds
            if ($paymentMethod === 'mixed' && ! empty($splitPayments)) {
                $accumulatedTender = 0.0;
                foreach ($splitPayments as $split) {
                    $splitAmount = (float) ($split['amount'] ?? 0);
                    if ($splitAmount <= 0.005) {
                        continue;
                    }
                    $sMethod = (string) ($split['method'] ?? 'cash');
                    if ($sMethod === 'store_credit') {
                        $acc = $accounts['store_credit'] ?? null;
                    } else {
                        $isBank = in_array($sMethod, ['bkash', 'nagad', 'rocket', 'sslcommerz', 'bank'], true)
                            || str_starts_with($sMethod, 'bank_')
                            || ! empty($split['bank_id']);

                        $acc = $isBank ? ($accounts['bank'] ?? $accounts['cash']) : ($accounts['cash'] ?? $accounts['bank']);
                    }

                    if ($acc) {
                        $entries[] = [
                            'ledger_account_id' => $acc->id,
                            'entry_type' => 'debit',
                            'amount' => $splitAmount,
                            'narration' => $sMethod === 'store_credit'
                                ? "Store Credit Offset from {$customer->name}"
                                : "Received Payment ({$sMethod}) from {$customer->name}",
                        ];
                        $accumulatedTender += $splitAmount;
                    }
                }

                // If any residual remains unallocated due to missing account, debit primary asset account
                $unallocated = round($amount - $accumulatedTender, 2);
                if ($unallocated > 0.005 && $paymentAccount) {
                    $entries[] = [
                        'ledger_account_id' => $paymentAccount->id,
                        'entry_type' => 'debit',
                        'amount' => $unallocated,
                        'narration' => "Received Payment from {$customer->name}",
                    ];
                }
            } else {
                $entries[] = [
                    'ledger_account_id' => $paymentAccount->id,
                    'entry_type' => 'debit',
                    'amount' => $amount,
                    'narration' => $paymentMethod === 'store_credit'
                        ? "Store Credit Offset from {$customer->name}"
                        : "Received Payment from {$customer->name}",
                ];
            }

            // 2. Debit Payment Difference Expense (+Expense) — the unpaid shortfall.
            if ($settlementAdjustment > 0) {
                $paymentDifferenceAccount = $accounts['payment_difference'] ?? $this->getOrCreatePaymentDifferenceAccount($tenantId);
                if ($paymentDifferenceAccount) {
                    $entries[] = [
                        'ledger_account_id' => $paymentDifferenceAccount->id,
                        'entry_type' => 'debit',
                        'amount' => $settlementAdjustment,
                        'narration' => "Payment Difference Settlement: {$customer->name}",
                    ];
                }
            }

            // 3. Credit Accounts Receivable (-Asset) — FULL amount that was due.
            $entries[] = [
                'ledger_account_id' => $accounts['receivable']->id,
                'entry_type' => 'credit',
                'amount' => $totalReceivable,
                'narration' => "Due Settled by {$customer->name}",
            ];

            foreach ($entries as $entryData) {
                $voucherEntry = VoucherEntry::create([
                    'tenant_id' => $tenantId,
                    'voucher_id' => $voucher->id,
                    'ledger_account_id' => $entryData['ledger_account_id'],
                    'sub_ledger_id' => null,
                    'entry_type' => $entryData['entry_type'],
                    'amount' => $entryData['amount'],
                    'narration' => $entryData['narration'],
                ]);

                $ledgerAccount = LedgerAccount::find($entryData['ledger_account_id']);
                if ($ledgerAccount) {
                    $ledgerAccount->updateBalance($entryData['amount'], $entryData['entry_type']);

                    LedgerTransaction::create([
                        'tenant_id' => $tenantId,
                        'voucher_id' => $voucher->id,
                        'voucher_entry_id' => $voucherEntry->id,
                        'ledger_account_id' => $ledgerAccount->id,
                        'sub_ledger_id' => null,
                        'transaction_date' => now(),
                        'entry_type' => $entryData['entry_type'],
                        'amount' => $entryData['amount'],
                        'balance_after' => $ledgerAccount->fresh()->current_balance,
                        'narration' => $entryData['narration'],
                        'reference' => $reference,
                        'created_by' => auth()->id() ?? ($customer->created_by ?? 1),
                    ]);
                }
            }

            return $voucher;
        });
    }

    /**
     * Post balanced double-entry receipt voucher and audit trail for an EMI installment payment.
     *
     * Invariants:
     * - Debit: Cash / Bank / MFS (+Asset)
     * - Credit: Accounts Receivable (-Asset)
     * - Syncs customer due transactions and customer totals.
     */
    public function postEmiInstallmentPayment(EmiInstallment $installment, Payment $payment): ?Voucher
    {
        $amount = (float) $payment->amount;
        if ($amount <= 0) {
            return null;
        }

        $salesOrder = $installment->salesOrder;
        if (! $salesOrder) {
            return null;
        }

        $tenantId = (function_exists('tenant') && tenant('id')) ? tenant('id') : ($salesOrder->tenant_id ?? null);
        $accounts = $this->getLedgerAccounts($tenantId);

        if (! $accounts || ! $accounts['receivable']) {
            return null;
        }

        // Determine Payment Asset Account (Debit)
        $paymentAccount = null;
        $paymentMethod = $payment->payment_method;
        if (in_array($paymentMethod, ['cash', 'card'], true)) {
            $paymentAccount = $accounts['cash'] ?? $accounts['bank'];
        } elseif (in_array($paymentMethod, ['bkash', 'nagad', 'rocket', 'sslcommerz'], true) || $payment->bank_id) {
            $paymentAccount = $accounts['bank'] ?? $accounts['cash'];
        }

        if (! $paymentAccount) {
            $paymentAccount = $accounts['cash'] ?? null;
        }

        if (! $paymentAccount) {
            return null;
        }

        $reference = 'EMI-PAY-'.$installment->id.'-'.date('YmdHis');
        $customer = $salesOrder->customer;
        $customerName = $customer ? $customer->name : 'Walk-in';

        return DB::transaction(function () use ($tenantId, $installment, $payment, $salesOrder, $amount, $paymentAccount, $accounts, $reference, $customer, $customerName) {
            $voucher = Voucher::create([
                'tenant_id' => $tenantId,
                'voucher_number' => $this->generateVoucherNumber('receipt'),
                'voucher_type' => 'receipt',
                'voucher_date' => now(),
                'reference_number' => $reference,
                'narration' => "EMI Payment #{$installment->installment_number} for Order {$salesOrder->order_number} ({$customerName})",
                'total_amount' => $amount,
                'status' => 'posted',
                'posted_at' => now(),
                'posted_by' => auth()->id() ?? ($salesOrder->created_by ?? 1),
            ]);

            $entries = [
                // 1. Debit Cash/Bank (+Asset)
                [
                    'ledger_account_id' => $paymentAccount->id,
                    'entry_type' => 'debit',
                    'amount' => $amount,
                    'narration' => "Received EMI Payment #{$installment->installment_number} from {$customerName}",
                ],
                // 2. Credit Accounts Receivable (-Asset)
                [
                    'ledger_account_id' => $accounts['receivable']->id,
                    'entry_type' => 'credit',
                    'amount' => $amount,
                    'narration' => "EMI Receivable Settled for Order {$salesOrder->order_number}",
                ],
            ];

            foreach ($entries as $entryData) {
                $voucherEntry = VoucherEntry::create([
                    'tenant_id' => $tenantId,
                    'voucher_id' => $voucher->id,
                    'ledger_account_id' => $entryData['ledger_account_id'],
                    'sub_ledger_id' => null,
                    'entry_type' => $entryData['entry_type'],
                    'amount' => $entryData['amount'],
                    'narration' => $entryData['narration'],
                ]);

                $ledgerAccount = LedgerAccount::find($entryData['ledger_account_id']);
                if ($ledgerAccount) {
                    $ledgerAccount->updateBalance($entryData['amount'], $entryData['entry_type']);

                    LedgerTransaction::create([
                        'tenant_id' => $tenantId,
                        'voucher_id' => $voucher->id,
                        'voucher_entry_id' => $voucherEntry->id,
                        'ledger_account_id' => $ledgerAccount->id,
                        'sub_ledger_id' => null,
                        'transaction_date' => now(),
                        'entry_type' => $entryData['entry_type'],
                        'amount' => $entryData['amount'],
                        'balance_after' => $ledgerAccount->fresh()->current_balance,
                        'narration' => $entryData['narration'],
                        'reference' => $reference,
                        'created_by' => auth()->id() ?? ($salesOrder->created_by ?? 1),
                    ]);
                }
            }

            // Sync Customer Audit Trail in CRM
            if ($customer && Schema::hasTable('customer_due_transactions')) {
                CustomerDueTransaction::create([
                    'tenant_id' => $tenantId,
                    'customer_id' => $customer->id,
                    'sales_order_id' => $salesOrder->id,
                    'amount' => -$amount,
                    'type' => 'payment',
                    'payment_method' => $payment->payment_method,
                    'reference' => $payment->reference_number ?: $reference,
                    'note' => "EMI Installment #{$installment->installment_number} Payment ({$salesOrder->order_number})",
                    'created_by' => auth()->id() ?? 1,
                ]);

                app(CustomerService::class)->syncCustomerTotals($customer);
            }

            return $voucher;
        });
    }

    /**
     * Post customer opening balance or direct due adjustment to General Ledger.
     *
     * Double-Entry Invariant:
     * - Debit: Accounts Receivable (REC001) - Asset increase
     * - Credit: Opening Balance Equity / Capital (EQ001/CAP001/RET001) - Equity increase
     */
    public function postCustomerOpeningBalance(
        Customer $customer,
        float $amount,
        ?string $note = null,
        ?\DateTimeInterface $date = null,
        ?string $reference = null
    ): ?Voucher {
        $amount = round((float) $amount, 2);
        if ($amount <= 0) {
            return null;
        }

        $tenantId = (function_exists('tenant') && tenant('id')) ? (string) tenant('id') : ($customer->tenant_id ?? null);
        if (! $tenantId) {
            return null;
        }

        $accounts = $this->getLedgerAccounts($tenantId);
        $receivableAccount = $accounts['receivable'] ?? null;
        $equityAccount = $accounts['equity'] ?? null;

        if (! $receivableAccount || ! $equityAccount) {
            Log::warning('Accounts Receivable or Equity not configured for customer opening balance posting', [
                'customer_id' => $customer->id,
                'tenant_id' => $tenantId,
            ]);

            return null;
        }

        $effectiveDate = $date ?? now();
        $refNumber = $reference ?: ('CUST-OP-'.$customer->id.'-'.$effectiveDate->format('YmdHis'));

        // Idempotency: Prevent duplicate opening vouchers with same reference
        $existing = Voucher::where('tenant_id', $tenantId)
            ->where('reference_number', $refNumber)
            ->first();
        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($tenantId, $customer, $amount, $note, $effectiveDate, $refNumber, $receivableAccount, $equityAccount) {
            $voucherNumber = $this->generateVoucherNumber('journal');
            $narration = "Opening Balance / Initial Due for Customer: {$customer->name}".($note ? " ({$note})" : '');

            $voucher = Voucher::create([
                'tenant_id' => $tenantId,
                'voucher_number' => $voucherNumber,
                'voucher_type' => 'journal',
                'voucher_date' => $effectiveDate,
                'reference_number' => $refNumber,
                'narration' => $narration,
                'total_amount' => $amount,
                'status' => 'posted',
                'posted_at' => now(),
                'posted_by' => auth()->id() ?? ($customer->created_by ?? 1),
            ]);

            // 1. Debit Accounts Receivable (+Asset)
            $voucherEntryDr = VoucherEntry::create([
                'tenant_id' => $tenantId,
                'voucher_id' => $voucher->id,
                'ledger_account_id' => $receivableAccount->id,
                'sub_ledger_id' => null,
                'entry_type' => 'debit',
                'amount' => $amount,
                'narration' => "AR Opening Due: {$customer->name}",
            ]);

            $receivableAccount->updateBalance($amount, 'debit');

            LedgerTransaction::create([
                'tenant_id' => $tenantId,
                'voucher_id' => $voucher->id,
                'voucher_entry_id' => $voucherEntryDr->id,
                'ledger_account_id' => $receivableAccount->id,
                'sub_ledger_id' => null,
                'transaction_date' => $effectiveDate,
                'entry_type' => 'debit',
                'amount' => $amount,
                'balance_after' => $receivableAccount->fresh()->current_balance,
                'narration' => "AR Opening Due: {$customer->name}",
                'reference' => $refNumber,
                'created_by' => auth()->id() ?? ($customer->created_by ?? 1),
            ]);

            // 2. Credit Equity (+Equity)
            $voucherEntryCr = VoucherEntry::create([
                'tenant_id' => $tenantId,
                'voucher_id' => $voucher->id,
                'ledger_account_id' => $equityAccount->id,
                'sub_ledger_id' => null,
                'entry_type' => 'credit',
                'amount' => $amount,
                'narration' => "Opening Balance Equity: {$customer->name}",
            ]);

            $equityAccount->updateBalance($amount, 'credit');

            LedgerTransaction::create([
                'tenant_id' => $tenantId,
                'voucher_id' => $voucher->id,
                'voucher_entry_id' => $voucherEntryCr->id,
                'ledger_account_id' => $equityAccount->id,
                'sub_ledger_id' => null,
                'transaction_date' => $effectiveDate,
                'entry_type' => 'credit',
                'amount' => $amount,
                'balance_after' => $equityAccount->fresh()->current_balance,
                'narration' => "Opening Balance Equity: {$customer->name}",
                'reference' => $refNumber,
                'created_by' => auth()->id() ?? ($customer->created_by ?? 1),
            ]);

            return $voucher;
        });
    }

    /**
     * Post Customer Opening Balance Adjustment (Increase or Decrease) to General Ledger.
     */
    public function postCustomerOpeningBalanceAdjustment(
        Customer $customer,
        float $amount,
        string $direction = 'increase',
        ?string $note = null,
        ?\DateTimeInterface $date = null,
        ?string $reference = null
    ): ?Voucher {
        $amount = round((float) $amount, 2);
        if ($amount <= 0) {
            return null;
        }

        if ($direction === 'increase') {
            return $this->postCustomerOpeningBalance($customer, $amount, $note, $date, $reference);
        }

        $tenantId = (function_exists('tenant') && tenant('id')) ? (string) tenant('id') : ($customer->tenant_id ?? null);
        if (! $tenantId) {
            return null;
        }

        $accounts = $this->getLedgerAccounts($tenantId);
        $receivableAccount = $accounts['receivable'] ?? null;
        $equityAccount = $accounts['equity'] ?? null;

        if (! $receivableAccount || ! $equityAccount) {
            Log::warning('Accounts Receivable or Equity not configured for customer due adjustment posting', [
                'customer_id' => $customer->id,
                'tenant_id' => $tenantId,
            ]);

            return null;
        }

        $effectiveDate = $date ?? now();
        $refNumber = $reference ?: ('CUST-ADJ-'.$customer->id.'-'.$effectiveDate->format('YmdHis'));

        $existing = Voucher::where('tenant_id', $tenantId)
            ->where('reference_number', $refNumber)
            ->first();
        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($tenantId, $customer, $amount, $note, $effectiveDate, $refNumber, $receivableAccount, $equityAccount) {
            $voucherNumber = $this->generateVoucherNumber('journal');
            $narration = "Credit Adjustment / Due Reduction for Customer: {$customer->name}".($note ? " ({$note})" : '');

            $voucher = Voucher::create([
                'tenant_id' => $tenantId,
                'voucher_number' => $voucherNumber,
                'voucher_type' => 'journal',
                'voucher_date' => $effectiveDate,
                'reference_number' => $refNumber,
                'narration' => $narration,
                'total_amount' => $amount,
                'status' => 'posted',
                'posted_at' => now(),
                'posted_by' => auth()->id() ?? ($customer->created_by ?? 1),
            ]);

            // 1. Debit Equity / Capital Account (-Equity / Expense)
            $voucherEntryDr = VoucherEntry::create([
                'tenant_id' => $tenantId,
                'voucher_id' => $voucher->id,
                'ledger_account_id' => $equityAccount->id,
                'sub_ledger_id' => null,
                'entry_type' => 'debit',
                'amount' => $amount,
                'narration' => "Opening Due Reduction Equity: {$customer->name}",
            ]);

            $equityAccount->updateBalance($amount, 'debit');

            LedgerTransaction::create([
                'tenant_id' => $tenantId,
                'voucher_id' => $voucher->id,
                'voucher_entry_id' => $voucherEntryDr->id,
                'ledger_account_id' => $equityAccount->id,
                'sub_ledger_id' => null,
                'transaction_date' => $effectiveDate,
                'entry_type' => 'debit',
                'amount' => $amount,
                'balance_after' => $equityAccount->fresh()->current_balance,
                'narration' => "Opening Due Reduction Equity: {$customer->name}",
                'reference' => $refNumber,
                'created_by' => auth()->id() ?? ($customer->created_by ?? 1),
            ]);

            // 2. Credit Accounts Receivable (-Asset)
            $voucherEntryCr = VoucherEntry::create([
                'tenant_id' => $tenantId,
                'voucher_id' => $voucher->id,
                'ledger_account_id' => $receivableAccount->id,
                'sub_ledger_id' => null,
                'entry_type' => 'credit',
                'amount' => $amount,
                'narration' => "AR Due Reduction: {$customer->name}",
            ]);

            $receivableAccount->updateBalance($amount, 'credit');

            LedgerTransaction::create([
                'tenant_id' => $tenantId,
                'voucher_id' => $voucher->id,
                'voucher_entry_id' => $voucherEntryCr->id,
                'ledger_account_id' => $receivableAccount->id,
                'sub_ledger_id' => null,
                'transaction_date' => $effectiveDate,
                'entry_type' => 'credit',
                'amount' => $amount,
                'balance_after' => $receivableAccount->fresh()->current_balance,
                'narration' => "AR Due Reduction: {$customer->name}",
                'reference' => $refNumber,
                'created_by' => auth()->id() ?? ($customer->created_by ?? 1),
            ]);

            return $voucher;
        });
    }
}
