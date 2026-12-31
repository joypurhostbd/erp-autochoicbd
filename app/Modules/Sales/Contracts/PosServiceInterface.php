<?php

declare(strict_types=1);

namespace App\Modules\Sales\Contracts;

use App\Modules\Crm\Models\Customer;
use App\Modules\Sales\Dtos\PosCheckoutDto;
use App\Modules\Sales\Dtos\PosInitialDataDto;
use App\Modules\Sales\Dtos\QuickCreateCustomerDto;
use App\Modules\Sales\Dtos\RefreshPosStockDto;

interface PosServiceInterface
{
    /**
     * Get initial data required to bootstrap the POS terminal.
     */
    public function getInitialData(?int $warehouseId = null, ?int $customerId = null): PosInitialDataDto;

    /**
     * Refresh product stock for a specific warehouse.
     */
    public function refreshStock(RefreshPosStockDto $dto): array;

    /**
     * Quick-create a customer from POS terminal.
     */
    public function quickCreateCustomer(QuickCreateCustomerDto $dto): Customer;

    /**
     * Process POS checkout atomically.
     */
    public function checkout(PosCheckoutDto $dto): array;
}
