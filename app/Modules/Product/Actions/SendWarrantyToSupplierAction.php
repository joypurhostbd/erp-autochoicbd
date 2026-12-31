<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\ProductWarranty;
use App\Ship\Abstracts\Actions\Action;

class SendWarrantyToSupplierAction extends Action
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function run(ProductWarranty $warranty, array $data): ProductWarranty
    {
        return $this->transaction(function () use ($warranty, $data) {
            return $this->productRepository->updateWarranty($warranty, [
                'status' => ProductWarranty::STATUS_SENT_TO_SUPPLIER,
                'supplier_id' => $data['supplier_id'] ?? null,
                'sent_to_supplier_at' => now(),
                'supplier_notes' => $data['notes'] ?? null,
            ]);
        });
    }

    public function rules(): array
    {
        return [
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function htmlResponse($warranty = null)
    {
        return redirect()->route('product-warranty.show', $warranty)->with('success', 'Sent to supplier.');
    }

    public function jsonResponse($warranty = null, $status = 200)
    {
        return response()->json(['message' => 'Sent to supplier.', 'data' => $warranty]);
    }
}
