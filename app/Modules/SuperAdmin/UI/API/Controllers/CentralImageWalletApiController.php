<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\UI\API\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\Invoice;
use App\Modules\SuperAdmin\Actions\DeductTenantImageCreditAction;
use App\Modules\SuperAdmin\Actions\GetTenantImageWalletAction;
use App\Modules\SuperAdmin\Actions\ProcessTenantAiImageRemovalAction;
use App\Modules\SuperAdmin\Models\ImagePackage;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Services\CentralPaymentGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CentralImageWalletApiController extends Controller
{
    /**
     * Get image wallet details, available packages, and recent transactions.
     */
    public function index(
        Request $request,
        GetTenantImageWalletAction $action,
        ?CentralPaymentGatewayService $gatewayService = null
    ): JsonResponse {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('central_tenant');
        $perPage = (int) $request->input('per_page', 15);

        $data = $action->run($tenant->id, paginateTransactions: true, perPage: $perPage);
        $service = $gatewayService ?? app(CentralPaymentGatewayService::class);
        $data['activeGateways'] = $service->getActiveGateways();

        // Convert paginator to array/json structure for API client
        if (isset($data['transactions']) && is_object($data['transactions'])) {
            $data['transactions'] = $data['transactions']->toArray();
        }

        $data['balance_credits'] = isset($data['wallet']) && is_object($data['wallet'])
            ? (int) $data['wallet']->balance_credits
            : (int) ($data['wallet']['balance_credits'] ?? 0);

        $data['cost_per_image'] = isset($data['wallet']) && is_object($data['wallet'])
            ? (float) $data['wallet']->cost_per_image
            : (float) ($data['wallet']['cost_per_image'] ?? 5.00);

        $data['currency_symbol'] = (string) ($data['currency_symbol'] ?? (env('CURRENCY_SYMBOL') ?: '৳'));

        return new JsonResponse([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Recharge image wallet with a package by generating a pending invoice.
     */
    public function recharge(
        Request $request,
        CentralPaymentGatewayService $gatewayService
    ): JsonResponse {
        $request->validate([
            'package_id' => 'required|integer',
            'payment_method' => 'nullable|string|in:bkash,piprapay,uddoktapay,manual',
        ]);

        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('central_tenant');
        $packageId = (int) $request->input('package_id');

        $package = ImagePackage::on('central')->find($packageId);
        if (! $package) {
            return new JsonResponse([
                'success' => false,
                'message' => "Image package #{$packageId} not found.",
            ], 404);
        }

        $paymentMethod = (string) $request->input('payment_method', 'bkash');
        $credits = (int) $package->credits;
        $totalAmount = (float) $package->price;
        $packageName = "Image Package: {$package->name} ({$package->credits} Credits)";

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
            'notes' => "Recharge {$credits} Image credits via {$paymentMethod}",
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
     * Deduct image credits from tenant's wallet.
     */
    public function deduct(Request $request, DeductTenantImageCreditAction $action): JsonResponse
    {
        $request->validate([
            'credits' => 'required|integer|min:1',
            'description' => 'nullable|string|max:255',
            'reference_id' => 'nullable|string|max:100',
        ]);

        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('central_tenant');
        $credits = (int) $request->input('credits', 1);
        $description = $request->input('description');
        $referenceId = $request->input('reference_id');

        $success = $action->run($tenant->id, $credits, $referenceId, $description);

        return new JsonResponse([
            'success' => $success,
            'message' => $success
                ? "Deducted {$credits} credit(s) successfully."
                : 'Insufficient image credits in central wallet.',
        ], $success ? 200 : 422);
    }

    /**
     * Process image background removal via Central AI Studio for dedicated/remote tenants.
     */
    public function removeBackground(
        Request $request,
        ProcessTenantAiImageRemovalAction $action
    ): JsonResponse {
        $request->validate([
            'image_base64' => 'required|string',
            'format' => 'nullable|string|in:png,webp,jpg,jpeg',
        ]);

        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('central_tenant');
        $format = (string) $request->input('format', 'png');
        $imageBase64 = (string) $request->input('image_base64');
        $imageBinary = base64_decode($imageBase64, true);

        if ($imageBinary === false || empty($imageBinary)) {
            return new JsonResponse([
                'success' => false,
                'remaining_credits' => 0,
                'message' => 'Invalid base64 image data provided.',
            ], 422);
        }

        $result = $action->run($tenant->id, $imageBinary, $format);

        if (! $result['success'] || empty($result['cutout_binary'])) {
            return new JsonResponse([
                'success' => false,
                'remaining_credits' => $result['remaining_credits'] ?? 0,
                'message' => $result['message'] ?? 'Background removal failed.',
            ], 422);
        }

        return new JsonResponse([
            'success' => true,
            'image_data' => base64_encode($result['cutout_binary']),
            'remaining_credits' => $result['remaining_credits'],
            'message' => $result['message'] ?? 'Background removed successfully.',
        ]);
    }
}
