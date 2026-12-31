<?php

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SuperAdmin\Services\DocumentationAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class DocumentationAuthController extends Controller
{
    public function __construct(
        private DocumentationAccessService $docsAccess
    ) {}

    public function showLogin(Request $request)
    {
        if ($this->docsAccess->hasFullAccess($request)) {
            return redirect()->intended(route('docs.installation'));
        }

        return view('docs.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $userData = DB::connection('central')
            ->table('users')
            ->where('email', $request->email)
            ->where('is_super_admin', true)
            ->first();

        if ($userData && Hash::check($request->password, $userData->password)) {
            $this->docsAccess->grantFullAccess($request, $userData->email, 'super_admin');
            $request->session()->regenerate();

            return redirect()->intended(route('docs.installation'));
        }

        $docsPassword = (string) config('app.docs_access_password', '');

        if ($docsPassword !== '' && hash_equals($docsPassword, $request->password)) {
            $this->docsAccess->grantFullAccess($request, $request->email, 'access_password');
            $request->session()->regenerate();

            return redirect()->intended(route('docs.installation'));
        }

        throw ValidationException::withMessages([
            'email' => ['The provided credentials are incorrect.'],
        ]);
    }

    public function logout(Request $request)
    {
        $this->docsAccess->clearFullAccess($request);
        $request->session()->regenerateToken();

        return redirect()->route('docs.login')->with('status', 'You have been signed out of the administrator documentation.');
    }
}
