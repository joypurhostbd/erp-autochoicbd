<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Actions\CreatePartnerSupportSessionAction;
use App\Modules\Partner\Dtos\CreateSupportSessionDto;
use App\Modules\Partner\Enums\PartnerStatus;
use App\Modules\Partner\Enums\PartnerSupportSessionStatus;
use App\Modules\Partner\Enums\PartnerUserRole;
use App\Modules\Partner\Exceptions\SupportSessionException;
use App\Modules\Partner\Models\PartnerSupportSession;
use App\Modules\Partner\Tests\PartnerTestCase;
use Illuminate\Support\Facades\Crypt;

class CreatePartnerSupportSessionActionTest extends PartnerTestCase
{
    protected CreatePartnerSupportSessionAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = app(CreatePartnerSupportSessionAction::class);
    }

    public function test_creates_active_support_session_with_valid_encrypted_token(): void
    {
        $partner = $this->createPartner();
        $agent = $this->createPartnerUser($partner, ['role' => PartnerUserRole::SUPPORT_AGENT]);
        $tenant = $this->createTenantForPartner($partner, ['id' => 'client-store-01']);

        $dto = CreateSupportSessionDto::fromArray([
            'tenant_id' => 'client-store-01',
            'purpose' => 'Investigate POS printer sync error',
            'support_ticket_id' => 'TICK-9082',
            'duration_minutes' => 45,
        ]);

        $result = $this->action->run($partner, $agent, $dto);

        $this->assertSame('client-store-01', $result->tenantId);
        $this->assertSame($partner->id, $result->partnerId);
        $this->assertSame('support_restricted', $result->roleScope);
        $this->assertSame(45, $result->durationMinutes);
        $this->assertNotEmpty($result->token);

        // Decrypt and assert token payload
        $payload = Crypt::decrypt($result->token);
        $this->assertSame('partner_support', $payload['type']);
        $this->assertSame($result->sessionId, $payload['session_id']);
        $this->assertSame($partner->id, $payload['partner_id']);
        $this->assertSame($agent->id, $payload['partner_user_id']);
        $this->assertSame('client-store-01', $payload['tenant_id']);
        $this->assertSame('support_restricted', $payload['role_scope']);

        // Assert database record in central database
        $session = PartnerSupportSession::where('session_token_id', $result->sessionId)->first();
        $this->assertNotNull($session);
        $this->assertSame(PartnerSupportSessionStatus::ACTIVE, $session->status);
        $this->assertSame('Investigate POS printer sync error', $session->purpose);
        $this->assertSame('TICK-9082', $session->support_ticket_id);
        $this->assertTrue($session->isActive());
    }

    public function test_partner_owner_and_admin_can_also_create_support_session(): void
    {
        $partner = $this->createPartner();
        $owner = $this->createPartnerUser($partner, ['role' => PartnerUserRole::PARTNER_OWNER]);
        $admin = $this->createPartnerUser($partner, ['role' => PartnerUserRole::PARTNER_ADMIN]);
        $tenant = $this->createTenantForPartner($partner, ['id' => 'client-store-02']);

        $dto = new CreateSupportSessionDto(tenantId: 'client-store-02');

        $resultOwner = $this->action->run($partner, $owner, $dto);
        $this->assertNotEmpty($resultOwner->token);

        $resultAdmin = $this->action->run($partner, $admin, $dto);
        $this->assertNotEmpty($resultAdmin->token);
    }

    public function test_unauthorized_staff_roles_cannot_create_support_session(): void
    {
        $partner = $this->createPartner();
        $billingManager = $this->createPartnerUser($partner, ['role' => PartnerUserRole::BILLING_MANAGER]);
        $viewer = $this->createPartnerUser($partner, ['role' => PartnerUserRole::VIEWER]);
        $tenant = $this->createTenantForPartner($partner, ['id' => 'client-store-03']);

        $dto = new CreateSupportSessionDto(tenantId: 'client-store-03');

        $this->expectException(SupportSessionException::class);
        $this->action->run($partner, $billingManager, $dto);

        $this->expectException(SupportSessionException::class);
        $this->action->run($partner, $viewer, $dto);
    }

    public function test_cannot_create_session_for_tenant_belonging_to_another_partner(): void
    {
        $partnerA = $this->createPartner(['slug' => 'partner-a']);
        $partnerB = $this->createPartner(['slug' => 'partner-b']);
        $agentA = $this->createPartnerUser($partnerA, ['role' => PartnerUserRole::SUPPORT_AGENT]);
        $tenantB = $this->createTenantForPartner($partnerB, ['id' => 'store-partner-b']);

        $dto = new CreateSupportSessionDto(tenantId: 'store-partner-b');

        $this->expectException(SupportSessionException::class);
        $this->action->run($partnerA, $agentA, $dto);
    }

    public function test_cannot_create_session_for_suspended_tenant(): void
    {
        $partner = $this->createPartner();
        $agent = $this->createPartnerUser($partner, ['role' => PartnerUserRole::SUPPORT_AGENT]);
        $tenant = $this->createTenantForPartner($partner, [
            'id' => 'suspended-store-01',
            'is_suspended' => true,
        ]);

        $dto = new CreateSupportSessionDto(tenantId: 'suspended-store-01');

        $this->expectException(SupportSessionException::class);
        $this->action->run($partner, $agent, $dto);
    }

    public function test_cannot_create_session_if_partner_is_not_active(): void
    {
        $partner = $this->createPartner(['status' => PartnerStatus::SUSPENDED]);
        $agent = $this->createPartnerUser($partner, ['role' => PartnerUserRole::SUPPORT_AGENT]);
        $tenant = $this->createTenantForPartner($partner, ['id' => 'store-01']);

        $dto = new CreateSupportSessionDto(tenantId: 'store-01');

        $this->expectException(SupportSessionException::class);
        $this->action->run($partner, $agent, $dto);
    }
}
