<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\Brand;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Str;

class CreateBrandAction extends Action
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function run(array $data): Brand
    {
        return $this->transaction(function () use ($data) {
            return $this->productRepository->createBrand([
                'name' => $data['name'],
                'slug' => $data['slug'] ?? Str::slug($data['name']),
                'description' => $data['description'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ]);
        });
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function htmlResponse($brand = null)
    {
        return redirect()->route('brands.index')->with('success', 'Brand created.');
    }

    public function jsonResponse($brand = null, $status = 200)
    {
        return response()->json(['message' => 'Brand created.', 'data' => $brand], 201);
    }
}
