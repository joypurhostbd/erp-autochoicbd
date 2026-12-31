<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Actions\CreatePartnerSupportSessionAction;
use App\Modules\Partner\Actions\RevokePartnerSupportSessionAction;
use App\Modules\Partner\Dtos\CreateSupportSessionDto;
use App\Modules\Partner\Enums\PartnerSupportSessionStatus;
use App\Modules\Partner\Enums\PartnerUserRole;
use App\Modules\Partner\Exceptions\SupportSessionException;
use App\Modules\Partner\Tests\PartnerTestCase;

class RevokePartnerSupportSessionActionTest extends PartnerTestCase
{
    protected CreatePartnerSupportSessionAction $createAction;

    protected RevokePartnerSupportSessionAction $revokeAction;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createAction = app(CreatePartnerSupportSessionAction::class);
        $this->revokeAction = app(RevokePartnerSupportSessionAction::class);
    }

    public function test_revokes_active_support_session_by_session_token_id(): void
    {
        $partner = $this->createPartner();
        $owner = $this->createPartnerUser($partner, ['role' => PartnerUserRole::PARTNER_OWNER]);
        $agent = $this->createPartnerUser($partner, ['role' => PartnerUserRole::SUPPORT_AGENT]);
        $tenant = $this->createTenantForPartner($partner, ['id' => 'store-to-revoke']);

        $tokenDto = $this->createAction->run(
            $partner,
            $agent,
            new CreateSupportSessionDto(tenantId: 'store-to-revoke')
        );

        $revokedSession = $this->revokeAction->run(
            $partner,
            $tokenDto->sessionId,
            $owner,
            'Customer issue resolved ahead of schedule'
        );

        $this->assertSame(PartnerSupportSessionStatus::REVOKED, $revokedSession->status);
        $this->assertNotNull($revokedSession->revoked_at);
        $this->assertSame($owner->id, $revokedSession->revoked_by_user_id);
        $this->assertSame('Customer issue resolved ahead of schedule', $revokedSession->revocation_reason);
        $this->assertTrue($revokedSession->isRevoked());
        $this->assertFalse($revokedSession->isActive());
    }

    public function test_cannot_revoke_already_revoked_session(): void
    {
        $partner = $this->createPartner();
        $agent = $this->createPartnerUser($partner, ['role' => PartnerUserRole::SUPPORT_AGENT]);
        $tenant = $this->createTenantForPartner($partner, ['id' => 'store-twice']);

        $tokenDto = $this->createAction->run(
            $partner,
            $agent,
            new CreateSupportSessionDto(tenantId: 'store-twice')
        );

        $this->revokeAction->run($partner, $tokenDto->sessionId, $agent, 'First revocation');

        $this->expectException(SupportSessionException::class);
        $this->revokeAction->run($partner, $tokenDto->sessionId, $agent, 'Second revocation');
    }

    public function test_cannot_revoke_session_belonging_to_another_partner(): void
    {
        $partnerA = $this->createPartner(['slug' => 'partner-alpha']);
        $partnerB = $this->createPartner(['slug' => 'partner-beta']);
        $agentA = $this->createPartnerUser($partnerA, ['role' => PartnerUserRole::SUPPORT_AGENT]);
        $tenantA = $this->createTenantForPartner($partnerA, ['id' => 'store-alpha']);

        $tokenDto = $this->createAction->run(
            $partnerA,
            $agentA,
            new CreateSupportSessionDto(tenantId: 'store-alpha')
        );

        $this->expectException(SupportSessionException::class);
        $this->revokeAction->run($partnerB, $tokenDto->sessionId, null, 'Unauthorized attempt');
    }
}
