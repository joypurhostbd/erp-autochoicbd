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

class PipraPayPaymentController extends Controller
{
    /**
     * Get PipraPay API base URL based on environment.
     */
    private function getBaseUrl()
    {
        $sandbox = config('piprapay.sandbox', true);

        return $sandbox
            ? config('piprapay.sandbox_url', 'https://sandbox.piprapay.com/api/v1')
            : config('piprapay.base_url', 'https://api.piprapay.com/api/v1');
    }

    /**
     * Get API headers with authentication.
     */
    private function getHeaders()
    {
        return [
            'Authorization' => 'Bearer '.config('piprapay.api_key'),
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];
    }

    /**
     * Create PipraPay payment charge for invoice.
     */
    public function createPayment($invoiceId)
    {
        $invoice = Invoice::findOrFail($invoiceId);

        if ($invoice->isPaid()) {
            $paidRoute = request()->routeIs('central.*') ? 'central.invoices.success' : 'super-admin.invoices.show';

            return redirect()->route($paidRoute, $invoice->id)
                ->with('error', 'Invoice is already paid.');
        }

        // Validate PipraPay availability & credentials via CentralPaymentGatewayService
        if (! app(CentralPaymentGatewayService::class)->isAvailable('piprapay')) {
            $fallbackRoute = request()->routeIs('central.*') ? 'central.invoices.payment' : 'super-admin.invoices.show';

            return redirect()->route($fallbackRoute, $invoice->id)
                ->with('error', 'PipraPay gateway is currently disabled or not configured.');
        }

        $callbackURL = route('central.invoices.piprapay.callback', $invoice->id);

        // Prepare payment charge request
        $paymentData = [
            'amount' => (float) $invoice->due_amount,
            'currency' => 'BDT',
            'description' => 'Invoice Payment: '.$invoice->invoice_number,
            'invoice_number' => $invoice->invoice_number,
            'customer_name' => $invoice->tenant_name ?? 'Customer',
            'customer_email' => $invoice->billing_email ?? null,
            'customer_phone' => $invoice->billing_phone ?? null,
            'callback_url' => $callbackURL,
            'metadata' => [
                'invoice_id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
            ],
        ];

        try {
            $baseUrl = $this->getBaseUrl();
            $response = Http::withHeaders($this->getHeaders())
                ->timeout(config('piprapay.timeout', 30))
                ->post($baseUrl.'/charges', $paymentData);

            $responseData = $response->json();

            if ($response->successful() && isset($responseData['data']['payment_url'])) {
                // Store invoice ID in session for callback
                session(['piprapay_invoice_id' => $invoice->id]);
                session(['piprapay_charge_id' => $responseData['data']['charge_id'] ?? null]);

                // Redirect to PipraPay payment page
                return redirect()->away($responseData['data']['payment_url']);
            } else {
                $errorMessage = $responseData['message'] ?? 'Failed to create PipraPay payment.';

                if (isset($responseData['errors'])) {
                    $errorMessage = is_array($responseData['errors'])
                        ? implode(', ', $responseData['errors'])
                        : $responseData['errors'];
                }

                Log::error('PipraPay Payment Error', [
                    'invoice_id' => $invoice->id,
                    'response' => $responseData,
                    'status' => $response->status(),
                ]);

                $fallbackRoute = request()->routeIs('central.*') ? 'central.invoices.payment' : 'super-admin.invoices.show';

                return redirect()->route($fallbackRoute, $invoice->id)
                    ->with('error', $errorMessage);
            }
        } catch (\Exception $e) {
            Log::error('PipraPay Payment Exception', [
                'invoice_id' => $invoice->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $fallbackRoute = request()->routeIs('central.*') ? 'central.invoices.payment' : 'super-admin.invoices.show';

            return redirect()->route($fallbackRoute, $invoice->id)
                ->with('error', 'PipraPay payment error: '.$e->getMessage());
        }
    }

    /**
     * Handle PipraPay payment callback.
     */
    public function callback(Request $request, $invoiceId)
    {
        $invoice = Invoice::findOrFail($invoiceId);

        $chargeId = $request->input('charge_id') ?? $request->input('transaction_id');

        if (! $chargeId) {
            $fallbackRoute = request()->routeIs('central.*') ? 'central.invoices.payment' : 'super-admin.invoices.show';

            return redirect()->route($fallbackRoute, $invoice->id)
                ->with('error', 'Payment verification failed: Missing transaction ID.');
        }

        try {
            // Verify payment with PipraPay
            $baseUrl = $this->getBaseUrl();
            $response = Http::withHeaders($this->getHeaders())
                ->timeout(config('piprapay.timeout', 30))
                ->post($baseUrl.'/verify-payment', [
                    'charge_id' => $chargeId,
                ]);

            $responseData = $response->json();

            if ($response->successful() && isset($responseData['data'])) {
                $paymentData = $responseData['data'];

                // Check if payment is successful
                if (isset($paymentData['status']) && in_array(strtolower($paymentData['status']), ['success', 'completed', 'paid'])) {
                    $paidAmount = (float) ($paymentData['amount'] ?? $invoice->due_amount);
                    $trxID = (string) ($paymentData['transaction_id'] ?? $chargeId);

                    // Fulfill invoice and activate subscription/plan
                    $action = app(ProcessCentralPaymentWebhookAction::class);
                    $action->run(
                        invoiceId: $invoice->id,
                        paymentMethod: 'piprapay',
                        transactionReference: $trxID,
                        amountPaid: $paidAmount,
                        gatewayPayload: (array) $paymentData
                    );

                    // Clear session
                    session()->forget(['piprapay_invoice_id', 'piprapay_charge_id']);

                    $tenant = ! empty($invoice->tenant_id) ? Tenant::on('central')->find($invoice->tenant_id) : null;
                    $tenantDomain = $tenant?->domains->first()?->domain ?? $invoice->tenant_domain;

                    if ($tenantDomain && (str_contains(strtolower((string) $invoice->plan_name), 'sms') || str_contains(strtolower((string) $invoice->notes), 'sms credits'))) {
                        $protocol = request()->isSecure() ? 'https://' : 'http://';

                        return redirect()->away("{$protocol}{$tenantDomain}/settings/sms-wallet")
                            ->with('success', 'PipraPay payment completed successfully! SMS credits have been added to your wallet.');
                    }

                    if ($tenantDomain && (str_contains(strtolower((string) $invoice->plan_name), 'image') || str_contains(strtolower((string) $invoice->notes), 'image credits'))) {
                        $protocol = request()->isSecure() ? 'https://' : 'http://';

                        return redirect()->away("{$protocol}{$tenantDomain}/settings/image-wallet")
                            ->with('success', 'PipraPay payment completed successfully! Image credits have been added to your wallet.');
                    }

                    if ($tenantDomain && (str_contains(strtolower((string) $invoice->plan_name), 'subscription') || str_contains(strtolower((string) $invoice->notes), 'subscription') || str_contains(strtolower((string) $invoice->notes), 'plan'))) {
                        $protocol = request()->isSecure() ? 'https://' : 'http://';

                        return redirect()->away("{$protocol}{$tenantDomain}/settings/subscription")
                            ->with('success', 'PipraPay payment completed successfully! Your subscription has been updated.');
                    }

                    return redirect()->route('central.invoices.success', $invoice->id)
                        ->with('success', 'PipraPay payment completed successfully! Transaction ID: '.$trxID);
                } else {
                    $status = $paymentData['status'] ?? 'unknown';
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
            Log::error('PipraPay Callback Exception', [
                'invoice_id' => $invoice->id,
                'charge_id' => $chargeId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->route('central.invoices.payment', $invoice->id)->with('error', 'Payment verification error: '.$e->getMessage());
        }
    }

    /**
     * Handle PipraPay webhook (optional, for real-time updates).
     */
    public function webhook(Request $request)
    {
        // Validate webhook signature if provided by PipraPay
        // This is a placeholder - implement based on PipraPay's webhook documentation

        $data = $request->all();

        Log::info('PipraPay Webhook Received', $data);

        // Process webhook data
        // Update invoice status based on webhook event

        return response()->json(['status' => 'received'], 200);
    }
}
