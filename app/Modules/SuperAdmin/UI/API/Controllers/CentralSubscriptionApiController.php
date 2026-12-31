<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\UI\API\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\Invoice;
use App\Modules\SuperAdmin\Actions\ChangeTenantPlanAction;
use App\Modules\SuperAdmin\Actions\GetTenantSubscriptionDetailsAction;
use App\Modules\SuperAdmin\Actions\PurchaseResourceAddonAction;
use App\Modules\SuperAdmin\Models\Plan;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Services\CentralPaymentGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CentralSubscriptionApiController extends Controller
{
    /**
     * Get complete subscription details, current plan, limits, and invoices.
     */
    public function index(
        Request $request,
        GetTenantSubscriptionDetailsAction $action,
        ?CentralPaymentGatewayService $gatewayService = null
    ): JsonResponse {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('central_tenant');

        $data = $action->run($tenant->id);
        $service = $gatewayService ?? app(CentralPaymentGatewayService::class);
        $data['activeGateways'] = $service->getActiveGateways();

        // If client provided remote metrics, overlay them
        if ($request->has('metrics') && is_array($request->input('metrics'))) {
            $clientMetrics = $request->input('metrics');
            foreach (['users', 'products', 'warehouses', 'orders'] as $resource) {
                if (isset($clientMetrics[$resource]['count']) && isset($data['metrics'][$resource])) {
                    $cnt = (int) $clientMetrics[$resource]['count'];
                    $limit = $data['metrics'][$resource]['limit'];
                    $data['metrics'][$resource]['count'] = $cnt;
                    $data['metrics'][$resource]['percent'] = $limit ? min(100, round(($cnt / $limit) * 100)) : 0;
                }
            }
        }

        // Convert models / collections to serializable arrays
        if (isset($data['tenant']) && is_object($data['tenant'])) {
            $data['tenant'] = $data['tenant']->toArray();
        }
        if (isset($data['current_plan']) && is_object($data['current_plan'])) {
            $data['current_plan'] = $data['current_plan']->toArray();
        }
        if (isset($data['available_plans']) && is_object($data['available_plans'])) {
            $data['available_plans'] = $data['available_plans']->toArray();
        }
        if (isset($data['invoices']) && is_object($data['invoices'])) {
            $data['invoices'] = $data['invoices']->toArray();
        }
        if (isset($data['sms_wallet']) && is_object($data['sms_wallet'])) {
            $data['sms_wallet'] = $data['sms_wallet']->toArray();
        }

        return new JsonResponse([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Change tenant subscription plan or generate payment invoice.
     */
    public function changePlan(
        Request $request,
        ChangeTenantPlanAction $action
    ): JsonResponse {
        $request->validate([
            'plan' => 'required|string',
            'billing_period' => 'nullable|string|in:monthly,yearly',
        ]);

        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('central_tenant');
        $planSlug = (string) $request->input('plan');

        $plan = Plan::on('central')->where('slug', $planSlug)->first();
        if (! $plan) {
            return new JsonResponse([
                'success' => false,
                'message' => "Plan '{$planSlug}' not found.",
            ], 404);
        }

        $billingPeriod = strtolower((string) $request->input('billing_period', 'monthly'));
        if (! in_array($billingPeriod, ['monthly', 'yearly'], true)) {
            $billingPeriod = 'monthly';
        }

        $planPrice = (float) $plan->getPriceForPeriod($billingPeriod);

        // Free plan: apply immediately
        if ($planPrice <= 0) {
            $action->run($tenant, $plan->slug, ['billing_period' => $billingPeriod]);

            return new JsonResponse([
                'success' => true,
                'is_redirect' => false,
                'message' => "Subscription plan updated to '".ucfirst($plan->name)."' successfully.",
            ]);
        }

        // Paid plan: generate or reuse pending invoice
        $existingPendingInvoice = Invoice::on('central')
            ->where('tenant_id', $tenant->id)
            ->where('plan_slug', $plan->slug)
            ->where('billing_period', $billingPeriod)
            ->where('status', Invoice::STATUS_PENDING)
            ->latest('id')
            ->first();

        if ($existingPendingInvoice) {
            $invoice = $existingPendingInvoice;
        } else {
            $billingEmail = $tenant->contact_email
                ?? $tenant->owner?->email
                ?? ($tenant->data['admin_email'] ?? null);

            $invoice = Invoice::on('central')->create([
                'tenant_id' => $tenant->id,
                'tenant_name' => $tenant->id,
                'tenant_domain' => $tenant->domains->first()?->domain ?? $tenant->id,
                'plan_slug' => $plan->slug,
                'plan_name' => $plan->name,
                'billing_period' => $billingPeriod,
                'subtotal' => $planPrice,
                'tax_rate' => 0,
                'tax_amount' => 0,
                'discount_rate' => 0,
                'discount_amount' => 0,
                'total_amount' => $planPrice,
                'due_amount' => $planPrice,
                'status' => Invoice::STATUS_PENDING,
                'billing_email' => $billingEmail ?? ('billing@'.($tenant->domains->first()?->domain ?? 'maccpro.test')),
                'billing_phone' => $tenant->contact_phone,
                'notes' => "Invoice generated for plan upgrade to {$plan->name} (".ucfirst($billingPeriod).')',
                'invoice_date' => now(),
                'due_date' => now()->addDays(14),
            ]);
        }

        $centralUrl = rtrim((string) env('CENTRAL_PAYMENT_URL', config('app.url', 'http://localhost')), '/');
        $paymentUrl = "{$centralUrl}/invoices/{$invoice->id}/payment";

        return new JsonResponse([
            'success' => true,
            'is_redirect' => true,
            'invoice_id' => $invoice->id,
            'payment_url' => $paymentUrl,
            'message' => 'Pending subscription invoice created.',
        ]);
    }

    /**
     * Get single invoice details for printing/viewing.
     */
    public function invoice(int $id, Request $request): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('central_tenant');

        $invoice = Invoice::on('central')
            ->where('id', $id)
            ->where('tenant_id', $tenant->id)
            ->first();

        if (! $invoice) {
            return new JsonResponse([
                'success' => false,
                'message' => "Invoice #{$id} not found.",
            ], 404);
        }

        return new JsonResponse([
            'success' => true,
            'data' => [
                'invoice' => $invoice->toArray(),
                'tenant' => $tenant->toArray(),
            ],
        ]);
    }

    /**
     * Purchase elastic resource add-on for the tenant.
     */
    public function purchaseAddon(
        Request $request,
        PurchaseResourceAddonAction $action
    ): JsonResponse {
        $request->validate([
            'addon_type' => 'required|string|in:users,warehouses,orders',
            'quantity' => 'required|integer|min:1|max:100',
        ]);

        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('central_tenant');
        $addonType = (string) $request->input('addon_type');
        $quantity = (int) $request->input('quantity');

        $unitPrices = [
            'users' => 250.00,
            'warehouses' => 500.00,
            'orders' => 300.00,
        ];
        $price = ($unitPrices[$addonType] ?? 200.00) * $quantity;

        $action->run($tenant, $addonType, $quantity, $price);

        return new JsonResponse([
            'success' => true,
            'message' => "Resource capacity for {$addonType} increased successfully!",
        ]);
    }
}
