<?php

declare(strict_types=1);

namespace App\Modules\Partner\Dtos;

use App\Ship\Abstracts\Dtos\Dto;
use App\Support\TenantDomain;

class ProvisionPartnerTenantDto extends Dto
{
    public function __construct(
        public int $partner_id,
        public int $partner_package_id,
        public string $tenant_id,
        public string $domain,
        public string $admin_name,
        public string $admin_email,
        public string $admin_password,
        public ?string $contact_phone = null,
        public ?string $notes = null,
        public ?int $storage_destination_id = null,
        public bool $use_custom_db = false,
        public ?string $db_host = null,
        public ?int $db_port = null,
        public ?string $db_name = null,
        public ?string $db_username = null,
        public ?string $db_password = null,
    ) {}

    public static function fromValidated(array $data, int $partnerId): static
    {
        $domain = ! empty($data['domain']) ? TenantDomain::normalizeForStorage((string) $data['domain']) : '';
        $useCustomDb = filter_var($data['use_custom_db'] ?? false, FILTER_VALIDATE_BOOLEAN);

        return new static(
            partner_id: $partnerId,
            partner_package_id: (int) ($data['partner_package_id'] ?? $data['package_id']),
            tenant_id: (string) ($data['tenant_id'] ?? $data['id']),
            domain: $domain,
            admin_name: (string) ($data['admin_name'] ?? 'Admin'),
            admin_email: (string) $data['admin_email'],
            admin_password: (string) $data['admin_password'],
            contact_phone: ! empty($data['contact_phone']) ? (string) $data['contact_phone'] : null,
            notes: ! empty($data['notes']) ? (string) $data['notes'] : null,
            storage_destination_id: ! empty($data['storage_destination_id']) ? (int) $data['storage_destination_id'] : null,
            use_custom_db: $useCustomDb,
            db_host: ! empty($data['db_host']) ? (string) $data['db_host'] : null,
            db_port: ! empty($data['db_port']) ? (int) $data['db_port'] : null,
            db_name: ! empty($data['db_name']) ? (string) $data['db_name'] : null,
            db_username: ! empty($data['db_username']) ? (string) $data['db_username'] : null,
            db_password: ! empty($data['db_password']) ? (string) $data['db_password'] : null,
        );
    }
}
