<?php

namespace App\Modules\Reports\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Reports\Requests\ProfitReportFilterRequest;
use App\Modules\Sales\Services\ProfitCalculationService;
use App\Modules\Settings\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Schema;

class ProfitReportController extends Controller
{
    public function __construct(
        protected ProfitCalculationService $profitCalculationService
    ) {}

    /**
     * Display the Profit Report page (Today's Profit Dashboard).
     */
    public function index(ProfitReportFilterRequest $request)
    {
        $filters = $request->validated();
        [$dateFrom, $dateTo, $period] = $this->profitCalculationService->resolveDateRange($filters);
        $pinVerified = $this->resolveDashboardPinVerification($request);

        $report = $this->profitCalculationService->generateProfitReport($filters, 10, 10, 1);

        $warehouses = Schema::hasTable('warehouses') ? Warehouse::select('id', 'name')->where('is_active', true)->orderBy('name')->get() : collect();
        $salespersons = Schema::hasTable('users') ? User::select('id', 'name')->orderBy('name')->get() : collect();

        return view('reports.todays-profit', compact(
            'report',
            'pinVerified',
            'warehouses',
            'salespersons',
            'period',
            'dateFrom',
            'dateTo'
        ));
    }

    /**
     * Return AJAX data for profit report.
     */
    public function data(ProfitReportFilterRequest $request)
    {
        $filters = $request->validated();
        $perPage = min(max((int) $request->get('per_page', 10), 1), 100);
        $returnPerPage = min(max((int) $request->get('return_per_page', 10), 1), 100);
        $returnPage = max((int) $request->get('return_page', 1), 1);

        $report = $this->profitCalculationService->generateProfitReport($filters, $perPage, $returnPerPage, $returnPage);
        $pinVerified = $this->resolveDashboardPinVerification($request);

        return response()->json([
            'success' => true,
            'data' => $report->toArray(),
            'pin_verified' => $pinVerified,
        ]);
    }

    /**
     * Export Profit Report as PDF.
     */
    public function exportPdf(ProfitReportFilterRequest $request)
    {
        $filters = $request->validated();

        // Retrieve full dataset for export (no pagination limit)
        $report = $this->profitCalculationService->generateProfitReport($filters, 5000);
        $pinVerified = $this->resolveDashboardPinVerification($request);

        $pdf = Pdf::loadView('reports.pdf.profit-pdf', compact('report', 'pinVerified'))
            ->setPaper('a4', 'landscape');

        $filename = 'Profit_Report_'.Carbon::now()->format('Ymd_His').'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Export Profit Report as CSV.
     */
    public function exportCsv(ProfitReportFilterRequest $request)
    {
        $filters = $request->validated();
        $report = $this->profitCalculationService->generateProfitReport($filters, 10000);
        $pinVerified = $this->resolveDashboardPinVerification($request);

        $filename = 'Profit_Report_'.Carbon::now()->format('Ymd_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($report, $pinVerified) {
            $handle = fopen('php://output', 'w');

            // BOM for UTF-8 Excel support
            fwrite($handle, "\xEF\xBB\xBF");

            // Write Header Summary
            fputcsv($handle, ['--- PROFIT REPORT SUMMARY ---']);
            fputcsv($handle, ['Gross Sales', 'Sales Returns', 'Net Sales', 'Gross COGS', 'COGS Reversed', 'Net COGS', 'Gross Profit', 'Payment Differences', 'Operating Expenses', 'Total Discount', 'Coupon Discount', 'Round Off', 'Net Profit', 'Total Orders', 'Items Sold']);

            $s = $report->summary;
            fputcsv($handle, [
                $pinVerified ? number_format($s->grossSales ?? $s->totalSales, 2) : '***',
                $pinVerified ? number_format($s->salesReturns ?? 0, 2) : '***',
                $pinVerified ? number_format($s->netSales ?? $s->totalSales, 2) : '***',
                $pinVerified ? number_format($s->grossCost ?? $s->totalCost, 2) : '***',
                $pinVerified ? number_format($s->cogsReversed ?? 0, 2) : '***',
                $pinVerified ? number_format($s->netCost ?? $s->totalCost, 2) : '***',
                $pinVerified ? number_format($s->grossProfit, 2) : '***',
                $pinVerified ? number_format((float) ($s->paymentDifferences ?? 0), 2) : '***',
                $pinVerified ? number_format((float) ($s->operatingExpenses ?? 0), 2) : '***',
                $pinVerified ? number_format($s->totalDiscount, 2) : '***',
                $pinVerified ? number_format($s->couponDiscount, 2) : '***',
                $pinVerified ? number_format($s->roundOff, 2) : '***',
                $pinVerified ? number_format($s->netProfit, 2) : '***',
                $s->totalOrders,
                $s->soldQuantity,
            ]);

            fputcsv($handle, []);
            fputcsv($handle, ['--- RETURNS & REFUNDS SUMMARY ---']);
            fputcsv($handle, ['Sales Returns', 'Return Qty', 'COGS Reversed', 'Refunded Paid', 'Store Credit', 'Return Profit Impact']);
            fputcsv($handle, [
                $pinVerified ? number_format($s->salesReturns ?? 0, 2) : '***',
                $s->returnQuantity ?? 0,
                $pinVerified ? number_format($s->cogsReversed ?? 0, 2) : '***',
                $pinVerified ? number_format($s->refundedPaid ?? 0, 2) : '***',
                $pinVerified ? number_format($s->storeCredit ?? 0, 2) : '***',
                $pinVerified ? number_format($s->returnProfitImpact ?? 0, 2) : '***',
            ]);

            fputcsv($handle, []);
            fputcsv($handle, ['--- DETAILED PROFIT TABLE ---']);
            fputcsv($handle, [
                'Order No',
                'Product',
                'Quantity',
                'Unit Cost',
                'P.Item Disc',
                'P.Ord Disc',
                'Unit Price',
                'Item Discount',
                'Order Discount',
                'Net Sales',
                'Total Cost',
                'Profit',
                'Profit Margin %',
                'Customer',
                'Salesperson',
                'Payment Method',
                'Warehouse',
            ]);

            foreach ($report->items as $item) {
                fputcsv($handle, [
                    $item->orderNumber,
                    $item->productName,
                    $item->quantity,
                    $pinVerified ? number_format($item->unitCost, 2) : '***',
                    $pinVerified ? number_format($item->purItemDiscount, 2) : '***',
                    $pinVerified ? number_format($item->purOrderDiscount, 2) : '***',
                    $pinVerified ? number_format($item->unitPrice, 2) : '***',
                    $pinVerified ? number_format($item->itemDiscount, 2) : '***',
                    $pinVerified ? number_format($item->orderDiscount, 2) : '***',
                    $pinVerified ? number_format($item->netSales, 2) : '***',
                    $pinVerified ? number_format($item->totalCost, 2) : '***',
                    $pinVerified ? number_format($item->profit, 2) : '***',
                    $pinVerified ? number_format($item->profitMargin, 2).'%' : '***',
                    $item->customerName,
                    $item->salespersonName,
                    $item->paymentMethod,
                    $item->warehouseName,
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['--- RETURN & REFUND BREAKDOWN TABLE ---']);
            fputcsv($handle, [
                'Return No',
                'Invoice No',
                'Customer',
                'Product',
                'Return Qty',
                'Original Price',
                'Return Discount',
                'Net Return',
                'COGS Reversed',
                'Profit Impact',
                'Settlement Method',
                'Status',
                'Return Date',
                'Warehouse',
            ]);

            foreach ($report->returnItems ?? [] as $rItem) {
                fputcsv($handle, [
                    $rItem->returnNumber,
                    $rItem->orderNumber,
                    $rItem->customerName,
                    $rItem->productName,
                    $rItem->returnQuantity,
                    $pinVerified ? number_format($rItem->unitPrice, 2) : '***',
                    $pinVerified ? number_format($rItem->itemDiscount, 2) : '***',
                    $pinVerified ? number_format($rItem->netReturn, 2) : '***',
                    $pinVerified ? number_format($rItem->cogsReversed, 2) : '***',
                    $pinVerified ? number_format($rItem->profitImpact, 2) : '***',
                    $rItem->settlementMethod,
                    $rItem->status,
                    $rItem->returnDate,
                    $rItem->warehouseName,
                ]);
            }

            fclose($handle);
        };

        return Response::stream($callback, 200, $headers);
    }

    /**
     * Resolve Manager PIN verification status for financial amounts.
     */
    protected function resolveDashboardPinVerification(Request $request): bool
    {
        if ($request->attributes->has('todays_profit_pin_verified')) {
            return (bool) $request->attributes->get('todays_profit_pin_verified');
        }

        $timeoutSeconds = (int) Setting::getValue('manager_pin_lock_timeout', 15);

        if ($timeoutSeconds === -2) {
            $request->attributes->set('todays_profit_pin_verified', true);

            return true;
        }

        if (! $request->hasSession() || ! $request->session()->get('dashboard_pin_verified', false)) {
            $request->attributes->set('todays_profit_pin_verified', false);

            return false;
        }

        if ($timeoutSeconds <= 0) {
            $request->attributes->set('todays_profit_pin_verified', true);

            return true;
        }

        $verifiedAt = $request->session()->get('dashboard_pin_verified_at');
        if (! $verifiedAt) {
            $request->session()->put('dashboard_pin_verified_at', now());
            $request->attributes->set('todays_profit_pin_verified', true);

            return true;
        }

        if (! $verifiedAt instanceof Carbon) {
            $verifiedAt = Carbon::parse($verifiedAt);
        }

        if (abs(now()->diffInSeconds($verifiedAt)) >= $timeoutSeconds) {
            $request->session()->forget(['dashboard_pin_verified', 'dashboard_pin_verified_at']);
            $request->attributes->set('todays_profit_pin_verified', false);

            return false;
        }

        $request->attributes->set('todays_profit_pin_verified', true);

        return true;
    }
}
