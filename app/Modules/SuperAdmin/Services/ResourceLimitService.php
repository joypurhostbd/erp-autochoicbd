<?php

namespace App\Modules\SuperAdmin\Services;

use App\Modules\Crm\Models\Customer;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Product\Models\Product;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Support\Facades\Schema;

class ResourceLimitService
{
    public static function getLimitError(string $resource): ?string
    {
        $limits = static::resolveLimits();
        if (empty($limits)) {
            return null;
        }

        return match ($resource) {
            'users' => static::checkLimit('Users', fn () => (class_exists(User::class) && Schema::hasTable('users')) ? User::count() : 0, $limits['user_limit'] ?? null),
            'products' => static::checkLimit('Products', fn () => (class_exists(Product::class) && Schema::hasTable('products')) ? Product::count() : 0, $limits['product_limit'] ?? null),
            'customers' => static::checkLimit('Customers', fn () => (class_exists(Customer::class) && Schema::hasTable('customers')) ? Customer::count() : 0, $limits['customer_limit'] ?? null),
            'warehouses' => static::checkLimit('Warehouses', fn () => (class_exists(Warehouse::class) && Schema::hasTable('warehouses')) ? Warehouse::where('is_active', true)->count() : 1, $limits['warehouse_limit'] ?? $limits['outlet_limit'] ?? null),
            'orders' => static::checkLimit('Monthly orders', fn () => static::getCurrentMonthlyOrderCount(), $limits['order_limit'] ?? null),
            default => null,
        };
    }

    protected static function checkLimit(string $label, callable $countResolver, $limit): ?string
    {
        if ($limit === null || $limit === '' || (int) $limit <= 0) {
            return null; // Unlimited: skip DB count entirely
        }

        $current = (int) $countResolver();

        return static::buildError($label, $current, $limit);
    }

    protected static function buildError(string $label, int $current, $limit): ?string
    {
        if ($limit === null || $limit === '' || (int) $limit <= 0) {
            return null;
        }

        $max = (int) $limit;
        if ($current >= $max) {
            return "{$label} limit reached ({$current}/{$max}) for your current plan.";
        }

        return null;
    }

    protected static function getCurrentMonthlyOrderCount(): int
    {
        $query = SalesOrder::query();
        if (method_exists(SalesOrder::class, 'getDeletedAtColumn')) {
            $query->whereNull('deleted_at');
        }

        return $query
            ->where('status', '!=', 'cancelled')
            ->where(function ($q) {
                $q->where(function ($q2) {
                    $q2->whereNotNull('order_date')
                        ->whereMonth('order_date', now()->month)
                        ->whereYear('order_date', now()->year);
                })->orWhere(function ($q2) {
                    $q2->whereNull('order_date')
                        ->whereMonth('created_at', now()->month)
                        ->whereYear('created_at', now()->year);
                });
            })
            ->count();
    }

    protected static function resolveLimits(): array
    {
        $currentTenant = tenant();
        if (! $currentTenant) {
            return [];
        }

        $limits = static::normalize($currentTenant->resource_limits ?? []);
        if (empty($limits)) {
            $limits = Tenant::getDefaultLimitsForPlan((string) ($currentTenant->plan ?? Tenant::PLAN_BASIC));
        }

        if (! array_key_exists('outlet_limit', $limits) && array_key_exists('warehouse_limit', $limits)) {
            $limits['outlet_limit'] = $limits['warehouse_limit'];
        }
        if (! array_key_exists('warehouse_limit', $limits) && array_key_exists('outlet_limit', $limits)) {
            $limits['warehouse_limit'] = $limits['outlet_limit'];
        }

        return $limits;
    }

    protected static function normalize($value): array
    {
        if (is_array($value)) {
            $nonEmpty = array_filter($value, static fn ($v) => $v !== null && $v !== '');

            return empty($nonEmpty) ? [] : $value;
        }
        if ($value === null || $value === '') {
            return [];
        }

        $decoded = $value;
        for ($i = 0; $i < 6; $i++) {
            if (is_array($decoded)) {
                break;
            }
            if (! is_string($decoded)) {
                break;
            }

            $candidate = json_decode($decoded, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $decoded = $candidate;

                continue;
            }

            $stripped = stripcslashes($decoded);
            if ($stripped === $decoded) {
                break;
            }
            $decoded = $stripped;
        }

        if (! is_array($decoded)) {
            return [];
        }

        $nonEmpty = array_filter($decoded, static fn ($v) => $v !== null && $v !== '');

        return empty($nonEmpty) ? [] : $decoded;
    }
}
