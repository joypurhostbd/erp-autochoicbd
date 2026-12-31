<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Dtos\CreateSupportSessionDto;
use App\Modules\Partner\Dtos\SupportSessionTokenDto;
use App\Modules\Partner\Enums\PartnerSupportSessionStatus;
use App\Modules\Partner\Exceptions\SupportSessionException;
use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Models\PartnerSupportSession;
use App\Modules\Partner\Models\PartnerUser;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

/**
 * Initiates an audited, short-lived partner support session into a tenant store.
 */
class CreatePartnerSupportSessionAction extends Action
{
    public const DEFAULT_DURATION_MINUTES = 30;

    public function rules(): array
    {
        return [
            'tenant_id' => 'required|string',
        ];
    }

    public function run(Partner $partner, PartnerUser $partnerUser, CreateSupportSessionDto $dto): SupportSessionTokenDto
    {
        // 1. Assert staff user belongs to this partner and has support permission
        if ($partnerUser->partner_id !== $partner->id || ! $partnerUser->canSupport() || ! $partnerUser->isActive()) {
            throw SupportSessionException::unauthorizedStaff();
        }

        // 2. Assert partner itself is active
        if (! $partner->isActive()) {
            throw new SupportSessionException("Partner organization [{$partner->name}] is not active.", 403);
        }

        // 3. Locate tenant and assert partner ownership
        /** @var Tenant|null $tenant */
        $tenant = Tenant::on('central')->where('id', $dto->tenantId)->first();

        if (! $tenant || (int) $tenant->partner_id !== (int) $partner->id) {
            throw SupportSessionException::tenantNotOwned($dto->tenantId);
        }

        if ($tenant->is_suspended) {
            throw SupportSessionException::tenantInactive($dto->tenantId, 'Store is suspended');
        }

        return $this->transaction(function () use ($partner, $partnerUser, $tenant, $dto) {
            $sessionId = Str::uuid()->toString();
            $startedAt = now();
            $expiresAt = now()->addMinutes($dto->durationMinutes);

            // Token payload - strict isolation, no SuperAdmin privileges
            $tokenPayload = [
                'type' => 'partner_support',
                'session_id' => $sessionId,
                'partner_id' => $partner->id,
                'partner_user_id' => $partnerUser->id,
                'tenant_id' => $tenant->id,
                'role_scope' => $dto->roleScope,
                'issued_at' => $startedAt->timestamp,
                'expires_at' => $expiresAt->timestamp,
            ];

            $token = Crypt::encrypt($tokenPayload);

            // Persist support session in central database
            PartnerSupportSession::create([
                'partner_id' => $partner->id,
                'partner_user_id' => $partnerUser->id,
                'tenant_id' => $tenant->id,
                'session_token_id' => $sessionId,
                'role_scope' => $dto->roleScope,
                'purpose' => $dto->purpose,
                'support_ticket_id' => $dto->supportTicketId,
                'permissions_snapshot' => $dto->permissionsSnapshot,
                'status' => PartnerSupportSessionStatus::ACTIVE,
                'ip_address' => $dto->ipAddress,
                'user_agent' => $dto->userAgent,
                'started_at' => $startedAt,
                'expires_at' => $expiresAt,
                'metadata' => $dto->metadata,
            ]);

            // Resolve primary launch domain for tenant
            $domain = $tenant->domains()->first()?->domain;
            $launchUrl = '';

            if ($domain) {
                $protocol = app()->runningInConsole() ? 'https' : (request()?->getScheme() ?? 'https');
                $port = request()?->getPort();
                $portStr = ($port && $port != 80 && $port != 443) ? ':'.$port : '';
                $launchUrl = $protocol.'://'.$domain.$portStr.'/partner/verify-support-token?token='.urlencode($token);
            }

            return new SupportSessionTokenDto(
                sessionId: $sessionId,
                partnerId: $partner->id,
                tenantId: $tenant->id,
                token: $token,
                launchUrl: $launchUrl,
                roleScope: $dto->roleScope,
                expiresAt: $expiresAt,
                durationMinutes: $dto->durationMinutes,
            );
        });
    }
}
