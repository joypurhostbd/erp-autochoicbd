<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Actions;

use App\Modules\Purchase\Contracts\PurchaseRepositoryInterface;
use App\Modules\Purchase\Models\PurchaseOrder;
use App\Ship\Abstracts\Actions\Action;

class DeletePurchaseOrderAction extends Action
{
    public function __construct(
        protected PurchaseRepositoryInterface $purchaseRepository,
    ) {}

    public function run(PurchaseOrder $po): bool
    {
        return $this->transaction(function () use ($po) {
            return $this->purchaseRepository->deleteOrder($po);
        });
    }

    public function htmlResponse($data = null)
    {
        return redirect()
            ->route('purchase-orders.index')
            ->with('success', 'Purchase order deleted successfully.');
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json(['message' => 'Purchase order deleted successfully.']);
    }
}
