<?php

namespace App\Modules\Identity\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    /**
     * Show the profile page.
     */
    public function index()
    {
        $user = Auth::user();

        // If no authenticated user (e.g., super admin via token), redirect to login
        if (! $user) {
            return redirect()->route('tenant.login')
                ->with('error', 'Please log in to access your profile.');
        }

        return view('profile.index', compact('user'));
    }

    /**
     * Update the user profile.
     */
    public function update(Request $request)
    {
        $user = Auth::user();

        // If no authenticated user, redirect to login
        if (! $user) {
            return redirect()->route('tenant.login')
                ->with('error', 'Please log in to update your profile.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,'.$user->id,
            'current_password' => 'nullable|string',
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        $oldEmail = $user->email;
        $user->name = $validated['name'];
        $user->email = $validated['email'];

        // Update password if provided
        if ($request->filled('password')) {
            // If current password is provided, verify it
            if ($request->filled('current_password')) {
                if (! Hash::check($request->current_password, $user->password)) {
                    return back()->withErrors(['current_password' => 'Current password is incorrect.'])->withInput();
                }
            }

            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        // Synchronize central user account if this tenant user is the store owner/admin
        try {
            $centralUser = User::on('central')->where('email', $oldEmail)->first();
            if ($centralUser) {
                $centralUser->name = $user->name;
                $centralUser->email = $user->email;
                if ($request->filled('password')) {
                    $centralUser->password = $user->password;
                }
                $centralUser->save();
            }
        } catch (\Throwable $syncError) {
            Log::warning('ProfileController: Failed to sync central user account: '.$syncError->getMessage());
        }

        return redirect()->route('profile.index')
            ->with('success', 'Profile updated successfully!');
    }
}
