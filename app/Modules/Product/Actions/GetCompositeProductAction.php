<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Models\CompositeProduct;
use App\Ship\Abstracts\Actions\Action;

class GetCompositeProductAction extends Action
{
    public function run(CompositeProduct $composite): CompositeProduct
    {
        return $composite->load('items.product');
    }

    public function htmlResponse($composite = null)
    {
        return view('composite-products.show', compact('composite'));
    }

    public function jsonResponse($composite = null, $status = 200)
    {
        return response()->json(['data' => $composite]);
    }
}
