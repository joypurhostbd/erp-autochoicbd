<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Integrations\Services\CustomerNotificationService;
use App\Modules\Reports\Models\AuditLog;
use App\Modules\Settings\Models\Setting;
use App\Modules\SuperAdmin\Models\Subscription;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Services\CentralPlatform\Contracts\CentralPlatformClientInterface;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

class TenantAuthController extends Controller
{
    /**
     * Show the tenant login form.
     */
    public function showLoginForm(Request $request)
    {
        // Check if there's a super admin access token parameter
        if ($request->has('token')) {
            return $this->verifySuperAdminToken($request);
        }

        // Check if there's a tenant owner SSO token parameter from Central Client Portal
        if ($request->has('sso_token')) {
            return $this->verifyTenantOwnerSsoToken($request);
        }

        // Check if there's a partner support access token parameter
        if ($request->has('partner_support_token')) {
            return $this->verifyPartnerSupportToken($request);
        }

        // Check tenant status before showing login form
        $tenant = tenant();
        $tenantStatusError = null;
        $tenantStatusWarning = null;

        if ($tenant) {
            $statusCheck = $this->checkTenantStatus($tenant);
            if ($statusCheck !== true) {
                $tenantStatusError = $statusCheck;
            } else {
                // Check for warnings (not errors, but notices)
                if (method_exists($tenant, 'isCaptiveRenewal') && $tenant->isCaptiveRenewal()) {
                    $tenantStatusWarning = 'Subscription expired. Please log in with your store credentials to renew or upgrade your plan.';
                } elseif (method_exists($tenant, 'isInGracePeriod') && $tenant->isInGracePeriod()) {
                    $daysRemaining = $tenant->getGraceDaysRemaining();
                    $tenantStatusWarning = "Subscription expired. Read-only grace period is active ({$daysRemaining} day(s) remaining). Please renew to unlock full operations.";
                } elseif ($tenant->trial_ends_at && $tenant->isOnTrial()) {
                    $daysRemaining = now()->diffInDays($tenant->trial_ends_at, false);
                    if ($daysRemaining <= 7 && $daysRemaining > 0) {
                        $tenantStatusWarning = "Trial period ends in {$daysRemaining} day(s).";
                    }
                } elseif ($tenant->subscription_ends_at && ! $tenant->isExpired()) {
                    $daysRemaining = now()->diffInDays($tenant->subscription_ends_at, false);
                    if ($daysRemaining <= 30 && $daysRemaining > 0) {
                        $tenantStatusWarning = "Subscription expires in {$daysRemaining} day(s).";
                    }
                }
            }
        }

        // Check if already logged in as tenant user
        if (Auth::check() && ! Auth::user()->isSuperAdmin()) {
            // Double check tenant status even if logged in
            if ($tenantStatusError) {
                Auth::logout();
                $request = request();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('tenant.login')
                    ->with('error', $tenantStatusError);
            }
            if ($tenant && method_exists($tenant, 'isCaptiveRenewal') && $tenant->isCaptiveRenewal()) {
                return redirect()->route('settings.subscription.upgrade');
            }

            return redirect()->route('dashboard');
        }

        // Check for super admin access via token (cross-domain access)
        $superAdminAccess = session('super_admin_access');
        $verifiedAt = session('master_password_verified_at');

        if ($superAdminAccess && $verifiedAt) {
            $verifiedTime = is_string($verifiedAt) ? Carbon::parse($verifiedAt) : $verifiedAt;
            if (now()->diffInMinutes($verifiedTime) < 60) {
                // Already verified via token, redirect to dashboard
                return redirect()->route('dashboard');
            }
        }

        // Check if super admin is logged in with valid master password verification
        $isSuperAdmin = Auth::check() && Auth::user()->isSuperAdmin();
        if ($isSuperAdmin) {
            $verifiedAt = session('master_password_verified_at');
            if ($verifiedAt) {
                $verifiedTime = is_string($verifiedAt) ? Carbon::parse($verifiedAt) : $verifiedAt;
                if (now()->diffInMinutes($verifiedTime) < 60) {
                    // Already verified, redirect to dashboard
                    return redirect()->route('dashboard');
                }
            }
        }

        return response()
            ->view('tenant.login', compact('isSuperAdmin', 'tenantStatusError', 'tenantStatusWarning'))
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    /**
     * Handle tenant login request.
     */
    public function login(Request $request)
    {
        // Check if super admin is trying to use master password
        $isSuperAdmin = Auth::check() && Auth::user()->isSuperAdmin();

        if ($isSuperAdmin && $request->filled('master_password')) {
            // Super admin using master password
            $masterPassword = config('auth.master_password');
            if (empty($masterPassword)) {
                throw ValidationException::withMessages([
                    'master_password' => ['Master password is not configured.'],
                ]);
            }

            if ($request->master_password !== $masterPassword) {
                throw ValidationException::withMessages([
                    'master_password' => ['Invalid master password.'],
                ]);
            }

            // Check tenant status - prevent access if tenant is deactivated, suspended, or expired
            $tenant = tenant();
            if ($tenant) {
                $statusCheck = $this->checkTenantStatus($tenant);
                if ($statusCheck !== true) {
                    throw ValidationException::withMessages([
                        'master_password' => [$statusCheck],
                    ]);
                }
            }

            // Store verification in session (valid for 60 minutes)
            $request->session()->put('master_password_verified', true);
            $request->session()->put('master_password_verified_at', now());

            // Redirect to intended URL (e.g., /pos) or dashboard with success message
            return redirect()->intended(route('dashboard'))
                ->with('success', 'Super Admin access granted. Welcome!');
        }

        // Regular tenant user login
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // Get tenant context
        $tenant = tenant();
        if (! $tenant) {
            throw ValidationException::withMessages([
                'email' => ['Unable to identify tenant. Please check your domain configuration.'],
            ]);
        }

        // Check tenant status - prevent login if tenant is deactivated, suspended, or expired
        $statusCheck = $this->checkTenantStatus($tenant);
        if ($statusCheck !== true) {
            throw ValidationException::withMessages([
                'email' => [$statusCheck],
            ]);
        }

        // Try to find user in tenant database
        $user = User::where('email', $request->email)->first();

        // If user doesn't exist, check if this is the admin email from tenant data
        // or if tenant database is empty (first login), create the user automatically
        if (! $user) {
            $userCount = User::count();

            $adminEmail = $tenant->getAttribute('admin_email')
                ?? $tenant->admin_email
                ?? ($tenant->data['admin_email'] ?? null);

            $adminPassword = $tenant->getAttribute('admin_password')
                ?? $tenant->admin_password
                ?? ($tenant->data['admin_password'] ?? null);

            $adminName = $tenant->getAttribute('admin_name')
                ?? $tenant->admin_name
                ?? ($tenant->data['admin_name'] ?? null)
                ?? 'Admin';

            // Case 1: Matching admin credentials from tenant creation data
            // Support both hashed (Hash::check) and legacy plaintext passwords during transition
            $isMatchingAdmin = ! empty($adminEmail) &&
                strcasecmp($adminEmail, $request->email) === 0 &&
                ! empty($adminPassword) &&
                (
                    Hash::check($request->password, $adminPassword)
                    || ($adminPassword === $request->password && ($tenant->update(['admin_password' => Hash::make($request->password)]) || true))
                );

            // Case 2: Tenant DB has 0 users (initial setup)
            $isInitialEmptySetup = ($userCount === 0);

            if ($isMatchingAdmin || $isInitialEmptySetup) {
                // Create the admin user in tenant database
                try {
                    $user = User::create([
                        'name' => $adminName,
                        'email' => $request->email,
                        'password' => Hash::make($request->password),
                        'email_verified_at' => now(),
                    ]);

                    // Assign admin role if exists
                    $adminRole = Role::where('slug', 'admin')->where('is_active', true)->first();
                    if ($adminRole) {
                        $user->assignRole($adminRole->id);
                    }

                    \Log::info('TenantAuthController: Auto-created admin user during login', [
                        'tenant_id' => $tenant->id,
                        'email' => $request->email,
                        'user_id' => $user->id,
                        'is_initial_empty_setup' => $isInitialEmptySetup,
                    ]);
                } catch (\Exception $e) {
                    \Log::error('TenantAuthController: Failed to create admin user', [
                        'tenant_id' => $tenant->id,
                        'email' => $request->email,
                        'error' => $e->getMessage(),
                    ]);
                    throw ValidationException::withMessages([
                        'email' => ['Failed to create user account. Please contact administrator.'],
                    ]);
                }
            } else {
                // Email doesn't match admin email in tenant data or no admin data
                $errorMessage = 'The provided credentials are incorrect.';

                $adminData = is_array($tenant->data ?? null) ? $tenant->data : [];
                if (empty($adminData)) {
                    $errorMessage .= ' No admin account configured for this tenant.';
                } elseif (! empty($adminData['admin_email']) && $adminData['admin_email'] !== $request->email) {
                    $errorMessage .= ' Please use the admin email: '.$adminData['admin_email'];
                }

                AuditLog::logLoginAttempt(AuditLog::ACTION_LOGIN_FAILED, $request->email, null, AuditLog::STATUS_ERROR, 'User not found');
                \Log::warning('TenantAuthController: User not found and email does not match admin email', [
                    'tenant_id' => $tenant->id,
                    'requested_email' => $request->email,
                    'admin_email_in_data' => $adminData['admin_email'] ?? 'not set',
                ]);
                throw ValidationException::withMessages([
                    'email' => [$errorMessage],
                ]);
            }
        }

        // Verify password for existing user
        if ($user && ! Hash::check($request->password, $user->password)) {
            AuditLog::logLoginAttempt(
                AuditLog::ACTION_LOGIN_FAILED,
                $request->email,
                null,
                AuditLog::STATUS_ERROR,
                'Invalid password'
            );
            \Log::warning('TenantAuthController: Password verification failed for existing user', [
                'tenant_id' => $tenant->id,
                'email' => $request->email,
                'user_id' => $user->id,
            ]);
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        // Check if user is trying to login as super admin (should use super admin login)
        if ($user->isSuperAdmin()) {
            AuditLog::logLoginAttempt(AuditLog::ACTION_LOGIN_FAILED, $request->email, null, AuditLog::STATUS_ERROR, 'Super admin must use central login');
            throw ValidationException::withMessages([
                'email' => ['Please use the Super Admin login page for this account.'],
            ]);
        }

        // If 2FA is enabled, redirect to challenge instead of logging in
        if ($user->hasEnabledTwoFactorAuthentication()) {
            $request->session()->put('login.id', $user->id);
            $request->session()->put('login.remember', $request->filled('remember'));

            return redirect()->route('tenant.login.two-factor');
        }

        // Log the user in
        Auth::login($user, $request->filled('remember'));

        $request->session()->regenerate();

        AuditLog::logLoginAttempt(AuditLog::ACTION_LOGIN, $user->email, (string) $user->id, AuditLog::STATUS_SUCCESS);

        // If tenant is in captive renewal mode, redirect directly to subscription upgrade page
        if ($tenant && method_exists($tenant, 'isCaptiveRenewal') && $tenant->isCaptiveRenewal()) {
            return redirect()->route('settings.subscription.upgrade')
                ->with('warning', 'Your store subscription has expired. Please renew or upgrade your plan to restore full access.');
        }

        // Redirect to intended URL or dashboard with success message
        return redirect()->intended(route('dashboard'))
            ->with('success', 'Welcome back, '.$user->name.'!');
    }

    /**
     * Show two-factor authentication challenge.
     */
    public function showTwoFactorChallenge(Request $request)
    {
        $userId = $request->session()->get('login.id');
        if (! $userId) {
            return redirect()->route('tenant.login')->with('error', 'Please sign in first.');
        }

        $user = User::find($userId);
        if (! $user || ! $user->hasEnabledTwoFactorAuthentication()) {
            $request->session()->forget(['login.id', 'login.remember']);

            return redirect()->route('tenant.login');
        }

        return view('tenant.two-factor-challenge', ['email' => $user->email]);
    }

    /**
     * Verify two-factor code and complete login.
     */
    public function verifyTwoFactor(Request $request)
    {
        $request->validate(['code' => 'required|string|min:6|max:8']);

        $userId = $request->session()->get('login.id');
        $remember = $request->session()->get('login.remember', false);

        if (! $userId) {
            return redirect()->route('tenant.login')->with('error', 'Session expired. Please sign in again.');
        }

        $user = User::find($userId);
        if (! $user || ! $user->hasEnabledTwoFactorAuthentication()) {
            $request->session()->forget(['login.id', 'login.remember']);

            return redirect()->route('tenant.login');
        }

        $secret = decrypt($user->two_factor_secret);
        $google2fa = new Google2FA;

        // Accept TOTP code or recovery code
        $valid = $google2fa->verifyKey($secret, $request->code);
        if (! $valid && $user->two_factor_recovery_codes) {
            $codes = json_decode(decrypt($user->two_factor_recovery_codes), true);
            $index = array_search(strtoupper($request->code), array_map('strtoupper', $codes));
            if ($index !== false) {
                $valid = true;
                array_splice($codes, $index, 1);
                $user->forceFill(['two_factor_recovery_codes' => encrypt(json_encode($codes))])->save();
            }
        }

        if (! $valid) {
            throw ValidationException::withMessages([
                'code' => ['The provided two-factor authentication code was invalid.'],
            ]);
        }

        $request->session()->forget(['login.id', 'login.remember']);
        Auth::login($user, $remember);
        $request->session()->regenerate();

        AuditLog::logLoginAttempt(AuditLog::ACTION_LOGIN, $user->email, (string) $user->id, AuditLog::STATUS_SUCCESS);

        $this->sendLoginNotificationIfEnabled($user);

        $tenant = tenant();
        if ($tenant && method_exists($tenant, 'isCaptiveRenewal') && $tenant->isCaptiveRenewal()) {
            return redirect()->route('settings.subscription.upgrade')
                ->with('warning', 'Your store subscription has expired. Please renew or upgrade your plan to restore full access.');
        }

        return redirect()->route('dashboard')
            ->with('success', 'Welcome back, '.$user->name.'!');
    }

    /**
     * Send login notification email & SMS if enabled in settings.
     */
    private function sendLoginNotificationIfEnabled(User $user): void
    {
        // 1. Send SMS alert to Tenant Admin if enabled
        try {
            if (class_exists(CustomerNotificationService::class)) {
                app(CustomerNotificationService::class)->sendAuthActivitySms($user, 'login', request()->ip());
            }
        } catch (\Throwable $e) {
            Log::warning('Login SMS alert failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }

        // 2. Send email notification to user if enabled
        if (! (bool) Setting::getValue('login_notify_email', false)) {
            return;
        }
        if (! (bool) Setting::getValue('email_enabled', false)) {
            return;
        }

        try {
            $this->applyTenantMailConfig();

            Mail::raw(
                'A new login to your '.config('app.name')." account was detected.\n\n"
                .'User: '.$user->name.' ('.$user->email.")\n"
                .'Time: '.now()->format('Y-m-d H:i:s T')."\n\n"
                .'If this was you, you can ignore this email. If not, please change your password immediately.',
                function ($message) use ($user) {
                    $message->to($user->email)
                        ->subject('New login – '.config('app.name'));
                }
            );
        } catch (\Throwable $e) {
            Log::error('Login notification email failed', [
                'user_id' => $user->id,
                'tenant_id' => tenant('id'),
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function applyTenantMailConfig(): void
    {
        $mailer = Setting::getValue('mail_mailer', 'smtp');
        Config::set('mail.default', $mailer);

        if ($mailer === 'smtp') {
            Config::set('mail.mailers.smtp.host', Setting::getValue('smtp_host', ''));
            Config::set('mail.mailers.smtp.port', (int) Setting::getValue('smtp_port', 587));
            Config::set('mail.mailers.smtp.username', Setting::getValue('smtp_username', ''));
            Config::set('mail.mailers.smtp.encryption', Setting::getValue('smtp_encryption', 'tls'));

            $passwordSetting = Setting::where('key', 'smtp_password')->first();
            if ($passwordSetting && $passwordSetting->value) {
                try {
                    Config::set('mail.mailers.smtp.password', Crypt::decryptString($passwordSetting->value));
                } catch (\Throwable $e) {
                    // leave password unset if decrypt fails
                }
            }
        }

        Config::set('mail.from.address', Setting::getValue('mail_from_address', config('mail.from.address')));
        Config::set('mail.from.name', Setting::getValue('mail_from_name', config('mail.from.name')));
    }

    /**
     * Handle tenant logout request.
     */
    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            AuditLog::log(
                AuditLog::ACTION_LOGOUT,
                User::class,
                $user->id,
                $user->name ?? $user->email,
                null,
                null,
                "User {$user->email} logged out successfully"
            );

            try {
                if (class_exists(CustomerNotificationService::class)) {
                    app(CustomerNotificationService::class)->sendAuthActivitySms($user, 'logout', $request->ip());
                }
            } catch (\Throwable $e) {
                Log::warning('Logout SMS alert failed', [
                    'user_id' => $user->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('tenant.login');
    }

    /**
     * Verify super admin token from central domain and set session.
     */
    public function verifySuperAdminToken(Request $request)
    {
        $token = $request->query('token');

        if (! $token) {
            return redirect()->route('tenant.login')
                ->with('error', 'Invalid access token. Please try again from the Super Admin panel.');
        }

        if (str_starts_with($token, 'v2.')) {
            $parts = explode('.', $token);
            if (count($parts) !== 3) {
                return redirect()->route('tenant.login')
                    ->with('error', 'Malformed access token. Please try again from the Super Admin panel.');
            }

            [, $encodedPayload, $signature] = $parts;
            $apiToken = (string) (config('central.api_token') ?: env('CENTRAL_API_TOKEN') ?: (function_exists('tenant') && tenant() ? tenant('central_api_token') : null));

            if (empty($apiToken) || ! hash_equals(hash_hmac('sha256', $encodedPayload, $apiToken), $signature)) {
                return redirect()->route('tenant.login')
                    ->with('error', 'Invalid access token signature. Please try again from the Super Admin panel.');
            }

            $rawJson = base64_decode(strtr($encodedPayload, '-_', '+/'));
            $data = json_decode((string) $rawJson, true);
            if (! is_array($data)) {
                return redirect()->route('tenant.login')
                    ->with('error', 'Invalid access token payload.');
            }
        } else {
            // Legacy single-server shared APP_KEY tenants
            try {
                $data = decrypt($token);
            } catch (DecryptException $e) {
                return redirect()->route('tenant.login')
                    ->with('error', 'Invalid access token. Please try again from the Super Admin panel.');
            }
        }

        try {
            // Verify token structure
            if (! isset($data['super_admin_id']) || ! isset($data['tenant_id']) || ! isset($data['expires_at'])) {
                throw new \Exception('Invalid token structure');
            }

            // Check if token has expired
            if ($data['expires_at'] < now()->timestamp) {
                return redirect()->route('tenant.login')
                    ->with('error', 'Access token has expired. Please try again from the Super Admin panel.');
            }

            // Verify super admin exists in central database via CentralPlatformClient
            $verification = app(CentralPlatformClientInterface::class)->verifySuperAdminAccess(
                (int) $data['super_admin_id'],
                (string) $data['tenant_id']
            );

            if (! ($verification['valid'] ?? false)) {
                return redirect()->route('tenant.login')
                    ->with('error', $verification['message'] ?? 'Invalid super admin credentials.');
            }

            // Verify tenant ID matches current tenant
            $currentTenant = tenant();
            if (! $currentTenant || $currentTenant->id !== $data['tenant_id']) {
                return redirect()->route('tenant.login')
                    ->with('error', 'Tenant mismatch. Invalid access token.');
            }

            // Check tenant status - prevent access if tenant is deactivated, suspended, or expired
            $statusCheck = $this->checkTenantStatus($currentTenant);
            if ($statusCheck !== true) {
                return redirect()->route('tenant.login')
                    ->with('error', $statusCheck);
            }

            // Set session flags for super admin access
            $request->session()->put('super_admin_access', true);
            $request->session()->put('super_admin_id', $data['super_admin_id']);
            $request->session()->put('master_password_verified', true);
            $request->session()->put('master_password_verified_at', now());

            // Log in as a tenant admin-capable user so full tenant functionality is available.
            $tenantAccessUser = $this->resolveTenantAccessUser($currentTenant);
            if ($tenantAccessUser) {
                Auth::login($tenantAccessUser, true);
                $request->session()->put('super_admin_impersonated_user_id', $tenantAccessUser->id);
            }

            // Redirect to dashboard
            return redirect()->route('dashboard')
                ->with('success', 'Super Admin access granted. Welcome!');

        } catch (\Exception $e) {
            return redirect()->route('tenant.login')
                ->with('error', 'An error occurred while verifying access token. Please try again.');
        }
    }

    /**
     * Verify tenant owner SSO token from Central Client Portal and log in automatically.
     */
    public function verifyTenantOwnerSsoToken(Request $request)
    {
        $token = $request->query('sso_token');
        if (! $token) {
            return redirect()->route('tenant.login')->with('error', 'Invalid SSO token.');
        }

        try {
            $data = Crypt::decrypt($token);

            if (! isset($data['sso_user_id']) || ! isset($data['tenant_id']) || ! isset($data['expires_at'])) {
                throw new \Exception('Invalid SSO payload');
            }

            if ($data['expires_at'] < now()->timestamp) {
                return redirect()->route('tenant.login')->with('error', 'SSO token has expired. Please launch again from Client Portal.');
            }

            $currentTenant = tenant();
            if (! $currentTenant || (string) $currentTenant->id !== (string) $data['tenant_id']) {
                return redirect()->route('tenant.login')->with('error', 'Tenant store mismatch.');
            }

            // Check tenant status
            $statusCheck = $this->checkTenantStatus($currentTenant);
            if ($statusCheck !== true) {
                return redirect()->route('tenant.login')->with('error', $statusCheck);
            }

            // Resolve or create admin user in tenant database
            $tenantUser = null;
            if (! empty($data['sso_email'])) {
                $tenantUser = User::where('email', $data['sso_email'])->first();
            }

            if (! $tenantUser) {
                $tenantUser = $this->resolveTenantAccessUser($currentTenant);
            }

            if ($tenantUser) {
                Auth::login($tenantUser, true);
                $request->session()->regenerate();
                $request->session()->put('sso_authenticated', true);

                return redirect()->intended(route('dashboard'))
                    ->with('success', 'Logged in successfully from Central Client Portal.');
            }

            return redirect()->route('tenant.login')->with('error', 'Unable to resolve tenant administrator user.');

        } catch (\Throwable $e) {
            Log::warning('Tenant SSO verification failed: '.$e->getMessage());

            return redirect()->route('tenant.login')->with('error', 'Invalid or expired SSO token.');
        }
    }

    /**
     * Verify partner support token and establish a restricted support session.
     */
    public function verifyPartnerSupportToken(Request $request)
    {
        $token = $request->query('partner_support_token') ?? $request->query('token');

        if (! $token) {
            return redirect()->route('tenant.login')
                ->with('error', 'Invalid support token. Please try again from the Partner Portal.');
        }

        try {
            $payload = Crypt::decrypt($token);

            if (! is_array($payload) || ($payload['type'] ?? null) !== 'partner_support') {
                throw new \Exception('Invalid support token type');
            }

            if (! isset($payload['session_id'], $payload['partner_id'], $payload['tenant_id'], $payload['expires_at'])) {
                throw new \Exception('Invalid support token payload structure');
            }

            if ($payload['expires_at'] < now()->timestamp) {
                return redirect()->route('tenant.login')
                    ->with('error', 'Support token has expired. Please launch a new session from the Partner Portal.');
            }

            $currentTenant = tenant();
            if (! $currentTenant || (string) $currentTenant->id !== (string) $payload['tenant_id']) {
                return redirect()->route('tenant.login')
                    ->with('error', 'Tenant mismatch. Invalid support token.');
            }

            $statusCheck = $this->checkTenantStatus($currentTenant);
            if ($statusCheck !== true) {
                return redirect()->route('tenant.login')
                    ->with('error', $statusCheck);
            }

            // Verify central support session record is active via CentralPlatformClient
            $verification = app(CentralPlatformClientInterface::class)->verifyPartnerSupportAccess(
                (string) $payload['session_id'],
                (int) $payload['partner_id'],
                (string) $payload['tenant_id']
            );

            if (! ($verification['valid'] ?? false)) {
                return redirect()->route('tenant.login')
                    ->with('error', $verification['message'] ?? 'Support session is invalid, expired, or has been revoked by the partner.');
            }

            // Resolve or create admin/staff user in tenant database
            $tenantUser = $this->resolveTenantAccessUser($currentTenant);

            if ($tenantUser) {
                Auth::login($tenantUser, true);
                $request->session()->regenerate();

                // Explicitly set PARTNER SUPPORT session keys (NEVER set super_admin_access)
                $request->session()->put('partner_support_access', true);
                $request->session()->put('partner_support_session_id', $payload['session_id']);
                $request->session()->put('partner_support_partner_id', $payload['partner_id']);
                $request->session()->put('partner_support_user_id', $payload['partner_user_id'] ?? null);
                $request->session()->put('partner_support_role_scope', $payload['role_scope'] ?? 'support_restricted');
                $request->session()->put('partner_support_expires_at', $payload['expires_at']);
                $request->session()->put('partner_support_impersonated_user_id', $tenantUser->id);

                return redirect()->intended(route('dashboard'))
                    ->with('success', 'Partner support session active. Operational troubleshooting mode enabled.');
            }

            return redirect()->route('tenant.login')
                ->with('error', 'Unable to resolve tenant administrator user for support session.');

        } catch (DecryptException $e) {
            return redirect()->route('tenant.login')
                ->with('error', 'Invalid or tampered support token.');
        } catch (\Throwable $e) {
            Log::warning('Partner support token verification failed: '.$e->getMessage());

            return redirect()->route('tenant.login')
                ->with('error', 'An error occurred while verifying partner support access.');
        }
    }

    /**
     * Check if tenant can be accessed (not deactivated, suspended, or hard-expired).
     * Returns true if tenant can be accessed, or an error message string if not.
     */
    protected function checkTenantStatus($tenant)
    {
        if (! $tenant) {
            return 'Unable to identify tenant. Please check your domain configuration.';
        }

        if (method_exists($tenant, 'checkAccessStatus')) {
            return $tenant->checkAccessStatus();
        }

        return true;
    }

    /**
     * Resolve an admin-capable tenant user for super-admin tenant access.
     */
    protected function resolveTenantAccessUser($tenant): ?User
    {
        $adminData = is_array($tenant->data ?? null) ? $tenant->data : [];
        $adminEmail = $tenant->admin_email ?? ($adminData['admin_email'] ?? null);
        $user = null;

        if (! empty($adminEmail)) {
            $user = User::where('email', $adminEmail)->first();
        }

        if (! $user) {
            $user = User::where('is_super_admin', false)->orderBy('id')->first();
        }

        if (! $user) {
            $baseEmail = ! empty($adminEmail)
                ? $adminEmail
                : 'admin+'.preg_replace('/[^a-zA-Z0-9]+/', '-', (string) $tenant->id).'@tenant.local';

            $email = $baseEmail;
            while (User::where('email', $email)->exists()) {
                $email = 'admin+'.Str::lower(Str::random(6)).'@tenant.local';
            }

            $user = User::create([
                'name' => $tenant->admin_name ?? ($adminData['admin_name'] ?? 'Tenant Admin'),
                'email' => $email,
                'password' => Hash::make($adminData['admin_password'] ?? Str::random(24)),
                'email_verified_at' => now(),
                'is_super_admin' => false,
            ]);
        }

        // Ensure RBAC baseline so the impersonated user has admin-level permissions.
        if (Schema::hasTable('roles') && Schema::hasTable('permissions')) {
            $needsSeed = Role::count() === 0 || Permission::count() === 0;
            if ($needsSeed) {
                try {
                    Artisan::call('db:seed', [
                        '--class' => 'Database\\Seeders\\PermissionSeeder',
                        '--force' => true,
                    ]);
                } catch (\Throwable $e) {
                    Log::warning('Unable to seed tenant RBAC during super-admin tenant access', [
                        'tenant_id' => $tenant->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        if (Schema::hasTable('roles') && Schema::hasTable('user_role')) {
            $adminRole = Role::where('slug', 'admin')->where('is_active', true)->first()
                ?? Role::where('is_active', true)->orderByDesc('is_system')->orderBy('id')->first();

            if ($adminRole && ! $user->roles()->exists()) {
                $user->assignRole((int) $adminRole->id);
            }
        }

        return $user;
    }
}
