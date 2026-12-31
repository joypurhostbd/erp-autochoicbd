<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Models\PartnerPackage;
use App\Modules\Partner\Services\PartnerContext;
use App\Modules\Partner\Tests\PartnerTestCase;

class PartnerContextAndScopeTest extends PartnerTestCase
{
    public function test_partner_context_resolution_and_getters(): void
    {
        $context = app(PartnerContext::class);
        $this->assertFalse($context->hasPartner());
        $this->assertNull($context->partnerId());

        $partner = $this->createPartner();
        $context->setPartner($partner);

        $this->assertTrue($context->hasPartner());
        $this->assertSame($partner->id, $context->partnerId());
        $this->assertSame($partner->id, $context->getPartner()->id);

        $user = $this->createPartnerUser($partner);
        $context->setStaffUser($user);
        $this->assertSame($user->id, $context->getStaffUser()->id);

        $context->clear();
        $this->assertFalse($context->hasPartner());
        $this->assertNull($context->partnerId());
    }

    public function test_partner_scope_restricts_queries_to_current_partner(): void
    {
        $partnerA = $this->createPartner(['name' => 'Partner Alpha']);
        $partnerB = $this->createPartner(['name' => 'Partner Beta']);

        $plan = $this->createPlan();
        $contractA = $this->createContract($partnerA, $plan);
        $contractB = $this->createContract($partnerB, $plan);

        $packageA1 = $this->createPackage($partnerA, $contractA, $plan, ['name' => 'Package A1']);
        $packageA2 = $this->createPackage($partnerA, $contractA, $plan, ['name' => 'Package A2']);
        $packageB1 = $this->createPackage($partnerB, $contractB, $plan, ['name' => 'Package B1']);

        $context = app(PartnerContext::class);

        // When in Partner A context:
        $context->setPartner($partnerA);
        $packagesInA = PartnerPackage::all();
        $this->assertCount(2, $packagesInA);
        $this->assertTrue($packagesInA->contains('id', $packageA1->id));
        $this->assertTrue($packagesInA->contains('id', $packageA2->id));
        $this->assertFalse($packagesInA->contains('id', $packageB1->id));

        // When in Partner B context:
        $context->setPartner($partnerB);
        $packagesInB = PartnerPackage::all();
        $this->assertCount(1, $packagesInB);
        $this->assertTrue($packagesInB->contains('id', $packageB1->id));
        $this->assertFalse($packagesInB->contains('id', $packageA1->id));
    }

    public function test_partner_scope_auto_populates_partner_id_on_create(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan);

        $context = app(PartnerContext::class);
        $context->setPartner($partner);

        // Create package without explicitly setting partner_id
        $package = PartnerPackage::create([
            'partner_contract_id' => $contract->id,
            'platform_plan_id' => $plan->id,
            'name' => 'Auto Scoped Package',
            'slug' => 'auto-scoped-'.uniqid(),
            'retail_price' => 1500.00,
            'billing_period' => 'monthly',
        ]);

        $this->assertSame($partner->id, $package->partner_id);
    }

    public function test_scope_without_partner_scope_returns_all_records(): void
    {
        $partnerA = $this->createPartner(['name' => 'Partner Alpha']);
        $partnerB = $this->createPartner(['name' => 'Partner Beta']);

        $plan = $this->createPlan();
        $contractA = $this->createContract($partnerA, $plan);
        $contractB = $this->createContract($partnerB, $plan);

        $this->createPackage($partnerA, $contractA, $plan);
        $this->createPackage($partnerB, $contractB, $plan);

        $context = app(PartnerContext::class);
        $context->setPartner($partnerA);

        // Scoped query gives 1
        $this->assertCount(1, PartnerPackage::all());

        // Without scope gives all 2 (SuperAdmin view)
        $this->assertCount(2, PartnerPackage::query()->withoutPartnerScope()->get());
    }
}
