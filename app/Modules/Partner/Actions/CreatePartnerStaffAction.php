<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Dtos\CreatePartnerStaffDto;
use App\Modules\Partner\Models\PartnerUser;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class CreatePartnerStaffAction extends Action
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'password' => 'required|string|min:8',
            'role' => 'nullable|string',
        ];
    }

    public function run(CreatePartnerStaffDto $dto): PartnerUser
    {
        return $this->transaction(function () use ($dto) {
            $exists = PartnerUser::where('partner_id', $dto->partner_id)
                ->where('email', $dto->email)
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'email' => 'A staff member with this email address already exists for this partner.',
                ]);
            }

            return PartnerUser::create([
                'partner_id' => $dto->partner_id,
                'name' => $dto->name,
                'email' => $dto->email,
                'password' => Hash::make($dto->password),
                'role' => $dto->role,
                'is_active' => $dto->is_active,
            ]);
        });
    }
}
