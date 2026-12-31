<?php

declare(strict_types=1);

namespace App\Modules\Partner\Dtos;

use App\Modules\Partner\Enums\PartnerDomainType;
use App\Ship\Abstracts\Dtos\Dto;
use App\Support\TenantDomain;

class RegisterPartnerDomainDto extends Dto
{
    public function __construct(
        public int $partner_id,
        public string $domain,
        public PartnerDomainType $type = PartnerDomainType::SUBDOMAIN,
        public bool $is_primary = false,
        public ?array $metadata = null,
    ) {}

    public static function fromValidated(array $data, int $partnerId): static
    {
        $domain = TenantDomain::normalizeForStorage((string) $data['domain']);
        $type = isset($data['type'])
            ? (is_string($data['type']) ? PartnerDomainType::from($data['type']) : $data['type'])
            : PartnerDomainType::SUBDOMAIN;
        $isPrimary = filter_var($data['is_primary'] ?? false, FILTER_VALIDATE_BOOLEAN);

        return new static(
            partner_id: $partnerId,
            domain: $domain,
            type: $type,
            is_primary: $isPrimary,
            metadata: isset($data['metadata']) && is_array($data['metadata']) ? $data['metadata'] : null,
        );
    }
}
