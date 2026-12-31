<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Actions\DebitWholesaleRenewalAction;
use App\Modules\Partner\Dtos\DebitWholesaleRenewalDto;
use App\Modules\Partner\Enums\WalletTransactionDirection;
use App\Modules\Partner\Enums\WalletTransactionType;
use App\Modules\Partner\Exceptions\InsufficientWalletBalanceException;
use App\Modules\Partner\Tests\PartnerTestCase;

class DebitWholesaleRenewalActionTest extends PartnerTestCase
{
    protected DebitWholesaleRenewalAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = app(DebitWholesaleRenewalAction::class);
    }

    public function test_successfully_debits_wholesale_renewal_fee(): void
    {
        $partner = $this->createPartner();
        $account = $this->createBillingAccount($partner, [
            'cached_balance' => 3000.00,
        ]);

        $dto = new DebitWholesaleRenewalDto(
            partner_id: $partner->id,
            tenant_id: 'store-client-1',
            amount: 750.00,
            idempotency_key: 'RNW-TEST-001',
            description: 'Monthly wholesale renewal',
        );

        $tx = $this->action->run($dto);

        $this->assertSame(WalletTransactionType::RENEWAL_DEBIT, $tx->type);
        $this->assertSame(WalletTransactionDirection::DEBIT, $tx->direction);
        $this->assertSame('750.00', (string) $tx->amount);
        $this->assertSame('3000.00', (string) $tx->balance_before);
        $this->assertSame('2250.00', (string) $tx->balance_after);
        $this->assertSame('tenant', $tx->reference_type);
        $this->assertSame('store-client-1', $tx->reference_id);

        $account->refresh();
        $this->assertSame('2250.00', (string) $account->cached_balance);
    }

    public function test_renewal_debit_is_idempotent(): void
    {
        $partner = $this->createPartner();
        $account = $this->createBillingAccount($partner, [
            'cached_balance' => 3000.00,
        ]);

        $dto = new DebitWholesaleRenewalDto(
            partner_id: $partner->id,
            tenant_id: 'store-client-1',
            amount: 750.00,
            idempotency_key: 'RNW-IDEMP-001',
        );

        $firstTx = $this->action->run($dto);
        $secondTx = $this->action->run($dto);

        $this->assertSame($firstTx->id, $secondTx->id);

        $account->refresh();
        // Debited only once
        $this->assertSame('2250.00', (string) $account->cached_balance);
    }

    public function test_renewal_debit_fails_when_insufficient_balance(): void
    {
        $partner = $this->createPartner();
        $this->createBillingAccount($partner, [
            'cached_balance' => 100.00,
            'credit_limit' => 0.00,
        ]);

        $dto = new DebitWholesaleRenewalDto(
            partner_id: $partner->id,
            tenant_id: 'store-client-1',
            amount: 750.00,
        );

        $this->expectException(InsufficientWalletBalanceException::class);
        $this->action->run($dto);
    }
}
