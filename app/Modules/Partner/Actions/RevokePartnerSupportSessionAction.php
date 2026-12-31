<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Enums\PartnerSupportSessionStatus;
use App\Modules\Partner\Exceptions\SupportSessionException;
use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Models\PartnerSupportSession;
use App\Modules\Partner\Models\PartnerUser;
use App\Ship\Abstracts\Actions\Action;

/**
 * Revokes an active partner support session immediately.
 */
class RevokePartnerSupportSessionAction extends Action
{
    public function rules(): array
    {
        return [
            'session_id' => 'required|string',
        ];
    }

    public function run(
        Partner $partner,
        string $sessionId,
        ?PartnerUser $revokedBy = null,
        ?string $reason = null
    ): PartnerSupportSession {
        return $this->transaction(function () use ($partner, $sessionId, $revokedBy, $reason) {
            /** @var PartnerSupportSession|null $session */
            $session = PartnerSupportSession::where('partner_id', $partner->id)
                ->where(function ($query) use ($sessionId) {
                    $query->where('session_token_id', $sessionId)
                        ->orWhere('id', $sessionId);
                })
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
                'revoked_by_user_id' => $revokedBy?->id,
                'revocation_reason' => $reason,
            ]);

            return $session->fresh();
        });
    }
}
