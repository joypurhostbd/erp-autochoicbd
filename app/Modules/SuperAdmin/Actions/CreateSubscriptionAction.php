<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Contracts\SuperAdminRepositoryInterface;
use App\Modules\SuperAdmin\Models\Subscription;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Abstracts\Actions\Action;

/**
 * Create a new subscription for a tenant.
 */
class CreateSubscriptionAction extends Action
{
    public function __construct(
        protected SuperAdminRepositoryInterface $superAdminRepository,
    ) {}

    public function run(array $validated): Subscription
    {
        return $this->transaction(function () use ($validated) {
            // Cancel any existing active subscription for this tenant
            $existing = $this->superAdminRepository->findActiveSubscriptionByTenant($validated['tenant_id']);

            if ($existing) {
                $this->superAdminRepository->cancelSubscription($existing, 'Replaced by new subscription');
            }

            $subscription = $this->superAdminRepository->createSubscription([
                'tenant_id' => $validated['tenant_id'],
                'plan_id' => $validated['plan_id'],
                'status' => $validated['status'] ?? Subscription::STATUS_ACTIVE,
                'starts_at' => $validated['starts_at'] ?? now(),
                'trial_ends_at' => $validated['trial_ends_at'] ?? null,
                'ends_at' => $validated['ends_at'] ?? null,
                'billing_period' => $validated['billing_period'] ?? 'monthly',
                'amount' => $validated['amount'] ?? 0,
                'currency' => $validated['currency'] ?? 'USD',
                'auto_renew' => $validated['auto_renew'] ?? true,
                'metadata' => $validated['metadata'] ?? null,
            ]);

            // Sync the tenant's plan column
            $tenant = $this->superAdminRepository->findTenantById($validated['tenant_id']);
            if ($tenant && ! empty($validated['plan_slug'])) {
                $this->superAdminRepository->updateTenant($tenant, ['plan' => $validated['plan_slug']]);
            }

            return $subscription;
        });
    }

    public function rules(): array
    {
        return [
            'tenant_id' => ['required', 'string', 'exists:tenants,id'],
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'status' => ['nullable', 'string', 'in:trial,active'],
            'starts_at' => ['nullable', 'date'],
            'trial_ends_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
            'billing_period' => ['nullable', 'string', 'in:monthly,yearly,lifetime'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'max:3'],
            'auto_renew' => ['nullable', 'boolean'],
            'metadata' => ['nullable', 'array'],
        ];
    }

    public function htmlResponse($subscription = null)
    {
        return redirect()
            ->route('superadmin.tenants.show', $subscription->tenant_id)
            ->with('success', 'Subscription created.');
    }

    public function jsonResponse($subscription = null, $status = 201)
    {
        return response()->json(['message' => 'Subscription created.', 'data' => $subscription], $status);
    }
}
