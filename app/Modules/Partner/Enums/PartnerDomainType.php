<?php

declare(strict_types=1);

namespace App\Modules\Partner\Enums;

enum PartnerDomainType: string
{
    case SUBDOMAIN = 'subdomain';
    case CUSTOM_APEX = 'custom_apex';
    case CUSTOM_SUBDOMAIN = 'custom_subdomain';

    public function label(): string
    {
        return match ($this) {
            self::SUBDOMAIN => 'Platform Subdomain',
            self::CUSTOM_APEX => 'Custom Apex Domain',
            self::CUSTOM_SUBDOMAIN => 'Custom Subdomain',
        };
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
