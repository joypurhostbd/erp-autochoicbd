<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\ProductAttribute;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Storage;

class DeleteProductAttributeAction extends Action
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function run(ProductAttribute $attribute): bool
    {
        return $this->transaction(function () use ($attribute) {
            $attribute->values->each(function ($v) {
                if ($v->image) {
                    Storage::disk('public')->delete($v->image);
                }
                $this->productRepository->deleteProductAttributeValue($v);
            });

            return $this->productRepository->deleteProductAttribute($attribute);
        });
    }

    public function htmlResponse($data = null)
    {
        return redirect()
            ->route('product-attributes.index')
            ->with('success', 'Attribute deleted.');
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json(['message' => 'Attribute deleted.']);
    }
}
