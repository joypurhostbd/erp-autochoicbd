<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\ProductVariant;
use App\Ship\Abstracts\Actions\Action;

class DeleteProductVariantAction extends Action
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function run(ProductVariant $variant): bool
    {
        return $this->transaction(fn () => $this->productRepository->deleteProductVariant($variant));
    }

    public function htmlResponse($data = null)
    {
        return redirect()->back()->with('success', 'Variant deleted.');
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json(['message' => 'Variant deleted.']);
    }
}
