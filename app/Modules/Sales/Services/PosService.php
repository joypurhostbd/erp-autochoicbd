<?php

declare(strict_types=1);

namespace App\Modules\Sales\Services;

use App\Modules\Crm\Models\Customer;
use App\Modules\Sales\Actions\GetPosInitialDataAction;
use App\Modules\Sales\Actions\PosCheckoutAction;
use App\Modules\Sales\Actions\QuickCreatePosCustomerAction;
use App\Modules\Sales\Actions\RefreshPosStockAction;
use App\Modules\Sales\Contracts\PosServiceInterface;
use App\Modules\Sales\Dtos\PosCheckoutDto;
use App\Modules\Sales\Dtos\PosInitialDataDto;
use App\Modules\Sales\Dtos\QuickCreateCustomerDto;
use App\Modules\Sales\Dtos\RefreshPosStockDto;

class PosService implements PosServiceInterface
{
    public function __construct(
        protected GetPosInitialDataAction $getInitialDataAction,
        protected RefreshPosStockAction $refreshStockAction,
        protected QuickCreatePosCustomerAction $quickCreateCustomerAction,
        protected PosCheckoutAction $posCheckoutAction
    ) {}

    public function getInitialData(?int $warehouseId = null, ?int $customerId = null): PosInitialDataDto
    {
        return $this->getInitialDataAction->run($warehouseId, $customerId);
    }

    public function refreshStock(RefreshPosStockDto $dto): array
    {
        return $this->refreshStockAction->run($dto);
    }

    public function quickCreateCustomer(QuickCreateCustomerDto $dto): Customer
    {
        return $this->quickCreateCustomerAction->run($dto);
    }

    public function checkout(PosCheckoutDto $dto): array
    {
        return $this->posCheckoutAction->run($dto);
    }
}
