<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait HasTenantScope
{
    /**
     * Boot the tenant scope trait.
     */
    protected static function bootHasTenantScope(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder) {
            $tenantId = static::resolveCurrentTenantId();
            // On standalone mode, all data in this database belongs to the tenant.
            // Only apply tenant_id query filter in multi-tenant contexts and non-central connections.
            if ($tenantId && ! config('tenancy.standalone_mode', false)) {
                $model = $builder->getModel();
                $connectionName = $model->getConnectionName() ?: $builder->getQuery()->getConnection()->getName();
                if ($connectionName === 'central') {
                    return;
                }

                $builder->where($model->qualifyColumn('tenant_id'), $tenantId);
            }
        });

        // Automatically set tenant_id when creating models (except central models)
        static::creating(function ($model) {
            $tenantId = static::resolveCurrentTenantId();
            if ($tenantId && ! isset($model->tenant_id)) {
                $connectionName = $model->getConnectionName() ?: $model->getConnection()->getName();
                if ($connectionName === 'central') {
                    return;
                }

                $model->tenant_id = $tenantId;
            }
        });
    }

    /**
     * Resolve the current tenant id safely across multi-tenant, standalone, and CLI contexts.
     */
    protected static function resolveCurrentTenantId(): ?string
    {
        if (function_exists('tenant') && tenant('id')) {
            return (string) tenant('id');
        }

        if (config('tenancy.standalone_mode', false)) {
            return (string) (config('tenancy.standalone_tenant_id') ?: 'standalone');
        }

        return null;
    }
}
