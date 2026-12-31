<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Actions\DepositWalletAction;
use App\Modules\Partner\Actions\ReconcilePartnerWalletAction;
use App\Modules\Partner\Actions\ReserveWholesaleBalanceAction;
use App\Modules\Partner\Dtos\DepositWalletDto;
use App\Modules\Partner\Dtos\ReserveWholesaleBalanceDto;
use App\Modules\Partner\Tests\PartnerTestCase;

class ReconcilePartnerWalletActionTest extends PartnerTestCase
{
    protected ReconcilePartnerWalletAction $action;

    protected DepositWalletAction $depositAction;

    protected ReserveWholesaleBalanceAction $reserveAction;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = app(ReconcilePartnerWalletAction::class);
        $this->depositAction = app(DepositWalletAction::class);
        $this->reserveAction = app(ReserveWholesaleBalanceAction::class);
    }

    public function test_reconciles_clean_wallet_with_zero_drift(): void
    {
        $partner = $this->createPartner();
        $account = $this->createBillingAccount($partner, [
            'cached_balance' => 0.00,
        ]);

        // 1. Deposit 5,000
        $this->depositAction->run(new DepositWalletDto(
            partner_id: $partner->id,
            amount: 5000.00,
        ));

        // 2. Reserve 1,200
        $this->reserveAction->run(new ReserveWholesaleBalanceDto(
            partner_id: $partner->id,
            amount: 1200.00,
        ));

        // 3. Deposit another 800
        $this->depositAction->run(new DepositWalletDto(
            partner_id: $partner->id,
            amount: 800.00,
        ));

        // Net balance should be: 5000 - 1200 + 800 = 4600.00
        $reconciliation = $this->action->run($partner->id);

        $this->assertTrue($reconciliation->is_reconciled);
        $this->assertSame(4600.00, $reconciliation->calculated_balance);
        $this->assertSame(4600.00, $reconciliation->cached_balance);
        $this->assertSame(0.00, $reconciliation->drift_amount);
        $this->assertSame(3, $reconciliation->total_transactions);
        $this->assertSame(5800.00, $reconciliation->total_credits);
        $this->assertSame(1200.00, $reconciliation->total_debits);
    }

    public function test_detects_balance_drift_and_repairs_when_requested(): void
    {
        $partner = $this->createPartner();
        $account = $this->createBillingAccount($partner, [
            'cached_balance' => 0.00,
        ]);

        $this->depositAction->run(new DepositWalletDto(
            partner_id: $partner->id,
            amount: 3000.00,
        ));

        // Tamper cached_balance to simulate database drift/corruption
        $account->update(['cached_balance' => 9999.00]);

        // First run: detect drift without repair
        $reportBefore = $this->action->run($partner->id, autoRepair: false);
        $this->assertFalse($reportBefore->is_reconciled);
        $this->assertSame(9999.00, $reportBefore->cached_balance);
        $this->assertSame(3000.00, $reportBefore->calculated_balance);
        $this->assertSame(6999.00, $reportBefore->drift_amount);

        // Second run: with autoRepair enabled
        $reportAfter = $this->action->run($partner->id, autoRepair: true);
        $this->assertTrue($reportAfter->is_reconciled);
        $this->assertSame(3000.00, $reportAfter->cached_balance);
        $this->assertSame(3000.00, $reportAfter->calculated_balance);
        $this->assertSame(0.00, $reportAfter->drift_amount);

        $account->refresh();
        $this->assertSame('3000.00', (string) $account->cached_balance);
    }
}
