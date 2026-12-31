<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Models\Brand;
use App\Modules\Product\Models\Product;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BulkAssignProductBrandAction
{
    /**
     * Assign a brand to multiple products within the current tenant.
     *
     * @param  array<int, int|string>  $productIds
     * @return array{
     *     success: bool,
     *     assigned_count: int,
     *     brand_name: string
     * }
     */
    public function run(array $productIds, int $brandId): array
    {
        $brand = Brand::query()->findOrFail($brandId);

        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $productIds), fn ($id) => $id > 0)));

        if (empty($cleanIds)) {
            throw new InvalidArgumentException('No valid product IDs provided for brand assignment.');
        }

        $assignedCount = DB::transaction(function () use ($cleanIds, $brandId) {
            return Product::query()
                ->whereIn('id', $cleanIds)
                ->update([
                    'brand_id' => $brandId,
                ]);
        });

        return [
            'success' => true,
            'assigned_count' => $assignedCount,
            'brand_name' => (string) $brand->name,
        ];
    }
}
