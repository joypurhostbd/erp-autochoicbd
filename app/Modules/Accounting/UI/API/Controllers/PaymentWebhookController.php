<?php

declare(strict_types=1);

namespace App\Modules\Accounting\UI\API\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Actions\ProcessCentralPaymentWebhookAction;
use App\Modules\Accounting\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentWebhookController extends Controller
{
    /**
     * Unified payment gateway webhook endpoint (bKash, PipraPay, UddoktaPay).
     */
    public function handle(Request $request, string $gateway, ProcessCentralPaymentWebhookAction $action): JsonResponse
    {
        Log::info("PaymentWebhookController: Received {$gateway} webhook", $request->all());

        $invoiceId = 0;
        $trxId = '';
        $amount = 0.0;
        $isSuccessful = false;

        // Parse Gateway-specific IPN payloads
        switch ($gateway) {
            case 'bkash':
                // bKash IPN or callback payload
                $invoiceId = (int) ($request->input('invoice_id') ?? $request->input('merchantInvoiceNumber'));
                $trxId = (string) ($request->input('trxID') ?? $request->input('paymentID') ?? ('BKASH-'.time()));
                $amount = (float) ($request->input('amount') ?? 0.0);
                $status = strtolower((string) ($request->input('transactionStatus') ?? 'Completed'));
                $isSuccessful = ($status === 'completed' || $status === 'successful');
                break;

            case 'piprapay':
                // PipraPay IPN payload
                $invoiceId = (int) ($request->input('invoice_id') ?? $request->input('metadata.invoice_id'));
                $trxId = (string) ($request->input('pp_transaction_id') ?? $request->input('transaction_id'));
                $amount = (float) ($request->input('amount') ?? 0.0);
                $status = strtolower((string) ($request->input('status') ?? ''));
                $isSuccessful = ($status === 'completed' || $status === 'success');
                break;

            case 'uddoktapay':
                // UddoktaPay IPN payload
                $invoiceId = (int) ($request->input('metadata.invoice_id') ?? $request->input('invoice_id'));
                $trxId = (string) ($request->input('transaction_id') ?? $request->input('invoice_id'));
                $amount = (float) ($request->input('amount') ?? 0.0);
                $status = strtolower((string) ($request->input('status') ?? ''));
                $isSuccessful = ($status === 'completed');
                break;

            default:
                // Generic / Mock gateway
                $invoiceId = (int) $request->input('invoice_id');
                $trxId = (string) ($request->input('transaction_id') ?? ('GEN-'.time()));
                $amount = (float) $request->input('amount');
                $isSuccessful = true;
                break;
        }

        if (! $isSuccessful) {
            Log::warning("PaymentWebhookController: {$gateway} payment status was not successful", $request->all());

            return response()->json(['status' => 'ignored', 'message' => 'Payment status is not completed.'], 200);
        }

        if ($invoiceId <= 0) {
            return response()->json(['status' => 'error', 'message' => 'Missing or invalid invoice ID.'], 400);
        }

        $invoice = Invoice::on('central')->find($invoiceId);
        if (! $invoice) {
            return response()->json(['status' => 'error', 'message' => 'Invoice not found.'], 404);
        }

        if ($amount <= 0) {
            $amount = (float) $invoice->total_amount;
        }

        $result = $action->run(
            invoiceId: $invoiceId,
            paymentMethod: $gateway,
            transactionReference: $trxId,
            amountPaid: $amount,
            gatewayPayload: $request->all()
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Payment processed and fulfilled successfully.',
            'data' => [
                'invoice_id' => $invoice->id,
                'fulfillment_type' => $result['fulfillment_type'] ?? 'general',
                'is_duplicate' => $result['is_duplicate'] ?? false,
            ],
        ], 200);
    }
}
