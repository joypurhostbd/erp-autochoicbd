<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Tests\Unit;

use App\Modules\SuperAdmin\Models\Tenant;
use Carbon\Carbon;
use Tests\TestCase;

class TenantGracePeriodTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_tenant_with_future_subscription_is_not_in_grace_period(): void
    {
        Carbon::setTestNow('2026-09-08 12:00:00');

        $tenant = new Tenant([
            'is_active' => true,
            'is_suspended' => false,
            'subscription_ends_at' => Carbon::parse('2026-09-20 12:00:00'),
        ]);

        $this->assertFalse($tenant->isInGracePeriod());
        $this->assertFalse($tenant->isHardExpired());
        $this->assertTrue($tenant->checkAccessStatus());
    }

    public function test_tenant_expired_yesterday_is_in_grace_period_and_accessible(): void
    {
        Carbon::setTestNow('2026-09-08 12:00:00');

        $tenant = new Tenant([
            'is_active' => true,
            'is_suspended' => false,
            'subscription_ends_at' => Carbon::parse('2026-09-07 12:00:00'),
        ]);

        $this->assertTrue($tenant->isExpired());
        $this->assertTrue($tenant->isInGracePeriod());
        $this->assertFalse($tenant->isHardExpired());
        $this->assertTrue($tenant->canBeAccessed());
        $this->assertTrue($tenant->checkAccessStatus());
        $this->assertTrue($tenant->isReadOnly());
        $this->assertGreaterThanOrEqual(5, $tenant->getGraceDaysRemaining());
    }

    public function test_tenant_expired_beyond_grace_period_enters_captive_renewal_mode(): void
    {
        Carbon::setTestNow('2026-09-08 12:00:00');

        $tenant = new Tenant([
            'is_active' => true,
            'is_suspended' => false,
            'subscription_ends_at' => Carbon::parse('2026-08-25 12:00:00'), // 14 days ago
        ]);

        $this->assertTrue($tenant->isExpired());
        $this->assertFalse($tenant->isInGracePeriod());
        $this->assertTrue($tenant->isHardExpired());
        $this->assertTrue($tenant->isCaptiveRenewal());
        $this->assertTrue($tenant->canBeAccessed());
        $this->assertTrue($tenant->checkAccessStatus());
        $this->assertTrue($tenant->isReadOnly());
    }

    public function test_suspended_tenant_is_denied_access_even_during_grace_window(): void
    {
        Carbon::setTestNow('2026-09-08 12:00:00');

        $tenant = new Tenant([
            'is_active' => true,
            'is_suspended' => true,
            'suspension_reason' => 'Violation of terms',
            'subscription_ends_at' => Carbon::parse('2026-09-07 12:00:00'),
        ]);

        $this->assertFalse($tenant->isInGracePeriod());
        $this->assertFalse($tenant->canBeAccessed());
        $this->assertIsString($tenant->checkAccessStatus());
        $this->assertStringContainsString('suspended', strtolower($tenant->checkAccessStatus()));
    }
}
