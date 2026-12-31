<?php

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Actions\ProcessCentralPaymentWebhookAction;
use App\Modules\Accounting\Models\Invoice;
use App\Modules\Integrations\Models\Webhook;
use App\Modules\Sales\Models\Payment;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Services\CentralPaymentGatewayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class UddoktaPayPaymentController extends Controller
{
    /**
     * Get UddoktaPay API base URL based on environment.
     */
    private function getBaseUrl()
    {
        $sandbox = config('uddoktapay.sandbox', true);

        return $sandbox
            ? config('uddoktapay.base_url', 'https://sandbox.uddoktapay.com/api')
            : config('uddoktapay.production_url', 'https://uddoktapay.com/api');
    }

    /**
     * Get API headers with authentication.
     */
    private function getHeaders()
    {
        return [
            'RT-UDDOKTAPAY-API-KEY' => config('uddoktapay.api_key'),
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];
    }

    /**
     * Create UddoktaPay payment charge for invoice.
     */
    public function createPayment($invoiceId)
    {
        $invoice = Invoice::findOrFail($invoiceId);

        if ($invoice->isPaid()) {
            $paidRoute = request()->routeIs('central.*') ? 'central.invoices.success' : 'super-admin.invoices.show';

            return redirect()->route($paidRoute, $invoice->id)
                ->with('error', 'Invoice is already paid.');
        }

        // Validate UddoktaPay availability & credentials via CentralPaymentGatewayService
        if (! app(CentralPaymentGatewayService::class)->isAvailable('uddoktapay')) {
            $fallbackRoute = request()->routeIs('central.*') ? 'central.invoices.payment' : 'super-admin.invoices.show';

            return redirect()->route($fallbackRoute, $invoice->id)
                ->with('error', 'UddoktaPay gateway is currently disabled or not configured.');
        }

        $callbackURL = route('central.invoices.uddoktapay.callback', $invoice->id);

        // Prepare payment charge request
        $paymentData = [
            'full_name' => $invoice->tenant_name ?? 'Customer',
            'email' => $invoice->billing_email ?? null,
            'amount' => (float) $invoice->due_amount,
            'metadata' => [
                'invoice_id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
            ],
            'redirect_url' => $callbackURL,
            'cancel_url' => route('central.invoices.payment', $invoice->id),
            'webhook_url' => config('uddoktapay.webhook_url') ?: route('super-admin.uddoktapay.webhook'),
        ];

        try {
            $baseUrl = $this->getBaseUrl();
            $response = Http::withHeaders($this->getHeaders())
                ->timeout(config('uddoktapay.timeout', 30))
                ->post($baseUrl.'/checkout-v2', $paymentData);

            $responseData = $response->json();

            if ($response->successful() && isset($responseData['payment_url'])) {
                // Store invoice ID in session for callback
                session(['uddoktapay_invoice_id' => $invoice->id]);
                session(['uddoktapay_charge_id' => $responseData['invoice_id'] ?? null]);

                // Redirect to UddoktaPay payment page
                return redirect()->away($responseData['payment_url']);
            } else {
                $errorMessage = $responseData['message'] ?? 'Failed to create UddoktaPay payment.';

                if (isset($responseData['errors'])) {
                    $errorMessage = is_array($responseData['errors'])
                        ? implode(', ', $responseData['errors'])
                        : $responseData['errors'];
                }

                Log::error('UddoktaPay Payment Error', [
                    'invoice_id' => $invoice->id,
                    'response' => $responseData,
                    'status' => $response->status(),
                ]);

                $fallbackRoute = request()->routeIs('central.*') ? 'central.invoices.payment' : 'super-admin.invoices.show';

                return redirect()->route($fallbackRoute, $invoice->id)
                    ->with('error', $errorMessage);
            }
        } catch (\Exception $e) {
            Log::error('UddoktaPay Payment Exception', [
                'invoice_id' => $invoice->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $fallbackRoute = request()->routeIs('central.*') ? 'central.invoices.payment' : 'super-admin.invoices.show';

            return redirect()->route($fallbackRoute, $invoice->id)
                ->with('error', 'UddoktaPay payment error: '.$e->getMessage());
        }
    }

    /**
     * Handle UddoktaPay payment callback.
     */
    public function callback(Request $request, $invoiceId)
    {
        $invoice = Invoice::findOrFail($invoiceId);

        $invoiceIdParam = $request->input('invoice_id') ?? $request->input('transaction_id');

        if (! $invoiceIdParam) {
            $fallbackRoute = request()->routeIs('central.*') ? 'central.invoices.payment' : 'super-admin.invoices.show';

            return redirect()->route($fallbackRoute, $invoice->id)
                ->with('error', 'Payment verification failed: Missing transaction ID.');
        }

        try {
            // Verify payment with UddoktaPay
            $baseUrl = $this->getBaseUrl();
            $response = Http::withHeaders($this->getHeaders())
                ->timeout(config('uddoktapay.timeout', 30))
                ->post($baseUrl.'/verify-payment', [
                    'invoice_id' => $invoiceIdParam,
                ]);

            $responseData = $response->json();

            if ($response->successful() && isset($responseData['status'])) {
                // Check if payment is successful
                if ($responseData['status'] === 'COMPLETED' || $responseData['status'] === 'completed') {
                    $paidAmount = (float) ($responseData['amount'] ?? $invoice->due_amount);
                    $trxID = (string) ($responseData['transaction_id'] ?? $invoiceIdParam);

                    // Fulfill invoice and activate subscription/plan
                    $action = app(ProcessCentralPaymentWebhookAction::class);
                    $action->run(
                        invoiceId: $invoice->id,
                        paymentMethod: 'uddoktapay',
                        transactionReference: $trxID,
                        amountPaid: $paidAmount,
                        gatewayPayload: (array) $responseData
                    );

                    // Clear session
                    session()->forget(['uddoktapay_invoice_id', 'uddoktapay_charge_id']);

                    $tenant = ! empty($invoice->tenant_id) ? Tenant::on('central')->find($invoice->tenant_id) : null;
                    $tenantDomain = $tenant?->domains->first()?->domain ?? $invoice->tenant_domain;

                    if ($tenantDomain && (str_contains(strtolower((string) $invoice->plan_name), 'sms') || str_contains(strtolower((string) $invoice->notes), 'sms credits'))) {
                        $protocol = request()->isSecure() ? 'https://' : 'http://';

                        return redirect()->away("{$protocol}{$tenantDomain}/settings/sms-wallet")
                            ->with('success', 'UddoktaPay payment completed successfully! SMS credits have been added to your wallet.');
                    }

                    if ($tenantDomain && (str_contains(strtolower((string) $invoice->plan_name), 'image') || str_contains(strtolower((string) $invoice->notes), 'image credits'))) {
                        $protocol = request()->isSecure() ? 'https://' : 'http://';

                        return redirect()->away("{$protocol}{$tenantDomain}/settings/image-wallet")
                            ->with('success', 'UddoktaPay payment completed successfully! Image credits have been added to your wallet.');
                    }

                    if ($tenantDomain && (str_contains(strtolower((string) $invoice->plan_name), 'subscription') || str_contains(strtolower((string) $invoice->notes), 'subscription') || str_contains(strtolower((string) $invoice->notes), 'plan'))) {
                        $protocol = request()->isSecure() ? 'https://' : 'http://';

                        return redirect()->away("{$protocol}{$tenantDomain}/settings/subscription")
                            ->with('success', 'UddoktaPay payment completed successfully! Your subscription has been updated.');
                    }

                    return redirect()->route('central.invoices.success', $invoice->id)
                        ->with('success', 'UddoktaPay payment completed successfully! Transaction ID: '.$trxID);
                } else {
                    $status = $responseData['status'] ?? 'unknown';
                    $errorMsg = 'Payment status: '.$status.'. Payment was not completed.';

                    return redirect()->route('central.invoices.payment', $invoice->id)->with('error', $errorMsg);
                }
            } else {
                $errorMessage = $responseData['message'] ?? 'Payment verification failed.';

                if (isset($responseData['errors'])) {
                    $errorMessage = is_array($responseData['errors'])
                        ? implode(', ', $responseData['errors'])
                        : $responseData['errors'];
                }

                return redirect()->route('central.invoices.payment', $invoice->id)->with('error', $errorMessage);
            }
        } catch (\Exception $e) {
            Log::error('UddoktaPay Callback Exception', [
                'invoice_id' => $invoice->id,
                'invoice_id_param' => $invoiceIdParam,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->route('central.invoices.payment', $invoice->id)->with('error', 'Payment verification error: '.$e->getMessage());
        }
    }

    /**
     * Handle UddoktaPay webhook (optional, for real-time updates).
     */
    public function webhook(Request $request)
    {
        // Validate webhook signature if provided by UddoktaPay
        // This is a placeholder - implement based on UddoktaPay's webhook documentation

        $data = $request->all();

        Log::info('UddoktaPay Webhook Received', $data);

        // Process webhook data
        // Update invoice status based on webhook event
        if (isset($data['invoice_id']) && isset($data['status'])) {
            // Find invoice by metadata or invoice_id from webhook
            // Update payment status accordingly
        }

        return response()->json(['status' => 'received'], 200);
    }
}
