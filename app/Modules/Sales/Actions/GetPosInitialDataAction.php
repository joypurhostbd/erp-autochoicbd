<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Modules\Inventory\Models\Batch;
use App\Modules\Inventory\Services\BatchPricingService;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Sales\Contracts\PosRepositoryInterface;
use App\Modules\Sales\Dtos\PosInitialDataDto;
use App\Modules\Settings\Models\Setting;
use App\Ship\Abstracts\Actions\Action;

class GetPosInitialDataAction extends Action
{
    public function __construct(
        protected StockService $stockService,
        protected BatchPricingService $batchPricingService,
        protected PosRepositoryInterface $posRepository,
    ) {}

    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
        ];
    }

    public function run(?int $requestWarehouseId = null, ?int $requestCustomerId = null): PosInitialDataDto
    {
        $lookups = $this->posRepository->getInitialDataLookups($requestWarehouseId, $requestCustomerId);

        $customers = $lookups['customers'];
        $warehouses = $lookups['warehouses'];
        $categories = $lookups['categories'];
        $products = $lookups['products'];
        $users = $lookups['users'];
        $defaultWarehouse = $lookups['defaultWarehouse'];
        $allActiveWarehouses = $lookups['allActiveWarehouses'];
        $banks = $lookups['banks'];
        $emiPlans = $lookups['emiPlans'];

        $defaultCustomerId = ($requestCustomerId && $customers->contains('id', $requestCustomerId)) ? $requestCustomerId : null;

        // Calculate warehouse-specific stock
        if ($defaultWarehouse) {
            $products = $products->map(function ($product) use ($defaultWarehouse) {
                if ($product->isVariable()) {
                    $variantStock = 0;
                    foreach ($product->variants as $variant) {
                        $variantStock += $this->stockService->getVariantQuantityAvailableAtWarehouse($variant, $defaultWarehouse);
                    }
                    $product->stock_quantity = $variantStock;
                } elseif ($product->isComposite() || $product->track_inventory) {
                    $product->stock_quantity = $this->stockService->getAvailableQuantityForSale($product, $defaultWarehouse);
                } else {
                    $product->stock_quantity = $product->stock_quantity ?? 0;
                }
                $product->serial_number = $product->serial_number ?? null;

                return $product;
            });
        } else {
            $products = $products->map(function ($product) use ($allActiveWarehouses) {
                if ($product->isVariable() && $allActiveWarehouses->isNotEmpty()) {
                    $totalVariantStock = 0;
                    foreach ($allActiveWarehouses as $warehouse) {
                        foreach ($product->variants as $variant) {
                            $totalVariantStock += $this->stockService->getVariantQuantityAvailableAtWarehouse($variant, $warehouse);
                        }
                    }
                    $product->stock_quantity = $totalVariantStock;
                } elseif (($product->isComposite() || $product->track_inventory) && $allActiveWarehouses->isNotEmpty()) {
                    $totalStock = 0;
                    foreach ($allActiveWarehouses as $warehouse) {
                        $totalStock += $this->stockService->getAvailableQuantityForSale($product, $warehouse);
                    }
                    $product->stock_quantity = $totalStock;
                } else {
                    $product->stock_quantity = $product->stock_quantity ?? 0;
                }
                $product->serial_number = $product->serial_number ?? null;

                return $product;
            });
        }

        // Sort: in-stock first, then by name
        $products = $products->sortBy(function ($product) {
            $displayName = mb_strtolower($product->compositeProduct?->name ?? $product->name);
            $outOfStock = ($product->stock_quantity ?? 0) <= 0 ? 1 : 0;

            return [$outOfStock, $displayName];
        })->values();

        // Batch pricing
        $batchPrices = $this->batchPricingService->pricesForProducts($products, $defaultWarehouse);
        foreach ($products as $product) {
            $product->pos_unit_price = $batchPrices[(int) $product->id] ?? $product->getEffectiveSellingPrice();
        }

        $hideSerialBatchField = (bool) Setting::getValue('sales_order_hide_serial_batch', false);
        $storeCurrency = Setting::getValue('currency', 'BDT');

        return new PosInitialDataDto(
            customers: $customers,
            warehouses: $warehouses,
            categories: $categories,
            products: $products,
            users: $users,
            defaultWarehouse: $defaultWarehouse,
            banks: $banks,
            emiPlans: $emiPlans,
            defaultCustomerId: $defaultCustomerId,
            hideSerialBatchField: $hideSerialBatchField,
            storeCurrency: $storeCurrency,
        );
    }
}
