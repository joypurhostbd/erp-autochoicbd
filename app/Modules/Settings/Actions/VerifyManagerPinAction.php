<?php

declare(strict_types=1);

namespace App\Modules\Settings\Actions;

use App\Modules\Settings\Models\Setting;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Hash;

class VerifyManagerPinAction extends Action
{
    /**
     * Run PIN verification.
     */
    public function run(string $pin): bool
    {
        $storedPin = Setting::getValue('manager_pin');

        if (! $storedPin) {
            return false;
        }

        $trimmedPin = trim($pin);

        // Check bcrypt hashed PIN ($2y$)
        if (strlen($storedPin) === 60 && str_starts_with($storedPin, '$2y$')) {
            return Hash::check($trimmedPin, $storedPin);
        }

        // Secure auto-upgrade: If legacy plain text PIN matches, re-hash it to bcrypt immediately
        if ($trimmedPin === trim((string) $storedPin)) {
            Setting::setValue('manager_pin', Hash::make($trimmedPin));

            return true;
        }

        return false;
    }
}
