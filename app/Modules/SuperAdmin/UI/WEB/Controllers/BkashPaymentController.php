<?php

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Actions\ProcessCentralPaymentWebhookAction;
use App\Modules\Accounting\Models\Invoice;
use App\Modules\Sales\Models\Payment;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Services\CentralPaymentGatewayService;
use Illuminate\Http\Request;
use Karim007\LaravelBkashTokenize\Facade\BkashPaymentTokenize;

class BkashPaymentController extends Controller
{
    /**
     * Create Bkash payment for invoice.
     */
    public function createPayment($invoiceId)
    {
        $invoice = Invoice::findOrFail($invoiceId);

        if ($invoice->isPaid()) {
            return redirect()->route($this->getPaidRedirectRoute($invoice), $invoice->id)
                ->with('error', 'Invoice is already paid.');
        }

        // Validate Bkash availability & credentials via CentralPaymentGatewayService
        if (! app(CentralPaymentGatewayService::class)->isAvailable('bkash')) {
            return redirect()->route($this->getFallbackRoute($invoice), $invoice->id)
                ->with('error', 'bKash payment gateway is currently disabled or not configured.');
        }

        $inv = $invoice->invoice_number;
        $amount = (string) $invoice->due_amount;

        // Prepare payment request
        $configuredCallback = config('bkash.callbackURL');
        if (! empty($configuredCallback) && ! str_contains($configuredCallback, '127.0.0.1:8000') && ! str_contains($configuredCallback, 'localhost') && ! str_contains($configuredCallback, '/super-admin/')) {
            $callbackURL = str_replace('{id}', (string) $invoice->id, $configuredCallback);
        } else {
            $callbackURL = route('central.invoices.bkash.callback', $invoice->id);
        }

        $paymentData = [
            'intent' => 'sale',
            'mode' => '0011', // 0011 for checkout
            'payerReference' => $inv,
            'currency' => 'BDT',
            'amount' => $amount,
            'merchantInvoiceNumber' => $inv,
            'callbackURL' => $callbackURL,
        ];

        $request_data_json = json_encode($paymentData);

        // Store invoice ID in session for callback
        session(['bkash_invoice_id' => $invoice->id]);

        try {
            $response = BkashPaymentTokenize::cPayment($request_data_json);

            if (isset($response['bkashURL'])) {
                // Store payment ID in session for callback
                session(['bkash_payment_id' => $response['paymentID'] ?? null]);

                return redirect()->away($response['bkashURL']);
            } else {
                // Handle different error response formats from Bkash API
                $errorMessage = 'Failed to create Bkash payment.';

                if (isset($response['msg'])) {
                    $errorMessage = $response['msg'];
                } elseif (isset($response['statusMessage'])) {
                    $errorMessage = $response['statusMessage'];
                } elseif (isset($response['errorMessage'])) {
                    $errorMessage = $response['errorMessage'];
                } elseif (isset($response['error'])) {
                    $errorMessage = is_array($response['error']) ? json_encode($response['error']) : $response['error'];
                } elseif (isset($response['message'])) {
                    $errorMessage = $response['message'];
                }

                // Log the full response for debugging
                \Log::error('Bkash Payment Error Response', [
                    'invoice_id' => $invoice->id,
                    'response' => $response,
                ]);

                return redirect()->route($this->getFallbackRoute($invoice), $invoice->id)
                    ->with('error', $errorMessage);
            }
        } catch (\Exception $e) {
            \Log::error('Bkash Payment Exception', [
                'invoice_id' => $invoice->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->route($this->getFallbackRoute($invoice), $invoice->id)
                ->with('error', 'Bkash payment error: '.$e->getMessage());
        }
    }

    /**
     * Determine whether the current payment request should fall back to public central checkout.
     */
    protected function getFallbackRoute(Invoice $invoice): string
    {
        return (request()->routeIs('central.*') || ! request()->routeIs('super-admin.*') || ! empty($invoice->tenant_id))
            ? 'central.invoices.payment'
            : 'super-admin.invoices.show';
    }

    /**
     * Determine the redirect route for an already paid invoice.
     */
    protected function getPaidRedirectRoute(Invoice $invoice): string
    {
        return (request()->routeIs('central.*') || ! request()->routeIs('super-admin.*') || ! empty($invoice->tenant_id))
            ? 'central.invoices.success'
            : 'super-admin.invoices.show';
    }

    /**
     * Handle Bkash payment callback.
     */
    public function callback(Request $request, $invoiceId)
    {
        $invoice = Invoice::findOrFail($invoiceId);

        if ($request->status == 'success') {
            $paymentID = $request->paymentID;

            // Execute payment
            $response = BkashPaymentTokenize::executePayment($paymentID);

            // If executePayment fails, try queryPayment
            if (! $response) {
                $response = BkashPaymentTokenize::queryPayment($paymentID);
            }

            if (isset($response['statusCode']) && $response['statusCode'] == '0000' && $response['transactionStatus'] == 'Completed') {
                // Payment successful
                $paidAmount = (float) $response['amount'];
                $trxID = (string) ($response['trxID'] ?? $paymentID);

                // Process payment fulfillment (activates plan, extends subscription, recharges SMS)
                $action = app(ProcessCentralPaymentWebhookAction::class);
                $action->run(
                    invoiceId: $invoice->id,
                    paymentMethod: 'bkash',
                    transactionReference: $trxID,
                    amountPaid: $paidAmount,
                    gatewayPayload: (array) $response
                );

                // Clear session
                session()->forget(['bkash_invoice_id', 'bkash_payment_id']);

                // If invoice belongs to a tenant with active domain, redirect back to their tenant workspace
                $tenant = ! empty($invoice->tenant_id) ? Tenant::on('central')->find($invoice->tenant_id) : null;
                $tenantDomain = $tenant?->domains->first()?->domain ?? $invoice->tenant_domain;

                if ($tenantDomain && (str_contains(strtolower((string) $invoice->plan_name), 'sms') || str_contains(strtolower((string) $invoice->notes), 'sms credits'))) {
                    $protocol = request()->isSecure() ? 'https://' : 'http://';

                    return redirect()->away("{$protocol}{$tenantDomain}/settings/sms-wallet")
                        ->with('success', 'bKash payment completed successfully! SMS credits have been added to your wallet.');
                }

                if ($tenantDomain && (str_contains(strtolower((string) $invoice->plan_name), 'image') || str_contains(strtolower((string) $invoice->notes), 'image credits'))) {
                    $protocol = request()->isSecure() ? 'https://' : 'http://';

                    return redirect()->away("{$protocol}{$tenantDomain}/settings/image-wallet")
                        ->with('success', 'bKash payment completed successfully! Image credits have been added to your wallet.');
                }

                if ($tenantDomain && (str_contains(strtolower((string) $invoice->plan_name), 'subscription') || str_contains(strtolower((string) $invoice->notes), 'subscription') || str_contains(strtolower((string) $invoice->notes), 'plan'))) {
                    $protocol = request()->isSecure() ? 'https://' : 'http://';

                    return redirect()->away("{$protocol}{$tenantDomain}/settings/subscription")
                        ->with('success', 'bKash payment completed successfully! Your subscription has been updated.');
                }

                return redirect()->route('central.invoices.success', $invoice->id)
                    ->with('success', 'Bkash payment completed successfully! Transaction ID: '.$trxID);
            } else {
                $errorMsg = $response['statusMessage'] ?? 'Payment execution failed.';

                return redirect()->route('central.invoices.payment', $invoice->id)->with('error', $errorMsg);
            }
        } elseif ($request->status == 'cancel') {
            return redirect()->route('central.invoices.payment', $invoice->id)->with('error', 'Payment was cancelled.');
        } else {
            return redirect()->route('central.invoices.payment', $invoice->id)->with('error', 'Payment transaction failed.');
        }
    }
}
