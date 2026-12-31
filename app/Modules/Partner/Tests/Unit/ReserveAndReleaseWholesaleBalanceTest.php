<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Actions\ReleaseWholesaleReservationAction;
use App\Modules\Partner\Actions\ReserveWholesaleBalanceAction;
use App\Modules\Partner\Dtos\ReleaseWholesaleReservationDto;
use App\Modules\Partner\Dtos\ReserveWholesaleBalanceDto;
use App\Modules\Partner\Enums\WalletTransactionDirection;
use App\Modules\Partner\Enums\WalletTransactionType;
use App\Modules\Partner\Exceptions\InsufficientWalletBalanceException;
use App\Modules\Partner\Exceptions\InvalidWalletOperationException;
use App\Modules\Partner\Tests\PartnerTestCase;

class ReserveAndReleaseWholesaleBalanceTest extends PartnerTestCase
{
    protected ReserveWholesaleBalanceAction $reserveAction;

    protected ReleaseWholesaleReservationAction $releaseAction;

    protected function setUp(): void
    {
        parent::setUp();
        $this->reserveAction = app(ReserveWholesaleBalanceAction::class);
        $this->releaseAction = app(ReleaseWholesaleReservationAction::class);
    }

    public function test_successfully_reserves_wholesale_funds(): void
    {
        $partner = $this->createPartner();
        $account = $this->createBillingAccount($partner, [
            'cached_balance' => 5000.00,
            'credit_limit' => 1000.00,
        ]);

        $dto = new ReserveWholesaleBalanceDto(
            partner_id: $partner->id,
            amount: 900.00,
            idempotency_key: 'RES-001',
            reference_type: 'tenant',
            reference_id: 'store-alpha',
        );

        $tx = $this->reserveAction->run($dto);

        $this->assertSame(WalletTransactionType::PROVISIONING_RESERVATION, $tx->type);
        $this->assertSame(WalletTransactionDirection::DEBIT, $tx->direction);
        $this->assertSame('900.00', (string) $tx->amount);
        $this->assertSame('5000.00', (string) $tx->balance_before);
        $this->assertSame('4100.00', (string) $tx->balance_after);

        $account->refresh();
        $this->assertSame('4100.00', (string) $account->cached_balance);
    }

    public function test_reservation_can_absorb_into_credit_limit(): void
    {
        $partner = $this->createPartner();
        $account = $this->createBillingAccount($partner, [
            'cached_balance' => 200.00,
            'credit_limit' => 1000.00, // Total available = 1200
        ]);

        $dto = new ReserveWholesaleBalanceDto(
            partner_id: $partner->id,
            amount: 900.00, // Greater than cash balance, but within credit limit
        );

        $tx = $this->reserveAction->run($dto);

        $this->assertSame(WalletTransactionType::PROVISIONING_RESERVATION, $tx->type);
        $this->assertSame('200.00', (string) $tx->balance_before);
        $this->assertSame('-700.00', (string) $tx->balance_after);

        $account->refresh();
        $this->assertSame('-700.00', (string) $account->cached_balance);
    }

    public function test_reservation_fails_when_available_balance_is_insufficient(): void
    {
        $partner = $this->createPartner();
        $this->createBillingAccount($partner, [
            'cached_balance' => 500.00,
            'credit_limit' => 200.00, // Total available = 700
        ]);

        $dto = new ReserveWholesaleBalanceDto(
            partner_id: $partner->id,
            amount: 900.00,
        );

        $this->expectException(InsufficientWalletBalanceException::class);
        $this->reserveAction->run($dto);
    }

    public function test_reservation_is_idempotent(): void
    {
        $partner = $this->createPartner();
        $account = $this->createBillingAccount($partner, [
            'cached_balance' => 5000.00,
        ]);

        $dto = new ReserveWholesaleBalanceDto(
            partner_id: $partner->id,
            amount: 1000.00,
            idempotency_key: 'RES-REPLAY-KEY',
        );

        $firstTx = $this->reserveAction->run($dto);
        $secondTx = $this->reserveAction->run($dto);

        $this->assertSame($firstTx->id, $secondTx->id);
        $account->refresh();
        $this->assertSame('4000.00', (string) $account->cached_balance);
    }

    public function test_successfully_releases_reserved_funds(): void
    {
        $partner = $this->createPartner();
        $account = $this->createBillingAccount($partner, [
            'cached_balance' => 5000.00,
        ]);

        // Step 1: Reserve funds
        $reservation = $this->reserveAction->run(new ReserveWholesaleBalanceDto(
            partner_id: $partner->id,
            amount: 800.00,
        ));

        $account->refresh();
        $this->assertSame('4200.00', (string) $account->cached_balance);

        // Step 2: Release reservation
        $releaseTx = $this->releaseAction->run(new ReleaseWholesaleReservationDto(
            partner_id: $partner->id,
            reservation_transaction_number: $reservation->transaction_number,
            reason: 'Database creation failed, rolling back funds',
        ));

        $this->assertSame(WalletTransactionType::PROVISIONING_RELEASE, $releaseTx->type);
        $this->assertSame(WalletTransactionDirection::CREDIT, $releaseTx->direction);
        $this->assertSame('800.00', (string) $releaseTx->amount);
        $this->assertSame('4200.00', (string) $releaseTx->balance_before);
        $this->assertSame('5000.00', (string) $releaseTx->balance_after);
        $this->assertSame('reservation', $releaseTx->reference_type);
        $this->assertSame($reservation->transaction_number, $releaseTx->reference_id);

        $account->refresh();
        $this->assertSame('5000.00', (string) $account->cached_balance);
    }

    public function test_releasing_already_released_reservation_is_idempotent(): void
    {
        $partner = $this->createPartner();
        $account = $this->createBillingAccount($partner, [
            'cached_balance' => 5000.00,
        ]);

        $reservation = $this->reserveAction->run(new ReserveWholesaleBalanceDto(
            partner_id: $partner->id,
            amount: 500.00,
        ));

        $dto = new ReleaseWholesaleReservationDto(
            partner_id: $partner->id,
            reservation_transaction_number: $reservation->transaction_number,
        );

        $firstRelease = $this->releaseAction->run($dto);
        $secondRelease = $this->releaseAction->run($dto);

        $this->assertSame($firstRelease->id, $secondRelease->id);

        $account->refresh();
        // Balance restored only once
        $this->assertSame('5000.00', (string) $account->cached_balance);
    }

    public function test_release_fails_for_non_existent_reservation(): void
    {
        $partner = $this->createPartner();
        $this->createBillingAccount($partner);

        $dto = new ReleaseWholesaleReservationDto(
            partner_id: $partner->id,
            reservation_transaction_number: 'NON-EXISTENT-TXN',
        );

        $this->expectException(InvalidWalletOperationException::class);
        $this->releaseAction->run($dto);
    }
}
