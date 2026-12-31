<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Actions\DepositWalletAction;
use App\Modules\Partner\Actions\ListWalletTransactionsAction;
use App\Modules\Partner\Actions\ReserveWholesaleBalanceAction;
use App\Modules\Partner\Dtos\DepositWalletDto;
use App\Modules\Partner\Dtos\ReserveWholesaleBalanceDto;
use App\Modules\Partner\Enums\WalletTransactionDirection;
use App\Modules\Partner\Enums\WalletTransactionType;
use App\Modules\Partner\Tests\PartnerTestCase;

class ListWalletTransactionsActionTest extends PartnerTestCase
{
    protected ListWalletTransactionsAction $action;

    protected DepositWalletAction $depositAction;

    protected ReserveWholesaleBalanceAction $reserveAction;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = app(ListWalletTransactionsAction::class);
        $this->depositAction = app(DepositWalletAction::class);
        $this->reserveAction = app(ReserveWholesaleBalanceAction::class);
    }

    public function test_lists_and_filters_partner_wallet_transactions(): void
    {
        $partnerA = $this->createPartner(['name' => 'Partner A']);
        $partnerB = $this->createPartner(['name' => 'Partner B']);

        $this->createBillingAccount($partnerA, ['cached_balance' => 0.00]);
        $this->createBillingAccount($partnerB, ['cached_balance' => 0.00]);

        // Partner A: 1 deposit, 1 reservation
        $this->depositAction->run(new DepositWalletDto(
            partner_id: $partnerA->id,
            amount: 5000.00,
            reference_type: 'bank',
            reference_id: 'REF-A-1',
        ));

        $this->reserveAction->run(new ReserveWholesaleBalanceDto(
            partner_id: $partnerA->id,
            amount: 900.00,
            reference_type: 'tenant',
            reference_id: 'tenant-a-1',
        ));

        // Partner B: 1 deposit
        $this->depositAction->run(new DepositWalletDto(
            partner_id: $partnerB->id,
            amount: 2000.00,
            reference_type: 'bank',
            reference_id: 'REF-B-1',
        ));

        // 1. Partner A query returns only Partner A transactions (2 total)
        $paginatorA = $this->action->run($partnerA->id);
        $this->assertSame(2, $paginatorA->total());

        // 2. Filter by type (DEPOSIT)
        $filteredByType = $this->action->run($partnerA->id, ['type' => WalletTransactionType::DEPOSIT->value]);
        $this->assertSame(1, $filteredByType->total());
        $this->assertSame('5000.00', (string) $filteredByType->first()->amount);

        // 3. Filter by direction (DEBIT)
        $filteredByDir = $this->action->run($partnerA->id, ['direction' => WalletTransactionDirection::DEBIT->value]);
        $this->assertSame(1, $filteredByDir->total());
        $this->assertSame('900.00', (string) $filteredByDir->first()->amount);

        // 4. Cross-partner isolation: Partner B has only 1 transaction
        $paginatorB = $this->action->run($partnerB->id);
        $this->assertSame(1, $paginatorB->total());
    }
}
