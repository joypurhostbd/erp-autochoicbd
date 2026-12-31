<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Dtos;

use App\Ship\Abstracts\Dtos\Dto;
use Illuminate\Http\Request;

/**
 * DTO for updating an existing tenant.
 */
class UpdateTenantDto extends Dto
{
    public function __construct(
        public readonly ?string $plan = null,
        public readonly ?bool $isActive = null,
        public readonly ?bool $isSuspended = null,
        public readonly ?string $suspensionReason = null,
        public readonly ?string $trialEndsAt = null,
        public readonly ?string $subscriptionEndsAt = null,
        public readonly ?string $contactEmail = null,
        public readonly ?string $contactPhone = null,
        public readonly ?string $notes = null,
        public readonly ?array $resourceLimits = null,
        public readonly ?string $adminName = null,
        public readonly ?string $adminEmail = null,
        public readonly ?string $adminPassword = null,
        public readonly ?string $primaryDomain = null,
    ) {}

    public static function fromRequest(Request $request): static
    {
        return new static(
            plan: $request->input('plan'),
            isActive: $request->has('is_active') ? $request->boolean('is_active') : null,
            isSuspended: $request->has('is_suspended') ? $request->boolean('is_suspended') : null,
            suspensionReason: $request->input('suspension_reason'),
            trialEndsAt: $request->input('trial_ends_at'),
            subscriptionEndsAt: $request->input('subscription_ends_at'),
            contactEmail: $request->input('contact_email'),
            contactPhone: $request->input('contact_phone'),
            notes: $request->input('notes'),
            resourceLimits: $request->input('resource_limits'),
            adminName: $request->input('admin_name'),
            adminEmail: $request->input('admin_email'),
            adminPassword: $request->input('admin_password'),
            primaryDomain: $request->input('primary_domain'),
        );
    }

    public static function fromArray(array $data): static
    {
        return new static(
            plan: $data['plan'] ?? null,
            isActive: $data['is_active'] ?? null,
            isSuspended: $data['is_suspended'] ?? null,
            suspensionReason: $data['suspension_reason'] ?? null,
            trialEndsAt: $data['trial_ends_at'] ?? null,
            subscriptionEndsAt: $data['subscription_ends_at'] ?? null,
            contactEmail: $data['contact_email'] ?? null,
            contactPhone: $data['contact_phone'] ?? null,
            notes: $data['notes'] ?? null,
            resourceLimits: $data['resource_limits'] ?? null,
            adminName: $data['admin_name'] ?? null,
            adminEmail: $data['admin_email'] ?? null,
            adminPassword: $data['admin_password'] ?? null,
            primaryDomain: $data['primary_domain'] ?? null,
        );
    }

    /**
     * Convert to array for repository persistence.
     * Only non-null fields are included (PATCH semantics).
     */
    public function toArray(): array
    {
        $result = [];

        foreach (get_object_vars($this) as $key => $value) {
            if ($value !== null) {
                $snakeKey = strtolower(preg_replace('/[A-Z]/', '_$0', lcfirst($key)));
                $result[$snakeKey] = $value;
            }
        }

        return $result;
    }
}
