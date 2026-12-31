<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Enums\PartnerSupportSessionStatus;
use App\Modules\Partner\Enums\PartnerUserRole;
use App\Modules\Partner\Models\PartnerSupportSession;
use App\Modules\Partner\Tests\PartnerTestCase;
use Illuminate\Support\Str;

class PartnerSupportSessionModelTest extends PartnerTestCase
{
    public function test_relationships_and_status_helpers(): void
    {
        $partner = $this->createPartner();
        $agent = $this->createPartnerUser($partner, ['role' => PartnerUserRole::SUPPORT_AGENT]);
        $owner = $this->createPartnerUser($partner, ['role' => PartnerUserRole::PARTNER_OWNER]);
        $tenant = $this->createTenantForPartner($partner, ['id' => 'store-mod-01']);

        $session = PartnerSupportSession::create([
            'partner_id' => $partner->id,
            'partner_user_id' => $agent->id,
            'tenant_id' => $tenant->id,
            'session_token_id' => Str::uuid()->toString(),
            'role_scope' => 'support_restricted',
            'purpose' => 'Test session',
            'status' => PartnerSupportSessionStatus::ACTIVE,
            'started_at' => now(),
            'expires_at' => now()->addMinutes(30),
        ]);

        $this->assertTrue($session->isActive());
        $this->assertFalse($session->isRevoked());
        $this->assertFalse($session->isExpired());
        $this->assertSame($partner->id, $session->partner->id);
        $this->assertSame($agent->id, $session->partnerUser->id);

        // Revoke
        $session->update([
            'status' => PartnerSupportSessionStatus::REVOKED,
            'revoked_at' => now(),
            'revoked_by_user_id' => $owner->id,
        ]);

        $session->refresh();
        $this->assertTrue($session->isRevoked());
        $this->assertFalse($session->isActive());
        $this->assertSame($owner->id, $session->revokedBy->id);
    }

    public function test_scopes(): void
    {
        $partner1 = $this->createPartner(['slug' => 'p1']);
        $partner2 = $this->createPartner(['slug' => 'p2']);
        $agent1 = $this->createPartnerUser($partner1, ['role' => PartnerUserRole::SUPPORT_AGENT]);
        $agent2 = $this->createPartnerUser($partner2, ['role' => PartnerUserRole::SUPPORT_AGENT]);
        $tenant1 = $this->createTenantForPartner($partner1, ['id' => 't1']);
        $tenant2 = $this->createTenantForPartner($partner2, ['id' => 't2']);

        // Active session for partner 1
        PartnerSupportSession::create([
            'partner_id' => $partner1->id,
            'partner_user_id' => $agent1->id,
            'tenant_id' => $tenant1->id,
            'session_token_id' => Str::uuid()->toString(),
            'status' => PartnerSupportSessionStatus::ACTIVE,
            'started_at' => now(),
            'expires_at' => now()->addMinutes(30),
        ]);

        // Expired session for partner 1
        PartnerSupportSession::create([
            'partner_id' => $partner1->id,
            'partner_user_id' => $agent1->id,
            'tenant_id' => $tenant1->id,
            'session_token_id' => Str::uuid()->toString(),
            'status' => PartnerSupportSessionStatus::EXPIRED,
            'started_at' => now()->subMinutes(60),
            'expires_at' => now()->subMinutes(30),
        ]);

        // Active session for partner 2
        PartnerSupportSession::create([
            'partner_id' => $partner2->id,
            'partner_user_id' => $agent2->id,
            'tenant_id' => $tenant2->id,
            'session_token_id' => Str::uuid()->toString(),
            'status' => PartnerSupportSessionStatus::ACTIVE,
            'started_at' => now(),
            'expires_at' => now()->addMinutes(30),
        ]);

        $this->assertCount(2, PartnerSupportSession::active()->get());
        $this->assertCount(2, PartnerSupportSession::forPartner($partner1->id)->get());
        $this->assertCount(1, PartnerSupportSession::forPartner($partner1->id)->active()->get());
        $this->assertCount(1, PartnerSupportSession::forTenant('t2')->get());
    }
}
