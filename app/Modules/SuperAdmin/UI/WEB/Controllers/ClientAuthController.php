<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ClientAuthController extends Controller
{
    /**
     * Show central client portal login form.
     */
    public function showLoginForm(Request $request)
    {
        if (Auth::check()) {
            $user = Auth::user();
            if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
                return redirect()->route('super-admin.dashboard');
            }

            return redirect()->route('client.dashboard');
        }

        return view('client.login');
    }

    /**
     * Handle central client portal login request.
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // Find user in central database
        $userData = DB::connection('central')
            ->table('users')
            ->where('email', $request->email)
            ->first();

        if (! $userData || ! Hash::check($request->password, $userData->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials do not match our records.'],
            ]);
        }

        $user = User::on('central')->find($userData->id);
        if (! $user) {
            $user = new User((array) $userData);
            $user->exists = true;
            $user->setConnection('central');
        }

        Auth::login($user, $request->filled('remember'));
        $request->session()->regenerate();

        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return redirect()->intended(route('super-admin.dashboard'));
        }

        return redirect()->intended(route('client.dashboard'));
    }

    /**
     * Handle client logout.
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('client.login');
    }
}
