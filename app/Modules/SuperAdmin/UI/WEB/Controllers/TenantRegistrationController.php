<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class TenantRegistrationController extends Controller
{
    /**
     * Show the registration form.
     */
    public function showRegistrationForm()
    {
        // Check if already logged in
        if (Auth::check() && ! Auth::user()->isSuperAdmin()) {
            return redirect()->route('dashboard');
        }

        // Check tenant status
        $tenant = tenant();
        if (! $tenant) {
            return redirect()->route('tenant.login')
                ->with('error', 'Unable to identify tenant. Please check your domain configuration.');
        }

        // Check if tenant allows registration (you can add a setting for this)
        // For now, we'll allow registration if tenant is active
        if (! $tenant->is_active) {
            return redirect()->route('tenant.login')
                ->with('error', 'Registration is currently disabled for this tenant.');
        }

        return view('tenant.register');
    }

    /**
     * Handle registration request.
     */
    public function register(Request $request)
    {
        $tenant = tenant();

        if (! $tenant) {
            throw ValidationException::withMessages([
                'email' => ['Unable to identify tenant. Please check your domain configuration.'],
            ]);
        }

        // Check tenant status
        if (! $tenant->is_active) {
            throw ValidationException::withMessages([
                'email' => ['Registration is currently disabled for this tenant.'],
            ]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        // Create the user
        $user = User::create([
            'tenant_id' => $tenant->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'email_verified_at' => now(), // Auto-verify for tenant registration
        ]);

        // Assign default role (Cashier) if it exists
        $cashierRole = Role::where('slug', 'cashier')->where('is_active', true)->first();
        if ($cashierRole) {
            $user->assignRole($cashierRole->id);
        }

        // Log the user in automatically
        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('success', 'Registration successful! Welcome, '.$user->name.'!');
    }
}
