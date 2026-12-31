<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Actions;

use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Purchase\Contracts\PurchaseRepositoryInterface;
use App\Modules\Settings\Models\Setting;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class SearchPurchaseOrdersAction extends Action
{
    public function __construct(
        protected PurchaseRepositoryInterface $purchaseRepository,
        protected InventoryRepositoryInterface $inventoryRepository,
    ) {}

    public function run(Request $request): LengthAwarePaginator
    {
        $perPage = (int) $request->get('per_page', 25);

        return $this->purchaseRepository->searchOrders($request->all(), min($perPage, 100));
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'supplier_id' => ['nullable', 'integer'],
            'warehouse_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'string'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function htmlResponse($purchaseOrders = null)
    {
        $suppliers = $this->purchaseRepository->listSuppliers(activeOnly: true);
        $warehouses = $this->inventoryRepository->listWarehouses(activeOnly: true);
        $storeCurrency = Setting::getValue('currency', 'BDT');

        return view('purchase-orders.index', [
            'purchaseOrders' => $purchaseOrders,
            'orders' => $purchaseOrders,
            'suppliers' => $suppliers,
            'warehouses' => $warehouses,
            'storeCurrency' => $storeCurrency,
        ]);
    }

    public function jsonResponse($purchaseOrders = null, $status = 200)
    {
        return response()->json($purchaseOrders, $status);
    }
}
