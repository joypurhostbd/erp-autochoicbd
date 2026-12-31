<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Enums\PartnerUserRole;
use App\Modules\Partner\Policies\PartnerContractPolicy;
use App\Modules\Partner\Policies\PartnerPackagePolicy;
use App\Modules\Partner\Policies\PartnerPolicy;
use App\Modules\Partner\Policies\PartnerUserPolicy;
use App\Modules\Partner\Tests\PartnerTestCase;

class PartnerPoliciesTest extends PartnerTestCase
{
    public function test_partner_policy_view_and_update(): void
    {
        $partnerA = $this->createPartner(['name' => 'Partner Alpha']);
        $partnerB = $this->createPartner(['name' => 'Partner Beta']);

        $ownerA = $this->createPartnerUser($partnerA, ['role' => PartnerUserRole::PARTNER_OWNER]);
        $viewerA = $this->createPartnerUser($partnerA, ['role' => PartnerUserRole::VIEWER]);
        $ownerB = $this->createPartnerUser($partnerB, ['role' => PartnerUserRole::PARTNER_OWNER]);

        $policy = new PartnerPolicy;

        // Own partner: view is allowed for all staff
        $this->assertTrue($policy->view($ownerA, $partnerA));
        $this->assertTrue($policy->view($viewerA, $partnerA));

        // Cross partner: forbidden
        $this->assertFalse($policy->view($ownerA, $partnerB));
        $this->assertFalse($policy->view($ownerB, $partnerA));

        // Update: only admin/owner allowed
        $this->assertTrue($policy->update($ownerA, $partnerA));
        $this->assertFalse($policy->update($viewerA, $partnerA));
    }

    public function test_partner_policy_manage_billing(): void
    {
        $partner = $this->createPartner();

        $owner = $this->createPartnerUser($partner, ['role' => PartnerUserRole::PARTNER_OWNER]);
        $billingManager = $this->createPartnerUser($partner, ['role' => PartnerUserRole::BILLING_MANAGER]);
        $supportAgent = $this->createPartnerUser($partner, ['role' => PartnerUserRole::SUPPORT_AGENT]);

        $policy = new PartnerPolicy;

        $this->assertTrue($policy->manageBilling($owner, $partner));
        $this->assertTrue($policy->manageBilling($billingManager, $partner));
        $this->assertFalse($policy->manageBilling($supportAgent, $partner));
    }

    public function test_partner_user_policy_staff_management(): void
    {
        $partner = $this->createPartner();

        $owner = $this->createPartnerUser($partner, ['role' => PartnerUserRole::PARTNER_OWNER]);
        $admin = $this->createPartnerUser($partner, ['role' => PartnerUserRole::PARTNER_ADMIN]);
        $agent = $this->createPartnerUser($partner, ['role' => PartnerUserRole::SUPPORT_AGENT]);

        $policy = new PartnerUserPolicy;

        // viewAny and create
        $this->assertTrue($policy->viewAny($owner));
        $this->assertTrue($policy->viewAny($admin));
        $this->assertFalse($policy->viewAny($agent));

        $this->assertTrue($policy->create($owner));
        $this->assertFalse($policy->create($agent));

        // update
        $this->assertTrue($policy->update($owner, $agent));
        $this->assertTrue($policy->update($admin, $agent));
        $this->assertFalse($policy->update($admin, $owner)); // Admin cannot update Owner

        // delete
        $this->assertTrue($policy->delete($owner, $agent));
        $this->assertFalse($policy->delete($owner, $owner)); // Cannot delete self
        $this->assertFalse($policy->delete($admin, $owner)); // Cannot delete owner
    }

    public function test_partner_package_policy_rules(): void
    {
        $partnerA = $this->createPartner();
        $partnerB = $this->createPartner();

        $plan = $this->createPlan();
        $contractA = $this->createContract($partnerA, $plan);
        $packageA = $this->createPackage($partnerA, $contractA, $plan);

        $ownerA = $this->createPartnerUser($partnerA, ['role' => PartnerUserRole::PARTNER_OWNER]);
        $billingA = $this->createPartnerUser($partnerA, ['role' => PartnerUserRole::BILLING_MANAGER]);
        $ownerB = $this->createPartnerUser($partnerB, ['role' => PartnerUserRole::PARTNER_OWNER]);

        $policy = new PartnerPackagePolicy;

        // Own package
        $this->assertTrue($policy->view($ownerA, $packageA));
        $this->assertTrue($policy->create($ownerA));
        $this->assertTrue($policy->update($ownerA, $packageA));
        $this->assertTrue($policy->delete($ownerA, $packageA));

        // Billing role cannot manage packages
        $this->assertFalse($policy->create($billingA));
        $this->assertFalse($policy->update($billingA, $packageA));

        // Cross-partner package is forbidden
        $this->assertFalse($policy->view($ownerB, $packageA));
        $this->assertFalse($policy->update($ownerB, $packageA));
    }

    public function test_partner_contract_policy_rules(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan);

        $owner = $this->createPartnerUser($partner, ['role' => PartnerUserRole::PARTNER_OWNER]);
        $admin = $this->createPartnerUser($partner, ['role' => PartnerUserRole::PARTNER_ADMIN]);

        $policy = new PartnerContractPolicy;

        $this->assertTrue($policy->view($owner, $contract));
        $this->assertTrue($policy->view($admin, $contract));

        // Only owner can accept wholesale terms
        $this->assertTrue($policy->acceptTerms($owner, $contract));
        $this->assertFalse($policy->acceptTerms($admin, $contract));
    }
}
