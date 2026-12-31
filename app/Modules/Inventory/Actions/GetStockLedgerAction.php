<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class GetStockLedgerAction extends Action
{
    public function __construct(
        protected InventoryRepositoryInterface $inventoryRepository,
    ) {}

    public function run(Request $request): LengthAwarePaginator
    {
        $perPage = (int) $request->get('per_page', 25);

        return $this->inventoryRepository->searchStockLedger($request->all(), min($perPage, 100));
    }

    public function rules(): array
    {
        return [
            'product_id' => ['nullable', 'integer'],
            'warehouse_id' => ['nullable', 'integer'],
            'transaction_type' => ['nullable', 'string'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function htmlResponse($ledgers = null)
    {
        return view('stock-ledger.index', compact('ledgers'));
    }

    public function jsonResponse($ledgers = null, $status = 200)
    {
        return response()->json($ledgers);
    }
}
