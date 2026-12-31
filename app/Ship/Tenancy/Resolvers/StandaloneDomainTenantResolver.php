<?php

declare(strict_types=1);

namespace App\Ship\Tenancy\Resolvers;

use App\Modules\SuperAdmin\Models\Tenant;
use Carbon\Carbon;
use Stancl\Tenancy\Contracts\Tenant as TenantContract;
use Stancl\Tenancy\Database\Models\Domain;
use Stancl\Tenancy\Resolvers\DomainTenantResolver;

class StandaloneDomainTenantResolver extends DomainTenantResolver
{
    /**
     * Resolve tenant in standalone mode without querying central database or central domains table.
     */
    public function resolveWithoutCache(...$args): TenantContract
    {
        return static::createStandaloneTenant((string) ($args[0] ?? ''));
    }

    /**
     * Build an in-memory Tenant contract instance populated from standalone configuration/environment.
     */
    public static function createStandaloneTenant(string $domainStr = ''): Tenant
    {
        $tenantId = (string) (config('tenancy.standalone_tenant_id') ?: 'standalone');

        /** @var Tenant $tenant */
        $tenant = new Tenant;
        $tenant->id = $tenantId;
        $tenant->exists = true;

        $tenant->tenancy_db_name = (string) (config('database.connections.pgsql.database') ?: env('DB_DATABASE'));
        $tenant->tenancy_db_host = (string) (config('database.connections.pgsql.host') ?: env('DB_HOST'));
        $tenant->tenancy_db_port = (int) (config('database.connections.pgsql.port') ?: env('DB_PORT', 5432));
        $tenant->tenancy_db_username = (string) (config('database.connections.pgsql.username') ?: env('DB_USERNAME'));
        $tenant->tenancy_db_password = (string) (config('database.connections.pgsql.password') ?: env('DB_PASSWORD'));

        // Subscription & Access Status (Bi-directional SuperAdmin sync)
        $tenant->is_active = filter_var(config('tenancy.standalone_is_active') ?? env('TENANCY_STANDALONE_IS_ACTIVE', true), FILTER_VALIDATE_BOOLEAN);
        $tenant->is_suspended = filter_var(config('tenancy.standalone_is_suspended') ?? env('TENANCY_STANDALONE_IS_SUSPENDED', false), FILTER_VALIDATE_BOOLEAN);
        $tenant->suspension_reason = env('TENANCY_STANDALONE_SUSPENSION_REASON') ?: null;
        $tenant->plan = (string) (config('tenancy.standalone_plan') ?: env('TENANCY_STANDALONE_PLAN', 'pro'));

        $subEnds = config('tenancy.standalone_subscription_ends_at') ?: env('TENANCY_STANDALONE_SUBSCRIPTION_ENDS_AT');
        $tenant->subscription_ends_at = $subEnds ? Carbon::parse($subEnds) : null;

        $trialEnds = config('tenancy.standalone_trial_ends_at') ?: env('TENANCY_STANDALONE_TRIAL_ENDS_AT');
        $tenant->trial_ends_at = $trialEnds ? Carbon::parse($trialEnds) : null;

        $rawLimits = config('tenancy.standalone_resource_limits') ?? env('TENANCY_STANDALONE_RESOURCE_LIMITS', '{}');
        if (is_string($rawLimits)) {
            $decoded = json_decode($rawLimits, true);
            if (! is_array($decoded)) {
                $decoded = json_decode(stripslashes($rawLimits), true);
            }
            $rawLimits = is_array($decoded) ? $decoded : [];
        } elseif (! is_array($rawLimits)) {
            $rawLimits = [];
        }

        if (empty($rawLimits)) {
            $rawLimits = Tenant::getDefaultLimitsForPlan((string) $tenant->plan);
        }

        $tenant->resource_limits = $rawLimits;
        $tenant->admin_name = (string) (env('TENANCY_STANDALONE_ADMIN_NAME') ?: 'Admin');
        $tenant->admin_email = (string) (env('TENANCY_STANDALONE_ADMIN_EMAIL') ?: '');

        // Storage Configuration (Local NVMe or Cloudflare R2 / S3)
        $tenant->storage_driver = (string) (env('TENANCY_STANDALONE_STORAGE_DRIVER') ?: (config('filesystems.default') === 'local' ? 'local' : 'platform_remote'));
        $destId = env('TENANCY_STANDALONE_STORAGE_DESTINATION_ID');
        $tenant->storage_destination_id = ! empty($destId) ? (int) $destId : null;
        $tenant->storage_public_url = env('CLOUDFLARE_R2_URL') ?: (env('AWS_URL') ?: null);
        // Central Platform Gateway Credentials (Dedicated / Standalone VPS mode)
        $tenant->central_api_token = (string) (config('central.api_token') ?: env('CENTRAL_API_TOKEN', ''));
        $tenant->central_api_url = (string) (config('central.api_url') ?: env('CENTRAL_API_URL', ''));

        $domainModel = new Domain;
        $domainModel->domain = $domainStr;
        $domainModel->tenant_id = $tenantId;
        $domainModel->exists = true;

        $tenant->setRelation('domains', collect([$domainModel]));

        static::$currentDomain = $domainModel;

        return $tenant;
    }
}
