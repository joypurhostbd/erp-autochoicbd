<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Models\Product;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Database\Eloquent\Collection;

class ListProductVariantsAction extends Action
{
    public function run(Product $product): Collection
    {
        return $product->variants()->with('attributeValues.attribute')->get();
    }

    public function htmlResponse($variants = null)
    {
        return view('product-variants.index', compact('variants'));
    }

    public function jsonResponse($variants = null, $status = 200)
    {
        return response()->json(['data' => $variants]);
    }
}
