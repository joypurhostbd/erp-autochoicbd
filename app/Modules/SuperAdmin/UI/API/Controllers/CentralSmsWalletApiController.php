<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\UI\API\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\Invoice;
use App\Modules\Integrations\Services\SmsService;
use App\Modules\SuperAdmin\Actions\GetTenantSmsWalletAction;
use App\Modules\SuperAdmin\Models\SmsPackage;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Services\CentralPaymentGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CentralSmsWalletApiController extends Controller
{
    /**
     * Get SMS wallet details, available packages, gateways, and transaction history.
     */
    public function index(
        Request $request,
        GetTenantSmsWalletAction $action,
        CentralPaymentGatewayService $gatewayService
    ): JsonResponse {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('central_tenant');
        $perPage = (int) $request->input('per_page', 15);

        $data = $action->run($tenant->id, paginateTransactions: true, perPage: $perPage);
        $data['activeGateways'] = $gatewayService->getActiveGateways();

        if (isset($data['transactions']) && is_object($data['transactions'])) {
            $data['transactions'] = $data['transactions']->toArray();
        }

        $data['balance_credits'] = isset($data['wallet']) && is_object($data['wallet'])
            ? (int) $data['wallet']->balance_credits
            : (int) ($data['wallet']['balance_credits'] ?? 0);

        return new JsonResponse([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Recharge SMS wallet by creating a pending central invoice.
     */
    public function recharge(
        Request $request,
        CentralPaymentGatewayService $gatewayService
    ): JsonResponse {
        $activeGatewayKeys = $gatewayService->getActiveGatewayKeys();
        $isTestingOrDebug = (bool) (config('app.debug') || app()->environment('testing'));
        $allowedGateways = $isTestingOrDebug
            ? array_values(array_unique(array_merge($activeGatewayKeys, ['mock', 'bkash', 'piprapay', 'uddoktapay'])))
            : $activeGatewayKeys;

        $gatewayRule = ! empty($allowedGateways) ? 'required|string|in:'.implode(',', $allowedGateways) : 'nullable|string';

        $request->validate([
            'package_id' => 'nullable|integer',
            'custom_amount' => 'nullable|numeric|min:10|max:100000',
            'payment_method' => $gatewayRule,
        ]);

        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('central_tenant');
        $paymentMethod = (string) $request->input('payment_method', $activeGatewayKeys[0] ?? 'bkash');
        $customAmount = $request->filled('custom_amount') ? (float) $request->input('custom_amount') : null;

        if ($customAmount !== null) {
            $package = SmsPackage::matchTierForAmount($customAmount);
            if (! $package) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'No qualifying SMS package found for the specified amount.',
                ], 422);
            }

            $ratePerSms = (float) ($package->cost_per_sms > 0 ? $package->cost_per_sms : 0.40);
            $credits = (int) floor($customAmount / $ratePerSms);
            $totalAmount = $customAmount;
            $packageName = "Custom Recharge ({$package->name} Tier @ ৳".number_format($ratePerSms, 2).'/SMS)';
        } else {
            $packageId = $request->input('package_id');
            if (! $packageId) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Please select an SMS package or provide custom_amount.',
                ], 422);
            }

            $package = SmsPackage::on('central')->find($packageId);
            if (! $package) {
                return new JsonResponse([
                    'success' => false,
                    'message' => "SMS Package #{$packageId} not found.",
                ], 404);
            }

            $credits = (int) $package->credits;
            $totalAmount = (float) $package->price;
            $packageName = "SMS Package: {$package->name} ({$package->credits} Credits)";
        }

        $billingEmail = $tenant->contact_email
            ?? $tenant->owner?->email
            ?? ($tenant->data['admin_email'] ?? null);

        $invoice = Invoice::on('central')->create([
            'tenant_id' => $tenant->id,
            'tenant_name' => $tenant->id,
            'tenant_domain' => $tenant->domains->first()?->domain ?? $tenant->id,
            'plan_name' => $packageName,
            'subtotal' => $totalAmount,
            'total_amount' => $totalAmount,
            'paid_amount' => 0.0,
            'due_amount' => $totalAmount,
            'status' => Invoice::STATUS_PENDING,
            'payment_method' => $paymentMethod,
            'billing_email' => $billingEmail ?? ('billing@'.($tenant->domains->first()?->domain ?? 'maccpro.test')),
            'billing_phone' => $tenant->contact_phone,
            'notes' => "Recharge {$credits} SMS credits via {$paymentMethod}",
            'invoice_date' => now(),
            'due_date' => now()->addDays(7),
        ]);

        $centralUrl = rtrim((string) env('CENTRAL_PAYMENT_URL', config('app.url', 'http://localhost')), '/');
        $paymentUrl = "{$centralUrl}/invoices/{$invoice->id}/payment";

        if ($paymentMethod === 'bkash' && $gatewayService->isAvailable('bkash')) {
            $paymentUrl = "{$centralUrl}/invoices/{$invoice->id}/payment/bkash/create";
        } elseif ($paymentMethod === 'piprapay' && $gatewayService->isAvailable('piprapay')) {
            $paymentUrl = "{$centralUrl}/invoices/{$invoice->id}/payment/piprapay/create";
        } elseif ($paymentMethod === 'uddoktapay' && $gatewayService->isAvailable('uddoktapay')) {
            $paymentUrl = "{$centralUrl}/invoices/{$invoice->id}/payment/uddoktapay/create";
        }

        return new JsonResponse([
            'success' => true,
            'invoice_id' => $invoice->id,
            'payment_url' => $paymentUrl,
            'message' => 'Pending recharge invoice generated successfully.',
        ]);
    }

    /**
     * Dispatch SMS message from dedicated tenant through Central Gateway.
     */
    public function send(Request $request, SmsService $smsService): JsonResponse
    {
        $request->validate([
            'numbers' => 'required',
            'message' => 'required|string|max:1000',
        ]);

        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('central_tenant');
        $numbers = (array) $request->input('numbers');
        $message = (string) $request->input('message');

        // Execute via central SmsService with tenant context
        $result = $smsService->sendViaCentralGateway($tenant->id, $numbers, $message);

        return new JsonResponse($result, $result['success'] ? 200 : 422);
    }
}
