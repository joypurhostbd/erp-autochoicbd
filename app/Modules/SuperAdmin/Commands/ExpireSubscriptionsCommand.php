<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Commands;

use App\Modules\SuperAdmin\Models\Subscription;
use Illuminate\Console\Command;

/**
 * Auto-expire subscriptions whose end date has passed.
 *
 * Intended to be scheduled daily via Laravel scheduler:
 *     $schedule->command('subscriptions:expire-daily')->daily();
 */
class ExpireSubscriptionsCommand extends Command
{
    protected $signature = 'subscriptions:expire-daily';

    protected $description = 'Mark expired subscriptions as expired and sync tenant status.';

    public function handle(): int
    {
        $subscriptions = Subscription::whereIn('status', [
            Subscription::STATUS_ACTIVE,
            Subscription::STATUS_TRIAL,
            Subscription::STATUS_PAST_DUE,
        ])
            ->whereNotNull('ends_at')
            ->where('ends_at', '<', now())
            ->get();

        $graceDays = (int) config('superadmin.subscription_grace_period_days', 7);
        $pastDueCount = 0;
        $expiredCount = 0;

        foreach ($subscriptions as $subscription) {
            $graceEnd = $subscription->ends_at->copy()->addDays($graceDays);
            $tenant = $subscription->tenant;

            if (now()->lessThanOrEqualTo($graceEnd)) {
                // Within grace period: mark as past_due, keep tenant active in read-only mode
                if ($subscription->status !== Subscription::STATUS_PAST_DUE) {
                    $subscription->markAsPastDue();
                    $pastDueCount++;
                }
            } else {
                // Beyond grace period: hard expire and deactivate tenant
                $subscription->expire();

                if ($tenant) {
                    $tenant->update([
                        'is_active' => false,
                        'notes' => ($tenant->notes ? $tenant->notes."\n" : '')
                            .'Auto-expired (grace period ended) on '.now()->toDateString(),
                    ]);
                }

                $expiredCount++;
            }
        }

        $this->info("Processed subscriptions: {$pastDueCount} in grace period (past_due), {$expiredCount} fully expired.");

        return self::SUCCESS;
    }
}
