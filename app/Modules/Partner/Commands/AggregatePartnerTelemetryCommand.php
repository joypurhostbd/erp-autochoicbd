<?php

declare(strict_types=1);

namespace App\Modules\Partner\Commands;

use App\Modules\Partner\Enums\PartnerStatus;
use App\Modules\Partner\Models\Partner;
use App\Modules\Partner\Services\PartnerTelemetryService;
use Illuminate\Console\Command;

class AggregatePartnerTelemetryCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'partner:aggregate-telemetry
                            {--partner= : Specific partner ID to warm cache for}
                            {--force : Force fresh computation and overwrite existing cache}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Pre-aggregate and warm telemetry cache across partner customer fleets';

    public function handle(PartnerTelemetryService $telemetryService): int
    {
        $specificPartnerId = $this->option('partner');
        $force = (bool) $this->option('force');

        if ($specificPartnerId !== null) {
            $partner = Partner::find((int) $specificPartnerId);

            if ($partner === null) {
                $this->error("Partner with ID [{$specificPartnerId}] not found.");

                return self::FAILURE;
            }

            $dto = $telemetryService->getTelemetry($partner, $force);
            $this->info("Telemetry warmed for Partner [{$partner->name}] (ID: {$partner->id}): Total Stores: {$dto->totalStores}, Active: {$dto->activeStores}, Runway: {$dto->projectedRunwayDays} days.");

            return self::SUCCESS;
        }

        $partners = Partner::where('status', PartnerStatus::ACTIVE->value)->get();
        $this->info("Aggregating telemetry for {$partners->count()} active partner(s)...");

        $bar = $this->output->createProgressBar($partners->count());
        $bar->start();

        $warmedCount = 0;
        foreach ($partners as $partner) {
            $telemetryService->getTelemetry($partner, $force);
            $warmedCount++;
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("Successfully aggregated and warmed telemetry for {$warmedCount} partner(s).");

        return self::SUCCESS;
    }
}
