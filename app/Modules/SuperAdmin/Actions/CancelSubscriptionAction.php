<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Models\Subscription;
use App\Ship\Abstracts\Actions\Action;

/**
 * Cancel a subscription with an optional reason.
 */
class CancelSubscriptionAction extends Action
{
    public function run(Subscription $subscription, ?array $validated = null): Subscription
    {
        return $this->transaction(function () use ($subscription, $validated) {
            $subscription->cancel($validated['cancel_reason'] ?? null);

            return $subscription->fresh();
        });
    }

    public function rules(): array
    {
        return [
            'cancel_reason' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function htmlResponse($subscription = null)
    {
        return redirect()
            ->route('superadmin.tenants.show', $subscription->tenant_id)
            ->with('success', 'Subscription cancelled.');
    }

    public function jsonResponse($subscription = null, $status = 200)
    {
        return response()->json(['message' => 'Subscription cancelled.', 'data' => $subscription], $status);
    }
}
