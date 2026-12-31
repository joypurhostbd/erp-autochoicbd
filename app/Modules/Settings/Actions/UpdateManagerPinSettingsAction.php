<?php

declare(strict_types=1);

namespace App\Modules\Settings\Actions;

use App\Modules\Settings\Dtos\ManagerPinSettingsDto;
use App\Modules\Settings\Models\Setting;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UpdateManagerPinSettingsAction extends Action
{
    public function run(ManagerPinSettingsDto $dto): array
    {
        return $this->transaction(function () use ($dto) {
            // If updating PIN
            if (! empty($dto->newPin)) {
                $currentStoredPin = Setting::getValue('manager_pin');

                // Verify old PIN if one already exists
                if ($currentStoredPin) {
                    if (empty($dto->currentPin)) {
                        throw ValidationException::withMessages([
                            'current_pin' => 'Current PIN is required to change PIN.',
                        ]);
                    }

                    $isOldPinValid = false;
                    if (strlen($currentStoredPin) === 60 && str_starts_with($currentStoredPin, '$2y$')) {
                        $isOldPinValid = Hash::check($dto->currentPin, $currentStoredPin);
                    } else {
                        $isOldPinValid = ($dto->currentPin === $currentStoredPin);
                    }

                    if (! $isOldPinValid) {
                        throw ValidationException::withMessages([
                            'current_pin' => 'Current PIN is incorrect.',
                        ]);
                    }
                }

                // Store hashed PIN
                Setting::setValue(
                    'manager_pin',
                    Hash::make($dto->newPin),
                    'string',
                    'security',
                    'Manager PIN for override actions'
                );
            }

            // Update lock timeout
            if ($dto->lockTimeout !== null) {
                Setting::setValue(
                    'manager_pin_lock_timeout',
                    (string) $dto->lockTimeout,
                    'string',
                    'security',
                    'Seconds of inactivity before financial data auto-locks (-2 = always show, -1 = until logout, 0 = until page reload)'
                );
            }

            // Update restricted actions
            if ($dto->restrictedActions !== null) {
                Setting::setValue(
                    'manager_pin_restricted_actions',
                    $dto->restrictedActions,
                    'json',
                    'security',
                    'Actions that require manager PIN override'
                );
            }

            return [
                'manager_pin_configured' => (bool) Setting::getValue('manager_pin'),
                'manager_pin_lock_timeout' => (int) Setting::getValue('manager_pin_lock_timeout', 15),
                'manager_pin_restricted_actions' => Setting::getValue('manager_pin_restricted_actions', []),
            ];
        });
    }
}
