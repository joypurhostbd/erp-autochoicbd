<?php

declare(strict_types=1);

namespace App\Modules\Settings\Actions;

use App\Modules\Accounting\Models\ManagerPinOverride;
use App\Modules\Settings\Models\Setting;
use App\Ship\Abstracts\Actions\Action;

class GetManagerPinSettingsAction extends Action
{
    public function run(): array
    {
        $currentPin = Setting::getValue('manager_pin');
        $restrictedActions = Setting::getValue('manager_pin_restricted_actions', [
            ManagerPinOverride::ACTION_DISCOUNT,
            ManagerPinOverride::ACTION_REFUND,
            ManagerPinOverride::ACTION_DELETE_ITEM,
            ManagerPinOverride::ACTION_PRICE_CHANGE,
            ManagerPinOverride::ACTION_FORCE_CHECKOUT,
        ]);

        $actionLabels = [
            ManagerPinOverride::ACTION_DISCOUNT => 'Discount Override',
            ManagerPinOverride::ACTION_REFUND => 'Refund Authorization',
            ManagerPinOverride::ACTION_DELETE_ITEM => 'Delete Item from Order',
            ManagerPinOverride::ACTION_PRICE_CHANGE => 'Price Change',
            ManagerPinOverride::ACTION_FORCE_CHECKOUT => 'Force Checkout',
            ManagerPinOverride::ACTION_OVERRIDE_LIMIT => 'Override Limit',
        ];

        $lockTimeout = (int) Setting::getValue('manager_pin_lock_timeout', 15);

        return [
            'has_pin' => ! empty($currentPin),
            'restricted_actions' => $restrictedActions,
            'action_labels' => $actionLabels,
            'lock_timeout' => $lockTimeout,
        ];
    }
}
