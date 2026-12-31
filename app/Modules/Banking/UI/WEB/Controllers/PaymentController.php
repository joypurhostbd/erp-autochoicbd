<?php

declare(strict_types=1);

namespace App\Modules\Banking\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Banking\Actions\GetPaymentTransactionDetailAction;
use App\Modules\Banking\Actions\ListPaymentTransactionsAction;
use App\Modules\Banking\Dtos\PaymentFilterDto;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    /**
     * Display unified payment transactions list with statistics and filters.
     */
    public function index(Request $request, ListPaymentTransactionsAction $action)
    {
        $dto = PaymentFilterDto::fromRequest($request);
        $data = $action->run($dto);

        return view('payments.index', $data);
    }

    /**
     * Display specific payment transaction details (Customer or Supplier).
     */
    public function show(string|int $id, GetPaymentTransactionDetailAction $action)
    {
        $data = $action->run($id);

        return view('payments.show', $data);
    }

    /**
     * Display printable receipt / voucher for payment transaction.
     */
    public function receipt(string|int $id, GetPaymentTransactionDetailAction $action)
    {
        $data = $action->run($id);

        return view('payments.receipt', $data);
    }

    /**
     * Export filtered payment transactions to CSV.
     */
    public function export(Request $request, ListPaymentTransactionsAction $action): StreamedResponse
    {
        // Uncap pagination for export
        $request->merge(['per_page' => 5000]);
        $dto = PaymentFilterDto::fromRequest($request);
        $data = $action->run($dto);
        $transactions = $data['transactions'];

        $filename = 'payment_transactions_'.date('Y-m-d_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($transactions) {
            $handle = fopen('php://output', 'w');
            // Write UTF-8 BOM for Excel compatibility
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($handle, [
                'Payment #',
                'Type',
                'Direction',
                'Party Type',
                'Party Name',
                'Party Phone',
                'Order / PO #',
                'Payment Method',
                'Amount (BDT)',
                'Transaction / Ref ID',
                'Status',
                'Paid At / Date',
                'Notes',
            ]);

            foreach ($transactions as $t) {
                fputcsv($handle, [
                    $t->paymentNumber,
                    ucfirst($t->type),
                    ucfirst($t->direction),
                    $t->partyType,
                    $t->partyName,
                    $t->partyPhone ?? '',
                    $t->orderNumber ?? 'N/A',
                    $t->paymentMethodLabel,
                    number_format($t->amount, 2, '.', ''),
                    $t->transactionId ?? $t->referenceNumber ?? '',
                    $t->statusLabel,
                    $t->paidAt ? $t->paidAt->format('Y-m-d H:i:s') : '',
                    $t->notes ?? '',
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }
}
