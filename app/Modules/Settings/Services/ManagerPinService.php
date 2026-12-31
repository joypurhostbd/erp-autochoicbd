<?php

declare(strict_types=1);

namespace App\Modules\Settings\Services;

use App\Modules\Accounting\Models\ManagerPinOverride;
use App\Modules\Settings\Actions\LogManagerPinOverrideAction;
use App\Modules\Settings\Actions\VerifyManagerPinAction;
use App\Modules\Settings\Contracts\ManagerPinServiceInterface;
use App\Modules\Settings\Dtos\ManagerPinOverrideDto;
use App\Modules\Settings\Models\Setting;
use Illuminate\Support\Facades\Hash;

class ManagerPinService implements ManagerPinServiceInterface
{
    public function __construct(
        protected ?VerifyManagerPinAction $verifyPinAction = null,
        protected ?LogManagerPinOverrideAction $logOverrideAction = null
    ) {
        $this->verifyPinAction = $verifyPinAction ?? app(VerifyManagerPinAction::class);
        $this->logOverrideAction = $logOverrideAction ?? app(LogManagerPinOverrideAction::class);
    }

    /**
     * Verify manager PIN.
     */
    public function verifyPin(string $pin): bool
    {
        return $this->verifyPinAction->run($pin);
    }

    /**
     * Set manager PIN (hashed).
     */
    public function setPin(string $pin): void
    {
        Setting::setValue(
            'manager_pin',
            Hash::make(trim($pin)),
            'string',
            'security',
            'Manager PIN for override actions'
        );
    }

    /**
     * Check if PIN is required for action.
     */
    public function requiresPin(string $actionType): bool
    {
        $restrictedActions = Setting::getValue('manager_pin_restricted_actions', [
            ManagerPinOverride::ACTION_DISCOUNT,
            ManagerPinOverride::ACTION_REFUND,
            ManagerPinOverride::ACTION_DELETE_ITEM,
            ManagerPinOverride::ACTION_PRICE_CHANGE,
            ManagerPinOverride::ACTION_FORCE_CHECKOUT,
        ]);

        return in_array($actionType, (array) $restrictedActions, true);
    }

    /**
     * Log PIN override action.
     */
    public function logOverride(
        string $actionType,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $userId = null,
        ?string $managerId = null,
        ?string $pinUsed = null,
        ?string $reason = null,
        ?array $oldValues = null,
        ?array $newValues = null
    ): ManagerPinOverride {
        $dto = new ManagerPinOverrideDto(
            actionType: $actionType,
            referenceType: $referenceType,
            referenceId: $referenceId,
            userId: $userId,
            managerId: $managerId,
            pinUsed: $pinUsed,
            reason: $reason,
            oldValues: $oldValues,
            newValues: $newValues
        );

        return $this->logOverrideDto($dto);
    }

    /**
     * Log override using DTO.
     */
    public function logOverrideDto(ManagerPinOverrideDto $dto): ManagerPinOverride
    {
        return $this->logOverrideAction->run($dto);
    }
}
