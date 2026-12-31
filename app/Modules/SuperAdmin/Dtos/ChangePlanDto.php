<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Dtos;

class ChangePlanDto
{
    public function __construct(
        public readonly string $tenantId,
        public readonly string $planSlug,
        public readonly string $billingPeriod = 'monthly',
        public readonly bool $generateInvoice = true,
        public readonly ?string $notes = null,
    ) {}

    public static function fromRequest(array $data, string $tenantId): self
    {
        return new self(
            tenantId: $tenantId,
            planSlug: (string) $data['plan_slug'],
            billingPeriod: (string) ($data['billing_period'] ?? 'monthly'),
            generateInvoice: isset($data['generate_invoice']) ? (bool) $data['generate_invoice'] : true,
            notes: isset($data['notes']) ? (string) $data['notes'] : null,
        );
    }

    public function toArray(): array
    {
        return [
            'tenant_id' => $this->tenantId,
            'plan_slug' => $this->planSlug,
            'billing_period' => $this->billingPeriod,
            'generate_invoice' => $this->generateInvoice,
            'notes' => $this->notes,
        ];
    }
}
