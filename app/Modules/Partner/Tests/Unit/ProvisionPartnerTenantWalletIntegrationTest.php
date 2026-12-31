<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Actions\ProvisionPartnerTenantAction;
use App\Modules\Partner\Dtos\ProvisionPartnerTenantDto;
use App\Modules\Partner\Enums\WalletTransactionDirection;
use App\Modules\Partner\Enums\WalletTransactionType;
use App\Modules\Partner\Exceptions\InsufficientWalletBalanceException;
use App\Modules\Partner\Models\PartnerWalletTransaction;
use App\Modules\Partner\Tests\PartnerTestCase;
use App\Modules\SuperAdmin\Actions\CreateTenantAction;
use Mockery;
use RuntimeException;

class ProvisionPartnerTenantWalletIntegrationTest extends PartnerTestCase
{
    public function test_provisioning_reserves_wholesale_fee_on_success(): void
    {
        $partner = $this->createPartner(['max_tenants_quota' => 5]);
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan, [
            'wholesale_price' => 750.00,
        ]);
        $package = $this->createPackage($partner, $contract, $plan);
        $account = $this->createBillingAccount($partner, [
            'cached_balance' => 5000.00,
        ]);

        $action = app(ProvisionPartnerTenantAction::class);

        $dto = new ProvisionPartnerTenantDto(
            partner_id: $partner->id,
            partner_package_id: $package->id,
            tenant_id: 'store-funded',
            domain: 'funded.partnerstore.com',
            admin_name: 'Admin',
            admin_email: 'admin@funded.com',
            admin_password: 'Password123!',
        );

        $result = $action->run($dto);

        $this->assertSame('created', $result['status']);
        $this->assertNotNull($result['reservation_transaction']);

        // Assert balance was debited
        $account->refresh();
        $this->assertSame('4250.00', (string) $account->cached_balance);

        // Assert ledger transaction
        $tx = PartnerWalletTransaction::where('transaction_number', $result['reservation_transaction'])->first();
        $this->assertNotNull($tx);
        $this->assertSame(WalletTransactionType::PROVISIONING_RESERVATION, $tx->type);
        $this->assertSame(WalletTransactionDirection::DEBIT, $tx->direction);
        $this->assertSame('750.00', (string) $tx->amount);
        $this->assertSame('store-funded', $tx->reference_id);
    }

    public function test_provisioning_automatically_releases_funds_on_failure(): void
    {
        $partner = $this->createPartner(['max_tenants_quota' => 5]);
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan, [
            'wholesale_price' => 750.00,
        ]);
        $package = $this->createPackage($partner, $contract, $plan);
        $account = $this->createBillingAccount($partner, [
            'cached_balance' => 5000.00,
        ]);

        // Mock CreateTenantAction to fail simulating a database crash
        $failingCreateTenantAction = Mockery::mock(CreateTenantAction::class);
        $failingCreateTenantAction->shouldReceive('run')
            ->once()
            ->andThrow(new RuntimeException('PostgreSQL database creation timed out.'));

        $action = new ProvisionPartnerTenantAction(
            createTenantAction: $failingCreateTenantAction
        );

        $dto = new ProvisionPartnerTenantDto(
            partner_id: $partner->id,
            partner_package_id: $package->id,
            tenant_id: 'store-crashed',
            domain: 'crashed.partnerstore.com',
            admin_name: 'Admin',
            admin_email: 'admin@crashed.com',
            admin_password: 'Password123!',
        );

        try {
            $action->run($dto);
            $this->fail('Provisioning should have thrown RuntimeException.');
        } catch (RuntimeException $e) {
            $this->assertSame('PostgreSQL database creation timed out.', $e->getMessage());
        }

        // Assert balance was fully restored to 5000.00
        $account->refresh();
        $this->assertSame('5000.00', (string) $account->cached_balance);

        // Assert both reservation and release entries exist in immutable ledger
        $reservation = PartnerWalletTransaction::where('partner_id', $partner->id)
            ->where('type', WalletTransactionType::PROVISIONING_RESERVATION)
            ->first();

        $release = PartnerWalletTransaction::where('partner_id', $partner->id)
            ->where('type', WalletTransactionType::PROVISIONING_RELEASE)
            ->first();

        $this->assertNotNull($reservation);
        $this->assertNotNull($release);
        $this->assertSame($reservation->transaction_number, $release->reference_id);
        $this->assertSame('750.00', (string) $release->amount);
    }

    public function test_provisioning_blocks_when_insufficient_wallet_balance(): void
    {
        $partner = $this->createPartner(['max_tenants_quota' => 5]);
        $plan = $this->createPlan();
        $contract = $this->createContract($partner, $plan, [
            'wholesale_price' => 1500.00,
        ]);
        $package = $this->createPackage($partner, $contract, $plan);
        $account = $this->createBillingAccount($partner, [
            'cached_balance' => 200.00,
            'credit_limit' => 0.00,
        ]);

        $action = app(ProvisionPartnerTenantAction::class);

        $dto = new ProvisionPartnerTenantDto(
            partner_id: $partner->id,
            partner_package_id: $package->id,
            tenant_id: 'store-unfunded',
            domain: 'unfunded.partnerstore.com',
            admin_name: 'Admin',
            admin_email: 'admin@unfunded.com',
            admin_password: 'Password123!',
        );

        $this->expectException(InsufficientWalletBalanceException::class);
        $action->run($dto);

        $account->refresh();
        $this->assertSame('200.00', (string) $account->cached_balance);
    }
}
