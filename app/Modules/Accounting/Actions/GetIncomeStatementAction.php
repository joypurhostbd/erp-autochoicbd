<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Actions;

use App\Models\Setting;
use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Dtos\IncomeStatementQueryDto;
use App\Modules\Accounting\Models\Expense;
use App\Ship\Abstracts\Actions\Action;

class GetIncomeStatementAction extends Action
{
    public function __construct(
        protected AccountingRepositoryInterface $accountingRepository,
    ) {}

    public function run(IncomeStatementQueryDto $dto, bool $hasAccountingModule = true): array
    {
        $raw = $this->accountingRepository->getIncomeStatementData($dto, $hasAccountingModule);

        $currency = Setting::getValue('currency', 'BDT');
        $allTxTotals = $raw['allTxTotals'];

        // 1. Calculate Revenue from Ledger Accounts
        $revenue = $raw['revenueAccounts']->map(function ($account) use ($allTxTotals) {
            $accountTx = $allTxTotals->get($account->id, collect());
            $creditTotal = (float) ($accountTx->firstWhere('entry_type', 'credit')?->total ?? 0);
            $debitTotal = (float) ($accountTx->firstWhere('entry_type', 'debit')?->total ?? 0);
            $amount = max(0.0, $creditTotal - $debitTotal);

            return [
                'account' => $account,
                'account_group' => $account->accountGroup,
                'amount' => round($amount, 2),
            ];
        })->filter(fn ($item) => $item['amount'] > 0);

        $revenueByGroup = $revenue->groupBy(function ($item) {
            return $item['account_group'] ? $item['account_group']->name : 'Other Income';
        })->map(function ($group) {
            return [
                'name' => $group->first()['account_group'] ? $group->first()['account_group']->name : 'Other Income',
                'accounts' => $group->values(),
                'total' => round((float) $group->sum('amount'), 2),
            ];
        });

        $revenueFromLedger = round((float) $revenue->sum('amount'), 2);

        // 2. Calculate COGS from Ledger Accounts
        $cogs = $raw['cogsAccounts']->map(function ($account) use ($allTxTotals) {
            $accountTx = $allTxTotals->get($account->id, collect());
            $debitTotal = (float) ($accountTx->firstWhere('entry_type', 'debit')?->total ?? 0);
            $creditTotal = (float) ($accountTx->firstWhere('entry_type', 'credit')?->total ?? 0);
            $amount = max(0.0, $debitTotal - $creditTotal);

            return [
                'account' => $account,
                'account_group' => $account->accountGroup,
                'amount' => round($amount, 2),
            ];
        })->filter(fn ($item) => $item['amount'] > 0);

        $cogsByGroup = $cogs->groupBy(function ($item) {
            return $item['account_group'] ? $item['account_group']->name : 'Cost of Goods Sold';
        })->map(function ($group) {
            return [
                'name' => $group->first()['account_group'] ? $group->first()['account_group']->name : 'Cost of Goods Sold',
                'accounts' => $group->values(),
                'total' => round((float) $group->sum('amount'), 2),
            ];
        });

        $cogsFromLedger = round((float) $cogs->sum('amount'), 2);

        // 3. Operating Expenses (Excludes COGS)
        $expenses = $raw['expenseAccounts']->map(function ($account) use ($allTxTotals) {
            $accountTx = $allTxTotals->get($account->id, collect());
            $debitTotal = (float) ($accountTx->firstWhere('entry_type', 'debit')?->total ?? 0);
            $creditTotal = (float) ($accountTx->firstWhere('entry_type', 'credit')?->total ?? 0);
            $amount = max(0.0, $debitTotal - $creditTotal);

            return [
                'account' => $account,
                'account_group' => $account->accountGroup,
                'amount' => round($amount, 2),
            ];
        })->filter(fn ($item) => $item['amount'] > 0);

        $expensesByGroup = $expenses->groupBy(function ($item) {
            return $item['account_group'] ? $item['account_group']->name : 'Other Expenses';
        })->map(function ($group) {
            return [
                'name' => $group->first()['account_group'] ? $group->first()['account_group']->name : 'Other Expenses',
                'accounts' => $group->values(),
                'total' => round((float) $group->sum('amount'), 2),
            ];
        });

        $totalExpenses = round((float) $expenses->sum('amount'), 2);

        // Fallback for non-accounting / simple mode where transactions are not posted to ledger
        if (! $hasAccountingModule || ($totalExpenses == 0 && class_exists(Expense::class))) {
            $directExpenses = Expense::whereBetween('expense_date', [$raw['dateFrom'], $raw['dateTo']])
                ->where('payment_status', '!=', 'cancelled')
                ->sum('amount');
            if ($directExpenses > 0) {
                $totalExpenses = round((float) $directExpenses, 2);
            }
        }

        // Auxiliary sales & purchase data
        $salesRevenue = $raw['salesRevenue'];
        $salesRevenueCollected = $raw['salesRevenueCollected'];
        $posSales = $raw['posSales'];
        $salesByType = $raw['salesByType'];
        $purchaseCosts = $raw['purchaseCosts'];
        $salesCogs = $raw['salesCogs'];
        $totalCapital = $raw['totalCapital'];

        if ($hasAccountingModule) {
            // Authoritative: Revenue and COGS are derived directly from the Ledger
            $totalRevenue = round($revenueFromLedger, 2);
            $totalCogs = round($cogsFromLedger, 2);
        } else {
            // Fallback for non-accounting / simple cash register mode:
            $totalRevenue = round($salesRevenue, 2);
            // Non-accounting COGS: use sold product cost if available, otherwise purchase cost (no double-counting)
            $totalCogs = round($salesCogs > 0 ? $salesCogs : $purchaseCosts, 2);
        }

        $grossProfit = round($totalRevenue - $totalCogs, 2);
        $grossProfitMargin = $totalRevenue > 0
            ? round(($grossProfit / $totalRevenue) * 100, 2)
            : 0.0;

        $netProfit = round($grossProfit - $totalExpenses, 2);
        $netProfitMargin = $totalRevenue > 0
            ? round(($netProfit / $totalRevenue) * 100, 2)
            : 0.0;

        return [
            'revenue' => $revenue,
            'revenueByGroup' => $revenueByGroup,
            'revenueFromLedger' => $revenueFromLedger,
            'cogs' => $cogs,
            'cogsByGroup' => $cogsByGroup,
            'cogsFromLedger' => $cogsFromLedger,
            'expenses' => $expenses,
            'expensesByGroup' => $expensesByGroup,
            'totalExpenses' => $totalExpenses,
            'salesRevenue' => $salesRevenue,
            'salesRevenueCollected' => $salesRevenueCollected,
            'salesCogs' => $salesCogs,
            'salesByType' => $salesByType,
            'posSales' => $posSales,
            'purchaseCosts' => $purchaseCosts,
            'totalCapital' => $totalCapital,
            'totalRevenue' => $totalRevenue,
            'totalCogs' => $totalCogs,
            'grossProfit' => $grossProfit,
            'grossProfitMargin' => $grossProfitMargin,
            'netProfit' => $netProfit,
            'netProfitMargin' => $netProfitMargin,
            'hasAccountingModule' => $hasAccountingModule,
            'currency' => $currency,
            'dateFrom' => $raw['dateFrom'],
            'dateTo' => $raw['dateTo'],
        ];
    }
}
