<?php

declare(strict_types=1);

namespace App\Tenancy\Resolvers;

use App\Modules\SuperAdmin\Models\Tenant;
use App\Support\TenantDomain;
use Illuminate\Database\Eloquent\Builder;
use Stancl\Tenancy\Exceptions\TenantCouldNotBeIdentifiedOnDomainException;
use Stancl\Tenancy\Resolvers\DomainTenantResolver;

class NormalizedDomainTenantResolver extends DomainTenantResolver
{
    public function resolveWithoutCache(...$args): Tenant
    {
        $requestedDomain = (string) ($args[0] ?? '');

        foreach (TenantDomain::lookupCandidates($requestedDomain) as $candidate) {
            /** @var Tenant|null $tenant */
            $tenant = config('tenancy.tenant_model')::query()
                ->whereHas('domains', function (Builder $query) use ($candidate) {
                    $query->where('domain', $candidate);
                })
                ->with('domains')
                ->first();

            if ($tenant) {
                $this->setCurrentDomain($tenant, $candidate);

                return $tenant;
            }
        }

        throw new TenantCouldNotBeIdentifiedOnDomainException($requestedDomain);
    }

    protected function setCurrentDomain(\Stancl\Tenancy\Contracts\Tenant $tenant, string $domain): void
    {
        static::$currentDomain = $tenant->domains->where('domain', $domain)->first();
    }
}
