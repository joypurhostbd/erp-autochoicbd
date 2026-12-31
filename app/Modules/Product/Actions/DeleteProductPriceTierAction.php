<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\ProductPriceTier;
use App\Ship\Abstracts\Actions\Action;

class DeleteProductPriceTierAction extends Action
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function run(ProductPriceTier $tier): bool
    {
        return $this->transaction(fn () => $this->productRepository->deleteProductPriceTier($tier));
    }

    public function htmlResponse($data = null)
    {
        return redirect()->back()->with('success', 'Price tier deleted.');
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json(['message' => 'Price tier deleted.']);
    }
}
