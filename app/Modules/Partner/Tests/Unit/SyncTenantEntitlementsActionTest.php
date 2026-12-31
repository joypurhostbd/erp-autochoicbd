<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Actions\SyncTenantEntitlementsAction;
use App\Modules\Partner\Tests\PartnerTestCase;
use App\Modules\SuperAdmin\Models\Subscription;

class SyncTenantEntitlementsActionTest extends PartnerTestCase
{
    protected SyncTenantEntitlementsAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = new SyncTenantEntitlementsAction;
    }

    public function test_synchronizes_tenant_resource_limits_and_subscription_snapshot(): void
    {
        $partner = $this->createPartner();
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan);

        $crm = $this->createModule(['slug' => 'crm']);
        $sales = $this->createModule(['slug' => 'sales']);

        $package = $this->createPackage($partner, $contract, $plan, [
            'name' => 'Executive Reseller Tier',
            'slug' => 'exec-tier',
            'retail_price' => 2500.00,
            'max_users' => 15,
            'max_products' => 750,
            'max_warehouses' => 5,
            'max_orders_per_month' => 2500,
            'storage_limit_mb' => 5120,
            'default_sms_credits' => 500,
            'version' => 3,
        ]);
        $package->modules()->sync([$crm->id, $sales->id]);

        $tenant = $this->createTenant([
            'id' => 'store-alpha',
            'partner_id' => $partner->id,
            'partner_package_id' => $package->id,
        ]);

        $subscription = Subscription::create([
            'tenant_id' => $tenant->id,
            'partner_id' => $partner->id,
            'partner_package_id' => $package->id,
            'status' => Subscription::STATUS_ACTIVE,
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
            'billing_period' => 'monthly',
            'amount' => 2500.00,
            'currency' => 'BDT',
        ]);

        $result = $this->action->run($tenant, $package);

        $this->assertNotNull($result['snapshot']);
        $this->assertSame(3, $result['snapshot']['package_version']);
        $this->assertSame('exec-tier', $result['snapshot']['package_slug']);
        $this->assertContains('crm', $result['snapshot']['allowed_modules']);
        $this->assertContains('sales', $result['snapshot']['allowed_modules']);

        // Check tenant updated limits
        $updatedTenant = $result['tenant'];
        $this->assertSame(15, $updatedTenant->resource_limits['max_users']);
        $this->assertSame(750, $updatedTenant->resource_limits['max_products']);
        $this->assertSame(5, $updatedTenant->resource_limits['max_warehouses']);
        $this->assertSame(5120, $updatedTenant->resource_limits['storage_limit_mb']);
        $this->assertSame(3, $updatedTenant->resource_limits['package_version']);

        // Check subscription snapshot
        $updatedSub = $result['subscription'];
        $this->assertNotNull($updatedSub->entitlement_snapshot);
        $this->assertSame('Executive Reseller Tier', $updatedSub->entitlement_snapshot['package_name']);
        $this->assertSame(3, $updatedSub->entitlement_snapshot['package_version']);
    }
}
