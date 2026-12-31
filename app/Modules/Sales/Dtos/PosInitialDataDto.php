<?php

declare(strict_types=1);

namespace App\Modules\Sales\Dtos;

use App\Modules\Inventory\Models\Warehouse;
use App\Ship\Abstracts\Dtos\Dto;
use Illuminate\Support\Collection;

class PosInitialDataDto extends Dto
{
    public function __construct(
        public readonly Collection $customers,
        public readonly Collection $warehouses,
        public readonly Collection $categories,
        public readonly Collection $products,
        public readonly Collection $users,
        public readonly ?Warehouse $defaultWarehouse,
        public readonly Collection $banks,
        public readonly Collection $emiPlans,
        public readonly ?int $defaultCustomerId = null,
        public readonly bool $hideSerialBatchField = false,
        public readonly string $storeCurrency = 'BDT',
    ) {}

    public function toArray(): array
    {
        return [
            'customers' => $this->customers,
            'warehouses' => $this->warehouses,
            'categories' => $this->categories,
            'products' => $this->products,
            'users' => $this->users,
            'defaultWarehouse' => $this->defaultWarehouse,
            'banks' => $this->banks,
            'emiPlans' => $this->emiPlans,
            'defaultCustomerId' => $this->defaultCustomerId,
            'hideSerialBatchField' => $this->hideSerialBatchField,
            'storeCurrency' => $this->storeCurrency,
        ];
    }
}
