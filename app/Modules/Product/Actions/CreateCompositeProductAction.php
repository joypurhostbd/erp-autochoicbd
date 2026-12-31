<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\CompositeProduct;
use App\Modules\Product\Models\Product;
use App\Ship\Abstracts\Actions\Action;

class CreateCompositeProductAction extends Action
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function run(array $data): CompositeProduct
    {
        return $this->transaction(function () use ($data) {
            $composite = $this->productRepository->createCompositeProduct([
                'name' => $data['name'],
                'sku' => $data['sku'] ?? null,
                'price' => $data['price'] ?? 0,
                'description' => $data['description'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ]);

            if (! empty($data['items'])) {
                foreach ($data['items'] as $item) {
                    $component = Product::find($item['product_id']);
                    if ($component && ! $component->is_active) {
                        throw new \InvalidArgumentException("Product '{$component->name}' is inactive/archived and cannot be added to a composite bundle.");
                    }
                    $composite->items()->create([
                        'product_id' => $item['product_id'],
                        'variant_id' => $item['variant_id'] ?? null,
                        'quantity' => $item['quantity'] ?? 1,
                    ]);
                }
            }

            return $composite->load('items.product');
        });
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:100'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
            'items' => ['nullable', 'array'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['nullable', 'numeric', 'min:1'],
        ];
    }

    public function htmlResponse($composite = null)
    {
        return redirect()->route('composite-products.show', $composite)->with('success', 'Composite product created.');
    }

    public function jsonResponse($composite = null, $status = 200)
    {
        return response()->json(['message' => 'Composite created.', 'data' => $composite], 201);
    }
}
