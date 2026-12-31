<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\Brand;
use App\Ship\Abstracts\Actions\Action;

class UpdateBrandAction extends Action
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function run(Brand $brand, array $data): Brand
    {
        return $this->transaction(function () use ($brand, $data) {
            return $this->productRepository->updateBrand($brand, array_intersect_key($data, array_flip(['name', 'slug', 'description', 'is_active'])));
        });
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function htmlResponse($brand = null)
    {
        return redirect()->route('brands.index')->with('success', 'Brand updated.');
    }

    public function jsonResponse($brand = null, $status = 200)
    {
        return response()->json(['message' => 'Brand updated.', 'data' => $brand]);
    }
}
