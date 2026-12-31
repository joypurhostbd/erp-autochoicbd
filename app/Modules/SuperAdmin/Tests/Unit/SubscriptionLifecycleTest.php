<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Tests\Unit;

use App\Modules\SuperAdmin\Models\Subscription;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for Subscription model lifecycle.
 */
class SubscriptionLifecycleTest extends TestCase
{
    public function test_subscription_status_constants_are_defined(): void
    {
        $this->assertEquals('trial', Subscription::STATUS_TRIAL);
        $this->assertEquals('active', Subscription::STATUS_ACTIVE);
        $this->assertEquals('past_due', Subscription::STATUS_PAST_DUE);
        $this->assertEquals('cancelled', Subscription::STATUS_CANCELLED);
        $this->assertEquals('expired', Subscription::STATUS_EXPIRED);
    }

    public function test_subscription_has_correct_connection(): void
    {
        $subscription = new Subscription;

        $this->assertEquals('central', $subscription->getConnectionName());
    }

    public function test_subscription_fillable_attributes(): void
    {
        $subscription = new Subscription;

        $expected = [
            'tenant_id', 'plan_id', 'partner_id', 'partner_package_id', 'status', 'starts_at', 'trial_ends_at',
            'ends_at', 'cancelled_at', 'cancel_reason', 'billing_period',
            'amount', 'currency', 'auto_renew', 'metadata', 'entitlement_snapshot',
        ];

        $this->assertEquals($expected, $subscription->getFillable());
    }

    public function test_subscription_casts(): void
    {
        $subscription = new Subscription;

        $casts = $subscription->getCasts();

        $this->assertArrayHasKey('starts_at', $casts);
        $this->assertArrayHasKey('ends_at', $casts);
        $this->assertArrayHasKey('trial_ends_at', $casts);
        $this->assertArrayHasKey('cancelled_at', $casts);
        $this->assertArrayHasKey('auto_renew', $casts);
    }
}
