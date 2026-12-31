<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductVariant;
use App\Ship\Abstracts\Actions\Action;

class CreateProductVariantAction extends Action
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function run(Product $product, array $data): ProductVariant
    {
        return $this->transaction(function () use ($product, $data) {
            $sku = $data['sku'] ?? $this->generateVariantSku($product);

            $variantData = [
                'name' => $data['name'] ?? 'Variant',
                'sku' => $sku,
                'barcode' => $data['barcode'] ?? null,
                'cost_price' => $data['cost_price'] ?? $product->cost_price,
                'selling_price' => $data['selling_price'] ?? $product->selling_price,
                'wholesale_price' => $data['wholesale_price'] ?? null,
                'stock_quantity' => $data['stock_quantity'] ?? 0,
                'min_stock_level' => $data['min_stock_level'] ?? 0,
                'is_active' => $data['is_active'] ?? true,
            ];

            $variant = $product->variants()->create($variantData);

            if (! empty($data['attribute_values'])) {
                $variant->attributeValues()->sync($data['attribute_values']);
            }

            return $variant->load('attributeValues');
        });
    }

    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:100'],
            'barcode' => ['nullable', 'string', 'max:100'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'selling_price' => ['nullable', 'numeric', 'min:0'],
            'wholesale_price' => ['nullable', 'numeric', 'min:0'],
            'stock_quantity' => ['nullable', 'numeric', 'min:0'],
            'min_stock_level' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'attribute_values' => ['nullable', 'array'],
        ];
    }

    public function htmlResponse($variant = null)
    {
        return redirect()->route('product-variants.index')->with('success', 'Variant created.');
    }

    public function jsonResponse($variant = null, $status = 200)
    {
        return response()->json(['message' => 'Variant created.', 'data' => $variant], 201);
    }

    protected function generateVariantSku(Product $product): string
    {
        $maxIndex = 0;
        $variants = $this->productRepository->getProductVariants($product->id);

        foreach ($variants as $v) {
            if ($v->sku && preg_match('/-V(\d+)$/', $v->sku, $m)) {
                $maxIndex = max($maxIndex, (int) $m[1]);
            }
        }

        return $product->sku.'-V'.($maxIndex + 1);
    }
}
