<?php

declare(strict_types=1);

namespace App\Ship\Services\CentralPlatform\Drivers;

use App\Modules\Accounting\Models\Invoice;
use App\Modules\Integrations\Services\SmsService;
use App\Modules\SuperAdmin\Actions\ChangeTenantPlanAction;
use App\Modules\SuperAdmin\Actions\DeductTenantImageCreditAction;
use App\Modules\SuperAdmin\Actions\GetTenantImageWalletAction;
use App\Modules\SuperAdmin\Actions\GetTenantSmsWalletAction;
use App\Modules\SuperAdmin\Actions\GetTenantSubscriptionDetailsAction;
use App\Modules\SuperAdmin\Actions\ProcessTenantAiImageRemovalAction;
use App\Modules\SuperAdmin\Actions\PurchaseResourceAddonAction;
use App\Modules\SuperAdmin\Models\ImagePackage;
use App\Modules\SuperAdmin\Models\Plan;
use App\Modules\SuperAdmin\Models\SmsPackage;
use App\Modules\SuperAdmin\Models\SupportRequest;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Models\TenantImageWallet;
use App\Modules\SuperAdmin\Models\TenantSmsWallet;
use App\Modules\SuperAdmin\Services\CentralPaymentGatewayService;
use App\Ship\Services\CentralPlatform\Contracts\CentralPlatformClientInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LocalCentralPlatformDriver implements CentralPlatformClientInterface
{
    protected function resolveTenantId(?string $tenantId = null): ?string
    {
        return $tenantId ?: (function_exists('tenant') && tenant() ? (string) tenant('id') : null);
    }

    public function getImageWalletDetails(?string $tenantId = null, int $perPage = 15): array
    {
        $id = $this->resolveTenantId($tenantId);
        $data = app(GetTenantImageWalletAction::class)->run($id, paginateTransactions: true, perPage: $perPage);
        $data['activeGateways'] = app(CentralPaymentGatewayService::class)->getActiveGateways();
        $data['balance_credits'] = (int) ($data['balance_credits'] ?? ($data['wallet']?->balance_credits ?? 0));
        $data['cost_per_image'] = (float) ($data['cost_per_image'] ?? ($data['wallet']?->cost_per_image ?? 5.00));
        $data['currency_symbol'] = (string) ($data['currency_symbol'] ?? (env('CURRENCY_SYMBOL') ?: '৳'));

        return $data;
    }

    public function rechargeImageWallet(int $packageId, string $paymentMethod = 'bkash', ?string $tenantId = null): array
    {
        $id = $this->resolveTenantId($tenantId);
        if (! $id) {
            return ['success' => false, 'message' => 'Unable to resolve tenant store.'];
        }

        $package = ImagePackage::on('central')->findOrFail($packageId);
        $credits = (int) $package->credits;
        $totalAmount = (float) $package->price;
        $packageName = "Image Package: {$package->name} ({$package->credits} Credits)";

        $gatewayService = app(CentralPaymentGatewayService::class);
        $activeGatewayKeys = $gatewayService->getActiveGatewayKeys();
        $selectedGateway = $paymentMethod ?: ($activeGatewayKeys[0] ?? 'bkash');

        $tenant = Tenant::on('central')->find($id);
        $billingEmail = $tenant?->contact_email
            ?? $tenant?->owner?->email
            ?? ($tenant?->data['admin_email'] ?? null);

        $invoice = Invoice::on('central')->create([
            'tenant_id' => $id,
            'tenant_name' => $id,
            'tenant_domain' => $tenant?->domains->first()?->domain ?? $id,
            'plan_name' => $packageName,
            'subtotal' => $totalAmount,
            'total_amount' => $totalAmount,
            'paid_amount' => 0.0,
            'due_amount' => $totalAmount,
            'status' => Invoice::STATUS_PENDING,
            'payment_method' => $selectedGateway,
            'billing_email' => $billingEmail ?? ('billing@'.($tenant?->domains->first()?->domain ?? 'maccpro.test')),
            'billing_phone' => $tenant?->contact_phone,
            'notes' => "Recharge {$credits} Image credits via {$selectedGateway}",
            'invoice_date' => now(),
            'due_date' => now()->addDays(7),
        ]);

        $centralUrl = rtrim((string) env('CENTRAL_PAYMENT_URL', config('app.url', 'http://localhost')), '/');
        $paymentUrl = "{$centralUrl}/invoices/{$invoice->id}/payment";

        if ($selectedGateway === 'bkash' && $gatewayService->isAvailable('bkash')) {
            $paymentUrl = "{$centralUrl}/invoices/{$invoice->id}/payment/bkash/create";
        } elseif ($selectedGateway === 'piprapay' && $gatewayService->isAvailable('piprapay')) {
            $paymentUrl = "{$centralUrl}/invoices/{$invoice->id}/payment/piprapay/create";
        } elseif ($selectedGateway === 'uddoktapay' && $gatewayService->isAvailable('uddoktapay')) {
            $paymentUrl = "{$centralUrl}/invoices/{$invoice->id}/payment/uddoktapay/create";
        }

        return [
            'success' => true,
            'is_redirect' => true,
            'invoice_id' => $invoice->id,
            'payment_url' => $paymentUrl,
            'message' => 'Pending recharge invoice created.',
        ];
    }

    public function deductImageCredit(int $credits = 1, ?string $description = null, ?string $referenceId = null, ?string $tenantId = null): bool
    {
        $id = $this->resolveTenantId($tenantId);
        if (! $id) {
            return false;
        }

        return app(DeductTenantImageCreditAction::class)->run($id, $credits, $referenceId, $description);
    }

    public function removeImageBackground(string $imageBinaryRaw, string $format = 'png', ?string $tenantId = null): array
    {
        $id = $this->resolveTenantId($tenantId);
        if (! $id) {
            return [
                'success' => false,
                'remaining_credits' => 0,
                'message' => 'Unable to resolve tenant context.',
            ];
        }

        return app(ProcessTenantAiImageRemovalAction::class)->run(
            $id,
            $imageBinaryRaw,
            $format
        );
    }

    public function getSmsWalletDetails(?string $tenantId = null, int $perPage = 15): array
    {
        $id = $this->resolveTenantId($tenantId);
        $data = app(GetTenantSmsWalletAction::class)->run($id, paginateTransactions: true, perPage: $perPage);
        $data['activeGateways'] = app(CentralPaymentGatewayService::class)->getActiveGateways();

        return $data;
    }

    public function rechargeSmsWallet(?int $packageId = null, ?float $customAmount = null, ?string $paymentMethod = null, ?string $tenantId = null): array
    {
        $id = $this->resolveTenantId($tenantId);
        if (! $id) {
            return ['success' => false, 'message' => 'Unable to resolve tenant store.'];
        }

        $gatewayService = app(CentralPaymentGatewayService::class);
        $activeGatewayKeys = $gatewayService->getActiveGatewayKeys();
        $selectedGateway = $paymentMethod ?: ($activeGatewayKeys[0] ?? 'bkash');

        if ($customAmount !== null) {
            $package = SmsPackage::matchTierForAmount($customAmount);
            if (! $package) {
                return ['success' => false, 'message' => 'No qualifying SMS package found for the specified amount.'];
            }
            $ratePerSms = (float) ($package->cost_per_sms > 0 ? $package->cost_per_sms : 0.40);
            $credits = (int) floor($customAmount / $ratePerSms);
            $totalAmount = $customAmount;
            $packageName = "Custom Recharge ({$package->name} Tier @ ৳".number_format($ratePerSms, 2).'/SMS)';
        } else {
            if (! $packageId) {
                return ['success' => false, 'message' => 'Please select an SMS package or provide custom amount.'];
            }
            $package = SmsPackage::on('central')->findOrFail($packageId);
            $credits = (int) $package->credits;
            $totalAmount = (float) $package->price;
            $packageName = "SMS Package: {$package->name} ({$package->credits} Credits)";
        }

        $tenant = Tenant::on('central')->find($id);
        $billingEmail = $tenant?->contact_email
            ?? $tenant?->owner?->email
            ?? ($tenant?->data['admin_email'] ?? null);

        $invoice = Invoice::on('central')->create([
            'tenant_id' => $id,
            'tenant_name' => $id,
            'tenant_domain' => $tenant?->domains->first()?->domain ?? $id,
            'plan_name' => $packageName,
            'subtotal' => $totalAmount,
            'total_amount' => $totalAmount,
            'paid_amount' => 0.0,
            'due_amount' => $totalAmount,
            'status' => Invoice::STATUS_PENDING,
            'payment_method' => $selectedGateway,
            'billing_email' => $billingEmail ?? ('billing@'.($tenant?->domains->first()?->domain ?? 'maccpro.test')),
            'billing_phone' => $tenant?->contact_phone,
            'notes' => "Recharge {$credits} SMS credits via {$selectedGateway}",
            'invoice_date' => now(),
            'due_date' => now()->addDays(7),
        ]);

        $centralUrl = rtrim((string) env('CENTRAL_PAYMENT_URL', config('app.url', 'http://localhost')), '/');
        $paymentUrl = "{$centralUrl}/invoices/{$invoice->id}/payment";

        if ($selectedGateway === 'bkash' && $gatewayService->isAvailable('bkash')) {
            $paymentUrl = "{$centralUrl}/invoices/{$invoice->id}/payment/bkash/create";
        } elseif ($selectedGateway === 'piprapay' && $gatewayService->isAvailable('piprapay')) {
            $paymentUrl = "{$centralUrl}/invoices/{$invoice->id}/payment/piprapay/create";
        } elseif ($selectedGateway === 'uddoktapay' && $gatewayService->isAvailable('uddoktapay')) {
            $paymentUrl = "{$centralUrl}/invoices/{$invoice->id}/payment/uddoktapay/create";
        }

        return [
            'success' => true,
            'invoice_id' => $invoice->id,
            'payment_url' => $paymentUrl,
            'message' => 'Pending recharge invoice created.',
        ];
    }

    public function sendSms(array $numbers, string $message, ?string $tenantId = null): array
    {
        $id = $this->resolveTenantId($tenantId);

        return app(SmsService::class)->sendViaCentralGateway($id, $numbers, $message);
    }

    public function getSubscriptionDetails(?string $tenantId = null): array
    {
        $id = $this->resolveTenantId($tenantId);
        $data = app(GetTenantSubscriptionDetailsAction::class)->run($id);
        $data['activeGateways'] = app(CentralPaymentGatewayService::class)->getActiveGateways();

        return $data;
    }

    public function changePlan(string $planSlug, string $billingPeriod = 'monthly', ?string $tenantId = null): array
    {
        $id = $this->resolveTenantId($tenantId);
        if (! $id) {
            return ['success' => false, 'message' => 'Unable to resolve tenant store context.'];
        }

        $tenant = Tenant::on('central')->findOrFail($id);
        $plan = Plan::on('central')->where('slug', $planSlug)->firstOrFail();

        $billingPeriod = in_array(strtolower($billingPeriod), ['monthly', 'yearly'], true) ? strtolower($billingPeriod) : 'monthly';
        $planPrice = (float) $plan->getPriceForPeriod($billingPeriod);

        if ($planPrice <= 0) {
            app(ChangeTenantPlanAction::class)->run($tenant, $plan->slug, ['billing_period' => $billingPeriod]);

            return [
                'success' => true,
                'is_redirect' => false,
                'message' => "Subscription plan updated to '".ucfirst($plan->name)."' successfully.",
            ];
        }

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

        return [
            'success' => true,
            'is_redirect' => true,
            'invoice_id' => $invoice->id,
            'payment_url' => "{$centralUrl}/invoices/{$invoice->id}/payment",
            'message' => 'Pending subscription invoice created.',
        ];
    }

    public function getInvoicePaymentUrl(int $invoiceId, ?string $tenantId = null): string
    {
        $centralUrl = rtrim((string) env('CENTRAL_PAYMENT_URL', config('app.url', 'http://localhost')), '/');

        return "{$centralUrl}/invoices/{$invoiceId}/payment";
    }

    public function getInvoice(int $invoiceId, ?string $tenantId = null): ?array
    {
        $id = $this->resolveTenantId($tenantId);
        $query = Invoice::on('central')->where('id', $invoiceId);
        if ($id) {
            $query->where('tenant_id', $id);
        }

        $invoice = $query->first();
        if (! $invoice) {
            return null;
        }

        $tenant = Tenant::on('central')->find($invoice->tenant_id);

        return [
            'invoice' => $invoice->toArray(),
            'tenant' => $tenant ? $tenant->toArray() : null,
        ];
    }

    public function purchaseResourceAddon(string $addonType, int $quantity, ?string $tenantId = null): array
    {
        $id = $this->resolveTenantId($tenantId);
        if (! $id) {
            return ['success' => false, 'message' => 'Unable to resolve tenant context.'];
        }

        $tenant = Tenant::on('central')->find($id);
        if (! $tenant) {
            return ['success' => false, 'message' => 'Tenant profile not found.'];
        }

        $unitPrices = [
            'users' => 250.00,
            'warehouses' => 500.00,
            'orders' => 300.00,
        ];
        $price = ($unitPrices[$addonType] ?? 200.00) * $quantity;

        app(PurchaseResourceAddonAction::class)->run($tenant, $addonType, $quantity, $price);

        return [
            'success' => true,
            'message' => "Resource capacity for {$addonType} increased successfully!",
        ];
    }

    public function submitSupportRequest(array $payload, ?string $tenantId = null): array
    {
        $id = $this->resolveTenantId($tenantId);
        if (! $id) {
            return ['success' => false, 'message' => 'Tenant context not found.'];
        }

        if (! Schema::connection('central')->hasTable('support_requests')) {
            return ['success' => false, 'message' => 'Support system is not available on central.'];
        }

        $tenant = Tenant::on('central')->find($id);

        $ticket = SupportRequest::on('central')->create([
            'tenant_id' => $id,
            'tenant_name' => $id,
            'tenant_contact_email' => (string) ($tenant?->contact_email ?? ''),
            'tenant_contact_phone' => (string) ($tenant?->contact_phone ?? ''),
            'requester_name' => (string) ($payload['requester_name'] ?? $tenant?->admin_name ?? ''),
            'requester_email' => (string) ($payload['requester_email'] ?? $tenant?->admin_email ?? ''),
            'subject' => (string) ($payload['subject'] ?? 'Support Inquiry'),
            'message' => (string) ($payload['message'] ?? ''),
            'status' => 'open',
        ]);

        return [
            'success' => true,
            'ticket_id' => $ticket->id,
            'message' => 'Support request submitted successfully.',
        ];
    }

    public function syncHeartbeat(array $metrics, ?string $tenantId = null): array
    {
        $id = $this->resolveTenantId($tenantId);
        $tenant = Tenant::on('central')->find($id);
        if (! $tenant) {
            return ['success' => false, 'message' => 'Tenant not found.'];
        }

        $updateData = ['server_last_heartbeat_at' => now()];
        if (isset($metrics['storage_bytes_used'])) {
            $updateData['storage_bytes_used'] = (int) $metrics['storage_bytes_used'];
        }
        $existing = is_array($tenant->usage_stats) ? $tenant->usage_stats : [];
        $updateData['usage_stats'] = array_merge($existing, $metrics, ['last_heartbeat_at' => now()->toIso8601String()]);
        $tenant->update($updateData);

        $imageWallet = TenantImageWallet::on('central')->where('tenant_id', $tenant->id)->first();
        $smsWallet = TenantSmsWallet::on('central')->where('tenant_id', $tenant->id)->first();

        return [
            'success' => true,
            'status' => [
                'tenant_id' => $tenant->id,
                'is_active' => (bool) $tenant->is_active,
                'is_suspended' => (bool) $tenant->is_suspended,
                'plan' => $tenant->plan,
                'wallets' => [
                    'image_credits' => $imageWallet?->balance_credits ?? 0,
                    'sms_credits' => $smsWallet?->balance_credits ?? 0,
                ],
            ],
        ];
    }

    public function verifySuperAdminAccess(int $superAdminId, string $tenantId): array
    {
        $user = DB::connection('central')->table('users')
            ->where('id', $superAdminId)
            ->where('is_super_admin', true)
            ->first();

        if (! $user) {
            return ['valid' => false, 'message' => 'Invalid super admin credentials.'];
        }

        return [
            'valid' => true,
            'super_admin' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ];
    }

    public function verifyPartnerSupportAccess(string $sessionId, int $partnerId, string $tenantId): array
    {
        if (! Schema::connection('central')->hasTable('partner_support_sessions')) {
            return ['valid' => false, 'message' => 'Partner support subsystem is not available on central.'];
        }

        $session = DB::connection('central')->table('partner_support_sessions')
            ->where('session_token_id', $sessionId)
            ->where('partner_id', $partnerId)
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->whereNull('revoked_at')
            ->first();

        if (! $session) {
            return ['valid' => false, 'message' => 'Support session is invalid, expired, or has been revoked.'];
        }

        return [
            'valid' => true,
            'session' => [
                'id' => $session->id,
                'partner_id' => $session->partner_id,
            ],
        ];
    }
}
