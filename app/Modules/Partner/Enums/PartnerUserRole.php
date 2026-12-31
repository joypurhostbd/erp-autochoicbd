<?php

declare(strict_types=1);

namespace App\Modules\Partner\Enums;

enum PartnerUserRole: string
{
    case PARTNER_OWNER = 'partner_owner';
    case PARTNER_ADMIN = 'partner_admin';
    case BILLING_MANAGER = 'billing_manager';
    case SUPPORT_AGENT = 'support_agent';
    case VIEWER = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::PARTNER_OWNER => 'Partner Owner',
            self::PARTNER_ADMIN => 'Partner Administrator',
            self::BILLING_MANAGER => 'Billing Manager',
            self::SUPPORT_AGENT => 'Support Agent',
            self::VIEWER => 'Read-Only Viewer',
        };
    }

    public function canManageBilling(): bool
    {
        return in_array($this, [self::PARTNER_OWNER, self::PARTNER_ADMIN, self::BILLING_MANAGER], true);
    }

    public function canManagePackages(): bool
    {
        return in_array($this, [self::PARTNER_OWNER, self::PARTNER_ADMIN], true);
    }

    public function canProvisionTenants(): bool
    {
        return in_array($this, [self::PARTNER_OWNER, self::PARTNER_ADMIN], true);
    }

    public function canManageUsers(): bool
    {
        return in_array($this, [self::PARTNER_OWNER, self::PARTNER_ADMIN], true);
    }

    public function canSupport(): bool
    {
        return in_array($this, [self::PARTNER_OWNER, self::PARTNER_ADMIN, self::SUPPORT_AGENT], true);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
