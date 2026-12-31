<?php

declare(strict_types=1);

namespace App\Modules\Partner\Actions;

use App\Modules\Partner\Dtos\UpdatePartnerStaffDto;
use App\Modules\Partner\Enums\PartnerUserRole;
use App\Modules\Partner\Models\PartnerUser;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UpdatePartnerStaffAction extends Action
{
    public function rules(): array
    {
        return [
            'name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'password' => 'nullable|string|min:8',
            'role' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ];
    }

    public function run(PartnerUser $targetUser, UpdatePartnerStaffDto $dto): PartnerUser
    {
        return $this->transaction(function () use ($targetUser, $dto) {
            $updates = [];

            if ($dto->name !== null) {
                $updates['name'] = $dto->name;
            }

            if ($dto->email !== null && $dto->email !== $targetUser->email) {
                $exists = PartnerUser::where('partner_id', $targetUser->partner_id)
                    ->where('email', $dto->email)
                    ->where('id', '!=', $targetUser->id)
                    ->exists();

                if ($exists) {
                    throw ValidationException::withMessages([
                        'email' => 'A staff member with this email address already exists for this partner.',
                    ]);
                }
                $updates['email'] = $dto->email;
            }

            if (! empty($dto->password)) {
                $updates['password'] = Hash::make($dto->password);
            }

            // Guard against demoting or deactivating the sole organization owner
            $isDemotingOwner = ($dto->role !== null && $dto->role !== PartnerUserRole::PARTNER_OWNER);
            $isDeactivatingOwner = ($dto->is_active === false);

            if ($targetUser->isOwner() && ($isDemotingOwner || $isDeactivatingOwner)) {
                $otherActiveOwnersCount = PartnerUser::where('partner_id', $targetUser->partner_id)
                    ->where('id', '!=', $targetUser->id)
                    ->where('role', PartnerUserRole::PARTNER_OWNER->value)
                    ->where('is_active', true)
                    ->count();

                if ($otherActiveOwnersCount === 0) {
                    throw ValidationException::withMessages([
                        'role' => 'Cannot demote or deactivate the sole owner of the partner organization.',
                    ]);
                }
            }

            if ($dto->role !== null) {
                $updates['role'] = $dto->role;
            }

            if ($dto->is_active !== null) {
                $updates['is_active'] = $dto->is_active;
            }

            if (! empty($updates)) {
                $targetUser->update($updates);
            }

            return $targetUser->fresh();
        });
    }
}
