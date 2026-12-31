<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\CompositeProduct;
use App\Ship\Abstracts\Actions\Action;

class DeleteCompositeProductAction extends Action
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function run(CompositeProduct $composite): bool
    {
        return $this->transaction(function () use ($composite) {
            return $this->productRepository->deleteCompositeProduct($composite);
        });
    }

    public function htmlResponse($data = null)
    {
        return redirect()->route('composite-products.index')->with('success', 'Composite deleted.');
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json(['message' => 'Composite deleted.']);
    }
}
