<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Contracts;

use App\Modules\SuperAdmin\Models\Plan;
use App\Modules\SuperAdmin\Models\Subscription;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface SuperAdminRepositoryInterface
{
    /* ── Tenants ─────────────────────────────────────────── */

    public function listTenants(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function findTenantById(string $id): ?Tenant;

    public function createTenant(array $data): Tenant;

    public function updateTenant(Tenant $tenant, array $data): Tenant;

    public function deleteTenant(Tenant $tenant): bool;

    /* ── Plans ───────────────────────────────────────────── */

    public function listPlans(bool $activeOnly = false): Collection;

    public function findPlanById(int|string $id): ?Plan;

    public function findPlanBySlug(string $slug): ?Plan;

    public function createPlan(array $data): Plan;

    public function updatePlan(Plan $plan, array $data): Plan;

    public function deletePlan(Plan $plan): bool;

    /* ── Subscriptions ───────────────────────────────────── */

    public function findActiveSubscriptionByTenant(string $tenantId): ?Subscription;

    public function listSubscriptionsForTenant(string $tenantId): Collection;

    public function createSubscription(array $data): Subscription;

    public function updateSubscription(Subscription $subscription, array $data): Subscription;

    /* ── Dashboard & Audit ────────────────────────────────── */

    public function getDashboardStats(): array;

    public function recordAuditLog(array $data): void;
}
