<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Inventory\Dtos\UpdateWarehouseDto;
use App\Modules\Inventory\Models\Warehouse;
use App\Ship\Abstracts\Actions\Action;

class UpdateWarehouseAction extends Action
{
    public function __construct(protected InventoryRepositoryInterface $inventoryRepository) {}

    public function run(Warehouse $warehouse, UpdateWarehouseDto $dto): Warehouse
    {
        return $this->transaction(function () use ($warehouse, $dto) {
            return $this->inventoryRepository->updateWarehouse($warehouse, $dto->onlyChanged());
        });
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'is_default' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function htmlResponse($warehouse = null)
    {
        return redirect()
            ->route('warehouses.index')
            ->with('success', 'Warehouse updated successfully.');
    }

    public function jsonResponse($warehouse = null, $status = 200)
    {
        return response()->json([
            'message' => 'Warehouse updated successfully.',
            'data' => $warehouse,
        ]);
    }
}
