<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Actions;

use App\Modules\Purchase\Contracts\PurchaseRepositoryInterface;
use App\Modules\Purchase\Models\Supplier;
use App\Ship\Abstracts\Actions\Action;

class DeleteSupplierAction extends Action
{
    public function __construct(
        protected PurchaseRepositoryInterface $purchaseRepository,
    ) {}

    public function run(Supplier $supplier): bool
    {
        return $this->transaction(function () use ($supplier) {
            return $this->purchaseRepository->deleteSupplier($supplier);
        });
    }

    public function htmlResponse($data = null)
    {
        return redirect()
            ->route('suppliers.index')
            ->with('success', 'Supplier deleted successfully.');
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json(['message' => 'Supplier deleted successfully.']);
    }
}
