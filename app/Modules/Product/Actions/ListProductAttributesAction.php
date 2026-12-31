<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Database\Eloquent\Collection;

class ListProductAttributesAction extends Action
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function run(): Collection
    {
        return $this->productRepository->listProductAttributes();
    }

    public function htmlResponse($attributes = null)
    {
        return view('product-attributes.index', compact('attributes'));
    }

    public function jsonResponse($attributes = null, $status = 200)
    {
        return response()->json(['data' => $attributes]);
    }
}
