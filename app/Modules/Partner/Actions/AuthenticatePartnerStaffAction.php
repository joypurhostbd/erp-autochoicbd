<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Enums\PartnerStatus;
use App\Modules\Partner\Models\PartnerUser;
use App\Modules\Partner\Services\PartnerContext;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthenticatePartnerStaffAction extends Action
{
    public function rules(): array
    {
        return [
            'email' => 'required|email',
            'password' => 'required|string',
            'remember' => 'nullable|boolean',
        ];
    }

    public function run(string $email, string $password, bool $remember = false, ?int $partnerId = null): PartnerUser
    {
        $normalizedEmail = strtolower(trim($email));

        $query = PartnerUser::where('email', $normalizedEmail);
        if ($partnerId !== null) {
            $query->where('partner_id', $partnerId);
        }

        $user = $query->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our partner records.',
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => 'Your partner staff account has been deactivated. Please contact your administrator.',
            ]);
        }

        $partner = $user->partner;
        if (! $partner) {
            throw ValidationException::withMessages([
                'email' => 'No partner organization associated with this account.',
            ]);
        }

        if ($partner->status === PartnerStatus::SUSPENDED) {
            throw ValidationException::withMessages([
                'email' => 'Your partner organization is currently suspended. Please contact platform administration.',
            ]);
        }

        if ($partner->status === PartnerStatus::TERMINATED) {
            throw ValidationException::withMessages([
                'email' => 'Your partner organization account has been terminated.',
            ]);
        }

        // Login using dedicated partner session guard
        Auth::guard('partner')->login($user, $remember);

        // Establish PartnerContext
        $context = app(PartnerContext::class);
        $context->setStaffUser($user);

        return $user;
    }
}
