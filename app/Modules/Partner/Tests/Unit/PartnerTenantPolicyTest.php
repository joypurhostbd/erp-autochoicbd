<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Identity\Models\User;
use App\Modules\Partner\Enums\PartnerUserRole;
use App\Modules\Partner\Tests\PartnerTestCase;
use App\Modules\SuperAdmin\Policies\TenantPolicy;

class PartnerTenantPolicyTest extends PartnerTestCase
{
    protected TenantPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new TenantPolicy;
    }

    public function test_partner_staff_can_view_and_manage_own_tenant(): void
    {
        $partner = $this->createPartner();
        $staff = $this->createPartnerUser($partner, ['role' => PartnerUserRole::PARTNER_ADMIN]);

        $ownTenant = $this->createTenant([
            'id' => 'own-store',
            'partner_id' => $partner->id,
        ]);

        $this->assertTrue($this->policy->viewAny($staff));
        $this->assertTrue($this->policy->view($staff, $ownTenant));
        $this->assertTrue($this->policy->update($staff, $ownTenant));
        $this->assertTrue($this->policy->suspend($staff, $ownTenant));
        $this->assertTrue($this->policy->activate($staff, $ownTenant));
        // Staff cannot permanently delete
        $this->assertFalse($this->policy->delete($staff, $ownTenant));
    }

    public function test_partner_staff_cannot_view_or_manage_another_partners_tenant(): void
    {
        $partner1 = $this->createPartner();
        $partner2 = $this->createPartner();

        $staff1 = $this->createPartnerUser($partner1);

        $tenantPartner2 = $this->createTenant([
            'id' => 'other-store',
            'partner_id' => $partner2->id,
        ]);

        $this->assertFalse($this->policy->view($staff1, $tenantPartner2));
        $this->assertFalse($this->policy->update($staff1, $tenantPartner2));
        $this->assertFalse($this->policy->suspend($staff1, $tenantPartner2));
        $this->assertFalse($this->policy->activate($staff1, $tenantPartner2));
    }

    public function test_super_admin_user_retains_full_tenant_governance(): void
    {
        $superAdmin = User::on('central')->create([
            'name' => 'Super Admin',
            'email' => 'superadmin@maccpro.test',
            'password' => bcrypt('Secret123!'),
            'is_super_admin' => true,
        ]);

        $partner = $this->createPartner();
        $tenant = $this->createTenant([
            'id' => 'any-store',
            'partner_id' => $partner->id,
        ]);

        $this->assertTrue($this->policy->viewAny($superAdmin));
        $this->assertTrue($this->policy->view($superAdmin, $tenant));
        $this->assertTrue($this->policy->create($superAdmin));
        $this->assertTrue($this->policy->update($superAdmin, $tenant));
        $this->assertTrue($this->policy->suspend($superAdmin, $tenant));
        $this->assertTrue($this->policy->delete($superAdmin, $tenant));
    }
}
