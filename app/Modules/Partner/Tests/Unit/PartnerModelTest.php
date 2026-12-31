<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Enums\PartnerContractStatus;
use App\Modules\Partner\Enums\PartnerStatus;
use App\Modules\Partner\Enums\PartnerTier;
use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Tests\PartnerTestCase;

class PartnerModelTest extends PartnerTestCase
{
    public function test_partner_model_connection_is_central(): void
    {
        $partner = new Partner;
        $this->assertSame('central', $partner->getConnectionName());
    }

    public function test_partner_status_transitions_and_can_provision(): void
    {
        $partner = $this->createPartner([
            'status' => PartnerStatus::PENDING,
            'tier' => PartnerTier::STANDARD,
        ]);

        $this->assertFalse($partner->isActive());
        $this->assertFalse($partner->canProvision());

        // Update status to ACTIVE
        $partner->update(['status' => PartnerStatus::ACTIVE]);
        $partner->refresh();

        $this->assertTrue($partner->isActive());
        $this->assertSame(PartnerStatus::ACTIVE, $partner->status);
        $this->assertSame(PartnerTier::STANDARD, $partner->tier);
    }

    public function test_partner_active_contract_and_billing_account_relationships(): void
    {
        $partner = $this->createPartner(['status' => PartnerStatus::ACTIVE]);
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan, [
            'status' => PartnerContractStatus::ACTIVE,
        ]);
        $billingAccount = $this->createBillingAccount($partner, [
            'cached_balance' => 5000.00,
            'credit_limit' => 1000.00,
            'status' => 'active',
        ]);

        $this->assertNotNull($partner->activeContract);
        $this->assertSame($contract->contract_number, $partner->activeContract->contract_number);
        $this->assertNotNull($partner->billingAccount);
        $this->assertSame($billingAccount->account_number, $partner->billingAccount->account_number);
        $this->assertTrue($partner->canProvision());
    }

    public function test_partner_quota_verification(): void
    {
        $partner = $this->createPartner([
            'status' => PartnerStatus::ACTIVE,
            'max_tenants_quota' => 0, // Quota exhausted
        ]);

        $this->assertFalse($partner->hasAvailableTenantQuota());
        $this->assertFalse($partner->canProvision());
    }
}
