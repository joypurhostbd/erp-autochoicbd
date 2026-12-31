<?php

declare(strict_types=1);

namespace App\Modules\Accounting\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Actions\ProcessCentralPaymentWebhookAction;
use App\Modules\Accounting\Models\Invoice;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Services\CentralPaymentGatewayService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CentralInvoicePaymentController extends Controller
{
    /**
     * Show the public invoice payment checkout screen.
     */
    public function showPaymentForm(int $id, CentralPaymentGatewayService $gatewayService)
    {
        $invoice = Invoice::on('central')->findOrFail($id);
        $tenant = $invoice->tenant_id ? Tenant::on('central')->find($invoice->tenant_id) : null;

        if ($invoice->isPaid()) {
            return view('central.invoices.success', compact('invoice', 'tenant'));
        }

        $activeGateways = $gatewayService->getActiveGateways();
        $bankDetails = $gatewayService->getBankTransferDetails();

        return view('central.invoices.payment', compact('invoice', 'tenant', 'activeGateways', 'bankDetails'));
    }

    /**
     * Process checkout submission.
     */
    public function checkout(
        Request $request,
        int $id,
        ProcessCentralPaymentWebhookAction $action,
        CentralPaymentGatewayService $gatewayService
    ) {
        $request->validate([
            'payment_gateway' => 'required|string|in:bkash,piprapay,uddoktapay,bank_transfer,mock',
            'transaction_id' => 'nullable|string|max:100',
        ]);

        $invoice = Invoice::on('central')->findOrFail($id);
        $gateway = (string) $request->input('payment_gateway');

        if ($invoice->isPaid()) {
            return redirect()->route('central.invoices.success', $invoice->id);
        }

        // Validate gateway availability (must be enabled and configured)
        if ($gateway !== 'mock' && ! $gatewayService->isAvailable($gateway)) {
            $gatewayName = match ($gateway) {
                'bkash' => 'bKash',
                'piprapay' => 'PipraPay',
                'uddoktapay' => 'UddoktaPay',
                'bank_transfer' => 'Bank Transfer',
                default => $gateway,
            };

            return back()->with('error', "The selected payment method ({$gatewayName}) is currently disabled or unavailable. Please choose another payment method.")->withInput();
        }

        // 1. bKash Gateway -> Direct to Tokenized bKash Checkout
        if ($gateway === 'bkash') {
            return redirect()->route('central.invoices.bkash.create', $invoice->id);
        }

        // 2. PipraPay Gateway -> Direct to PipraPay Charge
        if ($gateway === 'piprapay') {
            return redirect()->route('central.invoices.piprapay.create', $invoice->id);
        }

        // 3. UddoktaPay Gateway -> Direct to UddoktaPay Charge
        if ($gateway === 'uddoktapay') {
            return redirect()->route('central.invoices.uddoktapay.create', $invoice->id);
        }

        // 4. Bank Transfer / Manual payment -> Record reference and leave status as PENDING for admin review
        if ($gateway === 'bank_transfer') {
            $trxId = (string) $request->input('transaction_id');
            if (empty($trxId)) {
                return back()->withErrors(['transaction_id' => 'Please provide a valid bank deposit / transaction reference ID.'])->withInput();
            }

            $invoice->payment_method = 'bank_transfer';
            $invoice->payment_reference = $trxId;
            $invoice->notes = trim(($invoice->notes ? $invoice->notes.' | ' : '').'Bank Transfer Submitted: '.$trxId.' (Pending admin verification)');
            $invoice->save();

            return redirect()->route('central.invoices.payment', $invoice->id)
                ->with('info', 'Your payment reference has been submitted. Services will be activated once Super Admin verifies your bank transfer.');
        }

        // Mock / Sandbox testing (only when APP_DEBUG=true)
        if ($gateway === 'mock' && config('app.debug')) {
            $trxId = 'MOCK-'.strtoupper(Str::random(10));
            $action->run(
                invoiceId: $invoice->id,
                paymentMethod: 'mock',
                transactionReference: $trxId,
                amountPaid: (float) $invoice->total_amount,
                gatewayPayload: $request->all()
            );

            return redirect()->route('central.invoices.success', $invoice->id)
                ->with('success', 'Payment verified and service activated successfully!');
        }

        return back()->with('error', 'Selected payment gateway is currently unavailable.');
    }

    /**
     * Show successful payment receipt.
     */
    public function success(int $id)
    {
        $invoice = Invoice::on('central')->findOrFail($id);
        $tenant = $invoice->tenant_id ? Tenant::on('central')->find($invoice->tenant_id) : null;

        return view('central.invoices.success', compact('invoice', 'tenant'));
    }
}
