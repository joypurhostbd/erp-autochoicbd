<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Enums\PartnerSupportSessionStatus;
use App\Modules\Partner\Exceptions\SupportSessionException;
use App\Modules\Partner\Models\PartnerSupportSession;
use App\Ship\Abstracts\Actions\Action;

/**
 * SuperAdmin platform kill-switch to immediately revoke any active partner support session.
 */
class CentrallyRevokeSupportSessionAction extends Action
{
    public function run(string $sessionId, ?int $superAdminUserId = null, ?string $reason = null): PartnerSupportSession
    {
        return $this->transaction(function () use ($sessionId, $superAdminUserId, $reason) {
            /** @var PartnerSupportSession|null $session */
            $session = PartnerSupportSession::where('session_token_id', $sessionId)
                ->orWhere('id', $sessionId)
                ->lockForUpdate()
                ->first();

            if (! $session) {
                throw SupportSessionException::sessionNotFound($sessionId);
            }

            if ($session->isRevoked()) {
                throw SupportSessionException::sessionAlreadyRevoked();
            }

            $session->update([
                'status' => PartnerSupportSessionStatus::REVOKED,
                'revoked_at' => now(),
                'revoked_by_user_id' => $superAdminUserId,
                'revocation_reason' => $reason ?: 'Revoked centrally by SuperAdmin platform governance kill-switch.',
            ]);

            return $session->fresh();
        });
    }
}
