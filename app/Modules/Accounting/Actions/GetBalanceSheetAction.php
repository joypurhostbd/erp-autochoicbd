<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Actions;

use App\Models\Setting;
use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Dtos\BalanceSheetQueryDto;
use App\Ship\Abstracts\Actions\Action;

class GetBalanceSheetAction extends Action
{
    public function __construct(
        protected AccountingRepositoryInterface $accountingRepository,
    ) {}

    public function run(BalanceSheetQueryDto $dto, bool $hasAccountsModule = true, bool $hasAccountingModule = true): array
    {
        $raw = $this->accountingRepository->getBalanceSheetData($dto, $hasAccountsModule, $hasAccountingModule);

        return $this->assemble($raw, $hasAccountsModule, $hasAccountingModule);
    }

    /**
     * Assemble the raw repository data into a classified balance sheet.
     *
     * When the Accounting module is active the report is ledger-authoritative:
     * assets, liabilities and equity come from the ledger, and retained
     * earnings are derived cumulatively from ledger income/expense accounts.
     * Direct-transaction figures are only added for data that is not posted
     * to the ledger (inventory valuation, accounts payable and capital
     * injections). Without the Accounting module (Accounts-only mode) the
     * report falls back to direct-transaction figures only.
     */
    private function assemble(array $d, bool $hasAccountsModule, bool $hasAccountingModule): array
    {
        $currency = Setting::getValue('currency', 'BDT');

        if ($hasAccountingModule) {
            $retainedEarnings = round($d['ledgerIncome'] - $d['ledgerExpense'], 2);

            $totalAssets = round($d['assetsFromLedger'], 2);
            $totalLiabilities = round($d['liabilitiesFromLedger'], 2);
            $totalEquity = round($d['equityFromLedger'] + $retainedEarnings, 2);
        } else {
            $retainedEarnings = 0.0;

            $totalAssets = round($d['inventoryValue'] + $d['accountsReceivable'] + $d['cashFromSales'] + $d['expensesAsAssets'], 2);
            $totalLiabilities = round($d['accountsPayable'] + $d['expensesAsLiabilities'], 2);
            $totalEquity = round($d['capitalAmounts'] + $d['expensesAsEquity'], 2);
        }

        $totalLiabilitiesAndEquity = round($totalLiabilities + $totalEquity, 2);
        $difference = round(abs($totalAssets - $totalLiabilitiesAndEquity), 2);
        $isBalanced = $difference < 0.01;

        return [
            'hasAccountsModule' => $hasAccountsModule,
            'hasAccountingModule' => $hasAccountingModule,
            'currency' => $currency,
            'date' => $d['date'],
            'assetGroups' => $d['assetGroups'],
            'liabilityGroups' => $d['liabilityGroups'],
            'equityGroups' => $d['equityGroups'],
            'assetsFromLedger' => $d['assetsFromLedger'],
            'liabilitiesFromLedger' => $d['liabilitiesFromLedger'],
            'equityFromLedger' => $d['equityFromLedger'],
            'inventoryValue' => $d['inventoryValue'],
            'accountsReceivable' => $d['accountsReceivable'],
            'cashFromSales' => $d['cashFromSales'],
            'accountsPayable' => $d['accountsPayable'],
            'capitalAmounts' => $d['capitalAmounts'],
            'expensesAsAssets' => $d['expensesAsAssets'],
            'expensesAsLiabilities' => $d['expensesAsLiabilities'],
            'expensesAsEquity' => $d['expensesAsEquity'],
            'expensesByBalanceSheetType' => $d['expensesByBalanceSheetType'],
            'expensesByCategory' => $d['expensesByCategory'],
            'expensesByCategoryDetailed' => $d['expensesByCategoryDetailed'],
            'retainedEarnings' => $retainedEarnings,
            'netProfit' => $retainedEarnings,
            'ledgerIncome' => $d['ledgerIncome'] ?? 0.0,
            'ledgerExpense' => $d['ledgerExpense'] ?? 0.0,
            'totalAssets' => $totalAssets,
            'totalLiabilities' => $totalLiabilities,
            'totalEquity' => $totalEquity,
            'totalLiabilitiesAndEquity' => $totalLiabilitiesAndEquity,
            'difference' => $difference,
            'isBalanced' => $isBalanced,
            'assets' => $this->flatAssets($d, $hasAccountingModule),
            'liabilities' => $this->flatLiabilities($d, $hasAccountingModule),
            'equity' => $this->flatEquity($d, $hasAccountingModule, $retainedEarnings),
        ];
    }

    private function flatAssets(array $d, bool $hasAccountingModule): array
    {
        $flat = $this->flattenLedgerGroups($d['assetGroups']);

        if ($hasAccountingModule) {
            return $flat;
        }

        if ($d['inventoryValue'] > 0) {
            $flat[] = $this->entry('Inventory', $d['inventoryValue'], 'Current Assets');
        }
        if ($d['accountsReceivable'] > 0) {
            $flat[] = $this->entry('Accounts Receivable', $d['accountsReceivable'], 'Current Assets');
        }
        if ($d['cashFromSales'] > 0) {
            $flat[] = $this->entry('Cash from Sales', $d['cashFromSales'], 'Current Assets');
        }

        foreach ($d['expensesByBalanceSheetType']['asset'] ?? collect() as $category) {
            $flat[] = $this->entry($category['category'].' (Expenses)', $category['total'], 'Prepaid Expenses');
        }

        return $flat;
    }

    private function flatLiabilities(array $d, bool $hasAccountingModule): array
    {
        $flat = $this->flattenLedgerGroups($d['liabilityGroups']);

        if ($hasAccountingModule) {
            return $flat;
        }

        if ($d['accountsPayable'] > 0) {
            $flat[] = $this->entry('Accounts Payable', $d['accountsPayable'], 'Current Liabilities');
        }

        foreach ($d['expensesByBalanceSheetType']['liability'] ?? collect() as $category) {
            $flat[] = $this->entry($category['category'].' (Expenses)', $category['total'], 'Accrued Expenses');
        }

        return $flat;
    }

    private function flatEquity(array $d, bool $hasAccountingModule, float $retainedEarnings): array
    {
        $flat = $this->flattenLedgerGroups($d['equityGroups']);

        if ($hasAccountingModule) {
            if (abs($retainedEarnings) >= 0.01) {
                $flat[] = $this->entry('Retained Earnings', $retainedEarnings, 'Retained Earnings');
            }

            return $flat;
        }

        if ($d['capitalAmounts'] > 0) {
            $flat[] = $this->entry('Capital Investments', $d['capitalAmounts'], 'Owner Equity');
        }

        if (abs($retainedEarnings) >= 0.01) {
            $flat[] = $this->entry('Retained Earnings', $retainedEarnings, 'Owner Equity');
        }

        foreach ($d['expensesByBalanceSheetType']['equity'] ?? collect() as $category) {
            $flat[] = $this->entry($category['category'].' (Expenses)', $category['total'], 'Owner Equity');
        }

        return $flat;
    }

    private function flattenLedgerGroups(iterable $groups): array
    {
        $flat = [];

        foreach ($groups as $group) {
            foreach ($group['accounts'] as $item) {
                $flat[] = $this->entry(
                    $item['account']->name,
                    (float) $item['balance'],
                    $group['name'],
                    $item['account'],
                );
            }
        }

        return $flat;
    }

    private function entry(string $name, float $amount, string $group, ?object $account = null): array
    {
        return [
            'account' => $account,
            'name' => $name,
            'amount' => round($amount, 2),
            'group' => $group,
        ];
    }
}
