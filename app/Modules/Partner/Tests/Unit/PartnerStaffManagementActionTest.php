<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Actions\CreatePartnerStaffAction;
use App\Modules\Partner\Actions\DeletePartnerStaffAction;
use App\Modules\Partner\Actions\ListPartnerStaffAction;
use App\Modules\Partner\Actions\UpdatePartnerStaffAction;
use App\Modules\Partner\Dtos\CreatePartnerStaffDto;
use App\Modules\Partner\Dtos\UpdatePartnerStaffDto;
use App\Modules\Partner\Enums\PartnerUserRole;
use App\Modules\Partner\Tests\PartnerTestCase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PartnerStaffManagementActionTest extends PartnerTestCase
{
    public function test_create_partner_staff_action(): void
    {
        $partner = $this->createPartner();
        $action = app(CreatePartnerStaffAction::class);

        $dto = new CreatePartnerStaffDto(
            partner_id: $partner->id,
            name: 'John Staff',
            email: 'john@partner.example',
            password: 'SuperSecret123!',
            role: PartnerUserRole::BILLING_MANAGER,
        );

        $user = $action->run($dto);

        $this->assertSame('John Staff', $user->name);
        $this->assertSame('john@partner.example', $user->email);
        $this->assertSame(PartnerUserRole::BILLING_MANAGER, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('SuperSecret123!', $user->password));
    }

    public function test_create_partner_staff_action_rejects_duplicate_email(): void
    {
        $partner = $this->createPartner();
        $this->createPartnerUser($partner, ['email' => 'duplicate@partner.example']);

        $action = app(CreatePartnerStaffAction::class);
        $dto = new CreatePartnerStaffDto(
            partner_id: $partner->id,
            name: 'Another Staff',
            email: 'duplicate@partner.example',
            password: 'Password123!',
        );

        $this->expectException(ValidationException::class);
        $action->run($dto);
    }

    public function test_update_partner_staff_action_updates_details(): void
    {
        $partner = $this->createPartner();
        $staff = $this->createPartnerUser($partner, [
            'name' => 'Initial Name',
            'role' => PartnerUserRole::SUPPORT_AGENT,
        ]);

        $action = app(UpdatePartnerStaffAction::class);
        $dto = new UpdatePartnerStaffDto(
            name: 'Updated Name',
            role: PartnerUserRole::BILLING_MANAGER,
        );

        $updated = $action->run($staff, $dto);

        $this->assertSame('Updated Name', $updated->name);
        $this->assertSame(PartnerUserRole::BILLING_MANAGER, $updated->role);
    }

    public function test_update_partner_staff_action_protects_sole_owner(): void
    {
        $partner = $this->createPartner();
        $soleOwner = $this->createPartnerUser($partner, [
            'role' => PartnerUserRole::PARTNER_OWNER,
        ]);

        $action = app(UpdatePartnerStaffAction::class);
        $dto = new UpdatePartnerStaffDto(
            role: PartnerUserRole::PARTNER_ADMIN, // Attempt demoting sole owner
        );

        $this->expectException(ValidationException::class);
        $action->run($soleOwner, $dto);
    }

    public function test_delete_partner_staff_action_forbids_deleting_owner(): void
    {
        $partner = $this->createPartner();
        $owner = $this->createPartnerUser($partner, ['role' => PartnerUserRole::PARTNER_OWNER]);

        $action = app(DeletePartnerStaffAction::class);

        $this->expectException(ValidationException::class);
        $action->run($owner);
    }

    public function test_delete_partner_staff_action_deletes_normal_staff(): void
    {
        $partner = $this->createPartner();
        $agent = $this->createPartnerUser($partner, ['role' => PartnerUserRole::SUPPORT_AGENT]);

        $action = app(DeletePartnerStaffAction::class);
        $deleted = $action->run($agent);

        $this->assertTrue($deleted);
        $this->assertTrue($agent->fresh()->trashed());
    }

    public function test_list_partner_staff_action_paginates_and_filters(): void
    {
        $partner = $this->createPartner();
        $this->createPartnerUser($partner, ['name' => 'Support Bob', 'role' => PartnerUserRole::SUPPORT_AGENT]);
        $this->createPartnerUser($partner, ['name' => 'Billing Alice', 'role' => PartnerUserRole::BILLING_MANAGER]);
        $this->createPartnerUser($partner, ['name' => 'Viewer Charlie', 'role' => PartnerUserRole::VIEWER]);

        $action = app(ListPartnerStaffAction::class);

        $all = $action->run($partner->id, 10);
        $this->assertCount(3, $all->items());

        $filteredByRole = $action->run($partner->id, 10, ['role' => PartnerUserRole::BILLING_MANAGER->value]);
        $this->assertCount(1, $filteredByRole->items());
        $this->assertSame('Billing Alice', $filteredByRole->items()[0]->name);

        $filteredBySearch = $action->run($partner->id, 10, ['search' => 'Bob']);
        $this->assertCount(1, $filteredBySearch->items());
        $this->assertSame('Support Bob', $filteredBySearch->items()[0]->name);
    }
}
