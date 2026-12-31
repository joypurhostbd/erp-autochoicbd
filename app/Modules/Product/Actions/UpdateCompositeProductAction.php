<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\CompositeProduct;
use App\Ship\Abstracts\Actions\Action;

class UpdateCompositeProductAction extends Action
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function run(CompositeProduct $composite, array $data): CompositeProduct
    {
        return $this->transaction(function () use ($composite, $data) {
            $composite = $this->productRepository->updateCompositeProduct($composite, $data);

            return $composite->loadMissing('items.product');
        });
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'price' => ['nullable', 'numeric'],
            'items' => ['nullable', 'array'],
        ];
    }

    public function htmlResponse($composite = null)
    {
        return redirect()->route('composite-products.show', $composite)->with('success', 'Composite updated.');
    }

    public function jsonResponse($composite = null, $status = 200)
    {
        return response()->json(['message' => 'Composite updated.', 'data' => $composite]);
    }
}
