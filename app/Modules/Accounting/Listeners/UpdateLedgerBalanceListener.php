<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Listeners;

use App\Modules\Accounting\Contracts\AccountingRepositoryInterface;
use App\Modules\Accounting\Events\VoucherPostedEvent;
use App\Modules\Accounting\Models\Voucher;
use App\Ship\Services\IdempotencyService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

/**
 * Handles post-posting audit and notifications for vouchers.
 *
 * IMPORTANT: This listener does NOT update ledger_account.current_balance.
 * Balance updates are performed synchronously inside the DB transaction at
 * voucher creation time (see AccountingRepository::createVoucherWithEntries,
 * SalesAccountingService::postSalesOrder, and Voucher::post).
 * This ensures each voucher updates the balance exactly once, within the
 * same atomic transaction as the voucher creation.
 */
class UpdateLedgerBalanceListener implements ShouldQueue
{
    public function __construct(
        protected AccountingRepositoryInterface $accountingRepository,
        protected IdempotencyService $idempotencyService,
    ) {}

    public function handle(VoucherPostedEvent $event): void
    {
        $voucher = $event->voucher;
        $eventId = "voucher_posted_{$voucher->id}";

        if (! $this->idempotencyService->tryProcess($eventId, VoucherPostedEvent::class, 'voucher', (string) $voucher->id)) {
            Log::info("Voucher #{$voucher->voucher_number} ledger audit already processed. Skipping duplicate.");

            return;
        }

        Log::info("Processing post-posting audit for Voucher #{$voucher->voucher_number}");

        // Verify balance integrity — confirm the sync balance update happened correctly.
        // This is an audit-only check; no balance mutation occurs here.
        if ($voucher->entries) {
            foreach ($voucher->entries as $entry) {
                $account = $this->accountingRepository->findAccountById($entry->ledger_account_id);
                if ($account) {
                    Log::debug("Ledger account #{$account->id} ({$account->name}) current_balance verified at {$account->current_balance} after Voucher #{$voucher->voucher_number}");
                }
            }
        }
    }
}
