<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\ProductWarranty;
use App\Ship\Abstracts\Actions\Action;

class ReceiveWarrantyFromCustomerAction extends Action
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function run(ProductWarranty $warranty): ProductWarranty
    {
        return $this->transaction(function () use ($warranty) {
            return $this->productRepository->updateWarranty($warranty, [
                'status' => ProductWarranty::STATUS_RECEIVED_FROM_CUSTOMER,
                'received_from_customer_at' => now(),
            ]);
        });
    }

    public function htmlResponse($warranty = null)
    {
        return redirect()->route('product-warranty.show', $warranty)->with('success', 'Received from customer.');
    }

    public function jsonResponse($warranty = null, $status = 200)
    {
        return response()->json(['message' => 'Received from customer.', 'data' => $warranty]);
    }
}
