<?php

declare(strict_types=1);

namespace App\Modules\Settings\Actions;

use App\Modules\Accounting\Models\ManagerPinOverride;
use App\Modules\Settings\Contracts\ManagerPinOverrideRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;

class ListManagerPinOverridesAction extends Action
{
    public function __construct(
        protected ManagerPinOverrideRepositoryInterface $overrideRepository
    ) {}

    public function run(array $filters = [], int $perPage = 20): array
    {
        $overrides = $this->overrideRepository->getPaginated($filters, $perPage);

        $actionTypes = [
            ManagerPinOverride::ACTION_DISCOUNT => 'Discount',
            ManagerPinOverride::ACTION_REFUND => 'Refund',
            ManagerPinOverride::ACTION_DELETE_ITEM => 'Delete Item',
            ManagerPinOverride::ACTION_PRICE_CHANGE => 'Price Change',
            ManagerPinOverride::ACTION_FORCE_CHECKOUT => 'Force Checkout',
            ManagerPinOverride::ACTION_OVERRIDE_LIMIT => 'Override Limit',
            ManagerPinOverride::ACTION_VIEW_DASHBOARD => 'View Dashboard',
            ManagerPinOverride::ACTION_VIEW_INCOME => 'View Income',
            ManagerPinOverride::ACTION_VIEW_SALES_ORDERS => 'View Sales Orders',
            ManagerPinOverride::ACTION_VIEW_PDF => 'View PDF',
            ManagerPinOverride::ACTION_OTHER => 'Other',
        ];

        return [
            'overrides' => $overrides,
            'action_types' => $actionTypes,
        ];
    }
}
