<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Actions\DepositWalletAction;
use App\Modules\Partner\Dtos\DepositWalletDto;
use App\Modules\Partner\Enums\WalletTransactionDirection;
use App\Modules\Partner\Enums\WalletTransactionType;
use App\Modules\Partner\Exceptions\BillingAccountInactiveException;
use App\Modules\Partner\Exceptions\InvalidWalletOperationException;
use App\Modules\Partner\Tests\PartnerTestCase;

class DepositWalletActionTest extends PartnerTestCase
{
    protected DepositWalletAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = app(DepositWalletAction::class);
    }

    public function test_successfully_deposits_funds_into_wallet(): void
    {
        $partner = $this->createPartner();
        $account = $this->createBillingAccount($partner, [
            'cached_balance' => 1000.00,
            'credit_limit' => 500.00,
        ]);

        $dto = new DepositWalletDto(
            partner_id: $partner->id,
            amount: 2500.50,
            idempotency_key: 'DEP-TEST-001',
            description: 'Bank transfer deposit',
            reference_type: 'bank_transfer',
            reference_id: 'TRX-998822',
        );

        $tx = $this->action->run($dto);

        $this->assertSame(WalletTransactionType::DEPOSIT, $tx->type);
        $this->assertSame(WalletTransactionDirection::CREDIT, $tx->direction);
        $this->assertSame('2500.50', (string) $tx->amount);
        $this->assertSame('1000.00', (string) $tx->balance_before);
        $this->assertSame('3500.50', (string) $tx->balance_after);
        $this->assertSame('DEP-TEST-001', $tx->idempotency_key);
        $this->assertSame('bank_transfer', $tx->reference_type);
        $this->assertSame('TRX-998822', $tx->reference_id);

        $account->refresh();
        $this->assertSame('3500.50', (string) $account->cached_balance);
    }

    public function test_deposit_is_idempotent_when_replayed(): void
    {
        $partner = $this->createPartner();
        $account = $this->createBillingAccount($partner, [
            'cached_balance' => 1000.00,
        ]);

        $dto = new DepositWalletDto(
            partner_id: $partner->id,
            amount: 500.00,
            idempotency_key: 'DEP-IDEMP-REPLAY',
        );

        $firstTx = $this->action->run($dto);
        $secondTx = $this->action->run($dto);

        $this->assertSame($firstTx->id, $secondTx->id);
        $this->assertSame($firstTx->transaction_number, $secondTx->transaction_number);

        $account->refresh();
        // Balance must only be incremented ONCE
        $this->assertSame('1500.00', (string) $account->cached_balance);
    }

    public function test_deposit_fails_when_account_is_not_active(): void
    {
        $partner = $this->createPartner();
        $this->createBillingAccount($partner, [
            'cached_balance' => 1000.00,
            'status' => 'suspended',
        ]);

        $dto = new DepositWalletDto(
            partner_id: $partner->id,
            amount: 500.00,
        );

        $this->expectException(BillingAccountInactiveException::class);
        $this->action->run($dto);
    }

    public function test_deposit_fails_for_zero_or_negative_amount(): void
    {
        $partner = $this->createPartner();
        $this->createBillingAccount($partner);

        $dto = new DepositWalletDto(
            partner_id: $partner->id,
            amount: 0.00,
        );

        $this->expectException(InvalidWalletOperationException::class);
        $this->action->run($dto);
    }
}
