<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Enums\WalletTransactionDirection;
use App\Modules\Partner\Enums\WalletTransactionType;
use App\Modules\Partner\Exceptions\ImmutableLedgerException;
use App\Modules\Partner\Models\PartnerWalletTransaction;
use App\Modules\Partner\Tests\PartnerTestCase;

class ImmutableWalletTransactionTest extends PartnerTestCase
{
    public function test_wallet_transaction_creation_and_balance_tracking(): void
    {
        $partner = $this->createPartner();
        $account = $this->createBillingAccount($partner, [
            'cached_balance' => 5000.00,
            'credit_limit' => 1000.00,
        ]);

        $tx = PartnerWalletTransaction::create([
            'partner_id' => $partner->id,
            'billing_account_id' => $account->id,
            'transaction_number' => 'TXN-DEP-001',
            'idempotency_key' => 'IDEMP-DEP-001',
            'type' => WalletTransactionType::DEPOSIT,
            'direction' => WalletTransactionDirection::CREDIT,
            'amount' => 5000.00,
            'balance_before' => 0.00,
            'balance_after' => 5000.00,
            'description' => 'Initial partner wallet deposit',
        ]);

        $this->assertSame('TXN-DEP-001', $tx->transaction_number);
        $this->assertSame(WalletTransactionType::DEPOSIT, $tx->type);
        $this->assertSame(WalletTransactionDirection::CREDIT, $tx->direction);
        $this->assertSame('5000.00', (string) $tx->amount);
        $this->assertSame('0.00', (string) $tx->balance_before);
        $this->assertSame('5000.00', (string) $tx->balance_after);
    }

    public function test_wallet_transaction_cannot_be_updated_throws_exception(): void
    {
        $partner = $this->createPartner();
        $account = $this->createBillingAccount($partner);

        $tx = PartnerWalletTransaction::create([
            'partner_id' => $partner->id,
            'billing_account_id' => $account->id,
            'transaction_number' => 'TXN-IMMUTABLE-001',
            'type' => WalletTransactionType::DEBIT,
            'direction' => WalletTransactionDirection::DEBIT,
            'amount' => 600.00,
            'balance_before' => 5000.00,
            'balance_after' => 4400.00,
        ]);

        $this->expectException(ImmutableLedgerException::class);
        $this->expectExceptionMessage('Wallet transaction records are immutable and cannot be updated.');

        $tx->update(['amount' => 500.00]);
    }

    public function test_wallet_transaction_cannot_be_deleted_throws_exception(): void
    {
        $partner = $this->createPartner();
        $account = $this->createBillingAccount($partner);

        $tx = PartnerWalletTransaction::create([
            'partner_id' => $partner->id,
            'billing_account_id' => $account->id,
            'transaction_number' => 'TXN-NODELETE-001',
            'type' => WalletTransactionType::DEBIT,
            'direction' => WalletTransactionDirection::DEBIT,
            'amount' => 600.00,
            'balance_before' => 5000.00,
            'balance_after' => 4400.00,
        ]);

        $this->expectException(ImmutableLedgerException::class);
        $this->expectExceptionMessage('Wallet transaction records are immutable and cannot be deleted.');

        $tx->delete();
    }

    public function test_billing_account_effective_balance_and_availability(): void
    {
        $partner = $this->createPartner();
        $account = $this->createBillingAccount($partner, [
            'cached_balance' => 2000.00,
            'credit_limit' => 1000.00,
            'status' => 'active',
        ]);

        // Effective balance = 2000 + 1000 = 3000
        $this->assertSame(3000.00, $account->getEffectiveBalance());
        $this->assertTrue($account->hasAvailableBalance(2500.00));
        $this->assertTrue($account->hasAvailableBalance(3000.00));
        $this->assertFalse($account->hasAvailableBalance(3000.01));
    }
}
