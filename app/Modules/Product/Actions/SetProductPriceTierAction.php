<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Models\Product;
use App\Modules\Product\Models\ProductPriceTier;
use App\Ship\Abstracts\Actions\Action;

class SetProductPriceTierAction extends Action
{
    public function run(Product $product, array $data): ProductPriceTier
    {
        return $this->transaction(function () use ($product, $data) {
            return ProductPriceTier::updateOrCreate(
                [
                    'product_id' => $product->id,
                    'min_quantity' => $data['min_quantity'],
                ],
                [
                    'price' => $data['price'],
                    'type' => $data['type'] ?? 'fixed',
                    'customer_group' => $data['customer_group'] ?? null,
                ]
            );
        });
    }

    public function rules(): array
    {
        return [
            'min_quantity' => ['required', 'integer', 'min:1'],
            'price' => ['required', 'numeric', 'min:0'],
            'type' => ['nullable', 'string', 'in:fixed,discount'],
            'customer_group' => ['nullable', 'string'],
        ];
    }

    public function htmlResponse($tier = null)
    {
        return redirect()->route('product-price-tiers.overview', $tier->product_id)->with('success', 'Price tier saved.');
    }

    public function jsonResponse($tier = null, $status = 200)
    {
        return response()->json(['message' => 'Price tier saved.', 'data' => $tier]);
    }
}
