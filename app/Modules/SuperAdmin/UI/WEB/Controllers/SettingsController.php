<?php

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\Invoice;
use App\Modules\Identity\Models\User;
use App\Modules\Integrations\Services\Drivers\CloudflareImageRemovalDriver;
use App\Modules\Integrations\Services\Drivers\NullImageRemovalDriver;
use App\Modules\Integrations\Services\Drivers\OpenAiImageRemovalDriver;
use App\Modules\Integrations\Services\Drivers\RembgHttpDriver;
use App\Modules\Integrations\Services\Drivers\ReplicateImageRemovalDriver;
use App\Modules\Integrations\Services\SmsService;
use App\Modules\SuperAdmin\Actions\ClearSystemCacheAction;
use App\Modules\SuperAdmin\Actions\GetSystemBrandingAction;
use App\Modules\SuperAdmin\Actions\GetSystemEnvironmentInfoAction;
use App\Modules\SuperAdmin\Actions\Git\GetGitRepositoryStatusAction;
use App\Modules\SuperAdmin\Actions\SendTestEmailAction;
use App\Modules\SuperAdmin\Actions\UpdatePlatformSettingsAction;
use App\Modules\SuperAdmin\Actions\UpdateSuperAdminAccountAction;
use App\Modules\SuperAdmin\Actions\UpdateSystemBrandingAction;
use App\Modules\SuperAdmin\Models\SuperAdminAuditLog;
use App\Modules\SuperAdmin\Models\SupportRequest;
use App\Modules\SuperAdmin\Models\SystemNotification;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Requests\ClearCacheRequest;
use App\Modules\SuperAdmin\Requests\SendTestEmailRequest;
use App\Modules\SuperAdmin\Requests\UpdatePlatformSettingsRequest;
use App\Modules\SuperAdmin\Requests\UpdateSuperAdminAccountRequest;
use App\Modules\SuperAdmin\Requests\UpdateSystemBrandingRequest;
use App\Modules\SuperAdmin\Services\CentralPaymentGatewayService;
use App\Modules\SuperAdmin\Services\TenantUsageService;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Foundation\Application;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SettingsController extends Controller
{
    /**
     * Display the settings page.
     */
    public function index(
        UpdatePlatformSettingsAction $updateSettingsAction,
        GetSystemEnvironmentInfoAction $getEnvironmentAction,
        CentralPaymentGatewayService $paymentGatewayService,
        GetGitRepositoryStatusAction $getGitStatusAction
    ) {
        $env = $updateSettingsAction->readEnv();
        $systemInfo = $getEnvironmentAction->run();

        // Get unified payment gateway definitions and statuses (DRY)
        $paymentGateways = $paymentGatewayService->getAllGateways();
        $bkashConfigured = $paymentGateways['bkash']['is_configured'];
        $piprapayConfigured = $paymentGateways['piprapay']['is_configured'];
        $uddoktapayConfigured = $paymentGateways['uddoktapay']['is_configured'];
        $bankTransferConfigured = $paymentGateways['bank_transfer']['is_configured'];

        $emailConfigured = ! empty($env['MAIL_HOST'] ?? config('mail.mailers.smtp.host')) &&
                           ! empty($env['MAIL_FROM_ADDRESS'] ?? config('mail.from.address'));

        $smsProvider = $env['SMS_PROVIDER'] ?? 'twilio';
        if ($smsProvider === 'twilio') {
            $smsConfigured = ! empty($env['TWILIO_ACCOUNT_SID']) && ! empty($env['TWILIO_AUTH_TOKEN']) && ! empty($env['TWILIO_FROM_NUMBER']);
        } elseif ($smsProvider === 'joypur') {
            $smsConfigured = ! empty($env['SMS_JOYPUR_API_KEY']) && ! empty($env['SMS_JOYPUR_SENDER_ID']) && ! empty($env['SMS_JOYPUR_API_URL']);
        } else {
            $smsConfigured = false;
        }

        $envValues = [
            // General Platform
            'APP_NAME' => $env['APP_NAME'] ?? config('app.name', 'MAccPro ERP'),
            'APP_ENV' => $env['APP_ENV'] ?? config('app.env', 'production'),
            'APP_DEBUG' => $env['APP_DEBUG'] ?? (config('app.debug') ? 'true' : 'false'),
            'APP_URL' => $env['APP_URL'] ?? config('app.url', 'http://127.0.0.1:8000'),
            'APP_TIMEZONE' => $env['APP_TIMEZONE'] ?? config('app.timezone', 'UTC'),
            'APP_LOCALE' => $env['APP_LOCALE'] ?? config('app.locale', 'en'),
            'TENANT_REGISTRATION_ENABLED' => $env['TENANT_REGISTRATION_ENABLED'] ?? 'true',
            'DEFAULT_CURRENCY' => $env['DEFAULT_CURRENCY'] ?? 'BDT',
            'CURRENCY_SYMBOL' => $env['CURRENCY_SYMBOL'] ?? '৳',

            // Bkash
            'BKASH_ENABLED' => $env['BKASH_ENABLED'] ?? (config('bkash.enabled') ? 'true' : 'false'),
            'BKASH_SANDBOX' => $env['BKASH_SANDBOX'] ?? 'true',
            'BKASH_APP_KEY' => $env['BKASH_APP_KEY'] ?? '',
            'BKASH_APP_SECRET' => $env['BKASH_APP_SECRET'] ?? '',
            'BKASH_USERNAME' => $env['BKASH_USERNAME'] ?? '',
            'BKASH_PASSWORD' => $env['BKASH_PASSWORD'] ?? '',
            'BKASH_CALLBACK_URL' => $env['BKASH_CALLBACK_URL'] ?? '',

            // PipraPay
            'PIPRAPAY_ENABLED' => $env['PIPRAPAY_ENABLED'] ?? (config('piprapay.enabled') ? 'true' : 'false'),
            'PIPRAPAY_SANDBOX' => $env['PIPRAPAY_SANDBOX'] ?? 'true',
            'PIPRAPAY_API_KEY' => $env['PIPRAPAY_API_KEY'] ?? '',
            'PIPRAPAY_API_SECRET' => $env['PIPRAPAY_API_SECRET'] ?? '',
            'PIPRAPAY_BASE_URL' => $env['PIPRAPAY_BASE_URL'] ?? '',
            'PIPRAPAY_SANDBOX_URL' => $env['PIPRAPAY_SANDBOX_URL'] ?? '',
            'PIPRAPAY_CALLBACK_URL' => $env['PIPRAPAY_CALLBACK_URL'] ?? '',
            'PIPRAPAY_WEBHOOK_URL' => $env['PIPRAPAY_WEBHOOK_URL'] ?? '',
            'PIPRAPAY_TIMEOUT' => $env['PIPRAPAY_TIMEOUT'] ?? '30',

            // UddoktaPay
            'UDDOKTAPAY_ENABLED' => $env['UDDOKTAPAY_ENABLED'] ?? (config('uddoktapay.enabled') ? 'true' : 'false'),
            'UDDOKTAPAY_SANDBOX' => $env['UDDOKTAPAY_SANDBOX'] ?? 'true',
            'UDDOKTAPAY_API_KEY' => $env['UDDOKTAPAY_API_KEY'] ?? '',
            'UDDOKTAPAY_BASE_URL' => $env['UDDOKTAPAY_BASE_URL'] ?? '',
            'UDDOKTAPAY_PRODUCTION_URL' => $env['UDDOKTAPAY_PRODUCTION_URL'] ?? '',
            'UDDOKTAPAY_CALLBACK_URL' => $env['UDDOKTAPAY_CALLBACK_URL'] ?? '',
            'UDDOKTAPAY_WEBHOOK_URL' => $env['UDDOKTAPAY_WEBHOOK_URL'] ?? '',
            'UDDOKTAPAY_TIMEOUT' => $env['UDDOKTAPAY_TIMEOUT'] ?? '30',

            // Bank Transfer / Manual
            'BANK_TRANSFER_ENABLED' => $env['BANK_TRANSFER_ENABLED'] ?? (config('superadmin.bank_transfer_enabled') ? 'true' : 'false'),
            'BANK_TRANSFER_BANK_NAME' => $env['BANK_TRANSFER_BANK_NAME'] ?? config('superadmin.bank_transfer_bank_name', ''),
            'BANK_TRANSFER_ACCOUNT_NAME' => $env['BANK_TRANSFER_ACCOUNT_NAME'] ?? config('superadmin.bank_transfer_account_name', ''),
            'BANK_TRANSFER_ACCOUNT_NO' => $env['BANK_TRANSFER_ACCOUNT_NO'] ?? config('superadmin.bank_transfer_account_no', ''),
            'BANK_TRANSFER_BRANCH' => $env['BANK_TRANSFER_BRANCH'] ?? config('superadmin.bank_transfer_branch', ''),
            'BANK_TRANSFER_INSTRUCTIONS' => $env['BANK_TRANSFER_INSTRUCTIONS'] ?? config('superadmin.bank_transfer_instructions', ''),

            // Email
            'MAIL_MAILER' => $env['MAIL_MAILER'] ?? 'smtp',
            'MAIL_HOST' => $env['MAIL_HOST'] ?? '',
            'MAIL_PORT' => $env['MAIL_PORT'] ?? '587',
            'MAIL_USERNAME' => $env['MAIL_USERNAME'] ?? '',
            'MAIL_PASSWORD' => $env['MAIL_PASSWORD'] ?? '',
            'MAIL_SCHEME' => $env['MAIL_SCHEME'] ?? 'tls',
            'MAIL_FROM_ADDRESS' => $env['MAIL_FROM_ADDRESS'] ?? '',
            'MAIL_FROM_NAME' => $env['MAIL_FROM_NAME'] ?? config('app.name', 'MAccPro ERP'),

            // SMS (Twilio + Joypur Host)
            'SMS_ENABLED' => $env['SMS_ENABLED'] ?? 'false',
            'SMS_PROVIDER' => $env['SMS_PROVIDER'] ?? 'twilio',
            'TWILIO_ACCOUNT_SID' => $env['TWILIO_ACCOUNT_SID'] ?? '',
            'TWILIO_AUTH_TOKEN' => $env['TWILIO_AUTH_TOKEN'] ?? '',
            'TWILIO_FROM_NUMBER' => $env['TWILIO_FROM_NUMBER'] ?? '',
            'SMS_JOYPUR_API_KEY' => $env['SMS_JOYPUR_API_KEY'] ?? '',
            'SMS_JOYPUR_SENDER_ID' => $env['SMS_JOYPUR_SENDER_ID'] ?? '',
            'SMS_JOYPUR_API_URL' => $env['SMS_JOYPUR_API_URL'] ?? 'http://sms.joypurhost.com/api/smsapi',

            // AI Image Optimizer
            'AI_REMBG_ENABLED' => $env['AI_REMBG_ENABLED'] ?? (config('services.ai_image.enabled') ? 'true' : 'false'),
            'AI_REMBG_DRIVER' => $env['AI_REMBG_DRIVER'] ?? config('services.ai_image.driver', 'rembg'),
            'AI_REMBG_ENDPOINT' => $env['AI_REMBG_ENDPOINT'] ?? config('services.ai_image.endpoint', 'http://127.0.0.1:7000/api/remove'),
            'AI_REMBG_API_KEY' => $env['AI_REMBG_API_KEY'] ?? config('services.ai_image.api_key', ''),
            'AI_REMBG_API_MODE' => $env['AI_REMBG_API_MODE'] ?? config('services.ai_image.api_mode', 'openai_compatible'),
            'AI_REMBG_MODEL' => $env['AI_REMBG_MODEL'] ?? config('services.ai_image.model', 'rembg'),
            'AI_REMBG_TIMEOUT' => $env['AI_REMBG_TIMEOUT'] ?? (string) config('services.ai_image.timeout', 15),
            'REPLICATE_API_TOKEN' => $env['REPLICATE_API_TOKEN'] ?? config('services.ai_image.replicate_api_token', ''),
            'REPLICATE_REMBG_MODEL' => $env['REPLICATE_REMBG_MODEL'] ?? config('services.ai_image.replicate_model', 'lucataco/remove-bg'),
            'CLOUDFLARE_ACCOUNT_ID' => $env['CLOUDFLARE_ACCOUNT_ID'] ?? config('services.ai_image.cloudflare_account_id', ''),
            'CLOUDFLARE_AI_TOKEN' => $env['CLOUDFLARE_AI_TOKEN'] ?? config('services.ai_image.cloudflare_api_token', ''),
            'CLOUDFLARE_AI_MODEL' => $env['CLOUDFLARE_AI_MODEL'] ?? config('services.ai_image.cloudflare_model', '@cf/briaai/birefnet'),
            'OPENAI_API_KEY' => $env['OPENAI_API_KEY'] ?? config('services.ai_image.openai_api_key', ''),
            'OPENAI_REMBG_MODEL' => $env['OPENAI_REMBG_MODEL'] ?? config('services.ai_image.openai_model', 'gpt-image-2.5-sunburst'),
            'OPENAI_REMBG_PROMPT' => $env['OPENAI_REMBG_PROMPT'] ?? config('services.ai_image.openai_prompt', 'Remove the background completely and isolate the subject on a pure transparent background.'),
        ];

        $aiImageConfigured = ! empty($envValues['AI_REMBG_ENDPOINT']) || ! empty($envValues['REPLICATE_API_TOKEN']) || ! empty($envValues['CLOUDFLARE_AI_TOKEN']) || ! empty($envValues['OPENAI_API_KEY']);
        $gitData = $getGitStatusAction->run();

        return view('super-admin.settings', compact(
            'paymentGateways',
            'bkashConfigured',
            'piprapayConfigured',
            'uddoktapayConfigured',
            'bankTransferConfigured',
            'emailConfigured',
            'smsConfigured',
            'aiImageConfigured',
            'envValues',
            'systemInfo',
            'gitData'
        ));
    }

    /**
     * Test live AI connection from Super Admin settings.
     */
    public function testAiConnection(Request $request)
    {
        $driverType = (string) $request->input('driver', config('services.ai_image.driver', 'rembg'));

        if ($driverType === 'replicate') {
            $apiToken = (string) $request->input('replicate_api_token', config('services.ai_image.replicate_api_token', ''));
            $model = (string) $request->input('replicate_model', config('services.ai_image.replicate_model', 'lucataco/remove-bg'));
            $driver = new ReplicateImageRemovalDriver(
                apiToken: $apiToken,
                model: $model,
                timeout: 8
            );
        } elseif ($driverType === 'cloudflare') {
            $accountId = (string) $request->input('cloudflare_account_id', config('services.ai_image.cloudflare_account_id', ''));
            $apiToken = (string) $request->input('cloudflare_api_token', config('services.ai_image.cloudflare_api_token', ''));
            $model = (string) $request->input('cloudflare_model', config('services.ai_image.cloudflare_model', '@cf/briaai/birefnet'));
            $driver = new CloudflareImageRemovalDriver(
                accountId: $accountId,
                apiToken: $apiToken,
                model: $model,
                timeout: 8
            );
        } elseif ($driverType === 'openai') {
            $apiKey = (string) $request->input('openai_api_key', config('services.ai_image.openai_api_key', ''));
            $model = (string) $request->input('openai_model', config('services.ai_image.openai_model', 'gpt-image-2.5-sunburst'));
            $prompt = (string) $request->input('openai_prompt', config('services.ai_image.openai_prompt', 'Remove the background completely and isolate the subject on a pure transparent background.'));
            $driver = new OpenAiImageRemovalDriver(
                apiKey: $apiKey,
                model: $model,
                prompt: $prompt,
                timeout: 8
            );
        } elseif ($driverType === 'null') {
            $driver = new NullImageRemovalDriver;
        } else {
            $endpoint = (string) $request->input('endpoint', config('services.ai_image.endpoint', 'http://127.0.0.1:7000/api/remove'));
            $apiKey = (string) $request->input('api_key', config('services.ai_image.api_key', ''));
            $apiMode = (string) $request->input('api_mode', config('services.ai_image.api_mode', 'openai_compatible'));
            $model = (string) $request->input('model', config('services.ai_image.model', 'rembg'));
            $driver = new RembgHttpDriver(
                endpoint: $endpoint,
                apiKey: $apiKey,
                apiMode: $apiMode,
                model: $model,
                timeout: 5
            );
        }

        $health = $driver->healthCheck();

        return response()->json($health);
    }

    /**
     * Auto-detect and fetch available AI models from remote microservice.
     */
    public function fetchRemoteModels(Request $request)
    {
        $endpoint = (string) $request->input('endpoint', config('services.ai_image.endpoint', ''));
        $apiKey = (string) $request->input('api_key', config('services.ai_image.api_key', ''));

        if (empty($endpoint)) {
            return response()->json([
                'success' => false,
                'models' => [],
                'recommended' => null,
                'message' => 'AI Endpoint URL is required to auto-detect models.',
            ], 422);
        }

        $driver = new RembgHttpDriver(
            endpoint: $endpoint,
            apiKey: $apiKey,
            apiMode: 'openai_compatible',
            timeout: 6
        );

        $result = $driver->discoverModels();

        return response()->json($result);
    }

    /**
     * Update platform or gateway settings in .env.
     */
    public function update(UpdatePlatformSettingsRequest $request, UpdatePlatformSettingsAction $action)
    {
        $result = $action->run($request->input('gateway'), $request->validated());

        if ($result['success']) {
            return redirect()->route('super-admin.settings')
                ->with('success', $result['message']);
        }

        return redirect()->route('super-admin.settings')
            ->with('error', $result['message']);
    }

    /**
     * Fast 1-click toggle for payment gateway active status.
     */
    public function togglePaymentGateway(Request $request, CentralPaymentGatewayService $paymentGatewayService)
    {
        $request->validate([
            'gateway' => 'required|string|in:bkash,piprapay,uddoktapay,bank_transfer',
            'enabled' => 'nullable|boolean',
        ]);

        $gateway = (string) $request->input('gateway');
        $targetEnabled = $request->has('enabled') ? (bool) $request->input('enabled') : null;

        $result = $paymentGatewayService->toggle($gateway, $targetEnabled);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result, $result['success'] ? 200 : 400);
        }

        if ($result['success']) {
            return redirect()->to(route('super-admin.settings').'#payment')
                ->with('success', $result['message']);
        }

        return redirect()->to(route('super-admin.settings').'#payment')
            ->with('error', $result['message']);
    }

    /**
     * Clear system caches (config, route, view, application, all).
     */
    public function clearCache(ClearCacheRequest $request, ClearSystemCacheAction $action)
    {
        $result = $action->run((string) $request->input('type'));

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result, $result['success'] ? 200 : 500);
        }

        if ($result['success']) {
            return redirect()->route('super-admin.settings')
                ->with('success', $result['message']);
        }

        return redirect()->route('super-admin.settings')
            ->with('error', $result['message']);
    }

    /**
     * Optimize application cache pre-generation.
     */
    public function optimizeApp(Request $request, ClearSystemCacheAction $action)
    {
        $result = $action->run('optimize');

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result, $result['success'] ? 200 : 500);
        }

        if ($result['success']) {
            return redirect()->route('super-admin.settings')
                ->with('success', $result['message']);
        }

        return redirect()->route('super-admin.settings')
            ->with('error', $result['message']);
    }

    /**
     * Send diagnostic test email directly from Settings page.
     */
    public function sendTestEmail(SendTestEmailRequest $request, SendTestEmailAction $action)
    {
        $this->applyCentralMailConfigFromEnv();
        $result = $action->run((string) $request->input('email'));

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($result, $result['success'] ? 200 : 422);
        }

        if ($result['success']) {
            return redirect()->route('super-admin.settings')
                ->with('success', $result['message']);
        }

        return redirect()->route('super-admin.settings')
            ->with('error', $result['message']);
    }

    /**
     * Send a test SMS to verify configuration.
     */
    public function sendTestSms(Request $request)
    {
        $request->validate([
            'test_phone' => ['required', 'string', 'max:30'],
        ]);

        $phone = preg_replace('/\D/', '', (string) $request->input('test_phone'));
        if ($phone === '') {
            return redirect()->route('super-admin.settings')
                ->with('error', 'Please enter a valid phone number (digits, with country code).');
        }

        $sms = app(SmsService::class);
        $message = 'Test SMS from '.config('app.name').' - your SMS configuration is working.';
        $result = $sms->send($phone, $message);

        if ($result['success'] && $result['sent'] > 0) {
            return redirect()->route('super-admin.settings')
                ->with('success', 'Test SMS sent successfully to '.$phone.'.');
        }

        return redirect()->route('super-admin.settings')
            ->with('error', $result['message'] ?? 'Failed to send test SMS. Check SMS settings and try again.');
    }

    /**
     * Display super-admin audit logs.
     */
    public function auditLogs(Request $request)
    {
        $query = SuperAdminAuditLog::query()
            ->leftJoin('users', 'users.id', '=', 'super_admin_audit_logs.super_admin_user_id')
            ->select([
                'super_admin_audit_logs.*',
                DB::raw('users.name as user_name'),
                DB::raw('users.email as user_email'),
            ])
            ->orderByDesc('super_admin_audit_logs.created_at');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('super_admin_audit_logs.action', 'like', '%'.$search.'%')
                    ->orWhere('super_admin_audit_logs.route_name', 'like', '%'.$search.'%')
                    ->orWhere('super_admin_audit_logs.url', 'like', '%'.$search.'%')
                    ->orWhere('users.name', 'like', '%'.$search.'%')
                    ->orWhere('users.email', 'like', '%'.$search.'%');
            });
        }

        if ($request->filled('status_code')) {
            $query->where('super_admin_audit_logs.status_code', (int) $request->input('status_code'));
        }

        if ($request->filled('method')) {
            $query->where('super_admin_audit_logs.method', strtoupper((string) $request->input('method')));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('super_admin_audit_logs.created_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('super_admin_audit_logs.created_at', '<=', $request->input('date_to'));
        }

        $auditLogs = $query->paginate(25)->withQueryString();

        return view('super-admin.settings-audit-logs', compact('auditLogs'));
    }

    public function actionHistory(Request $request)
    {
        if (! Schema::connection('central')->hasTable('super_admin_audit_logs')) {
            return view('super-admin.settings-action-history', ['actionHistories' => collect()]);
        }

        $query = SuperAdminAuditLog::query()
            ->leftJoin('users', 'users.id', '=', 'super_admin_audit_logs.super_admin_user_id')
            ->where(function ($query) {
                $query->where('super_admin_audit_logs.method', 'DELETE')
                    ->orWhere('super_admin_audit_logs.method', 'PUT')
                    ->orWhere('super_admin_audit_logs.method', 'PATCH')
                    ->orWhere(function ($postQuery) {
                        $postQuery->where('super_admin_audit_logs.method', 'POST')
                            ->where(function ($routeQuery) {
                                $routeQuery->where('super_admin_audit_logs.route_name', 'like', '%.store')
                                    ->orWhere('super_admin_audit_logs.route_name', 'like', '%.create');
                            });
                    });
            })
            ->select([
                'super_admin_audit_logs.*',
                DB::raw('users.name as user_name'),
                DB::raw('users.email as user_email'),
            ])
            ->orderByDesc('super_admin_audit_logs.created_at');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('super_admin_audit_logs.action', 'like', '%'.$search.'%')
                    ->orWhere('super_admin_audit_logs.route_name', 'like', '%'.$search.'%')
                    ->orWhere('super_admin_audit_logs.url', 'like', '%'.$search.'%')
                    ->orWhere('users.name', 'like', '%'.$search.'%')
                    ->orWhere('users.email', 'like', '%'.$search.'%');
            });
        }

        $actionHistories = $query->paginate(25)->withQueryString();

        return view('super-admin.settings-action-history', compact('actionHistories'));
    }

    public function ipSessionLogs(Request $request)
    {
        if (! Schema::connection('central')->hasTable('super_admin_audit_logs')) {
            return view('super-admin.settings-ip-session-logs', ['ipSessionLogs' => collect()]);
        }

        $query = SuperAdminAuditLog::query()
            ->leftJoin('users', 'users.id', '=', 'super_admin_audit_logs.super_admin_user_id')
            ->where(function ($q) {
                $q->where('super_admin_audit_logs.action', 'like', '%login%')
                    ->orWhere('super_admin_audit_logs.action', 'like', '%logout%')
                    ->orWhere('super_admin_audit_logs.route_name', 'like', '%verify-master-password%')
                    ->orWhere('super_admin_audit_logs.route_name', 'like', '%tenants.access.post%');
            })
            ->select([
                'super_admin_audit_logs.*',
                DB::raw('users.name as user_name'),
                DB::raw('users.email as user_email'),
            ])
            ->orderByDesc('super_admin_audit_logs.created_at');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('super_admin_audit_logs.ip_address', 'like', '%'.$search.'%')
                    ->orWhere('super_admin_audit_logs.action', 'like', '%'.$search.'%')
                    ->orWhere('users.name', 'like', '%'.$search.'%')
                    ->orWhere('users.email', 'like', '%'.$search.'%');
            });
        }

        $ipSessionLogs = $query->paginate(25)->withQueryString();

        return view('super-admin.settings-ip-session-logs', compact('ipSessionLogs'));
    }

    public function loginSecurity(Request $request)
    {
        $env = $this->readEnvFile();
        $loginNotifyEnabled = ($env['SUPER_ADMIN_LOGIN_NOTIFY_EMAIL'] ?? 'false') === 'true';
        $failedLoginNotifyEnabled = ($env['SUPER_ADMIN_FAILED_LOGIN_NOTIFY_EMAIL'] ?? 'false') === 'true';
        $loginNotifySmsEnabled = ($env['SUPER_ADMIN_LOGIN_NOTIFY_SMS'] ?? 'false') === 'true';
        $failedLoginNotifySmsEnabled = ($env['SUPER_ADMIN_FAILED_LOGIN_NOTIFY_SMS'] ?? 'false') === 'true';
        $notifyPhone = (string) ($env['SUPER_ADMIN_NOTIFY_PHONE'] ?? '');

        if (! Schema::connection('central')->hasTable('super_admin_audit_logs')) {
            return view('super-admin.settings-login-security', [
                'loginNotifyEnabled' => $loginNotifyEnabled,
                'failedLoginNotifyEnabled' => $failedLoginNotifyEnabled,
                'loginNotifySmsEnabled' => $loginNotifySmsEnabled,
                'failedLoginNotifySmsEnabled' => $failedLoginNotifySmsEnabled,
                'notifyPhone' => $notifyPhone,
                'logs' => collect(),
            ]);
        }

        $query = SuperAdminAuditLog::query()
            ->leftJoin('users', 'users.id', '=', 'super_admin_audit_logs.super_admin_user_id')
            ->where(function ($q) {
                $q->where('super_admin_audit_logs.action', 'like', 'super-admin.login%')
                    ->orWhere('super_admin_audit_logs.route_name', 'like', 'super-admin.login%');
            })
            ->select([
                'super_admin_audit_logs.*',
                DB::raw('users.name as user_name'),
                DB::raw('users.email as user_email'),
            ])
            ->orderByDesc('super_admin_audit_logs.created_at');

        if ($request->filled('status')) {
            $status = (string) $request->input('status');
            if ($status === 'failed') {
                $query->where('super_admin_audit_logs.action', 'like', '%failed%');
            } elseif ($status === 'success') {
                $query->where('super_admin_audit_logs.action', 'not like', '%failed%');
            }
        }

        $logs = $query->paginate(25)->withQueryString();

        return view('super-admin.settings-login-security', compact(
            'loginNotifyEnabled',
            'failedLoginNotifyEnabled',
            'loginNotifySmsEnabled',
            'failedLoginNotifySmsEnabled',
            'notifyPhone',
            'logs'
        ));
    }

    public function updateLoginSecurity(Request $request)
    {
        $request->validate([
            'SUPER_ADMIN_LOGIN_NOTIFY_EMAIL' => ['required', 'in:true,false'],
            'SUPER_ADMIN_FAILED_LOGIN_NOTIFY_EMAIL' => ['required', 'in:true,false'],
            'SUPER_ADMIN_LOGIN_NOTIFY_SMS' => ['nullable', 'in:true,false'],
            'SUPER_ADMIN_FAILED_LOGIN_NOTIFY_SMS' => ['nullable', 'in:true,false'],
            'SUPER_ADMIN_NOTIFY_PHONE' => ['nullable', 'string', 'max:30'],
        ]);

        $updates = [
            'SUPER_ADMIN_LOGIN_NOTIFY_EMAIL' => $request->input('SUPER_ADMIN_LOGIN_NOTIFY_EMAIL', 'false'),
            'SUPER_ADMIN_FAILED_LOGIN_NOTIFY_EMAIL' => $request->input('SUPER_ADMIN_FAILED_LOGIN_NOTIFY_EMAIL', 'false'),
            'SUPER_ADMIN_LOGIN_NOTIFY_SMS' => $request->input('SUPER_ADMIN_LOGIN_NOTIFY_SMS', 'false'),
            'SUPER_ADMIN_FAILED_LOGIN_NOTIFY_SMS' => $request->input('SUPER_ADMIN_FAILED_LOGIN_NOTIFY_SMS', 'false'),
            'SUPER_ADMIN_NOTIFY_PHONE' => $request->input('SUPER_ADMIN_NOTIFY_PHONE', ''),
        ];

        if ($this->updateEnvFile($updates)) {
            Artisan::call('config:clear');

            return redirect()
                ->route('super-admin.settings.login-security')
                ->with('success', 'Login security settings updated successfully.');
        }

        return redirect()
            ->route('super-admin.settings.login-security')
            ->with('error', 'Failed to update login security settings. Please check file permissions.');
    }

    public function readOnlyCompliance()
    {
        $env = $this->readEnvFile();
        $enabled = ($env['SUPER_ADMIN_READ_ONLY_COMPLIANCE_MODE'] ?? 'false') === 'true';

        return view('super-admin.settings-read-only-compliance', compact('enabled'));
    }

    public function updateReadOnlyCompliance(Request $request)
    {
        $request->validate([
            'SUPER_ADMIN_READ_ONLY_COMPLIANCE_MODE' => ['required', 'in:true,false'],
        ]);

        $updates = [
            'SUPER_ADMIN_READ_ONLY_COMPLIANCE_MODE' => $request->input('SUPER_ADMIN_READ_ONLY_COMPLIANCE_MODE', 'false'),
        ];

        if ($this->updateEnvFile($updates)) {
            Artisan::call('config:clear');

            return redirect()
                ->route('super-admin.settings.read-only-compliance')
                ->with('success', 'Read-only compliance mode updated successfully.');
        }

        return redirect()
            ->route('super-admin.settings.read-only-compliance')
            ->with('error', 'Failed to update read-only compliance mode. Please check file permissions.');
    }

    public function notificationsCommunication(Request $request)
    {
        $env = $this->readEnvFile();

        $emailStatus = [
            'mailer' => $env['MAIL_MAILER'] ?? config('mail.default', 'log'),
            'from_address' => $env['MAIL_FROM_ADDRESS'] ?? config('mail.from.address'),
            'from_name' => $env['MAIL_FROM_NAME'] ?? config('mail.from.name'),
            'host' => $env['MAIL_HOST'] ?? '',
            'port' => $env['MAIL_PORT'] ?? '',
            'configured' => ! empty($env['MAIL_FROM_ADDRESS'] ?? null) && ! empty($env['MAIL_MAILER'] ?? null),
        ];

        $smsProvider = $env['SMS_PROVIDER'] ?? 'twilio';
        $smsStatus = [
            'enabled' => ($env['SMS_ENABLED'] ?? 'false') === 'true',
            'provider' => $smsProvider,
            'from_number' => $smsProvider === 'joypur'
                ? ($env['SMS_JOYPUR_SENDER_ID'] ?? '')
                : ($env['TWILIO_FROM_NUMBER'] ?? ''),
            'configured' => $smsProvider === 'twilio'
                ? (! empty($env['TWILIO_ACCOUNT_SID'] ?? null) && ! empty($env['TWILIO_AUTH_TOKEN'] ?? null) && ! empty($env['TWILIO_FROM_NUMBER'] ?? null))
                : (! empty($env['SMS_JOYPUR_API_KEY'] ?? null) && ! empty($env['SMS_JOYPUR_SENDER_ID'] ?? null) && ! empty($env['SMS_JOYPUR_API_URL'] ?? null)),
        ];

        $renewalDays = max(1, min(30, (int) $request->input('renewal_days', 7)));
        $resourceThreshold = max(70, min(100, (int) $request->input('resource_threshold', 90)));
        $newSubscriptionDays = max(1, min(30, (int) $request->input('new_subscription_days', 7)));
        $renewalCandidates = $this->getRenewalReminderCandidates($renewalDays);
        $resourceCandidates = $this->getResourceLimitCandidates($resourceThreshold);
        $newSubscriptionCandidates = Tenant::query()
            ->where('is_active', true)
            ->where('is_suspended', false)
            ->where('created_at', '>=', now()->subDays($newSubscriptionDays))
            ->orderByDesc('created_at')
            ->get(['id', 'plan', 'contact_email', 'created_at']);
        $supportOpenCount = 0;
        $supportRepliedTodayCount = 0;
        $supportClosedCount = 0;

        if (Schema::connection('central')->hasTable('support_requests')) {
            $supportOpenCount = SupportRequest::query()
                ->where('status', 'open')
                ->count();
            $supportRepliedTodayCount = SupportRequest::query()
                ->where('status', 'replied')
                ->whereDate('replied_at', now()->toDateString())
                ->count();
            $supportClosedCount = SupportRequest::query()
                ->where('status', 'closed')
                ->count();
        }

        $query = SuperAdminAuditLog::query()
            ->leftJoin('users', 'users.id', '=', 'super_admin_audit_logs.super_admin_user_id')
            ->where(function ($q) {
                $q->where('super_admin_audit_logs.action', 'like', 'super-admin.login%')
                    ->orWhere('super_admin_audit_logs.route_name', 'like', 'super-admin.settings%')
                    ->orWhere('super_admin_audit_logs.action', 'like', '%notification%');
            })
            ->select([
                'super_admin_audit_logs.*',
                DB::raw('users.name as user_name'),
                DB::raw('users.email as user_email'),
            ])
            ->orderByDesc('super_admin_audit_logs.created_at');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('super_admin_audit_logs.action', 'like', '%'.$search.'%')
                    ->orWhere('super_admin_audit_logs.route_name', 'like', '%'.$search.'%')
                    ->orWhere('users.name', 'like', '%'.$search.'%')
                    ->orWhere('users.email', 'like', '%'.$search.'%');
            });
        }

        $activityLogs = $query->paginate(20)->withQueryString();

        return view('super-admin.settings-notifications-communication', compact(
            'emailStatus',
            'smsStatus',
            'activityLogs',
            'renewalDays',
            'resourceThreshold',
            'newSubscriptionDays',
            'renewalCandidates',
            'resourceCandidates',
            'newSubscriptionCandidates',
            'supportOpenCount',
            'supportRepliedTodayCount',
            'supportClosedCount'
        ));
    }

    public function knowledgeBase()
    {
        $sections = [
            [
                'title' => 'Plans & Modules',
                'icon' => 'fa-layer-group',
                'items' => [
                    ['label' => 'Plans List', 'route' => 'super-admin.plans.index', 'description' => 'Review available plans, pricing tiers, and feature packaging.'],
                    ['label' => 'Create Plan', 'route' => 'super-admin.plans.create', 'description' => 'Create a new subscription plan with limits and pricing details.'],
                    ['label' => 'Modules List', 'route' => 'super-admin.modules.index', 'description' => 'Manage platform modules and their activation states.'],
                    ['label' => 'Create Module', 'route' => 'super-admin.modules.create', 'description' => 'Add a new module definition for tenant plan assignment.'],
                ],
            ],
            [
                'title' => 'Tenant Lifecycle',
                'icon' => 'fa-building',
                'items' => [
                    ['label' => 'Create Tenant', 'route' => 'super-admin.tenants.create', 'description' => 'Create a new tenant store and assign initial subscription details.'],
                    ['label' => 'Tenant List', 'route' => 'super-admin.tenants', 'description' => 'Review tenant status, subscription, and operational details.'],
                    ['label' => 'Invoices', 'route' => 'super-admin.invoices.index', 'description' => 'Track tenant billing lifecycle and payment completion status.'],
                    ['label' => 'Support Requests', 'route' => 'super-admin.support-requests.index', 'description' => 'Handle tenant issues and communicate support responses.'],
                ],
            ],
            [
                'title' => 'Getting Started',
                'icon' => 'fa-rocket',
                'items' => [
                    ['label' => 'System Branding', 'route' => 'super-admin.settings.system-branding', 'description' => 'Configure logo, favicon, brand text, and support contact details.'],
                    ['label' => 'System Status', 'route' => 'super-admin.settings.system-status', 'description' => 'Monitor runtime health, maintenance mode, and service status.'],
                    ['label' => 'Notifications & Communication', 'route' => 'super-admin.settings.notifications-communication', 'description' => 'Manage renewal alerts, resource notifications, and communication logs.'],
                ],
            ],
            [
                'title' => 'Security & Compliance',
                'icon' => 'fa-shield-alt',
                'items' => [
                    ['label' => 'Login Security', 'route' => 'super-admin.settings.login-security', 'description' => 'Control login notifications and review failed attempts.'],
                    ['label' => 'Read-Only Compliance', 'route' => 'super-admin.settings.read-only-compliance', 'description' => 'Temporarily block write operations during compliance windows.'],
                    ['label' => 'GDPR Compliance', 'route' => 'super-admin.settings.gdpr-compliance', 'description' => 'Run data export and anonymization workflows for tenants.'],
                    ['label' => 'Encryption Tools', 'route' => 'super-admin.settings.encryption-tools', 'description' => 'Encrypt and decrypt sensitive values safely.'],
                    ['label' => 'Two-Factor Authentication', 'route' => 'super-admin.settings.two-factor', 'description' => 'Set up and manage super-admin 2FA.'],
                ],
            ],
            [
                'title' => 'Support & Operations',
                'icon' => 'fa-headset',
                'items' => [
                    ['label' => 'Support Requests Inbox', 'route' => 'super-admin.support-requests.index', 'description' => 'Review and reply to tenant support tickets.'],
                    ['label' => 'Audit Logs', 'route' => 'super-admin.settings.audit-logs', 'description' => 'Track sensitive super-admin actions with full metadata.'],
                    ['label' => 'Action History', 'route' => 'super-admin.settings.action-history', 'description' => 'Review create/update/delete activity timeline.'],
                    ['label' => 'IP & Session Logs', 'route' => 'super-admin.settings.ip-session-logs', 'description' => 'Inspect sign-in locations and session-level events.'],
                ],
            ],
        ];

        $tenantHowToGuides = [
            [
                'title' => 'How to create a tenant',
                'route' => 'super-admin.tenants.create',
                'steps' => [
                    'Open Create Tenant page and enter tenant/store name.',
                    'Set contact email, plan, and subscription dates carefully.',
                    'Submit the form and confirm tenant appears in Tenant List.',
                    'Verify login from tenant subdomain (for example: demo.localhost).',
                ],
            ],
            [
                'title' => 'How to edit tenant plan or details',
                'route' => 'super-admin.tenants',
                'steps' => [
                    'Open Tenant List and select the target tenant.',
                    'Use edit action to update plan, status, or contact data.',
                    'Save changes and confirm reflected values in tenant profile.',
                    'Run refresh stats if dashboard numbers are stale.',
                ],
            ],
            [
                'title' => 'How to suspend or activate tenant access',
                'route' => 'super-admin.tenants',
                'steps' => [
                    'From Tenant List, open tenant actions menu.',
                    'Choose Suspend for policy/billing hold or Activate to restore.',
                    'Confirm status badge updates immediately.',
                    'Test tenant login to confirm access behavior is correct.',
                ],
            ],
            [
                'title' => 'How to access tenant as super admin',
                'route' => 'super-admin.tenants',
                'steps' => [
                    'Open tenant details and choose access/verify option.',
                    'Provide master password when prompted.',
                    'Allow token verification redirect to tenant domain.',
                    'Perform support checks and logout when done.',
                ],
            ],
            [
                'title' => 'How to manage tenant backup and restore',
                'route' => 'super-admin.tenants',
                'steps' => [
                    'Open tenant details page from Tenant List.',
                    'Download backup before risky operations.',
                    'Use restore only with validated backup source.',
                    'After restore, test key tenant pages and reporting modules.',
                ],
            ],
        ];

        $planModuleGuides = [
            [
                'title' => 'How to create a plan',
                'route' => 'super-admin.plans.create',
                'steps' => [
                    'Open Create Plan and define name, duration, and base price.',
                    'Set usage limits for users, products, and operational resources.',
                    'Choose included modules based on plan tier strategy.',
                    'Save, then verify plan appears in Plans List.',
                ],
            ],
            [
                'title' => 'How to update or retire a plan',
                'route' => 'super-admin.plans.index',
                'steps' => [
                    'Open Plans List and select the target plan for edit.',
                    'Update limits/pricing carefully to avoid unexpected tenant impact.',
                    'For retired plans, stop assigning them to new tenants.',
                    'Track affected tenants and migrate them to replacement plans.',
                ],
            ],
            [
                'title' => 'How to create a module',
                'route' => 'super-admin.modules.create',
                'steps' => [
                    'Open Create Module and define module name, slug, and description.',
                    'Configure required actions/permissions for the module.',
                    'Save and confirm module appears in Modules List.',
                    'Attach module to relevant plans before tenant rollout.',
                ],
            ],
            [
                'title' => 'How to assign modules to plans',
                'route' => 'super-admin.modules.index',
                'steps' => [
                    'Review module dependencies and compatibility first.',
                    'Update target plans to include/exclude modules as needed.',
                    'Validate tenant UI/permissions after assignment changes.',
                    'Notify affected tenants when feature access changes.',
                ],
            ],
            [
                'title' => 'How to test plan + module rollout',
                'route' => 'super-admin.tenants.create',
                'steps' => [
                    'Create a test tenant with the target plan.',
                    'Log in to tenant and verify menus, permissions, and limits.',
                    'Run sample workflows (POS, reports, notifications).',
                    'Only then apply rollout to production tenants.',
                ],
            ],
        ];

        $runbooks = [
            [
                'title' => 'Daily Operations Checklist',
                'steps' => [
                    'Check Notifications & Communication for new alerts.',
                    'Review open support requests and reply to priority tickets.',
                    'Verify system status is operational and no services are degraded.',
                ],
            ],
            [
                'title' => 'Maintenance Mode Procedure',
                'steps' => [
                    'Open System Status and enable maintenance mode before risky changes.',
                    'Perform update or deployment, then validate key pages.',
                    'Disable maintenance mode and confirm super-admin + tenant login work.',
                ],
            ],
            [
                'title' => 'Branding Update Procedure',
                'steps' => [
                    'Upload logo and favicon in System Branding.',
                    'Save support email/phone and maintenance message.',
                    'Hard refresh browser to confirm updated assets are visible.',
                ],
            ],
        ];

        $troubleshooting = [
            [
                'problem' => 'Tenant login shows missing tenant parameter',
                'action' => 'Ensure tenant URL uses subdomain format like demo.localhost and clear route/config caches.',
            ],
            [
                'problem' => 'Logo or favicon not visible after upload',
                'action' => 'Confirm branding file path is saved, then clear caches and hard refresh browser.',
            ],
            [
                'problem' => 'Maintenance page remains visible unexpectedly',
                'action' => 'Use admin recovery password on maintenance page or run php artisan up from server terminal.',
            ],
            [
                'problem' => 'Email test fails from notifications page',
                'action' => 'Verify SMTP host, port, username, password, and scheme (tls/ssl) in settings.',
            ],
        ];

        $faq = [
            [
                'q' => 'How do I enable maintenance mode safely?',
                'a' => 'Use System Status and enable maintenance mode before major changes. After updates, disable maintenance and verify central + tenant login.',
            ],
            [
                'q' => 'How do I resend tenant alerts without manual work?',
                'a' => 'Use Notifications & Communication settings and keep scheduled auto-alert command active for daily dynamic reminders.',
            ],
            [
                'q' => 'Where can I review failed logins and suspicious access?',
                'a' => 'Open Login Security for failed attempts and use IP & Session Logs for source/device level review.',
            ],
            [
                'q' => 'How do I update platform branding everywhere?',
                'a' => 'Update System Branding (logo, favicon, title, support contacts). Then refresh cache and hard reload browser.',
            ],
            [
                'q' => 'What should I check first when email is not sending?',
                'a' => 'Verify SMTP host, port, username, password, encryption/scheme, and from address in settings.',
            ],
        ];

        $commandReference = [
            ['cmd' => 'php artisan optimize:clear', 'use' => 'Clear config, route, view, and application caches.'],
            ['cmd' => 'php artisan up', 'use' => 'Bring application out of maintenance mode.'],
            ['cmd' => 'php artisan down', 'use' => 'Put application into maintenance mode.'],
            ['cmd' => 'php artisan storage:link', 'use' => 'Create public storage symlink for uploaded assets.'],
            ['cmd' => 'php artisan notifications:auto-smart-alerts', 'use' => 'Trigger smart tenant alerts manually when needed.'],
        ];

        $incidentMatrix = [
            ['level' => 'P1 Critical', 'example' => 'Login completely down, billing blocked, major outage', 'target' => 'Immediate response'],
            ['level' => 'P2 High', 'example' => 'Core setting pages broken or notifications failing globally', 'target' => 'Same hour'],
            ['level' => 'P3 Medium', 'example' => 'Single module regression with workaround available', 'target' => 'Within business day'],
            ['level' => 'P4 Low', 'example' => 'UI polish, copy updates, non-blocking improvements', 'target' => 'Planned sprint'],
        ];

        $quickStats = [
            'active_tenants' => Tenant::query()->where('is_active', true)->where('is_suspended', false)->count(),
            'open_support' => Schema::connection('central')->hasTable('support_requests')
                ? SupportRequest::query()->where('status', 'open')->count()
                : 0,
            'maintenance_mode' => app()->isDownForMaintenance(),
        ];

        return view('super-admin.settings-knowledge-base', compact(
            'sections',
            'tenantHowToGuides',
            'planModuleGuides',
            'runbooks',
            'troubleshooting',
            'faq',
            'commandReference',
            'incidentMatrix',
            'quickStats'
        ));
    }

    public function systemBranding()
    {
        $result = GetSystemBrandingAction::make()->run();

        return view('super-admin.settings-system-branding', $result);
    }

    public function updateSystemBranding(UpdateSystemBrandingRequest $request)
    {
        $result = UpdateSystemBrandingAction::make()->run(
            $request->validated(),
            $request->file('logo'),
            $request->file('favicon')
        );

        return redirect()
            ->route('super-admin.settings.system-branding')
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function updateSystemBrandingAccount(UpdateSuperAdminAccountRequest $request)
    {
        $user = $this->getCurrentSuperAdminUser();
        if (! $user) {
            return redirect()->route('super-admin.settings.system-branding')
                ->with('error', 'Session expired. Please log in again.');
        }

        $result = UpdateSuperAdminAccountAction::make()->run($user, $request->validated());

        return redirect()
            ->route('super-admin.settings.system-branding')
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function systemStatus()
    {
        $snapshot = $this->buildSystemStatusSnapshot();

        return view('super-admin.settings-system-status', $snapshot);
    }

    public function systemStatusSnapshot()
    {
        return response()->json($this->buildSystemStatusSnapshot());
    }

    private function buildSystemStatusSnapshot(): array
    {
        $maintenanceFile = storage_path('framework/down');
        $maintenanceMode = file_exists($maintenanceFile);
        $maintenanceData = null;
        if ($maintenanceMode && is_readable($maintenanceFile)) {
            $maintenanceData = json_decode((string) file_get_contents($maintenanceFile), true);
        }

        $dbStatus = 'unknown';
        $dbError = null;
        try {
            DB::connection('central')->getPdo();
            DB::connection('central')->getDatabaseName();
            $dbStatus = 'connected';
        } catch (\Throwable $e) {
            $dbStatus = 'error';
            $dbError = $e->getMessage();
        }

        $cacheStatus = 'unknown';
        try {
            $key = 'super_admin_system_status_check_'.now()->timestamp;
            Cache::put($key, true, 10);
            $cacheStatus = Cache::get($key) ? 'ok' : 'error';
            Cache::forget($key);
        } catch (\Throwable $e) {
            $cacheStatus = 'error';
        }

        $status = $maintenanceMode ? 'maintenance' : 'operational';
        $phpVersion = PHP_VERSION;
        $laravelVersion = Application::VERSION;
        $serverTime = now()->format('Y-m-d H:i:s T');
        $memoryUsage = round(memory_get_usage(true) / 1024 / 1024, 2).' MB';

        return compact(
            'status',
            'maintenanceMode',
            'maintenanceData',
            'dbStatus',
            'dbError',
            'cacheStatus',
            'phpVersion',
            'laravelVersion',
            'serverTime',
            'memoryUsage'
        );
    }

    public function updateSystemMaintenance(Request $request)
    {
        $validated = $request->validate([
            'mode' => ['required', 'in:up,down'],
            'message' => ['nullable', 'string', 'max:255'],
            'retry' => ['nullable', 'integer', 'min:10', 'max:600'],
        ]);

        try {
            if ($validated['mode'] === 'down') {
                $secret = Str::random(24);
                $parameters = [
                    '--secret' => $secret,
                    '--refresh' => max(5, min(120, (int) ($validated['retry'] ?? 15))),
                    '--retry' => max(10, min(600, (int) ($validated['retry'] ?? 60))),
                ];
                try {
                    Artisan::call('down', array_merge($parameters, [
                        '--render' => 'maintenance',
                    ]));
                } catch (\Throwable $e) {
                    // Fallback for Laravel versions that do not support --render option.
                    if (str_contains(strtolower($e->getMessage()), '--render')) {
                        Artisan::call('down', $parameters);
                    } else {
                        throw $e;
                    }
                }

                $successMessage = 'Maintenance mode enabled. Secret bypass URL: '.url('/'.$secret);
                if (! empty($validated['message'])) {
                    $successMessage .= ' | Note: custom message is not supported by this Laravel version.';
                }

                return redirect()
                    ->route('super-admin.settings.system-status')
                    ->with('success', $successMessage);
            }

            Artisan::call('up');

            return redirect()
                ->route('super-admin.settings.system-status')
                ->with('success', 'Maintenance mode disabled. System is operational.');
        } catch (\Throwable $e) {
            return redirect()
                ->route('super-admin.settings.system-status')
                ->with('error', 'Failed to update maintenance mode: '.$e->getMessage());
        }
    }

    public function sendTestCommunicationEmail(Request $request)
    {
        $validated = $request->validate([
            'recipient_email' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:4000'],
        ]);

        try {
            $this->applyCentralMailConfigFromEnv();

            Mail::raw($validated['message'], function ($mail) use ($validated) {
                $mail->to($validated['recipient_email'])
                    ->subject($validated['subject']);
            });

            return redirect()
                ->route('super-admin.settings.notifications-communication')
                ->with('success', 'Test email sent successfully.');
        } catch (\Throwable $e) {
            return redirect()
                ->route('super-admin.settings.notifications-communication')
                ->with('error', 'Failed to send test email: '.$e->getMessage());
        }
    }

    public function broadcastTenantNotification(Request $request)
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
            'active_only' => ['nullable', 'in:0,1'],
        ]);

        $query = Tenant::query()
            ->whereNotNull('contact_email')
            ->where('contact_email', '!=', '');

        if (($validated['active_only'] ?? '1') === '1') {
            $query->where('is_active', true)->where('is_suspended', false);
        }

        $tenants = $query->get(['id', 'contact_email', 'is_active', 'is_suspended']);
        $emails = $tenants->pluck('contact_email')
            ->filter()
            ->map(static fn ($email) => trim((string) $email))
            ->filter(static fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL))
            ->unique()
            ->values();

        if ($emails->isEmpty()) {
            return redirect()
                ->route('super-admin.settings.notifications-communication')
                ->with('error', 'No valid tenant contact emails found for broadcast.');
        }

        $sent = 0;
        $failed = 0;
        $failedRecipients = [];

        try {
            $this->applyCentralMailConfigFromEnv();

            foreach ($emails as $email) {
                try {
                    Mail::raw($validated['message'], function ($mail) use ($validated, $email) {
                        $mail->to($email)->subject($validated['subject']);
                    });
                    $sent++;
                } catch (\Throwable $e) {
                    $failed++;
                    $failedRecipients[] = $email;
                }
            }

            foreach ($tenants as $tenant) {
                $this->createTenantSystemNotification(
                    $tenant,
                    'broadcast',
                    (string) $validated['subject'],
                    (string) $validated['message'],
                    '/dashboard',
                    [
                        'source' => 'super-admin-broadcast',
                        'active_only' => ($validated['active_only'] ?? '1') === '1',
                    ]
                );
            }

            if (Schema::connection('central')->hasTable('super_admin_audit_logs')) {
                SuperAdminAuditLog::query()->create([
                    'super_admin_user_id' => Auth::id(),
                    'action' => 'super-admin.notifications.broadcast-tenants',
                    'route_name' => 'super-admin.settings.notifications-communication.broadcast-tenants',
                    'method' => 'POST',
                    'url' => url()->current(),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'request_payload' => [
                        'subject' => $validated['subject'],
                        'active_only' => ($validated['active_only'] ?? '1') === '1',
                        'total_recipients' => $emails->count(),
                        'sent' => $sent,
                        'failed' => $failed,
                    ],
                    'status_code' => $failed > 0 ? 207 : 200,
                ]);
            }

            $message = "Broadcast completed. Sent: {$sent}";
            if ($failed > 0) {
                $sample = implode(', ', array_slice($failedRecipients, 0, 5));
                $message .= " | Failed: {$failed}".($sample !== '' ? " (e.g. {$sample})" : '');
            }

            return redirect()
                ->route('super-admin.settings.notifications-communication')
                ->with('success', $message);
        } catch (\Throwable $e) {
            return redirect()
                ->route('super-admin.settings.notifications-communication')
                ->with('error', 'Broadcast failed: '.$e->getMessage());
        }
    }

    public function sendRenewalReminderNotifications(Request $request)
    {
        $validated = $request->validate([
            'renewal_days' => ['nullable', 'integer', 'min:1', 'max:30'],
        ]);

        $renewalDays = (int) ($validated['renewal_days'] ?? 7);
        $candidates = $this->getRenewalReminderCandidates($renewalDays);

        if ($candidates->isEmpty()) {
            return $this->resolveNotificationsRedirect($request, [
                'renewal_days' => $renewalDays,
                'resource_threshold' => $request->input('resource_threshold', 90),
            ])
                ->with('error', "No tenants found with renewal due within {$renewalDays} day(s).");
        }

        $sent = 0;
        $failed = 0;
        $inAppSent = 0;
        $inAppFailed = 0;
        $failedDetails = [];

        try {
            $this->applyCentralMailConfigFromEnv();

            foreach ($candidates as $tenant) {
                $email = trim((string) ($tenant->contact_email ?? ''));
                try {
                    $subject = 'Subscription Renewal Reminder - '.config('app.name');
                    $daysLeft = max(0, (int) now()->startOfDay()->diffInDays($tenant->subscription_ends_at, false));
                    $message = "Dear Tenant,\n\n"
                        .'Your subscription is set to expire on '.optional($tenant->subscription_ends_at)->format('Y-m-d').".\n"
                        ."Days remaining: {$daysLeft}\n\n"
                        ."Please renew your subscription to avoid service interruption.\n\n"
                        ."Regards,\nSuper Admin Team";

                    $inAppOk = $this->createTenantSystemNotification(
                        $tenant,
                        'renewal-reminder',
                        'Subscription renewal reminder',
                        'Your subscription will expire on '.optional($tenant->subscription_ends_at)->format('Y-m-d').'. Please renew to avoid interruption.',
                        '/dashboard',
                        [
                            'source' => 'super-admin-renewal-reminder',
                            'subscription_ends_at' => optional($tenant->subscription_ends_at)->toDateString(),
                            'days_left' => $daysLeft,
                        ]
                    );
                    if ($inAppOk) {
                        $inAppSent++;
                    } else {
                        $inAppFailed++;
                    }

                    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        throw new \RuntimeException('Invalid tenant contact email address.');
                    }

                    Mail::raw($message, function ($mail) use ($email, $subject) {
                        $mail->to($email)->subject($subject);
                    });

                    $sent++;
                } catch (\Throwable $e) {
                    $failed++;
                    $failedDetails[] = [
                        'tenant_id' => (string) ($tenant->id ?? ''),
                        'email' => $email,
                        'error' => $e->getMessage(),
                    ];
                    \Log::warning('Failed to send renewal reminder', [
                        'tenant_id' => (string) ($tenant->id ?? ''),
                        'email' => $email,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            $this->logNotificationAudit(
                $request,
                'super-admin.notifications.renewal-reminders',
                [
                    'renewal_days' => $renewalDays,
                    'total_candidates' => $candidates->count(),
                    'sent' => $sent,
                    'failed' => $failed,
                    'in_app_sent' => $inAppSent,
                    'in_app_failed' => $inAppFailed,
                    'failed_details_sample' => array_slice($failedDetails, 0, 5),
                ],
                $failed > 0 ? 207 : 200
            );

            $failureHint = '';
            if (! empty($failedDetails)) {
                $samples = collect(array_slice($failedDetails, 0, 3))
                    ->map(function (array $row) {
                        $who = $row['email'] !== '' ? $row['email'] : ($row['tenant_id'] !== '' ? ('tenant:'.$row['tenant_id']) : 'unknown-tenant');

                        return $who.' ('.($row['error'] ?? 'unknown error').')';
                    })
                    ->implode(', ');
                if ($samples !== '') {
                    $failureHint = " | Example: {$samples}";
                }
            }

            return $this->resolveNotificationsRedirect($request, [
                'renewal_days' => $renewalDays,
                'resource_threshold' => $request->input('resource_threshold', 90),
            ])
                ->with('success', "Renewal reminders sent. Email sent: {$sent}".($failed > 0 ? " | Email failed: {$failed}{$failureHint}" : '')." | In-app sent: {$inAppSent}".($inAppFailed > 0 ? " | In-app failed: {$inAppFailed}" : ''));
        } catch (\Throwable $e) {
            return $this->resolveNotificationsRedirect($request, [
                'renewal_days' => $renewalDays,
                'resource_threshold' => $request->input('resource_threshold', 90),
            ])
                ->with('error', 'Failed to send renewal reminders: '.$e->getMessage());
        }
    }

    public function sendResourceLimitNotifications(Request $request)
    {
        $validated = $request->validate([
            'resource_threshold' => ['nullable', 'integer', 'min:70', 'max:100'],
        ]);

        $threshold = (int) ($validated['resource_threshold'] ?? 90);
        $candidates = $this->getResourceLimitCandidates($threshold);

        if ($candidates->isEmpty()) {
            return $this->resolveNotificationsRedirect($request, [
                'renewal_days' => $request->input('renewal_days', 7),
                'resource_threshold' => $threshold,
            ])
                ->with('error', "No tenants found at or above {$threshold}% resource usage.");
        }

        $sent = 0;
        $failed = 0;
        $inAppSent = 0;
        $inAppFailed = 0;
        $failedDetails = [];

        try {
            $this->applyCentralMailConfigFromEnv();

            foreach ($candidates as $item) {
                $tenant = null;
                $email = '';
                try {
                    /** @var Tenant $tenant */
                    $tenant = $item['tenant'];
                    $email = trim((string) ($tenant->contact_email ?? ''));
                    $subject = 'Resource Limit Alert - '.config('app.name');
                    $message = "Dear Tenant,\n\n"
                        ."Your account has reached high resource usage.\n\n"
                        ."Current usage details:\n"
                        .implode("\n", $item['lines'])
                        ."\n\nPlease review your plan/resources to avoid operational disruption.\n\nRegards,\nSuper Admin Team";

                    $inAppOk = $this->createTenantSystemNotification(
                        $tenant,
                        'resource-limit',
                        'Resource usage alert',
                        "Your account reached high usage levels:\n".implode("\n", $item['lines']),
                        '/dashboard',
                        [
                            'source' => 'super-admin-resource-alert',
                            'threshold' => $threshold,
                            'max_percent' => (int) ($item['max_percent'] ?? 0),
                            'lines' => $item['lines'],
                        ]
                    );
                    if ($inAppOk) {
                        $inAppSent++;
                    } else {
                        $inAppFailed++;
                    }

                    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        throw new \RuntimeException('Invalid tenant contact email address.');
                    }

                    Mail::raw($message, function ($mail) use ($email, $subject) {
                        $mail->to($email)->subject($subject);
                    });

                    $sent++;
                } catch (\Throwable $e) {
                    $failed++;
                    $failedDetails[] = [
                        'tenant_id' => (string) (($tenant?->id) ?? ''),
                        'email' => $email,
                        'error' => $e->getMessage(),
                    ];
                    \Log::warning('Failed to send resource limit alert', [
                        'tenant_id' => (string) (($tenant?->id) ?? ''),
                        'email' => $email,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            $this->logNotificationAudit(
                $request,
                'super-admin.notifications.resource-limit-alerts',
                [
                    'resource_threshold' => $threshold,
                    'total_candidates' => $candidates->count(),
                    'sent' => $sent,
                    'failed' => $failed,
                    'in_app_sent' => $inAppSent,
                    'in_app_failed' => $inAppFailed,
                    'failed_details_sample' => array_slice($failedDetails, 0, 5),
                ],
                $failed > 0 ? 207 : 200
            );

            $failureHint = '';
            if (! empty($failedDetails)) {
                $samples = collect(array_slice($failedDetails, 0, 3))
                    ->map(function (array $row) {
                        $who = $row['email'] !== '' ? $row['email'] : ($row['tenant_id'] !== '' ? ('tenant:'.$row['tenant_id']) : 'unknown-tenant');

                        return $who.' ('.($row['error'] ?? 'unknown error').')';
                    })
                    ->implode(', ');
                if ($samples !== '') {
                    $failureHint = " | Example: {$samples}";
                }
            }

            return $this->resolveNotificationsRedirect($request, [
                'renewal_days' => $request->input('renewal_days', 7),
                'resource_threshold' => $threshold,
            ])
                ->with('success', "Resource alerts sent. Email sent: {$sent}".($failed > 0 ? " | Email failed: {$failed}{$failureHint}" : '')." | In-app sent: {$inAppSent}".($inAppFailed > 0 ? " | In-app failed: {$inAppFailed}" : ''));
        } catch (\Throwable $e) {
            return $this->resolveNotificationsRedirect($request, [
                'renewal_days' => $request->input('renewal_days', 7),
                'resource_threshold' => $threshold,
            ])
                ->with('error', 'Failed to send resource alerts: '.$e->getMessage());
        }
    }

    private function resolveNotificationsRedirect(Request $request, array $fallbackRouteParams = []): RedirectResponse
    {
        $target = trim((string) $request->input('redirect_to', ''));
        if ($target !== '') {
            if (str_starts_with($target, '/')) {
                return redirect()->to($target);
            }

            $appBase = rtrim(url('/'), '/');
            if ($appBase !== '' && str_starts_with($target, $appBase)) {
                return redirect()->to($target);
            }
        }

        return redirect()->route('super-admin.settings.notifications-communication', $fallbackRouteParams);
    }

    private function getRenewalReminderCandidates(int $days): Collection
    {
        $today = now()->startOfDay();
        $target = now()->addDays($days)->endOfDay();

        return Tenant::query()
            ->where('is_active', true)
            ->where('is_suspended', false)
            ->whereNotNull('contact_email')
            ->where('contact_email', '!=', '')
            ->whereNotNull('subscription_ends_at')
            ->whereBetween('subscription_ends_at', [$today, $target])
            ->orderBy('subscription_ends_at')
            ->get(['id', 'plan', 'contact_email', 'subscription_ends_at']);
    }

    private function getResourceLimitCandidates(int $thresholdPercent): Collection
    {
        $tenants = Tenant::query()
            ->where('is_active', true)
            ->where('is_suspended', false)
            ->whereNotNull('contact_email')
            ->where('contact_email', '!=', '')
            ->get();

        $usageService = app(TenantUsageService::class);
        $candidates = collect();

        foreach ($tenants as $tenant) {
            $limits = $tenant->resource_limits;
            if (! is_array($limits) || empty($limits)) {
                $limits = Tenant::getDefaultLimitsForPlan((string) ($tenant->plan ?? Tenant::PLAN_BASIC));
            }

            $stats = is_array($tenant->usage_stats) && ! empty($tenant->usage_stats)
                ? $tenant->usage_stats
                : $usageService->getUsageStats($tenant);

            $metrics = [
                ['stat' => 'users', 'limit' => 'user_limit', 'label' => 'Users'],
                ['stat' => 'products', 'limit' => 'product_limit', 'label' => 'Products'],
                ['stat' => 'warehouses', 'limit' => 'warehouse_limit', 'label' => 'Warehouses'],
                ['stat' => 'monthly_orders', 'limit' => 'order_limit', 'label' => 'Monthly Orders'],
            ];

            $lines = [];
            $maxPercent = 0;
            foreach ($metrics as $metric) {
                $limitValue = $limits[$metric['limit']] ?? null;
                if ($limitValue === null || $limitValue === '' || (int) $limitValue <= 0) {
                    continue;
                }

                $used = (int) ($stats[$metric['stat']] ?? 0);
                $limit = (int) $limitValue;
                $percent = (int) floor(($used / max($limit, 1)) * 100);
                $maxPercent = max($maxPercent, $percent);

                if ($percent >= $thresholdPercent) {
                    $lines[] = "{$metric['label']}: {$used}/{$limit} ({$percent}%)";
                }
            }

            if (! empty($lines)) {
                $candidates->push([
                    'tenant' => $tenant,
                    'max_percent' => $maxPercent,
                    'lines' => $lines,
                ]);
            }
        }

        return $candidates->sortByDesc('max_percent')->values();
    }

    private function logNotificationAudit(Request $request, string $action, array $payload, int $statusCode): void
    {
        if (! Schema::connection('central')->hasTable('super_admin_audit_logs')) {
            return;
        }

        SuperAdminAuditLog::query()->create([
            'super_admin_user_id' => Auth::id(),
            'action' => $action,
            'route_name' => $request->route()?->getName(),
            'method' => strtoupper($request->method()),
            'url' => $request->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'request_payload' => $payload,
            'status_code' => $statusCode,
        ]);
    }

    private function createTenantSystemNotification(
        Tenant $tenant,
        string $type,
        string $title,
        string $message,
        ?string $actionUrl = null,
        array $payload = []
    ): bool {
        try {
            $created = $tenant->run(function () use ($type, $title, $message, $actionUrl, $payload) {
                if (! Schema::hasTable('system_notifications')) {
                    return false;
                }

                SystemNotification::query()->create([
                    'type' => $type,
                    'title' => $title,
                    'message' => $message,
                    'action_url' => $actionUrl,
                    'payload' => $payload,
                    'is_read' => false,
                ]);

                return true;
            });

            return (bool) $created;
        } catch (\Throwable $e) {
            \Log::warning('Failed to create tenant system notification', [
                'tenant_id' => $tenant->id,
                'type' => $type,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    private function applyCentralMailConfigFromEnv(): void
    {
        $env = app(UpdatePlatformSettingsAction::class)->readEnv();
        $mailer = $env['MAIL_MAILER'] ?? config('mail.default', 'log');

        Config::set('mail.default', $mailer);
        Config::set('mail.from.address', $env['MAIL_FROM_ADDRESS'] ?? config('mail.from.address'));
        Config::set('mail.from.name', $env['MAIL_FROM_NAME'] ?? config('mail.from.name'));

        if ($mailer === 'smtp') {
            Config::set('mail.mailers.smtp.host', $env['MAIL_HOST'] ?? '');
            Config::set('mail.mailers.smtp.port', (int) ($env['MAIL_PORT'] ?? 587));
            Config::set('mail.mailers.smtp.username', $env['MAIL_USERNAME'] ?? '');
            Config::set('mail.mailers.smtp.password', $env['MAIL_PASSWORD'] ?? '');
            Config::set('mail.mailers.smtp.scheme', $this->normalizeMailScheme($env['MAIL_SCHEME'] ?? null));
        }
    }

    private function normalizeMailScheme(?string $rawScheme): ?string
    {
        return SendTestEmailAction::normalizeScheme($rawScheme);
    }

    public function gdprCompliance(Request $request)
    {
        $query = Tenant::query()->with('domains');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%';

            $query->where(function ($q) use ($like) {
                $q->where('id', 'like', $like)
                    ->orWhere('contact_email', 'like', $like)
                    ->orWhere('contact_phone', 'like', $like)
                    ->orWhere('notes', 'like', $like);
            });
        }

        if ($request->filled('plan')) {
            $query->where('plan', (string) $request->input('plan'));
        }

        if ($request->filled('status')) {
            $status = (string) $request->input('status');
            if ($status === 'active') {
                $query->where('is_active', true)->where('is_suspended', false);
            } elseif ($status === 'inactive') {
                $query->where('is_active', false);
            } elseif ($status === 'suspended') {
                $query->where('is_suspended', true);
            } elseif ($status === 'anonymized') {
                $query->where('contact_email', 'like', '%@anonymized.local');
            }
        }

        $tenants = $query->orderByDesc('created_at')->paginate(20)->withQueryString();

        $tenantIds = $tenants->getCollection()->pluck('id')->values()->all();
        $invoiceStats = collect();
        if (! empty($tenantIds)) {
            $invoiceStats = Invoice::query()
                ->whereIn('tenant_id', $tenantIds)
                ->selectRaw('tenant_id, COUNT(*) as total_invoices, MAX(created_at) as last_invoice_at, COALESCE(SUM(total_amount), 0) as gross_amount')
                ->groupBy('tenant_id')
                ->get()
                ->keyBy('tenant_id');
        }

        $summary = [
            'total_tenants' => Tenant::query()->count(),
            'filtered_tenants' => (clone $query)->count(),
            'anonymized_tenants' => Tenant::query()->where('contact_email', 'like', '%@anonymized.local')->count(),
            'active_tenants' => Tenant::query()->where('is_active', true)->where('is_suspended', false)->count(),
        ];

        $planOptions = Tenant::query()
            ->whereNotNull('plan')
            ->where('plan', '!=', '')
            ->distinct()
            ->orderBy('plan')
            ->pluck('plan')
            ->values();

        return view('super-admin.settings-gdpr-compliance', compact('tenants', 'invoiceStats', 'summary', 'planOptions'));
    }

    public function gdprExportTenant(Request $request, string $tenantId): StreamedResponse
    {
        $tenant = Tenant::query()->with('domains')->findOrFail($tenantId);
        $includeInvoices = $request->boolean('include_invoices', true);

        $invoices = collect();
        if ($includeInvoices) {
            $invoices = Invoice::query()
                ->where('tenant_id', $tenant->id)
                ->orderByDesc('created_at')
                ->get([
                    'id',
                    'invoice_number',
                    'status',
                    'total_amount',
                    'paid_amount',
                    'due_amount',
                    'billing_email',
                    'billing_phone',
                    'billing_address',
                    'created_at',
                ]);
        }

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'meta' => [
                'include_invoices' => $includeInvoices,
                'invoice_count' => $invoices->count(),
            ],
            'tenant' => [
                'id' => $tenant->id,
                'plan' => $tenant->plan,
                'is_active' => (bool) $tenant->is_active,
                'is_suspended' => (bool) $tenant->is_suspended,
                'contact_email' => $tenant->contact_email,
                'contact_phone' => $tenant->contact_phone,
                'notes' => $tenant->notes,
                'domains' => $tenant->domains->pluck('domain')->values()->all(),
                'data' => is_array($tenant->data) ? $tenant->data : [],
                'created_at' => optional($tenant->created_at)->toIso8601String(),
                'updated_at' => optional($tenant->updated_at)->toIso8601String(),
            ],
            'invoices' => $invoices->map(static function ($invoice) {
                return [
                    'id' => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'status' => $invoice->status,
                    'total_amount' => (float) $invoice->total_amount,
                    'paid_amount' => (float) $invoice->paid_amount,
                    'due_amount' => (float) $invoice->due_amount,
                    'billing_email' => $invoice->billing_email,
                    'billing_phone' => $invoice->billing_phone,
                    'billing_address' => $invoice->billing_address,
                    'created_at' => optional($invoice->created_at)->toIso8601String(),
                ];
            })->values()->all(),
        ];

        $filename = 'gdpr_export_tenant_'.$tenant->id.'_'.now()->format('Y-m-d_His').'.json';

        return response()->streamDownload(
            static function () use ($payload): void {
                echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            },
            $filename,
            ['Content-Type' => 'application/json']
        );
    }

    public function gdprAnonymizeTenant(Request $request, string $tenantId)
    {
        $request->validate([
            'confirm' => ['required', 'in:DELETE'],
            'confirm_tenant_id' => ['required', 'string'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        if (trim((string) $request->input('confirm_tenant_id')) !== $tenantId) {
            return back()->with('error', 'Confirmation failed. Please type the exact tenant ID to anonymize.');
        }

        $tenant = Tenant::query()->findOrFail($tenantId);
        $anonymizedEmail = 'deleted-'.$tenant->id.'@anonymized.local';
        $reason = trim((string) $request->input('reason', ''));

        $tenantData = is_array($tenant->data) ? $tenant->data : [];
        $tenantData = $this->anonymizeTenantData($tenantData);

        $tenant->update([
            'contact_email' => $anonymizedEmail,
            'contact_phone' => null,
            'notes' => 'GDPR anonymized on '.now()->toDateString().($reason !== '' ? ' | Reason: '.$reason : ''),
            'data' => $tenantData,
        ]);

        Invoice::query()
            ->where('tenant_id', $tenant->id)
            ->update([
                'billing_email' => $anonymizedEmail,
                'billing_phone' => null,
                'billing_address' => null,
                'notes' => DB::raw("COALESCE(notes, '') || ' | GDPR anonymized on ".now()->toDateString()."'"),
            ]);

        return redirect()
            ->route('super-admin.settings.gdpr-compliance')
            ->with('success', 'Tenant personal data has been anonymized successfully (GDPR).');
    }

    private function anonymizeTenantData(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            $normalizedKey = strtolower((string) $key);
            $isSensitive = str_contains($normalizedKey, 'email')
                || str_contains($normalizedKey, 'phone')
                || str_contains($normalizedKey, 'mobile')
                || str_contains($normalizedKey, 'address')
                || str_contains($normalizedKey, 'contact')
                || str_contains($normalizedKey, 'owner')
                || str_contains($normalizedKey, 'name');

            if ($isSensitive) {
                $result[$key] = null;

                continue;
            }

            $result[$key] = is_array($value) ? $this->anonymizeTenantData($value) : $value;
        }

        return $result;
    }

    public function encryptionTools()
    {
        return view('super-admin.settings-encryption-tools');
    }

    public function encryptSensitiveData(Request $request)
    {
        $validated = $request->validate([
            'plain_text' => ['required', 'string', 'max:10000'],
        ]);

        $encryptedData = Crypt::encryptString($validated['plain_text']);

        return redirect()
            ->route('super-admin.settings.encryption-tools')
            ->with('encryptedData', $encryptedData)
            ->with('inputPlainText', $validated['plain_text']);
    }

    public function decryptSensitiveData(Request $request)
    {
        $validated = $request->validate([
            'encrypted_text' => ['required', 'string', 'max:20000'],
        ]);

        try {
            $decryptedData = Crypt::decryptString($validated['encrypted_text']);
        } catch (DecryptException $e) {
            return redirect()
                ->route('super-admin.settings.encryption-tools')
                ->with('error', 'Invalid encrypted value. Please provide a valid Laravel encrypted string.')
                ->with('inputEncryptedText', $validated['encrypted_text']);
        }

        return redirect()
            ->route('super-admin.settings.encryption-tools')
            ->with('decryptedData', $decryptedData)
            ->with('inputEncryptedText', $validated['encrypted_text']);
    }

    public function twoFactor()
    {
        $user = $this->getCurrentSuperAdminUser();
        $enabled = $user?->hasEnabledTwoFactorAuthentication() ?? false;

        return view('super-admin.settings-two-factor', compact('user', 'enabled'));
    }

    public function twoFactorSetup(Request $request)
    {
        $request->validate(['password' => ['required', 'string']]);

        $user = $this->getCurrentSuperAdminUser();
        if (! $user || ! Hash::check($request->input('password'), $user->password)) {
            throw ValidationException::withMessages([
                'password' => ['The provided password is incorrect.'],
            ]);
        }

        if (! Schema::connection('central')->hasColumn('users', 'two_factor_secret')) {
            return response()->json([
                'message' => 'Two-factor columns are missing in central database. Please run migrations first.',
            ], 422);
        }

        $google2fa = new Google2FA;
        $secret = $google2fa->generateSecretKey(32);

        $user->forceFill([
            'two_factor_secret' => encrypt($secret),
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        $qrCodeUrl = $google2fa->getQRCodeUrl(
            config('app.name').' Super Admin',
            $user->email,
            $secret
        );

        $writer = new Writer(
            new ImageRenderer(new RendererStyle(size: 192, margin: 4), new SvgImageBackEnd)
        );

        return response()->json([
            'secret' => $secret,
            'qr_code_svg' => $writer->writeString($qrCodeUrl),
        ]);
    }

    public function twoFactorConfirm(Request $request)
    {
        $request->validate(['code' => ['required', 'string', 'size:6']]);

        $user = $this->getCurrentSuperAdminUser();
        if (! $user || ! $user->two_factor_secret) {
            throw ValidationException::withMessages([
                'code' => ['Two-factor setup was not started. Please try again.'],
            ]);
        }

        $secret = decrypt($user->two_factor_secret);
        $google2fa = new Google2FA;
        $valid = $google2fa->verifyKey($secret, $request->input('code'));

        if (! $valid) {
            throw ValidationException::withMessages([
                'code' => ['The provided two-factor authentication code was invalid.'],
            ]);
        }

        $recoveryCodes = $this->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => encrypt(json_encode($recoveryCodes)),
        ])->save();

        return redirect()
            ->route('super-admin.settings.two-factor')
            ->with('success', 'Two-factor authentication has been enabled.')
            ->with('recovery_codes', $recoveryCodes);
    }

    public function twoFactorDisable(Request $request)
    {
        $request->validate(['password' => ['required', 'string']]);

        $user = $this->getCurrentSuperAdminUser();
        if (! $user || ! Hash::check($request->input('password'), $user->password)) {
            throw ValidationException::withMessages([
                'password' => ['The provided password is incorrect.'],
            ]);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return redirect()
            ->route('super-admin.settings.two-factor')
            ->with('success', 'Two-factor authentication has been disabled.');
    }

    public function twoFactorRegenerate(Request $request)
    {
        $request->validate(['password' => ['required', 'string']]);

        $user = $this->getCurrentSuperAdminUser();
        if (! $user || ! Hash::check($request->input('password'), $user->password)) {
            throw ValidationException::withMessages([
                'password' => ['The provided password is incorrect.'],
            ]);
        }

        if (! $user->hasEnabledTwoFactorAuthentication()) {
            return redirect()
                ->route('super-admin.settings.two-factor')
                ->with('error', 'Two-factor authentication is not enabled.');
        }

        $recoveryCodes = $this->generateRecoveryCodes();
        $user->forceFill([
            'two_factor_recovery_codes' => encrypt(json_encode($recoveryCodes)),
        ])->save();

        return redirect()
            ->route('super-admin.settings.two-factor')
            ->with('success', 'Recovery codes have been regenerated. Save them in a secure place.')
            ->with('recovery_codes', $recoveryCodes);
    }

    private function getCurrentSuperAdminUser(): ?User
    {
        $authId = Auth::id();
        if (! $authId) {
            return null;
        }

        return User::on('central')->find($authId);
    }

    private function generateRecoveryCodes(): array
    {
        $codes = [];
        for ($i = 0; $i < 8; $i++) {
            $codes[] = strtoupper(bin2hex(random_bytes(4)));
        }

        return $codes;
    }
}
