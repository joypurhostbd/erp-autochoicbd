<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Dtos\RegisterPartnerDomainDto;
use App\Modules\Partner\Enums\PartnerDomainStatus;
use App\Modules\Partner\Enums\PartnerDomainType;
use App\Modules\Partner\Exceptions\DomainAlreadyRegisteredException;
use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Models\PartnerDomain;
use App\Ship\Abstracts\Actions\Action;
use App\Support\TenantDomain;
use Stancl\Tenancy\Database\Models\Domain;

/**
 * Registers a new subdomain or custom domain for a Partner.
 */
class RegisterPartnerDomainAction extends Action
{
    public function rules(): array
    {
        return [
            'partner_id' => 'required|integer',
            'domain' => 'required|string|max:255',
        ];
    }

    public function run(RegisterPartnerDomainDto $dto): PartnerDomain
    {
        return $this->transaction(function () use ($dto) {
            Partner::findOrFail($dto->partner_id);

            $normalizedDomain = TenantDomain::normalizeForStorage($dto->domain);

            // Assert domain uniqueness across partner domains and tenant store domains
            if (PartnerDomain::where('domain', $normalizedDomain)->exists()) {
                throw DomainAlreadyRegisteredException::forDomain($normalizedDomain);
            }

            if (Domain::where('domain', $normalizedDomain)->exists()) {
                throw DomainAlreadyRegisteredException::forDomain($normalizedDomain);
            }

            // If designated as primary, clear primary flag on other domains of this partner
            if ($dto->is_primary) {
                PartnerDomain::where('partner_id', $dto->partner_id)
                    ->update(['is_primary' => false]);
            }

            $isSubdomain = ($dto->type === PartnerDomainType::SUBDOMAIN);

            // Platform subdomains are pre-verified under platform wildcard DNS
            $status = $isSubdomain ? PartnerDomainStatus::ACTIVE : PartnerDomainStatus::PENDING_VERIFICATION;
            $verifiedAt = $isSubdomain ? now() : null;
            $sslStatus = $isSubdomain ? 'active' : 'pending';
            $verificationToken = $isSubdomain ? null : PartnerDomain::generateVerificationToken();

            return PartnerDomain::create([
                'partner_id' => $dto->partner_id,
                'domain' => $normalizedDomain,
                'type' => $dto->type,
                'is_primary' => $dto->is_primary,
                'dns_verification_token' => $verificationToken,
                'dns_verified_at' => $verifiedAt,
                'ssl_status' => $sslStatus,
                'status' => $status,
                'metadata' => $dto->metadata,
            ]);
        });
    }
}
