<?php

declare(strict_types=1);

namespace App\Modules\Partner\Services;

use App\Modules\Partner\Dtos\CreatePartnerPackageDto;
use App\Modules\Partner\Dtos\UpdatePartnerPackageDto;
use App\Modules\Partner\Exceptions\WholesaleCeilingViolationException;
use App\Modules\Partner\Models\PartnerContract;
use App\Modules\Partner\Models\PartnerPackage;
use App\Modules\SuperAdmin\Models\Module;

/**
 * Validates reseller package definitions against the governing Partner Wholesale Contract.
 * Prevents unauthorized privilege escalation, price undercutting, and quota breaches.
 */
class WholesaleBoundaryValidator
{
    /**
     * Standard resource keys checked against contract resource ceilings.
     *
     * @var array<string>
     */
    protected const RESOURCE_KEYS = [
        'max_users',
        'max_products',
        'max_warehouses',
        'max_orders_per_month',
        'storage_limit_mb',
    ];

    /**
     * Assert that the proposed package data complies with wholesale contract ceilings.
     *
     * @param  array<string, mixed>|CreatePartnerPackageDto|UpdatePartnerPackageDto  $data
     *
     * @throws WholesaleCeilingViolationException
     */
    public function assertWithinCeilings(PartnerContract $contract, array|CreatePartnerPackageDto|UpdatePartnerPackageDto $data): void
    {
        $packageData = match (true) {
            $data instanceof CreatePartnerPackageDto => $data->toArray(),
            $data instanceof UpdatePartnerPackageDto => array_filter($data->toArray(), fn ($v) => $v !== null),
            default => $data,
        };

        $violations = [];

        // 1. Retail price floor check
        if (array_key_exists('retail_price', $packageData) && $packageData['retail_price'] !== null) {
            $retailPrice = (float) $packageData['retail_price'];
            $minPrice = (float) $contract->minimum_retail_price;

            if ($minPrice > 0.0 && $retailPrice < $minPrice) {
                $violations['retail_price'] = sprintf(
                    'Retail price (%.2f) is below the wholesale minimum floor of %.2f.',
                    $retailPrice,
                    $minPrice
                );
            }
        }

        // 2. Resource ceilings check
        foreach (self::RESOURCE_KEYS as $key) {
            if (! array_key_exists($key, $packageData)) {
                continue;
            }

            $ceiling = $contract->getResourceCeiling($key);
            if ($ceiling === null) {
                continue;
            }

            $ceilingInt = (int) $ceiling;
            $packageVal = $packageData[$key];

            if ($packageVal === null) {
                $violations[$key] = sprintf(
                    "Resource '%s' cannot be unlimited because the contract ceiling is %d.",
                    $key,
                    $ceilingInt
                );
            } elseif ((int) $packageVal > $ceilingInt) {
                $violations[$key] = sprintf(
                    "Resource limit for '%s' (%d) exceeds contract ceiling of %d.",
                    $key,
                    (int) $packageVal,
                    $ceilingInt
                );
            }
        }

        // 3. Module whitelist check
        $moduleSlugs = $this->resolveModuleSlugs($packageData);
        if ($moduleSlugs !== null && $contract->allowed_modules !== null) {
            $unauthorizedModules = [];
            foreach ($moduleSlugs as $slug) {
                if (! in_array($slug, $contract->allowed_modules, true)) {
                    $unauthorizedModules[] = $slug;
                }
            }

            if (! empty($unauthorizedModules)) {
                $violations['modules'] = sprintf(
                    'The following modules are not permitted by your wholesale contract: [%s].',
                    implode(', ', $unauthorizedModules)
                );
            }
        }

        if (! empty($violations)) {
            throw WholesaleCeilingViolationException::withViolations($violations);
        }
    }

    /**
     * Assert that an existing package merged with optional updates remains within contract ceilings.
     *
     * @param  array<string, mixed>|UpdatePartnerPackageDto|null  $updates
     *
     * @throws WholesaleCeilingViolationException
     */
    public function assertMergedPackageWithinCeilings(
        PartnerContract $contract,
        PartnerPackage $package,
        array|UpdatePartnerPackageDto|null $updates = null
    ): void {
        $updateData = match (true) {
            $updates instanceof UpdatePartnerPackageDto => array_filter($updates->toArray(), fn ($v) => $v !== null),
            is_array($updates) => $updates,
            default => [],
        };

        $mergedData = [
            'retail_price' => $updateData['retail_price'] ?? (float) $package->retail_price,
            'max_users' => array_key_exists('max_users', $updateData) ? $updateData['max_users'] : $package->max_users,
            'max_products' => array_key_exists('max_products', $updateData) ? $updateData['max_products'] : $package->max_products,
            'max_warehouses' => array_key_exists('max_warehouses', $updateData) ? $updateData['max_warehouses'] : $package->max_warehouses,
            'max_orders_per_month' => array_key_exists('max_orders_per_month', $updateData) ? $updateData['max_orders_per_month'] : $package->max_orders_per_month,
            'storage_limit_mb' => array_key_exists('storage_limit_mb', $updateData) ? $updateData['storage_limit_mb'] : $package->storage_limit_mb,
        ];

        if (array_key_exists('module_ids', $updateData)) {
            $mergedData['module_ids'] = $updateData['module_ids'];
        } elseif (array_key_exists('module_slugs', $updateData)) {
            $mergedData['module_slugs'] = $updateData['module_slugs'];
        } else {
            $mergedData['module_slugs'] = $package->modules()->pluck('slug')->all();
        }

        $this->assertWithinCeilings($contract, $mergedData);
    }

    /**
     * Resolve module slugs from the provided package data.
     *
     * @param  array<string, mixed>  $packageData
     * @return array<string>|null
     */
    protected function resolveModuleSlugs(array $packageData): ?array
    {
        if (array_key_exists('module_slugs', $packageData) && is_array($packageData['module_slugs'])) {
            return array_values($packageData['module_slugs']);
        }

        if (array_key_exists('module_ids', $packageData) && is_array($packageData['module_ids'])) {
            $ids = array_filter(array_map('intval', $packageData['module_ids']));
            if (empty($ids)) {
                return [];
            }

            return Module::whereIn('id', $ids)->pluck('slug')->all();
        }

        return null;
    }
}
