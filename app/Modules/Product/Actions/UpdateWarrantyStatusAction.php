<?php

declare(strict_types=1);

namespace App\Modules\Product\Actions;

use App\Modules\Product\Contracts\ProductRepositoryInterface;
use App\Modules\Product\Models\ProductWarranty;
use App\Ship\Abstracts\Actions\Action;

class UpdateWarrantyStatusAction extends Action
{
    public function __construct(
        protected ProductRepositoryInterface $productRepository,
    ) {}

    public function run(ProductWarranty $warranty, string $status, ?string $notes = null): ProductWarranty
    {
        return $this->transaction(function () use ($warranty, $status, $notes) {
            $update = ['status' => $status];

            if ($status === ProductWarranty::STATUS_AT_SUPPLIER) {
                $update['marked_at_supplier_at'] = now();
            } elseif ($status === ProductWarranty::STATUS_RETURNED_FROM_SUPPLIER) {
                $update['returned_from_supplier_at'] = now();
            } elseif ($status === ProductWarranty::STATUS_CUSTOMER_NOTIFIED) {
                $update['customer_notified_at'] = now();
            } elseif ($status === ProductWarranty::STATUS_COLLECTED) {
                $update['collected_at'] = now();
            }

            if ($notes) {
                $update['notes'] = $notes;
            }

            return $this->productRepository->updateWarranty($warranty, $update);
        });
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function htmlResponse($warranty = null)
    {
        return redirect()->route('product-warranty.show', $warranty)->with('success', 'Warranty status updated.');
    }

    public function jsonResponse($warranty = null, $status = 200)
    {
        return response()->json(['message' => 'Status updated.', 'data' => $warranty]);
    }
}
