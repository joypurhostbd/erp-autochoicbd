<?php

declare(strict_types=1);

namespace App\Modules\Partner\Enums;

enum WalletTransactionType: string
{
    case DEPOSIT = 'deposit';
    case DEBIT = 'debit';
    case RENEWAL_DEBIT = 'renewal_debit';
    case PROVISIONING_RESERVATION = 'provisioning_reservation';
    case PROVISIONING_RELEASE = 'provisioning_release';
    case REFUND = 'refund';
    case MANUAL_ADJUSTMENT = 'manual_adjustment';

    public function label(): string
    {
        return match ($this) {
            self::DEPOSIT => 'Wallet Deposit',
            self::DEBIT => 'Service Debit',
            self::RENEWAL_DEBIT => 'Subscription Renewal Debit',
            self::PROVISIONING_RESERVATION => 'Provisioning Fund Reservation',
            self::PROVISIONING_RELEASE => 'Provisioning Fund Release',
            self::REFUND => 'Fund Refund',
            self::MANUAL_ADJUSTMENT => 'Manual Adjustment',
        };
    }

    /**
     * Determine default financial direction for this transaction type.
     */
    public function defaultDirection(): WalletTransactionDirection
    {
        return match ($this) {
            self::DEPOSIT, self::PROVISIONING_RELEASE, self::REFUND => WalletTransactionDirection::CREDIT,
            self::DEBIT, self::RENEWAL_DEBIT, self::PROVISIONING_RESERVATION => WalletTransactionDirection::DEBIT,
            self::MANUAL_ADJUSTMENT => WalletTransactionDirection::CREDIT,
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
