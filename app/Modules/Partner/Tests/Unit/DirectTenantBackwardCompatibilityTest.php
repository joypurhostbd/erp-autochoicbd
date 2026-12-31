<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Contracts\PartnerRepositoryInterface;
use App\Modules\Partner\Tests\PartnerTestCase;
use App\Modules\SuperAdmin\Models\Subscription;
use App\Modules\SuperAdmin\Models\Tenant;

class DirectTenantBackwardCompatibilityTest extends PartnerTestCase
{
    public function test_direct_tenant_has_null_partner_and_operates_normally(): void
    {
        $tenant = Tenant::create([
            'id' => 'direct-store-1',
            'admin_name' => 'Direct Customer',
            'admin_email' => 'customer@direct.example',
            'plan' => 'standard-erp',
            'is_active' => true,
            'partner_id' => null,
        ]);

        $this->assertNull($tenant->partner_id);
        $this->assertNull($tenant->partner_package_id);
        $this->assertNull($tenant->partner);
        $this->assertNull($tenant->partnerPackage);
        $this->assertFalse($tenant->isPartnerTenant());
    }

    public function test_partner_tenant_associates_with_partner_and_package(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan);
        $package = $this->createPackage($partner, $contract, $plan);

        $partnerTenant = Tenant::create([
            'id' => 'partner-store-1',
            'admin_name' => 'Reseller Customer',
            'admin_email' => 'customer@resold.example',
            'plan' => $plan->slug,
            'is_active' => true,
            'partner_id' => $partner->id,
            'partner_package_id' => $package->id,
        ]);

        $this->assertSame($partner->id, $partnerTenant->partner_id);
        $this->assertSame($package->id, $partnerTenant->partner_package_id);
        $this->assertTrue($partnerTenant->isPartnerTenant());
        $this->assertNotNull($partnerTenant->partner);
        $this->assertSame($partner->name, $partnerTenant->partner->name);
        $this->assertNotNull($partnerTenant->partnerPackage);
        $this->assertSame($package->name, $partnerTenant->partnerPackage->name);
    }

    public function test_scope_for_partner_filters_correctly(): void
    {
        $partner1 = $this->createPartner(['name' => 'Partner One']);
        $partner2 = $this->createPartner(['name' => 'Partner Two']);

        Tenant::create(['id' => 'direct-t1', 'partner_id' => null]);
        Tenant::create(['id' => 'p1-t1', 'partner_id' => $partner1->id]);
        Tenant::create(['id' => 'p1-t2', 'partner_id' => $partner1->id]);
        Tenant::create(['id' => 'p2-t1', 'partner_id' => $partner2->id]);

        $p1Tenants = Tenant::query()->forPartner($partner1->id)->pluck('id')->all();
        $this->assertSame(['p1-t1', 'p1-t2'], $p1Tenants);

        $p2Tenants = Tenant::query()->forPartner($partner2->id)->pluck('id')->all();
        $this->assertSame(['p2-t1'], $p2Tenants);
    }

    public function test_subscription_with_partner_and_entitlement_snapshot(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan);
        $package = $this->createPackage($partner, $contract, $plan);

        $snapshot = $package->buildEntitlementSnapshot();

        $subscription = Subscription::create([
            'tenant_id' => 'partner-store-1',
            'plan_id' => $plan->id,
            'partner_id' => $partner->id,
            'partner_package_id' => $package->id,
            'status' => Subscription::STATUS_ACTIVE,
            'amount' => 1400.00,
            'billing_period' => 'monthly',
            'entitlement_snapshot' => $snapshot,
        ]);

        $this->assertSame($partner->id, $subscription->partner_id);
        $this->assertSame($package->id, $subscription->partner_package_id);
        $this->assertIsArray($subscription->entitlement_snapshot);
        $this->assertSame($package->id, $subscription->entitlement_snapshot['package_id']);
        $this->assertNotNull($subscription->partner);
        $this->assertNotNull($subscription->partnerPackage);
    }

    public function test_partner_repository_operations(): void
    {
        $repo = app(PartnerRepositoryInterface::class);

        $partner = $repo->create([
            'name' => 'Delta Telecom',
            'slug' => 'delta-telecom',
            'contact_email' => 'info@delta.example',
            'max_tenants_quota' => 15,
        ]);

        $found = $repo->findById($partner->id);
        $this->assertNotNull($found);
        $this->assertSame('Delta Telecom', $found->name);

        $bySlug = $repo->findBySlug('delta-telecom');
        $this->assertNotNull($bySlug);
        $this->assertSame($partner->id, $bySlug->id);

        $paginated = $repo->getAllPaginated(10, ['search' => 'Delta']);
        $this->assertGreaterThanOrEqual(1, $paginated->total());

        $updated = $repo->update($partner, ['contact_name' => 'Delta Admin']);
        $this->assertSame('Delta Admin', $updated->contact_name);

        $deleted = $repo->delete($partner);
        $this->assertTrue($deleted);
    }
}
