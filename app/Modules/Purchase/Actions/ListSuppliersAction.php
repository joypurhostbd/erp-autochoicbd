<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Actions;

use App\Modules\Purchase\Contracts\PurchaseRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\Request;

class ListSuppliersAction extends Action
{
    public function __construct(
        protected PurchaseRepositoryInterface $purchaseRepository,
    ) {}

    public function run(?Request $request = null): array
    {
        $request = $request ?? request();
        $filters = [
            'search' => $request->get('search'),
            'is_active' => $request->get('is_active'),
        ];

        $suppliers = $this->purchaseRepository->searchSuppliers($filters, 20);
        $supplierIds = $suppliers->pluck('id')->toArray();
        $supplierBalances = $this->purchaseRepository->getSupplierBalances($supplierIds);
        $stats = $this->purchaseRepository->getSupplierSummaryStats();

        return array_merge([
            'suppliers' => $suppliers,
            'supplierBalances' => $supplierBalances,
        ], $stats);
    }

    public function htmlResponse($data = null)
    {
        return view('suppliers.index', $data ?? []);
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json(['data' => $data], $status);
    }
}
