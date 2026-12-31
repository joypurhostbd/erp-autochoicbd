<?php

declare(strict_types=1);

namespace App\Modules\Partner\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Partner\Actions\AuthenticatePartnerStaffAction;
use App\Modules\Partner\Actions\ResolveEffectiveBrandingAction;
use App\Modules\Partner\Services\PartnerContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PartnerAuthController extends Controller
{
    public function __construct(
        protected AuthenticatePartnerStaffAction $authAction,
        protected ResolveEffectiveBrandingAction $brandingAction,
        protected PartnerContext $partnerContext,
    ) {}

    /**
     * Show the partner login form.
     */
    public function showLoginForm(Request $request): View|RedirectResponse
    {
        if (Auth::guard('partner')->check()) {
            return redirect()->route('partner.dashboard');
        }

        $partner = $this->partnerContext->getPartner();
        $branding = $this->brandingAction->run($partner);

        return view('partner::auth.login', compact('partner', 'branding'));
    }

    /**
     * Authenticate partner staff credentials.
     */
    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'remember' => 'nullable|boolean',
        ]);

        $partner = $this->partnerContext->getPartner();

        $user = $this->authAction->run(
            email: (string) $request->input('email'),
            password: (string) $request->input('password'),
            remember: (bool) $request->boolean('remember'),
            partnerId: $partner?->id,
        );

        $request->session()->regenerate();

        return redirect()->intended(route('partner.dashboard'))
            ->with('success', "Welcome back, {$user->name}!");
    }

    /**
     * Log out partner staff.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('partner')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $this->partnerContext->clear();

        return redirect()->route('partner.login')
            ->with('success', 'You have been signed out successfully.');
    }
}
