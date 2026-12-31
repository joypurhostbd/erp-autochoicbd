<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\Request;

class ListWarehousesAction extends Action
{
    public function __construct(
        protected InventoryRepositoryInterface $inventoryRepository,
    ) {}

    public function run(?Request $request = null): array
    {
        $request = $request ?? request();
        $filters = [
            'search' => $request->get('search'),
            'is_active' => $request->get('is_active'),
        ];

        $warehouses = $this->inventoryRepository->searchWarehouses($filters, 20);
        $stats = $this->inventoryRepository->getWarehouseSummaryStats();

        return array_merge([
            'warehouses' => $warehouses,
        ], $stats);
    }

    public function htmlResponse($data = null)
    {
        return view('warehouses.index', $data ?? []);
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json(['data' => $data], $status);
    }
}
