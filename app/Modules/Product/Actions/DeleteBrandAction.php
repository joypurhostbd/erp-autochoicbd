<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\Brand;
use App\Ship\Abstracts\Actions\Action;

class DeleteBrandAction extends Action
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function run(Brand $brand): bool
    {
        return $this->transaction(fn () => $this->productRepository->deleteBrand($brand));
    }

    public function htmlResponse($data = null)
    {
        return redirect()->route('brands.index')->with('success', 'Brand deleted.');
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json(['message' => 'Brand deleted.']);
    }
}
