<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Actions\AdjustWalletBalanceAction;
use App\Modules\Partner\Dtos\AdjustWalletBalanceDto;
use App\Modules\Partner\Enums\WalletTransactionDirection;
use App\Modules\Partner\Enums\WalletTransactionType;
use App\Modules\Partner\Exceptions\InsufficientWalletBalanceException;
use App\Modules\Partner\Tests\PartnerTestCase;

class AdjustWalletBalanceActionTest extends PartnerTestCase
{
    protected AdjustWalletBalanceAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = app(AdjustWalletBalanceAction::class);
    }

    public function test_credit_adjustment_increases_wallet_balance(): void
    {
        $partner = $this->createPartner();
        $account = $this->createBillingAccount($partner, [
            'cached_balance' => 1000.00,
        ]);

        $dto = new AdjustWalletBalanceDto(
            partner_id: $partner->id,
            amount: 500.00,
            direction: WalletTransactionDirection::CREDIT,
            reason: 'Promotional bonus credit',
            created_by: 1,
        );

        $tx = $this->action->run($dto);

        $this->assertSame(WalletTransactionType::MANUAL_ADJUSTMENT, $tx->type);
        $this->assertSame(WalletTransactionDirection::CREDIT, $tx->direction);
        $this->assertSame('1500.00', (string) $tx->balance_after);

        $account->refresh();
        $this->assertSame('1500.00', (string) $account->cached_balance);
    }

    public function test_debit_adjustment_decreases_wallet_balance(): void
    {
        $partner = $this->createPartner();
        $account = $this->createBillingAccount($partner, [
            'cached_balance' => 1000.00,
        ]);

        $dto = new AdjustWalletBalanceDto(
            partner_id: $partner->id,
            amount: 300.00,
            direction: WalletTransactionDirection::DEBIT,
            reason: 'Correction of duplicate bank credit',
            created_by: 1,
        );

        $tx = $this->action->run($dto);

        $this->assertSame(WalletTransactionType::MANUAL_ADJUSTMENT, $tx->type);
        $this->assertSame(WalletTransactionDirection::DEBIT, $tx->direction);
        $this->assertSame('700.00', (string) $tx->balance_after);

        $account->refresh();
        $this->assertSame('700.00', (string) $account->cached_balance);
    }

    public function test_debit_adjustment_fails_if_exceeds_available_balance(): void
    {
        $partner = $this->createPartner();
        $this->createBillingAccount($partner, [
            'cached_balance' => 100.00,
            'credit_limit' => 0.00,
        ]);

        $dto = new AdjustWalletBalanceDto(
            partner_id: $partner->id,
            amount: 500.00,
            direction: WalletTransactionDirection::DEBIT,
            reason: 'Exceeding debit adjustment',
        );

        $this->expectException(InsufficientWalletBalanceException::class);
        $this->action->run($dto);
    }
}
