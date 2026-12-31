<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Actions;

use App\Modules\Inventory\Contracts\InventoryRepositoryInterface;
use App\Modules\Inventory\Dtos\CreateWarehouseDto;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\SuperAdmin\Services\ResourceLimitService;
use App\Ship\Abstracts\Actions\Action;
use RuntimeException;

class CreateWarehouseAction extends Action
{
    public function __construct(
        protected InventoryRepositoryInterface $inventoryRepository,
    ) {}

    public function run(CreateWarehouseDto $dto): Warehouse
    {
        if (class_exists(ResourceLimitService::class)) {
            $limitError = ResourceLimitService::getLimitError('warehouses');
            if ($limitError) {
                throw new RuntimeException($limitError);
            }
        }

        return $this->transaction(function () use ($dto) {
            return $this->inventoryRepository->createWarehouse($dto->toArray());
        });
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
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
            ->with('success', 'Warehouse created successfully.');
    }

    public function jsonResponse($warehouse = null, $status = 201)
    {
        return response()->json([
            'message' => 'Warehouse created successfully.',
            'data' => $warehouse,
        ], $status);
    }
}
