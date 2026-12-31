<?php

namespace Database\Seeders\tenant;

use App\Modules\Accounting\Models\AccountGroup;
use App\Modules\Accounting\Models\AccountingYear;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Accounting\Models\LedgerTransaction;
use App\Modules\Accounting\Models\SubLedger;
use App\Modules\Accounting\Models\Voucher;
use App\Modules\Accounting\Models\VoucherEntry;
use App\Modules\Crm\Models\Customer;
use App\Modules\Purchase\Models\Supplier;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class AccountingDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tenantId = tenant('id');

        $this->command->info('Seeding Accounting Data...');

        // Get account groups
        $accountGroups = AccountGroup::all()->keyBy('code');

        // 1. Create Ledger Accounts
        $this->command->info('Creating Ledger Accounts...');
        $ledgerAccounts = $this->createLedgerAccounts($tenantId, $accountGroups);

        // 2. Create Sub-Ledgers
        $this->command->info('Creating Sub-Ledgers...');
        $this->createSubLedgers($tenantId, $ledgerAccounts);

        // 3. Create Accounting Year
        $this->command->info('Creating Accounting Year...');
        $accountingYear = $this->createAccountingYear($tenantId);

        // 4. Sample Vouchers (Disabled for clean tenant creation)
        // $this->createSampleVouchers($tenantId, $ledgerAccounts, $accountingYear);

        $this->command->info('✅ Accounting data seeded successfully!');
    }

    /**
     * Create ledger accounts.
     */
    private function createLedgerAccounts(string $tenantId, $accountGroups): array
    {
        $ledgers = [
            // Cash Accounts
            ['code' => 'CASH001', 'name' => 'Main Cash Account', 'group_code' => 'CASH', 'type' => 'asset', 'balance_type' => 'debit', 'opening_balance' => 0.00],
            ['code' => 'CASH002', 'name' => 'Petty Cash', 'group_code' => 'CASH', 'type' => 'asset', 'balance_type' => 'debit', 'opening_balance' => 0.00],

            // Bank Accounts
            ['code' => 'BANK001', 'name' => 'Primary Bank Account', 'group_code' => 'BANK', 'type' => 'asset', 'balance_type' => 'debit', 'opening_balance' => 0.00],
            ['code' => 'BANK002', 'name' => 'Savings Account', 'group_code' => 'BANK', 'type' => 'asset', 'balance_type' => 'debit', 'opening_balance' => 0.00],

            // Receivables (Control Account)
            ['code' => 'REC001', 'name' => 'Accounts Receivable', 'group_code' => 'RECEIVABLE', 'type' => 'asset', 'balance_type' => 'debit', 'opening_balance' => 0.00, 'is_control_account' => true],

            // Inventory
            ['code' => 'INV001', 'name' => 'Inventory - Finished Goods', 'group_code' => 'INVENTORY', 'type' => 'asset', 'balance_type' => 'debit', 'opening_balance' => 0.00],
            ['code' => 'INV002', 'name' => 'Inventory - Raw Materials', 'group_code' => 'INVENTORY', 'type' => 'asset', 'balance_type' => 'debit', 'opening_balance' => 0.00],

            // Fixed Assets
            ['code' => 'FA001', 'name' => 'Office Equipment', 'group_code' => 'FIX_ASSET', 'type' => 'asset', 'balance_type' => 'debit', 'opening_balance' => 0.00],
            ['code' => 'FA002', 'name' => 'Furniture & Fixtures', 'group_code' => 'FIX_ASSET', 'type' => 'asset', 'balance_type' => 'debit', 'opening_balance' => 0.00],

            // Payables (Control Account)
            ['code' => 'PAY001', 'name' => 'Accounts Payable', 'group_code' => 'PAYABLE', 'type' => 'liability', 'balance_type' => 'credit', 'opening_balance' => 0.00, 'is_control_account' => true],

            // Loans
            ['code' => 'LOAN001', 'name' => 'Business Loan', 'group_code' => 'LOAN', 'type' => 'liability', 'balance_type' => 'credit', 'opening_balance' => 0.00],

            // Capital
            ['code' => 'CAP001', 'name' => 'Owner\'s Capital', 'group_code' => 'CAPITAL', 'type' => 'equity', 'balance_type' => 'credit', 'opening_balance' => 0.00],

            // Retained Earnings
            ['code' => 'RET001', 'name' => 'Retained Earnings', 'group_code' => 'RETAINED', 'type' => 'equity', 'balance_type' => 'credit', 'opening_balance' => 0.00],

            // Sales
            ['code' => 'SALES001', 'name' => 'Product Sales', 'group_code' => 'SALES', 'type' => 'income', 'balance_type' => 'credit', 'opening_balance' => 0.00, 'is_tax_related' => true],
            ['code' => 'SALES002', 'name' => 'Service Revenue', 'group_code' => 'SALES', 'type' => 'income', 'balance_type' => 'credit', 'opening_balance' => 0.00],

            // Other Income
            ['code' => 'INC001', 'name' => 'Interest Income', 'group_code' => 'OTHER_INCOME', 'type' => 'income', 'balance_type' => 'credit', 'opening_balance' => 0.00],

            // COGS
            ['code' => 'COGS001', 'name' => 'Cost of Goods Sold', 'group_code' => 'COGS', 'type' => 'expense', 'balance_type' => 'debit', 'opening_balance' => 0.00],

            // Operating Expenses
            ['code' => 'EXP001', 'name' => 'Rent Expense', 'group_code' => 'OP_EXPENSE', 'type' => 'expense', 'balance_type' => 'debit', 'opening_balance' => 0.00],
            ['code' => 'EXP002', 'name' => 'Utilities Expense', 'group_code' => 'OP_EXPENSE', 'type' => 'expense', 'balance_type' => 'debit', 'opening_balance' => 0.00],
            ['code' => 'EXP003', 'name' => 'Salaries & Wages', 'group_code' => 'OP_EXPENSE', 'type' => 'expense', 'balance_type' => 'debit', 'opening_balance' => 0.00],
            ['code' => 'EXP004', 'name' => 'Marketing Expense', 'group_code' => 'SALES_EXP', 'type' => 'expense', 'balance_type' => 'debit', 'opening_balance' => 0.00],
            ['code' => 'EXP005', 'name' => 'Office Supplies', 'group_code' => 'ADMIN_EXP', 'type' => 'expense', 'balance_type' => 'debit', 'opening_balance' => 0.00],
            ['code' => 'ROUND001', 'name' => 'Round Off Adjustment', 'group_code' => 'OP_EXPENSE', 'type' => 'expense', 'balance_type' => 'debit', 'opening_balance' => 0.00],
        ];

        $createdLedgers = [];

        foreach ($ledgers as $ledger) {
            $group = $accountGroups->get($ledger['group_code']);
            if (! $group) {
                $this->command->warn("Account group {$ledger['group_code']} not found, skipping ledger {$ledger['code']}");

                continue;
            }

            $openingBalance = $ledger['opening_balance'] ?? 0;

            $ledgerAccount = LedgerAccount::firstOrCreate(
                [
                    'tenant_id' => $tenantId,
                    'code' => $ledger['code'],
                ],
                [
                    'account_group_id' => $group->id,
                    'name' => $ledger['name'],
                    'type' => $ledger['type'],
                    'balance_type' => $ledger['balance_type'],
                    'opening_balance' => $openingBalance,
                    'current_balance' => $openingBalance,
                    'is_tax_related' => $ledger['is_tax_related'] ?? false,
                    'is_system' => false,
                    'is_active' => true,
                    'is_control_account' => $ledger['is_control_account'] ?? false,
                    'sort_order' => 0,
                ]
            );

            $createdLedgers[$ledger['code']] = $ledgerAccount;
            $this->command->info("  ✓ Created ledger: {$ledger['code']} - {$ledger['name']}");
        }

        return $createdLedgers;
    }

    /**
     * Create sub-ledgers for customers and suppliers.
     */
    private function createSubLedgers(string $tenantId, array $ledgerAccounts): void
    {
        // Get Receivables and Payables control accounts
        $receivablesAccount = $ledgerAccounts['REC001'] ?? null;
        $payablesAccount = $ledgerAccounts['PAY001'] ?? null;

        if (! $receivablesAccount && ! $payablesAccount) {
            $this->command->warn('Control accounts not found, skipping sub-ledgers');

            return;
        }

        // Create sub-ledgers for customers
        if ($receivablesAccount) {
            $customers = Customer::limit(5)->get();
            foreach ($customers as $customer) {
                SubLedger::firstOrCreate(
                    [
                        'tenant_id' => $tenantId,
                        'ledger_account_id' => $receivablesAccount->id,
                        'reference_type' => Customer::class,
                        'reference_id' => $customer->id,
                    ],
                    [
                        'sub_ledger_type' => 'customer',
                        'name' => $customer->name,
                        'code' => 'CUST-'.str_pad($customer->id, 4, '0', STR_PAD_LEFT),
                        'opening_balance' => 0.00,
                        'current_balance' => 0.00,
                        'balance_type' => 'debit',
                        'is_active' => true,
                    ]
                );
            }
            $this->command->info("  ✓ Created {$customers->count()} customer sub-ledgers");
        }

        // Create sub-ledgers for suppliers
        if ($payablesAccount) {
            $suppliers = Supplier::limit(5)->get();
            foreach ($suppliers as $supplier) {
                SubLedger::firstOrCreate(
                    [
                        'tenant_id' => $tenantId,
                        'ledger_account_id' => $payablesAccount->id,
                        'reference_type' => Supplier::class,
                        'reference_id' => $supplier->id,
                    ],
                    [
                        'sub_ledger_type' => 'supplier',
                        'name' => $supplier->name,
                        'code' => 'SUPP-'.str_pad($supplier->id, 4, '0', STR_PAD_LEFT),
                        'opening_balance' => 0.00,
                        'current_balance' => 0.00,
                        'balance_type' => 'credit',
                        'is_active' => true,
                    ]
                );
            }
            $this->command->info("  ✓ Created {$suppliers->count()} supplier sub-ledgers");
        }
    }

    /**
     * Create accounting year.
     */
    private function createAccountingYear(string $tenantId): AccountingYear
    {
        $currentYear = Carbon::now()->year;
        $startDate = Carbon::create($currentYear, 1, 1);
        $endDate = Carbon::create($currentYear, 12, 31);
        $yearName = "FY {$currentYear}";

        $accountingYear = AccountingYear::firstOrCreate(
            [
                'tenant_id' => $tenantId,
                'year_name' => $yearName,
            ],
            [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'is_current' => true,
                'is_locked' => false,
            ]
        );

        // Set other years as not current
        AccountingYear::where('tenant_id', $tenantId)
            ->where('id', '!=', $accountingYear->id)
            ->update(['is_current' => false]);

        $this->command->info("  ✓ Created accounting year: {$accountingYear->year_name}");

        return $accountingYear;
    }

    /**
     * Create sample vouchers.
     */
    private function createSampleVouchers(string $tenantId, array $ledgerAccounts, AccountingYear $accountingYear): void
    {
        $vouchers = [
            [
                'type' => 'payment',
                'date' => Carbon::now()->subDays(5),
                'entries' => [
                    ['ledger_code' => 'EXP001', 'entry_type' => 'debit', 'amount' => 2000.00, 'narration' => 'Monthly rent payment'],
                    ['ledger_code' => 'BANK001', 'entry_type' => 'credit', 'amount' => 2000.00],
                ],
            ],
            [
                'type' => 'receipt',
                'date' => Carbon::now()->subDays(3),
                'entries' => [
                    ['ledger_code' => 'BANK001', 'entry_type' => 'debit', 'amount' => 5000.00, 'narration' => 'Customer payment received'],
                    ['ledger_code' => 'REC001', 'entry_type' => 'credit', 'amount' => 5000.00],
                ],
            ],
            [
                'type' => 'journal',
                'date' => Carbon::now()->subDays(2),
                'entries' => [
                    ['ledger_code' => 'EXP002', 'entry_type' => 'debit', 'amount' => 500.00, 'narration' => 'Utilities adjustment'],
                    ['ledger_code' => 'EXP001', 'entry_type' => 'credit', 'amount' => 500.00],
                ],
            ],
            [
                'type' => 'payment',
                'date' => Carbon::now()->subDays(1),
                'entries' => [
                    ['ledger_code' => 'EXP003', 'entry_type' => 'debit', 'amount' => 3500.00, 'narration' => 'Salary payment'],
                    ['ledger_code' => 'BANK001', 'entry_type' => 'credit', 'amount' => 3500.00],
                ],
            ],
            [
                'type' => 'receipt',
                'date' => Carbon::now(),
                'entries' => [
                    ['ledger_code' => 'CASH001', 'entry_type' => 'debit', 'amount' => 2500.00, 'narration' => 'Cash sales'],
                    ['ledger_code' => 'SALES001', 'entry_type' => 'credit', 'amount' => 2500.00],
                ],
            ],
        ];

        foreach ($vouchers as $voucherData) {
            $totalAmount = array_sum(array_column($voucherData['entries'], 'amount'));

            $voucher = Voucher::create([
                'tenant_id' => $tenantId,
                'voucher_number' => $this->generateVoucherNumber($voucherData['type']),
                'voucher_type' => $voucherData['type'],
                'voucher_date' => $voucherData['date'],
                'reference_number' => null,
                'narration' => $voucherData['entries'][0]['narration'] ?? null,
                'total_amount' => $totalAmount,
                'status' => 'posted',
                'posted_at' => $voucherData['date'],
                'posted_by' => auth()->id() ?? 1,
            ]);

            $totalDebit = 0;
            $totalCredit = 0;

            foreach ($voucherData['entries'] as $entryData) {
                $ledger = $ledgerAccounts[$entryData['ledger_code']] ?? null;
                if (! $ledger) {
                    continue;
                }

                $amount = $entryData['amount'];

                if ($entryData['entry_type'] === 'debit') {
                    $totalDebit += $amount;
                } else {
                    $totalCredit += $amount;
                }

                $voucherEntry = VoucherEntry::create([
                    'tenant_id' => $tenantId,
                    'voucher_id' => $voucher->id,
                    'ledger_account_id' => $ledger->id,
                    'sub_ledger_id' => null,
                    'entry_type' => $entryData['entry_type'],
                    'amount' => $amount,
                    'narration' => $entryData['narration'] ?? null,
                ]);

                // Create ledger transaction
                LedgerTransaction::create([
                    'tenant_id' => $tenantId,
                    'voucher_id' => $voucher->id,
                    'voucher_entry_id' => $voucherEntry->id,
                    'ledger_account_id' => $ledger->id,
                    'sub_ledger_id' => null,
                    'transaction_date' => $voucherData['date'],
                    'entry_type' => $entryData['entry_type'],
                    'amount' => $amount,
                    'balance_after' => $this->calculateBalance($ledger, $entryData['entry_type'], $amount),
                    'created_by' => auth()->id() ?? 1,
                ]);

                // Update ledger balance
                $ledger->updateBalance($amount, $entryData['entry_type']);
            }

            $this->command->info("  ✓ Created {$voucherData['type']} voucher: {$voucher->voucher_number} (Debit: {$totalDebit}, Credit: {$totalCredit})");
        }
    }

    /**
     * Generate voucher number.
     */
    private function generateVoucherNumber(string $type): string
    {
        $prefix = strtoupper(substr($type, 0, 3));
        $count = Voucher::where('voucher_type', $type)->count() + 1;

        return $prefix.'-'.str_pad($count, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Calculate balance after transaction.
     */
    private function calculateBalance(LedgerAccount $ledger, string $entryType, float $amount): float
    {
        $currentBalance = $ledger->current_balance;

        if ($ledger->balance_type === 'debit') {
            if ($entryType === 'debit') {
                return $currentBalance + $amount;
            } else {
                return $currentBalance - $amount;
            }
        } else {
            if ($entryType === 'credit') {
                return $currentBalance + $amount;
            } else {
                return $currentBalance - $amount;
            }
        }
    }
}
