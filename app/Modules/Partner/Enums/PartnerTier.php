<?php

declare(strict_types=1);

namespace App\Modules\Partner\Enums;

enum PartnerTier: string
{
    case STANDARD = 'standard';
    case SILVER = 'silver';
    case GOLD = 'gold';
    case PLATINUM = 'platinum';

    public function label(): string
    {
        return match ($this) {
            self::STANDARD => 'Standard Reseller',
            self::SILVER => 'Silver Partner',
            self::GOLD => 'Gold Partner',
            self::PLATINUM => 'Platinum Partner',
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
