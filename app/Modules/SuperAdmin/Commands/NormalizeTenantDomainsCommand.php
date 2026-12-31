<?php

namespace App\Modules\SuperAdmin\Commands;

use App\Support\TenantDomain;
use Illuminate\Console\Command;

class NormalizeTenantDomainsCommand extends Command
{
    protected $signature = 'tenant:normalize-domains {--dry-run : Show changes without saving}';

    protected $description = 'Normalize stored tenant domain hostnames (protocol, casing, FQDN)';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $updated = 0;

        foreach (Domain::query()->orderBy('id')->get() as $domain) {
            $normalized = TenantDomain::normalizeForStorage((string) $domain->domain);

            if ($normalized === $domain->domain) {
                continue;
            }

            if (Domain::query()->where('domain', $normalized)->where('id', '!=', $domain->id)->exists()) {
                $this->warn("Skipping {$domain->domain} → {$normalized} (target already exists)");

                continue;
            }

            $this->line("{$domain->domain} → {$normalized}");

            if (! $dryRun) {
                $domain->update(['domain' => $normalized]);
            }

            $updated++;
        }

        $this->info($dryRun
            ? "Dry run complete. {$updated} domain(s) would be updated."
            : "Updated {$updated} domain(s).");

        return self::SUCCESS;
    }
}
