<?php

declare(strict_types=1);

namespace App\Modules\Partner\Commands;

use App\Modules\Partner\Actions\DebitWholesaleRenewalAction;
use App\Modules\Partner\Dtos\DebitWholesaleRenewalDto;
use App\Modules\Partner\Exceptions\InsufficientWalletBalanceException;
use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Models\PartnerBillingAccount;
use App\Modules\Partner\Models\PartnerContract;
use App\Modules\Partner\Services\PartnerTelemetryService;
use App\Modules\SuperAdmin\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProcessWholesaleRenewalsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'partner:process-renewals
                            {--dry-run : Simulate renewal debits without mutating balances or dates}
                            {--hours=24 : Window threshold in hours for upcoming expiration}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automated batch wholesale subscription renewal engine for partner customer stores';

    public function handle(
        DebitWholesaleRenewalAction $debitAction,
        PartnerTelemetryService $telemetryService,
    ): int {
        $isDryRun = (bool) $this->option('dry-run');
        $hours = (int) $this->option('hours');

        $cutoff = Carbon::now()->addHours($hours);

        $this->info(sprintf(
            '[%s] Scanning for partner stores due for renewal (expiration <= %s)...',
            $isDryRun ? 'DRY-RUN' : 'LIVE',
            $cutoff->toDateTimeString()
        ));

        // Retrieve active, non-suspended partner customer stores expiring within the window
        $stores = Tenant::on('central')
            ->whereNotNull('partner_id')
            ->where('is_active', true)
            ->where('is_suspended', false)
            ->whereNotNull('subscription_ends_at')
            ->where('subscription_ends_at', '<=', $cutoff)
            ->get();

        if ($stores->isEmpty()) {
            $this->info('No stores require wholesale renewal at this time.');

            return self::SUCCESS;
        }

        $this->info("Found {$stores->count()} store(s) due for wholesale renewal.");

        $renewedCount = 0;
        $graceCount = 0;
        $errorCount = 0;

        foreach ($stores as $store) {
            /** @var Partner|null $partner */
            $partner = Partner::find($store->partner_id);

            if ($partner === null || $partner->status->value !== 'active') {
                $this->warn("Skipping store [{$store->id}]: Partner not found or partner status is not active.");

                continue;
            }

            /** @var PartnerContract|null $contract */
            $contract = PartnerContract::where('partner_id', $partner->id)
                ->where('status', 'active')
                ->first();

            $wholesaleFee = (float) ($contract?->wholesale_price ?? 0.0);
            $currentSubEnd = Carbon::parse($store->subscription_ends_at);

            // Compute deterministic monthly idempotency key
            $idempotencyKey = sprintf('rnw-%s-%s', $store->id, $currentSubEnd->format('Ym'));

            if ($isDryRun) {
                /** @var PartnerBillingAccount|null $account */
                $account = PartnerBillingAccount::where('partner_id', $partner->id)->first();
                $hasFunds = $account !== null && $account->hasAvailableBalance($wholesaleFee);

                $this->line(sprintf(
                    ' [DRY-RUN] Store [%s] | Partner: %s | Fee: ৳%.2f | Has Funds: %s | Current Expiry: %s',
                    $store->id,
                    $partner->name,
                    $wholesaleFee,
                    $hasFunds ? 'YES' : 'NO',
                    $currentSubEnd->toDateString()
                ));

                if ($hasFunds) {
                    $renewedCount++;
                } else {
                    $graceCount++;
                }

                continue;
            }

            // LIVE EXECUTION
            try {
                if ($wholesaleFee > 0.0) {
                    $dto = new DebitWholesaleRenewalDto(
                        partner_id: $partner->id,
                        tenant_id: (string) $store->id,
                        amount: $wholesaleFee,
                        idempotency_key: $idempotencyKey,
                        description: "Automated wholesale monthly renewal for store [{$store->id}]",
                        metadata: [
                            'previous_subscription_ends_at' => $currentSubEnd->toIso8601String(),
                            'renewed_at' => Carbon::now()->toIso8601String(),
                        ]
                    );

                    $debitAction->run($dto);
                }

                // Advance subscription date by 1 month
                $newEndsAt = $currentSubEnd->copy()->addMonth();

                // Clear any past grace markers
                $limits = $store->resource_limits ?? [];
                unset($limits['partner_resolution_grace_ends_at']);

                $data = $store->data ?? [];
                unset($data['partner_resolution_grace_ends_at']);

                $store->update([
                    'subscription_ends_at' => $newEndsAt,
                    'resource_limits' => $limits,
                    'data' => $data,
                ]);

                $telemetryService->bustTelemetryCache($partner->id);

                $this->info("Successfully renewed store [{$store->id}] -> New expiration: {$newEndsAt->toDateString()}");
                $renewedCount++;

            } catch (InsufficientWalletBalanceException $e) {
                // Enterprise Customer Protection Standard: Store enters 14-day Resolution Grace
                $graceEndsAt = Carbon::now()->addDays(14)->toIso8601String();

                $limits = $store->resource_limits ?? [];
                $limits['partner_resolution_grace_ends_at'] = $graceEndsAt;

                $data = $store->data ?? [];
                $data['partner_resolution_grace_ends_at'] = $graceEndsAt;

                $store->update([
                    'resource_limits' => $limits,
                    'data' => $data,
                ]);

                Log::warning("ProcessWholesaleRenewalsCommand: Insufficient funds for partner [{$partner->id}]. Store [{$store->id}] entered 14-day grace.", [
                    'partner_id' => $partner->id,
                    'tenant_id' => $store->id,
                    'fee' => $wholesaleFee,
                ]);

                $this->warn("Insufficient balance for store [{$store->id}]. Store placed in 14-day grace period.");
                $graceCount++;

            } catch (\Throwable $e) {
                Log::error("ProcessWholesaleRenewalsCommand failed for store [{$store->id}]: ".$e->getMessage(), [
                    'exception' => $e,
                ]);
                $this->error("Failed renewing store [{$store->id}]: {$e->getMessage()}");
                $errorCount++;
            }
        }

        $this->newLine();
        $this->info(sprintf(
            'Batch Completed: %d Renewed, %d Placed in Grace, %d Errors.',
            $renewedCount,
            $graceCount,
            $errorCount
        ));

        return $errorCount === 0 ? self::SUCCESS : self::FAILURE;
    }
}
