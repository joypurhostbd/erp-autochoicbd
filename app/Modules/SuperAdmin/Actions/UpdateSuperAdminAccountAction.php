<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Models\User;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class UpdateSuperAdminAccountAction extends Action
{
    /**
     * Update Super Admin account email and/or password.
     *
     * @param  User  $user  The current Super Admin user
     * @param  array<string, mixed>  $validated  Validated form data
     * @return array{success: bool, message: string}
     */
    public function run(User $user, array $validated): array
    {
        try {
            // Verify current password if password change is requested
            if (! empty($validated['password'])) {
                if (empty($validated['current_password'])) {
                    return [
                        'success' => false,
                        'message' => 'Current password is required when changing password.',
                    ];
                }

                if (! Hash::check($validated['current_password'], $user->password)) {
                    return [
                        'success' => false,
                        'message' => 'Current password is incorrect.',
                    ];
                }

                $user->password = Hash::make($validated['password']);
            }

            $user->email = $validated['email'];
            $user->save();

            return [
                'success' => true,
                'message' => 'Super Admin account updated successfully.',
            ];
        } catch (\Throwable $e) {
            Log::error('Super Admin account update failed: '.$e->getMessage(), [
                'user_id' => $user->id,
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => 'Failed to update account: '.$e->getMessage(),
            ];
        }
    }
}
