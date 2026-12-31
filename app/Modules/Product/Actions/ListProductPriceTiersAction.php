<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Models\Product;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Database\Eloquent\Collection;

class ListProductPriceTiersAction extends Action
{
    public function run(Product $product): Collection
    {
        return $product->priceTiers()->orderBy('min_quantity')->get();
    }

    public function htmlResponse($tiers = null)
    {
        return view('product-price-tiers.overview', compact('tiers'));
    }

    public function jsonResponse($tiers = null, $status = 200)
    {
        return response()->json(['data' => $tiers]);
    }
}
