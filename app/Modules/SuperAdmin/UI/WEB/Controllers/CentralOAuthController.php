<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Settings\Models\Setting;
use App\Modules\Settings\Services\RemoteBackupStorageService;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CentralOAuthController extends Controller
{
    /**
     * Universal Central OAuth Gateway - Initiates Google OAuth consent screen.
     * Accessible by any tenant from any subdomain or custom domain.
     */
    public function connect(Request $request): RedirectResponse
    {
        $tenantId = $request->input('tenant_id');
        $returnUrl = $request->input('return_url');

        if (empty($returnUrl)) {
            $returnUrl = url('/settings/backup-restore');
        }

        $clientId = trim((string) config('services.google.client_id', env('GOOGLE_DRIVE_CLIENT_ID', '')));

        if (empty($clientId)) {
            return redirect()->away($returnUrl.(str_contains($returnUrl, '?') ? '&' : '?').'error='.urlencode('Platform Google Drive Client ID is not configured on the central server. Please contact system administrator.'));
        }

        $payload = [
            'tenant_id' => $tenantId,
            'return_url' => $returnUrl,
            'nonce' => bin2hex(random_bytes(16)),
            'timestamp' => time(),
        ];

        $state = Crypt::encryptString(json_encode($payload));
        $centralCallbackUri = route('central.oauth.google.callback');

        $params = [
            'client_id' => $clientId,
            'redirect_uri' => $centralCallbackUri,
            'response_type' => 'code',
            'scope' => 'openid email https://www.googleapis.com/auth/drive.file',
            'access_type' => 'offline',
            'prompt' => 'consent',
            'include_granted_scopes' => 'true',
            'state' => $state,
        ];

        $authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986);

        return redirect()->away($authUrl);
    }

    /**
     * Universal Central OAuth Gateway Callback - Receives code from Google.
     */
    public function callback(Request $request): RedirectResponse
    {
        $code = (string) $request->input('code');
        $error = $request->input('error');
        $stateRaw = (string) $request->input('state');

        $returnUrl = url('/settings/backup-restore');
        $tenantId = null;

        if (! empty($stateRaw)) {
            try {
                $payload = json_decode(Crypt::decryptString($stateRaw), true);
                if (is_array($payload)) {
                    $returnUrl = $payload['return_url'] ?? $returnUrl;
                    $tenantId = $payload['tenant_id'] ?? null;
                }
            } catch (\Throwable $e) {
                Log::warning('Central OAuth: State decrypt failed', ['error' => $e->getMessage()]);
            }
        }

        if ($error) {
            $errParam = (str_contains($returnUrl, '?') ? '&' : '?').'error='.urlencode('Google authentication canceled: '.$error);

            return redirect()->away($returnUrl.$errParam);
        }

        if (empty($code)) {
            $errParam = (str_contains($returnUrl, '?') ? '&' : '?').'error='.urlencode('Google OAuth did not provide an authorization code.');

            return redirect()->away($returnUrl.$errParam);
        }

        $clientId = trim((string) config('services.google.client_id', env('GOOGLE_DRIVE_CLIENT_ID', '')));
        $clientSecret = trim((string) config('services.google.client_secret', env('GOOGLE_DRIVE_CLIENT_SECRET', '')));
        $centralCallbackUri = route('central.oauth.google.callback');

        if (empty($clientId) || empty($clientSecret)) {
            $errParam = (str_contains($returnUrl, '?') ? '&' : '?').'error='.urlencode('Platform Google credentials missing on central server.');

            return redirect()->away($returnUrl.$errParam);
        }

        try {
            $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'code' => $code,
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'redirect_uri' => $centralCallbackUri,
                'grant_type' => 'authorization_code',
            ]);

            if (! $response->successful()) {
                $err = $response->json('error_description') ?? $response->body();
                throw new \RuntimeException('Google OAuth token exchange failed: '.$err);
            }

            $tokenData = $response->json();
            $accessToken = $tokenData['access_token'] ?? null;
            $refreshToken = $tokenData['refresh_token'] ?? null;
            $expiresIn = (int) ($tokenData['expires_in'] ?? 3600);

            if (! $accessToken) {
                throw new \RuntimeException('Google did not return an access token.');
            }

            // Get connected Gmail account
            $userResponse = Http::withToken($accessToken)->get('https://www.googleapis.com/oauth2/v2/userinfo');
            $userEmail = $userResponse->json('email') ?? 'connected_google_account';

            // Create target folder in user's drive
            $remoteService = app(RemoteBackupStorageService::class);
            $folderId = $remoteService->ensureGoogleDriveBackupFolder($accessToken);

            // Persist into specific tenant context
            if ($tenantId && function_exists('tenancy')) {
                $tenant = Tenant::find($tenantId);
                if ($tenant) {
                    tenancy()->initialize($tenant);
                    Setting::setValue('backup_gdrive_access_token', (string) $accessToken, 'string', 'backup');
                    if ($refreshToken) {
                        Setting::setValue('backup_gdrive_refresh_token', (string) $refreshToken, 'string', 'backup');
                    }
                    Setting::setValue('backup_gdrive_token_expires_at', (string) (time() + $expiresIn - 60), 'string', 'backup');
                    Setting::setValue('backup_gdrive_connected_email', (string) $userEmail, 'string', 'backup');
                    Setting::setValue('backup_gdrive_folder_id', (string) $folderId, 'string', 'backup');
                    Setting::setValue('backup_gdrive_mode', 'oauth', 'string', 'backup');
                    Setting::setValue('backup_remote_provider', RemoteBackupStorageService::PROVIDER_GDRIVE, 'string', 'backup');
                    tenancy()->end();
                }
            } else {
                // Standalone / Non-multi-tenancy fallback
                Setting::setValue('backup_gdrive_access_token', (string) $accessToken, 'string', 'backup');
                if ($refreshToken) {
                    Setting::setValue('backup_gdrive_refresh_token', (string) $refreshToken, 'string', 'backup');
                }
                Setting::setValue('backup_gdrive_token_expires_at', (string) (time() + $expiresIn - 60), 'string', 'backup');
                Setting::setValue('backup_gdrive_connected_email', (string) $userEmail, 'string', 'backup');
                Setting::setValue('backup_gdrive_folder_id', (string) $folderId, 'string', 'backup');
                Setting::setValue('backup_gdrive_mode', 'oauth', 'string', 'backup');
                Setting::setValue('backup_remote_provider', RemoteBackupStorageService::PROVIDER_GDRIVE, 'string', 'backup');
            }

            $successParam = (str_contains($returnUrl, '?') ? '&' : '?').'success='.urlencode("Successfully connected Google Drive for {$userEmail}! Automatic cloud backup is active.");

            return redirect()->away($returnUrl.$successParam);
        } catch (\Throwable $e) {
            Log::error('Central OAuth Callback Error', ['error' => $e->getMessage()]);
            $errParam = (str_contains($returnUrl, '?') ? '&' : '?').'error='.urlencode('Google authentication failed: '.$e->getMessage());

            return redirect()->away($returnUrl.$errParam);
        }
    }
}
