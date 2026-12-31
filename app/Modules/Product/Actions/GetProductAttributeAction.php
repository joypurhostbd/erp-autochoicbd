<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Models\ProductAttribute;
use App\Ship\Abstracts\Actions\Action;

class GetProductAttributeAction extends Action
{
    public function run(ProductAttribute $attribute): ProductAttribute
    {
        return $attribute->load('values');
    }

    public function htmlResponse($attribute = null)
    {
        return view('product-attributes.show', compact('attribute'));
    }

    public function jsonResponse($attribute = null, $status = 200)
    {
        return response()->json(['data' => $attribute]);
    }
}
