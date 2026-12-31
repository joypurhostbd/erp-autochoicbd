<?php

declare(strict_types=1);

namespace App\Modules\Accounting\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Actions\GetBalanceSheetAction;
use App\Modules\Accounting\Actions\GetCashFlowAction;
use App\Modules\Accounting\Actions\GetIncomeStatementAction;
use App\Modules\Accounting\Actions\GetLedgerStatementAction;
use App\Modules\Accounting\Actions\GetOutstandingReportAction;
use App\Modules\Accounting\Actions\GetTrialBalanceAction;
use App\Modules\Accounting\Models\LedgerAccount;
use App\Modules\Accounting\Models\Voucher;
use App\Modules\Accounting\Requests\BalanceSheetRequest;
use App\Modules\Accounting\Requests\CashFlowRequest;
use App\Modules\Accounting\Requests\IncomeStatementRequest;
use App\Modules\Accounting\Requests\LedgerStatementRequest;
use App\Modules\Accounting\Requests\OutstandingReportRequest;
use App\Modules\Accounting\Requests\TrialBalanceRequest;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountingReportController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        if ($user && ! Gate::allows('viewAny', LedgerAccount::class) && ! Gate::allows('viewAny', Voucher::class) && ! $user->can('accounting.view') && ! $user->can('accounting.reports.view')) {
            abort(403, 'Unauthorized access to accounting reports.');
        }

        return view('accounting.reports.index');
    }

    private function moduleAccess(): array
    {
        $tenant = function_exists('tenant') ? tenant() : null;
        $hasAccountsModule = $tenant ? $tenant->hasModule('accounts') : true;
        $hasAccountingModule = $tenant ? $tenant->hasModule('accounting') : true;

        if (! $hasAccountsModule && ! $hasAccountingModule) {
            abort(403, 'You do not have permission to view this report. This feature requires either the Accounts or Accounting module.');
        }

        return [$hasAccountsModule, $hasAccountingModule];
    }

    public function ledgerStatement(LedgerStatementRequest $request, GetLedgerStatementAction $action): View|JsonResponse
    {
        $dto = $request->toDto();
        $data = $action->run($dto);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => [
                    'account' => $data['ledgerAccount'],
                    'opening_balance' => $data['openingBalance'],
                    'closing_balance' => $data['closingBalance'],
                    'transactions' => $data['transactions'],
                    'date_from' => $data['date_from'],
                    'date_to' => $data['date_to'],
                ],
            ]);
        }

        return view('accounting.reports.ledger-statement', $data);
    }

    public function exportLedgerStatementPdf(LedgerStatementRequest $request, GetLedgerStatementAction $action)
    {
        $dto = $request->toDto();
        $data = $action->run($dto);

        $pdf = Pdf::loadView('accounting.reports.ledger-statement-export', $data)
            ->setPaper('a4', 'landscape');

        $accountName = $data['ledgerAccount'] ? str_replace(' ', '_', strtolower($data['ledgerAccount']->name)) : 'all_accounts';

        return $pdf->download("ledger-statement-{$accountName}-{$data['date_from']}-to-{$data['date_to']}.pdf");
    }

    public function exportLedgerStatementCsv(LedgerStatementRequest $request, GetLedgerStatementAction $action): StreamedResponse
    {
        $dto = $request->toDto();
        $data = $action->run($dto);

        $accountName = $data['ledgerAccount'] ? str_replace(' ', '_', strtolower($data['ledgerAccount']->name)) : 'all_accounts';
        $fileName = "ledger-statement-{$accountName}-{$data['date_from']}-to-{$data['date_to']}.csv";

        return response()->streamDownload(function () use ($data) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Ledger Statement Report']);
            fputcsv($handle, ['Account', $data['ledgerAccount'] ? ($data['ledgerAccount']->name.' ('.($data['ledgerAccount']->code ?? 'N/A').')') : 'N/A']);
            fputcsv($handle, ['Period', $data['date_from'].' to '.$data['date_to']]);
            fputcsv($handle, ['Opening Balance', number_format($data['openingBalance'], 2, '.', '')]);
            fputcsv($handle, ['Total Debits', number_format($data['totalDebits'] ?? 0, 2, '.', '')]);
            fputcsv($handle, ['Total Credits', number_format($data['totalCredits'] ?? 0, 2, '.', '')]);
            fputcsv($handle, ['Closing Balance', number_format($data['closingBalance'], 2, '.', '')]);
            fputcsv($handle, []);
            fputcsv($handle, ['Date', 'Voucher #', 'Narration', 'Debit', 'Credit', 'Running Balance']);

            foreach ($data['transactions'] as $tx) {
                fputcsv($handle, [
                    $tx->transaction_date ? Carbon::parse($tx->transaction_date)->format('Y-m-d') : '',
                    $tx->voucher?->voucher_number ?? 'N/A',
                    $tx->narration ?? '',
                    $tx->entry_type === 'debit' ? number_format((float) $tx->amount, 2, '.', '') : '0.00',
                    $tx->entry_type === 'credit' ? number_format((float) $tx->amount, 2, '.', '') : '0.00',
                    number_format((float) ($tx->running_balance ?? 0), 2, '.', ''),
                ]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    public function trialBalance(TrialBalanceRequest $request, GetTrialBalanceAction $action): View|JsonResponse
    {
        $dto = $request->toDto();
        $data = $action->run($dto);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $data,
            ]);
        }

        return view('accounting.reports.trial-balance', $data);
    }

    public function exportTrialBalancePdf(TrialBalanceRequest $request, GetTrialBalanceAction $action)
    {
        $dto = $request->toDto();
        $data = $action->run($dto);

        $pdf = Pdf::loadView('accounting.reports.trial-balance-export', $data)
            ->setPaper('a4', 'portrait');

        return $pdf->download("trial-balance-as-of-{$data['date']}.pdf");
    }

    public function exportTrialBalanceCsv(TrialBalanceRequest $request, GetTrialBalanceAction $action): StreamedResponse
    {
        $dto = $request->toDto();
        $data = $action->run($dto);
        $fileName = "trial-balance-as-of-{$data['date']}.csv";

        return response()->streamDownload(function () use ($data) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Trial Balance Report']);
            fputcsv($handle, ['As of Date', $data['date']]);
            fputcsv($handle, ['Total Debit', number_format($data['totalDebit'], 2, '.', '')]);
            fputcsv($handle, ['Total Credit', number_format($data['totalCredit'], 2, '.', '')]);
            fputcsv($handle, ['Status', $data['difference'] < 0.01 ? 'BALANCED' : 'UNBALANCED ('.number_format($data['difference'], 2, '.', '').')']);
            fputcsv($handle, []);
            fputcsv($handle, ['Account Code', 'Account Name', 'Group', 'Debit Amount', 'Credit Amount']);

            foreach ($data['accounts'] as $item) {
                fputcsv($handle, [
                    $item['account']->code ?? '',
                    $item['account']->name,
                    $item['account_group_name'] ?? ucfirst($item['type'] ?? ''),
                    number_format((float) $item['debit'], 2, '.', ''),
                    number_format((float) $item['credit'], 2, '.', ''),
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['TOTALS', '', '', number_format($data['totalDebit'], 2, '.', ''), number_format($data['totalCredit'], 2, '.', '')]);

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    public function incomeStatement(IncomeStatementRequest $request, GetIncomeStatementAction $action): View|JsonResponse|StreamedResponse
    {
        [$hasAccountsModule, $hasAccountingModule] = $this->moduleAccess();

        $dto = $request->toDto();
        $data = $action->run($dto, $hasAccountingModule);

        if ($request->wantsJson() || $request->input('format') === 'json') {
            return response()->json([
                'success' => true,
                'data' => $data,
            ]);
        }

        if ($request->input('format') === 'csv') {
            $fileName = 'income-statement-'.$data['dateFrom'].'-to-'.$data['dateTo'].'.csv';

            return response()->streamDownload(function () use ($data) {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, ['Income Statement (Profit & Loss)']);
                fputcsv($handle, ['Period', $data['dateFrom'].' to '.$data['dateTo']]);
                fputcsv($handle, []);
                fputcsv($handle, ['Category', 'Account / Item', 'Code', 'Amount ('.($data['currency'] ?? 'BDT').')']);

                // Revenue
                fputcsv($handle, ['--- REVENUE ---', '', '', '']);
                foreach ($data['revenue'] as $item) {
                    fputcsv($handle, [
                        'Revenue (Ledger)',
                        $item['account']->name,
                        $item['account']->code ?? '',
                        number_format($item['amount'], 2, '.', ''),
                    ]);
                }
                if ($data['salesRevenue'] > 0) {
                    fputcsv($handle, ['Sales Orders (Direct)', 'Sales Revenue', '', number_format($data['salesRevenue'], 2, '.', '')]);
                }
                fputcsv($handle, ['Total Revenue', '', '', number_format($data['totalRevenue'], 2, '.', '')]);
                fputcsv($handle, []);

                // COGS
                fputcsv($handle, ['--- COST OF GOODS SOLD (COGS) ---', '', '', '']);
                foreach ($data['cogs'] as $item) {
                    fputcsv($handle, [
                        'COGS (Ledger)',
                        $item['account']->name,
                        $item['account']->code ?? '',
                        number_format($item['amount'], 2, '.', ''),
                    ]);
                }
                if ($data['purchaseCosts'] > 0) {
                    fputcsv($handle, ['Purchase Orders (Direct)', 'Purchase Costs', '', number_format($data['purchaseCosts'], 2, '.', '')]);
                }
                if ($data['salesCogs'] > 0) {
                    fputcsv($handle, ['Sales COGS (Direct)', 'Product Cost', '', number_format($data['salesCogs'], 2, '.', '')]);
                }
                fputcsv($handle, ['Total COGS', '', '', number_format($data['totalCogs'], 2, '.', '')]);
                fputcsv($handle, []);

                // Gross Profit
                fputcsv($handle, ['GROSS PROFIT', '', '', number_format($data['grossProfit'], 2, '.', '')]);
                fputcsv($handle, ['Gross Profit Margin', '', '', number_format($data['grossProfitMargin'], 2, '.', '').'%']);
                fputcsv($handle, []);

                // Operating Expenses
                fputcsv($handle, ['--- OPERATING EXPENSES ---', '', '', '']);
                foreach ($data['expenses'] as $item) {
                    fputcsv($handle, [
                        'Operating Expense',
                        $item['account']->name,
                        $item['account']->code ?? '',
                        number_format($item['amount'], 2, '.', ''),
                    ]);
                }
                fputcsv($handle, ['Total Operating Expenses', '', '', number_format($data['totalExpenses'], 2, '.', '')]);
                fputcsv($handle, []);

                // Net Profit
                fputcsv($handle, ['NET PROFIT / LOSS', '', '', number_format($data['netProfit'], 2, '.', '')]);
                fputcsv($handle, ['Net Profit Margin', '', '', number_format($data['netProfitMargin'], 2, '.', '').'%']);

                fclose($handle);
            }, $fileName, [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
            ]);
        }

        return view('accounting.reports.income-statement', $data);
    }

    public function exportIncomeStatementPdf(IncomeStatementRequest $request, GetIncomeStatementAction $action)
    {
        [, $hasAccountingModule] = $this->moduleAccess();

        $dto = $request->toDto();
        $data = $action->run($dto, $hasAccountingModule);

        $pdf = Pdf::loadView('accounting.reports.income-statement-export', $data)
            ->setPaper('a4', 'portrait');

        return $pdf->download("income-statement-{$data['dateFrom']}-to-{$data['dateTo']}.pdf");
    }

    public function balanceSheet(BalanceSheetRequest $request, GetBalanceSheetAction $action): View|JsonResponse
    {
        [$hasAccountsModule, $hasAccountingModule] = $this->moduleAccess();

        $dto = $request->toDto();
        $data = $action->run($dto, $hasAccountsModule, $hasAccountingModule);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $data,
            ]);
        }

        return view('accounting.reports.balance-sheet', $data);
    }

    public function exportBalanceSheetPdf(BalanceSheetRequest $request, GetBalanceSheetAction $action)
    {
        [$hasAccountsModule, $hasAccountingModule] = $this->moduleAccess();

        $dto = $request->toDto();
        $data = $action->run($dto, $hasAccountsModule, $hasAccountingModule);

        $pdf = Pdf::loadView('accounting.reports.balance-sheet-export', $data)
            ->setPaper('a4', 'portrait');

        return $pdf->download("balance-sheet-as-of-{$data['date']}.pdf");
    }

    public function exportBalanceSheetCsv(BalanceSheetRequest $request, GetBalanceSheetAction $action): StreamedResponse
    {
        [$hasAccountsModule, $hasAccountingModule] = $this->moduleAccess();

        $dto = $request->toDto();
        $data = $action->run($dto, $hasAccountsModule, $hasAccountingModule);
        $fileName = "balance-sheet-as-of-{$data['date']}.csv";

        return response()->streamDownload(function () use ($data) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Balance Sheet Report']);
            fputcsv($handle, ['As of Date', $data['date']]);
            fputcsv($handle, ['Currency', $data['currency'] ?? 'BDT']);
            fputcsv($handle, ['Total Assets', number_format($data['totalAssets'], 2, '.', '')]);
            fputcsv($handle, ['Total Liabilities', number_format($data['totalLiabilities'], 2, '.', '')]);
            fputcsv($handle, ['Total Equity', number_format($data['totalEquity'], 2, '.', '')]);
            fputcsv($handle, ['Total Liabilities + Equity', number_format($data['totalLiabilitiesAndEquity'], 2, '.', '')]);
            fputcsv($handle, ['Equation Status', $data['isBalanced'] ? 'BALANCED' : 'UNBALANCED ('.number_format($data['difference'], 2, '.', '').')']);
            fputcsv($handle, []);
            fputcsv($handle, ['Section', 'Classification', 'Account', 'Amount']);

            foreach ($data['assets'] as $asset) {
                fputcsv($handle, ['Assets', $asset['group'], $asset['name'], number_format($asset['amount'], 2, '.', '')]);
            }
            foreach ($data['liabilities'] as $liability) {
                fputcsv($handle, ['Liabilities', $liability['group'], $liability['name'], number_format($liability['amount'], 2, '.', '')]);
            }
            foreach ($data['equity'] as $equity) {
                fputcsv($handle, ['Equity', $equity['group'], $equity['name'], number_format($equity['amount'], 2, '.', '')]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    public function cashFlow(CashFlowRequest $request, GetCashFlowAction $action): View|JsonResponse
    {
        $dto = $request->toDto();
        $data = $action->run($dto);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $data,
            ]);
        }

        return view('accounting.reports.cash-flow', $data);
    }

    public function exportCashFlowPdf(CashFlowRequest $request, GetCashFlowAction $action)
    {
        $dto = $request->toDto();
        $data = $action->run($dto);

        $pdf = Pdf::loadView('accounting.reports.cash-flow-export', $data)
            ->setPaper('a4', 'portrait');

        return $pdf->download("cash-flow-{$data['dateFrom']}-to-{$data['dateTo']}.pdf");
    }

    public function exportCashFlowCsv(CashFlowRequest $request, GetCashFlowAction $action): StreamedResponse
    {
        $dto = $request->toDto();
        $data = $action->run($dto);
        $fileName = "cash-flow-{$data['dateFrom']}-to-{$data['dateTo']}.csv";

        return response()->streamDownload(function () use ($data) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Cash Flow Statement']);
            fputcsv($handle, ['Period', $data['dateFrom'].' to '.$data['dateTo']]);
            fputcsv($handle, []);
            fputcsv($handle, ['Activity / Component', 'Cash Inflows', 'Cash Outflows', 'Net Amount']);
            fputcsv($handle, ['Opening Cash & Bank Balance', '', '', number_format($data['openingCash'] ?? 0, 2, '.', '')]);
            fputcsv($handle, [
                'Operating Activities',
                number_format($data['operatingActivities']['inflows'], 2, '.', ''),
                number_format($data['operatingActivities']['outflows'], 2, '.', ''),
                number_format($data['operatingActivities']['total'], 2, '.', ''),
            ]);
            fputcsv($handle, [
                'Investing Activities (Fixed Assets)',
                number_format($data['investingActivities']['inflows'], 2, '.', ''),
                number_format($data['investingActivities']['outflows'], 2, '.', ''),
                number_format($data['investingActivities']['total'], 2, '.', ''),
            ]);
            fputcsv($handle, [
                'Financing Activities (Capital/Loans)',
                number_format($data['financingActivities']['inflows'], 2, '.', ''),
                number_format($data['financingActivities']['outflows'], 2, '.', ''),
                number_format($data['financingActivities']['total'], 2, '.', ''),
            ]);
            fputcsv($handle, ['Net Cash Movement', '', '', number_format($data['netCashFlow'], 2, '.', '')]);
            fputcsv($handle, ['Closing Cash & Bank Balance', '', '', number_format($data['closingCash'] ?? ($data['openingCash'] + $data['netCashFlow']), 2, '.', '')]);
            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    public function outstanding(OutstandingReportRequest $request, GetOutstandingReportAction $action): View|JsonResponse
    {
        $dto = $request->toDto();
        $data = $action->run($dto);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $data,
            ]);
        }

        return view('accounting.reports.outstanding', $data);
    }

    public function exportOutstandingPdf(OutstandingReportRequest $request, GetOutstandingReportAction $action)
    {
        $dto = $request->toDto();
        $data = $action->run($dto);

        $pdf = Pdf::loadView('accounting.reports.outstanding-export', $data)
            ->setPaper('a4', 'landscape');

        return $pdf->download("outstanding-{$data['type']}-as-of-{$data['date']}.pdf");
    }

    public function exportOutstandingCsv(OutstandingReportRequest $request, GetOutstandingReportAction $action): StreamedResponse
    {
        $dto = $request->toDto();
        $data = $action->run($dto);
        $fileName = "outstanding-{$data['type']}-as-of-{$data['date']}.csv";

        return response()->streamDownload(function () use ($data) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Outstanding '.ucfirst($data['type']).' Report']);
            fputcsv($handle, ['As of Date', $data['date']]);
            fputcsv($handle, ['Total Outstanding', number_format($data['summary']['total_outstanding'] ?? 0, 2, '.', '')]);
            fputcsv($handle, ['Current (0-30d)', number_format($data['summary']['total_current'] ?? 0, 2, '.', '')]);
            fputcsv($handle, ['Overdue (31-90d)', number_format($data['summary']['total_30_90'] ?? 0, 2, '.', '')]);
            fputcsv($handle, ['Critical (>90d)', number_format($data['summary']['total_over90'] ?? 0, 2, '.', '')]);
            fputcsv($handle, []);
            fputcsv($handle, ['Entity Name', 'Code', 'Account', 'Total Outstanding', '0-30 Days', '31-60 Days', '61-90 Days', '91-120 Days', 'Over 120 Days']);

            foreach ($data['subLedgers'] as $item) {
                fputcsv($handle, [
                    $item->name,
                    $item->code ?? '',
                    $item->account_name ?? '',
                    number_format((float) $item->current_balance, 2, '.', ''),
                    number_format((float) ($item->ageing['current'] ?? 0), 2, '.', ''),
                    number_format((float) ($item->ageing['days30'] ?? 0), 2, '.', ''),
                    number_format((float) ($item->ageing['days60'] ?? 0), 2, '.', ''),
                    number_format((float) ($item->ageing['days90'] ?? 0), 2, '.', ''),
                    number_format((float) ($item->ageing['over90'] ?? 0), 2, '.', ''),
                ]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }
}
