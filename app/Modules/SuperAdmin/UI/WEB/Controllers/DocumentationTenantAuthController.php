<?php

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Models\User;
use App\Modules\SuperAdmin\Services\DocumentationAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class DocumentationTenantAuthController extends Controller
{
    public function __construct(
        private DocumentationAccessService $docsAccess
    ) {}

    public function showLogin(Request $request)
    {
        if ($this->docsAccess->hasTenantAccess($request)) {
            return redirect()->intended(route('docs.tenant'));
        }

        return view('docs.tenant-login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'tenant' => 'required|string|max:255',
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $tenant = $this->docsAccess->resolveTenant($request->tenant);

        if (! $tenant) {
            throw ValidationException::withMessages([
                'tenant' => ['We could not find a tenant with that ID or domain.'],
            ]);
        }

        if (method_exists($tenant, 'checkAccessStatus')) {
            $statusCheck = $tenant->checkAccessStatus();
            if ($statusCheck !== true) {
                throw ValidationException::withMessages([
                    'tenant' => [$statusCheck],
                ]);
            }
        } elseif (! $tenant->canBeAccessed()) {
            throw ValidationException::withMessages([
                'tenant' => ['This tenant account cannot be accessed.'],
            ]);
        }

        tenancy()->initialize($tenant);

        try {
            $user = User::where('email', $request->email)->first();

            if (! $user || ! Hash::check($request->password, $user->password)) {
                throw ValidationException::withMessages([
                    'email' => ['The provided credentials are incorrect.'],
                ]);
            }

            if ($user->isSuperAdmin()) {
                throw ValidationException::withMessages([
                    'email' => ['Please use the administrator documentation login for this account.'],
                ]);
            }
        } finally {
            tenancy()->end();
        }

        $this->docsAccess->grantTenantAccess($request, $user->email, $tenant->id);
        $request->session()->regenerate();

        return redirect()->intended(route('docs.tenant'));
    }

    public function logout(Request $request)
    {
        $this->docsAccess->clearTenantAccess($request);
        $request->session()->regenerateToken();

        return redirect()->route('docs.tenant.login')
            ->with('status', 'You have been signed out of the tenant documentation.');
    }
}
