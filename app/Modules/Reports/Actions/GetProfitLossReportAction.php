<?php

declare(strict_types=1);

namespace App\Modules\Reports\Actions;

use App\Modules\Accounting\Models\Expense;
use App\Modules\Sales\Models\SalesOrder;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\Request;

class GetProfitLossReportAction extends Action
{
    public function run(Request $request): array
    {
        $startDate = $request->get('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->get('end_date', now()->endOfMonth()->toDateString());

        $totalSales = (float) SalesOrder::whereBetween('order_date', [$startDate, $endDate])
            ->where('status', 'completed')
            ->sum('total_amount');

        $totalExpenses = (float) Expense::whereBetween('expense_date', [$startDate, $endDate])
            ->sum('amount');

        $grossProfit = $totalSales; // Standard gross revenue
        $netProfit = $grossProfit - $totalExpenses;

        return [
            'total_sales' => $totalSales,
            'total_expenses' => $totalExpenses,
            'gross_profit' => $grossProfit,
            'net_profit' => $netProfit,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ];
    }

    public function rules(): array
    {
        return [
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
        ];
    }

    public function htmlResponse($data = null)
    {
        return view('reports::profit_loss', $data);
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json($data);
    }
}
