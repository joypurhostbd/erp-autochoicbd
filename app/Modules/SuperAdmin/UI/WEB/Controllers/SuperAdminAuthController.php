<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Models\User;
use App\Modules\Integrations\Services\SmsService;
use App\Modules\SuperAdmin\Models\SuperAdminAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

class SuperAdminAuthController extends Controller
{
    private function centralLoginUrl(): string
    {
        $appUrl = rtrim((string) config('app.url', 'http://localhost'), '/');
        if ($appUrl !== '') {
            return $appUrl.'/super-admin/login';
        }

        return 'http://'.config('app.central_domain', 'localhost').'/super-admin/login';
    }

    /**
     * Show the login form.
     */
    public function showLoginForm(Request $request)
    {
        // If accessed from tenant domain, redirect to central domain
        if (tenant()) {
            return redirect($this->centralLoginUrl());
        }

        // Redirect if already logged in as super admin
        if (Auth::check() && $this->isSuperAdmin(Auth::id())) {
            return redirect()->route('super-admin.dashboard');
        }

        return view('super-admin.login');
    }

    /**
     * Handle login request.
     */
    public function login(Request $request)
    {
        // If accessed from tenant domain, redirect to central domain
        if (tenant()) {
            return redirect($this->centralLoginUrl());
        }

        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // Query from central database - ALWAYS use central connection
        $userData = DB::connection('central')
            ->table('users')
            ->where('email', $request->email)
            ->where('is_super_admin', true)
            ->first();

        if (! $userData || ! Hash::check($request->password, $userData->password)) {
            $this->logAuthEvent(
                'super-admin.login.failed',
                'POST',
                $request,
                null,
                422,
                ['email' => $request->email]
            );

            if ($userData && ! empty($userData->email)) {
                $this->sendFailedLoginNotificationIfEnabled(
                    (string) $userData->email,
                    (string) ($userData->name ?? 'Super Admin'),
                    $request,
                    'Invalid password'
                );
            }

            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        // Create User instance and set it to use central connection
        $user = User::on('central')->find($userData->id);

        if (! $user) {
            // Fallback: create user from data if find doesn't work
            $user = new User;
            $user->setConnection('central');
            $user->id = $userData->id;
            $user->name = $userData->name;
            $user->email = $userData->email;
            $user->is_super_admin = true;
            $user->exists = true; // Mark as existing record
        }

        if ($user->hasEnabledTwoFactorAuthentication()) {
            $request->session()->put('super_admin_login.id', $user->id);
            $request->session()->put('super_admin_login.remember', $request->filled('remember'));

            return redirect()->route('super-admin.login.two-factor');
        }

        // Log the user in
        Auth::login($user, $request->filled('remember'));

        $request->session()->regenerate();

        $this->logAuthEvent(
            'super-admin.login.success',
            'POST',
            $request,
            (int) $userData->id,
            302,
            ['email' => $request->email]
        );

        $this->sendLoginNotificationIfEnabled($user, $request);

        return redirect()->intended(route('super-admin.dashboard'));
    }

    public function showTwoFactorChallenge(Request $request)
    {
        $userId = $request->session()->get('super_admin_login.id');
        if (! $userId) {
            return redirect()->route('super-admin.login')->with('error', 'Please sign in first.');
        }

        $user = User::on('central')->find($userId);
        if (! $user || ! $user->hasEnabledTwoFactorAuthentication()) {
            $request->session()->forget(['super_admin_login.id', 'super_admin_login.remember']);

            return redirect()->route('super-admin.login');
        }

        return view('super-admin.two-factor-challenge', ['email' => $user->email]);
    }

    public function verifyTwoFactor(Request $request)
    {
        $request->validate(['code' => 'required|string|min:6|max:12']);

        $userId = $request->session()->get('super_admin_login.id');
        $remember = (bool) $request->session()->get('super_admin_login.remember', false);

        if (! $userId) {
            return redirect()->route('super-admin.login')->with('error', 'Session expired. Please sign in again.');
        }

        $user = User::on('central')->find($userId);
        if (! $user || ! $user->hasEnabledTwoFactorAuthentication()) {
            $request->session()->forget(['super_admin_login.id', 'super_admin_login.remember']);

            return redirect()->route('super-admin.login');
        }

        $google2fa = new Google2FA;
        $secret = decrypt($user->two_factor_secret);
        $inputCode = trim((string) $request->input('code'));

        $valid = $google2fa->verifyKey($secret, $inputCode);

        if (! $valid && $user->two_factor_recovery_codes) {
            $codes = json_decode(decrypt($user->two_factor_recovery_codes), true) ?: [];
            $index = array_search(strtoupper($inputCode), array_map('strtoupper', $codes), true);
            if ($index !== false) {
                $valid = true;
                array_splice($codes, $index, 1);
                $user->forceFill([
                    'two_factor_recovery_codes' => encrypt(json_encode($codes)),
                ])->save();
            }
        }

        if (! $valid) {
            $this->logAuthEvent(
                'super-admin.login.2fa.failed',
                'POST',
                $request,
                (int) $user->id,
                422,
                ['email' => $user->email]
            );

            $this->sendFailedLoginNotificationIfEnabled(
                (string) $user->email,
                (string) ($user->name ?? 'Super Admin'),
                $request,
                'Invalid 2FA code'
            );

            throw ValidationException::withMessages([
                'code' => ['The provided two-factor authentication code was invalid.'],
            ]);
        }

        $request->session()->forget(['super_admin_login.id', 'super_admin_login.remember']);
        Auth::login($user, $remember);
        $request->session()->regenerate();

        $this->logAuthEvent(
            'super-admin.login.2fa.success',
            'POST',
            $request,
            (int) $user->id,
            302,
            ['email' => $user->email]
        );

        $this->sendLoginNotificationIfEnabled($user, $request);

        return redirect()->route('super-admin.dashboard');
    }

    /**
     * Check if user is super admin (from central database).
     */
    private function isSuperAdmin($userId)
    {
        $user = DB::connection('central')
            ->table('users')
            ->where('id', $userId)
            ->where('is_super_admin', true)
            ->first();

        return $user !== null;
    }

    /**
     * Handle logout request.
     */
    public function logout(Request $request)
    {
        $authUserId = Auth::id();
        $this->logAuthEvent(
            'super-admin.logout',
            'POST',
            $request,
            $authUserId ? (int) $authUserId : null,
            302
        );

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('super-admin.login');
    }

    private function logAuthEvent(
        string $action,
        string $method,
        Request $request,
        ?int $superAdminUserId = null,
        ?int $statusCode = null,
        array $payload = []
    ): void {
        if (! Schema::connection('central')->hasTable('super_admin_audit_logs')) {
            return;
        }

        try {
            SuperAdminAuditLog::query()->create([
                'super_admin_user_id' => $superAdminUserId,
                'action' => $action,
                'route_name' => $request->route()?->getName(),
                'method' => $method,
                'url' => $request->fullUrl(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'request_payload' => $payload,
                'status_code' => $statusCode,
            ]);
        } catch (\Throwable $e) {
            \Log::warning('Failed to write super-admin auth audit log', [
                'message' => $e->getMessage(),
            ]);
        }
    }

    private function sendLoginNotificationIfEnabled(User $user, Request $request): void
    {
        $time = now()->format('Y-m-d H:i:s T');
        $ip = $request->ip() ?? 'N/A';

        if ((bool) config('app.super_admin_login_notify_email', false)) {
            try {
                $agent = $request->userAgent() ?? 'N/A';
                Mail::raw(
                    "A successful super-admin login was detected.\n\n"
                    ."User: {$user->name} ({$user->email})\n"
                    ."Time: {$time}\n"
                    ."IP: {$ip}\n"
                    ."User Agent: {$agent}\n\n"
                    .'If this was not you, please reset your password immediately.',
                    static function ($message) use ($user) {
                        $message->to($user->email)
                            ->subject('Super Admin Login Alert - '.config('app.name'));
                    }
                );
            } catch (\Throwable $e) {
                \Log::warning('Failed to send super-admin login notification email', [
                    'message' => $e->getMessage(),
                    'user_id' => $user->id,
                ]);
            }
        }

        if ((bool) config('app.super_admin_login_notify_sms', false)) {
            $phone = trim((string) config('app.super_admin_notify_phone', ''));
            if ($phone !== '') {
                try {
                    $sms = app(SmsService::class);
                    $msg = 'Super Admin login: '.$user->name.' at '.$time.' from IP '.$ip.'. '.config('app.name');
                    $sms->send($phone, $msg);
                } catch (\Throwable $e) {
                    \Log::warning('Failed to send super-admin login notification SMS', [
                        'message' => $e->getMessage(),
                        'user_id' => $user->id,
                    ]);
                }
            }
        }
    }

    private function sendFailedLoginNotificationIfEnabled(
        string $email,
        string $name,
        Request $request,
        string $reason
    ): void {
        $time = now()->format('Y-m-d H:i:s T');
        $ip = $request->ip() ?? 'N/A';

        if ((bool) config('app.super_admin_failed_login_notify_email', false)) {
            try {
                $agent = $request->userAgent() ?? 'N/A';
                Mail::raw(
                    "A failed super-admin login attempt was detected.\n\n"
                    ."User: {$name} ({$email})\n"
                    ."Reason: {$reason}\n"
                    ."Time: {$time}\n"
                    ."IP: {$ip}\n"
                    ."User Agent: {$agent}\n\n"
                    .'If this was not you, please review account security immediately.',
                    static function ($message) use ($email) {
                        $message->to($email)
                            ->subject('Super Admin Failed Login Alert - '.config('app.name'));
                    }
                );
            } catch (\Throwable $e) {
                \Log::warning('Failed to send super-admin failed login notification email', [
                    'message' => $e->getMessage(),
                    'email' => $email,
                ]);
            }
        }

        if ((bool) config('app.super_admin_failed_login_notify_sms', false)) {
            $phone = trim((string) config('app.super_admin_notify_phone', ''));
            if ($phone !== '') {
                try {
                    $sms = app(SmsService::class);
                    $msg = 'Super Admin FAILED login: '.$name.' ('.$email.') at '.$time.' from IP '.$ip.'. Reason: '.$reason.'. '.config('app.name');
                    $sms->send($phone, $msg);
                } catch (\Throwable $e) {
                    \Log::warning('Failed to send super-admin failed login notification SMS', [
                        'message' => $e->getMessage(),
                        'email' => $email,
                    ]);
                }
            }
        }
    }
}
