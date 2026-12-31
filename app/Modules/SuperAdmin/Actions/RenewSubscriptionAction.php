<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Models\Subscription;
use App\Ship\Abstracts\Actions\Action;
use Carbon\Carbon;

/**
 * Renew an existing subscription.
 */
class RenewSubscriptionAction extends Action
{
    public function run(Subscription $subscription, ?array $validated = null): Subscription
    {
        return $this->transaction(function () use ($subscription, $validated) {
            $newEndsAt = isset($validated['ends_at'])
                ? Carbon::parse($validated['ends_at'])
                : null;

            $subscription->renew($newEndsAt);

            return $subscription->fresh();
        });
    }

    public function rules(): array
    {
        return [
            'ends_at' => ['nullable', 'date', 'after:today'],
        ];
    }

    public function htmlResponse($subscription = null)
    {
        return redirect()
            ->route('superadmin.tenants.show', $subscription->tenant_id)
            ->with('success', 'Subscription renewed.');
    }

    public function jsonResponse($subscription = null, $status = 200)
    {
        return response()->json(['message' => 'Subscription renewed.', 'data' => $subscription], $status);
    }
}
