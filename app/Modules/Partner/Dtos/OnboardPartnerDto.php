<?php

declare(strict_types=1);

namespace App\Modules\Partner\Dtos;

use App\Modules\Partner\Enums\PartnerStatus;
use App\Modules\Partner\Enums\PartnerTier;
use App\Ship\Abstracts\Dtos\Dto;
use Illuminate\Support\Str;

class OnboardPartnerDto extends Dto
{
    public function __construct(
        // Partner Profile
        public string $name,
        public string $contact_email,
        public ?string $slug = null,
        public PartnerTier|string $tier = PartnerTier::STANDARD,
        public PartnerStatus $status = PartnerStatus::ACTIVE,
        public ?string $contact_name = null,
        public ?string $contact_phone = null,
        public int $max_tenants_quota = 10,
        public ?string $notes = null,
        public ?array $metadata = null,

        // Wholesale Contract Envelope
        public int $platform_plan_id = 1,
        public float $wholesale_price = 0.00,
        public float $minimum_retail_price = 0.00,
        public int $maximum_retail_discount_percent = 0,
        public int $contract_max_tenants = 10,
        public string $billing_frequency = 'monthly',
        public ?array $allowed_modules = null,
        public ?array $resource_ceilings = null,

        // Initial Owner User
        public ?string $owner_name = null,
        public ?string $owner_email = null,
        public ?string $owner_password = null,

        // Initial Billing Floats
        public float $initial_credit_balance = 0.00,
        public float $credit_limit = 0.00,
    ) {
        if (empty($this->slug)) {
            $this->slug = Str::slug($this->name);
        }
        if (empty($this->owner_name)) {
            $this->owner_name = $this->contact_name ?: $this->name.' Admin';
        }
        if (empty($this->owner_email)) {
            $this->owner_email = $this->contact_email;
        }
    }

    public static function fromValidated(array $data): static
    {
        $tier = $data['tier'] instanceof PartnerTier
            ? $data['tier']
            : (PartnerTier::tryFrom((string) ($data['tier'] ?? '')) ?? (string) ($data['tier'] ?? PartnerTier::STANDARD->value));

        $status = isset($data['status'])
            ? ($data['status'] instanceof PartnerStatus ? $data['status'] : PartnerStatus::from((string) $data['status']))
            : PartnerStatus::ACTIVE;

        return new static(
            name: (string) $data['name'],
            contact_email: strtolower(trim((string) $data['contact_email'])),
            slug: ! empty($data['slug']) ? Str::slug((string) $data['slug']) : null,
            tier: $tier,
            status: $status,
            contact_name: isset($data['contact_name']) ? (string) $data['contact_name'] : null,
            contact_phone: isset($data['contact_phone']) ? (string) $data['contact_phone'] : null,
            max_tenants_quota: isset($data['max_tenants_quota']) ? (int) $data['max_tenants_quota'] : 10,
            notes: isset($data['notes']) ? (string) $data['notes'] : null,
            metadata: $data['metadata'] ?? null,

            platform_plan_id: (int) ($data['platform_plan_id'] ?? 1),
            wholesale_price: (float) ($data['wholesale_price'] ?? 0.00),
            minimum_retail_price: (float) ($data['minimum_retail_price'] ?? 0.00),
            maximum_retail_discount_percent: (int) ($data['maximum_retail_discount_percent'] ?? 0),
            contract_max_tenants: isset($data['contract_max_tenants']) ? (int) $data['contract_max_tenants'] : (isset($data['max_tenants_quota']) ? (int) $data['max_tenants_quota'] : 10),
            allowed_modules: (array) ($data['allowed_modules'] ?? []),
            resource_ceilings: $data['resource_ceilings'] ?? null,
            billing_frequency: (string) ($data['billing_frequency'] ?? 'monthly'),

            owner_name: (string) ($data['owner_name'] ?? ''),
            owner_email: strtolower(trim((string) ($data['owner_email'] ?? ''))),
            owner_password: (string) ($data['owner_password'] ?? ''),

            initial_credit_balance: (float) ($data['initial_credit_balance'] ?? 0.00),
            credit_limit: (float) ($data['credit_limit'] ?? 0.00),
        );
    }
}
