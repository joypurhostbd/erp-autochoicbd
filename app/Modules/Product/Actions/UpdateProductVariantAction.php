<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\ProductVariant;
use App\Ship\Abstracts\Actions\Action;

class UpdateProductVariantAction extends Action
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function run(ProductVariant $variant, array $data): ProductVariant
    {
        return $this->transaction(function () use ($variant, $data) {
            $variant = $this->productRepository->updateProductVariant($variant, array_intersect_key($data, array_flip([
                'name', 'sku', 'barcode', 'price', 'cost_price',
                'stock_quantity', 'min_stock_level', 'is_active',
            ])));

            if (isset($data['attribute_values'])) {
                $variant->attributeValues()->sync($data['attribute_values']);
            }

            return $variant->fresh('attributeValues.attribute');
        });
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'sku' => ['nullable', 'string'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'stock_quantity' => ['nullable', 'numeric'],
        ];
    }

    public function htmlResponse($variant = null)
    {
        return redirect()->route('product-variants.index')->with('success', 'Variant updated.');
    }

    public function jsonResponse($variant = null, $status = 200)
    {
        return response()->json(['message' => 'Variant updated.', 'data' => $variant]);
    }
}
