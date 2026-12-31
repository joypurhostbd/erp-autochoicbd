<?php

declare(strict_types=1);

namespace App\Modules\Settings\Services;

use App\Modules\Settings\Models\Setting;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

class RemoteBackupStorageService
{
    public const PROVIDER_LOCAL = 'local';

    public const PROVIDER_S3_R2 = 's3_r2';

    public const PROVIDER_FTP = 'ftp';

    public const PROVIDER_SFTP = 'sftp';

    public const PROVIDER_GDRIVE = 'gdrive';

    /**
     * Get current remote storage backup configuration.
     */
    public function getRemoteConfig(): array
    {
        $clientId = (string) (Setting::getValue('backup_gdrive_client_id') ?: config('services.google.client_id', env('GOOGLE_DRIVE_CLIENT_ID', '')));
        $clientSecret = (string) (Setting::getValue('backup_gdrive_client_secret') ?: config('services.google.client_secret', env('GOOGLE_DRIVE_CLIENT_SECRET', '')));
        $connectedEmail = Setting::getValue('backup_gdrive_connected_email', '');
        $refreshToken = Setting::getValue('backup_gdrive_refresh_token', '');
        $webhookUrl = Setting::getValue('backup_gdrive_webhook_url', '');
        $mode = Setting::getValue('backup_gdrive_mode', ! empty($webhookUrl) ? 'webhook' : 'oauth');

        return [
            'provider' => Setting::getValue('backup_remote_provider', self::PROVIDER_LOCAL),
            'auto_schedule' => Setting::getValue('backup_auto_schedule', 'disabled'), // disabled, daily, weekly
            'retention_days' => (int) Setting::getValue('backup_retention_days', 14),

            // S3 / Cloudflare R2 / MinIO
            's3_access_key' => Setting::getValue('backup_s3_key', ''),
            's3_secret_key' => Setting::getValue('backup_s3_secret', ''),
            's3_bucket' => Setting::getValue('backup_s3_bucket', ''),
            's3_region' => Setting::getValue('backup_s3_region', 'auto'),
            's3_endpoint' => Setting::getValue('backup_s3_endpoint', ''), // e.g. https://<account_id>.r2.cloudflarestorage.com
            's3_use_path_style' => (bool) Setting::getValue('backup_s3_path_style', true),

            // FTP / FTPS
            'ftp_host' => Setting::getValue('backup_ftp_host', ''),
            'ftp_port' => (int) Setting::getValue('backup_ftp_port', 21),
            'ftp_username' => Setting::getValue('backup_ftp_user', ''),
            'ftp_password' => Setting::getValue('backup_ftp_pass', ''),
            'ftp_ssl' => (bool) Setting::getValue('backup_ftp_ssl', false),
            'ftp_root' => Setting::getValue('backup_ftp_root', '/backups'),

            // SFTP
            'sftp_host' => Setting::getValue('backup_sftp_host', ''),
            'sftp_port' => (int) Setting::getValue('backup_sftp_port', 22),
            'sftp_username' => Setting::getValue('backup_sftp_user', ''),
            'sftp_password' => Setting::getValue('backup_sftp_pass', ''),
            'sftp_root' => Setting::getValue('backup_sftp_root', '/backups'),

            // Google Drive
            'gdrive_mode' => $mode, // 'webhook' (personal drive 30s setup) or 'oauth' (client id)
            'gdrive_webhook_url' => $webhookUrl,
            'gdrive_client_id' => $clientId,
            'gdrive_client_secret' => $clientSecret,
            'gdrive_connected_email' => $connectedEmail,
            'gdrive_folder_id' => Setting::getValue('backup_gdrive_folder_id', ''),
            'gdrive_is_connected' => ! empty($refreshToken) || ! empty($connectedEmail) || ! empty($webhookUrl),
        ];
    }

    /**
     * Save remote storage configuration.
     */
    public function saveRemoteConfig(array $data): void
    {
        if (isset($data['provider'])) {
            Setting::setValue('backup_remote_provider', (string) $data['provider'], 'string', 'backup');
        }
        if (isset($data['auto_schedule'])) {
            Setting::setValue('backup_auto_schedule', (string) $data['auto_schedule'], 'string', 'backup');
        }
        if (isset($data['retention_days'])) {
            Setting::setValue('backup_retention_days', (string) $data['retention_days'], 'integer', 'backup');
        }

        // S3 / R2
        if (isset($data['s3_access_key'])) {
            Setting::setValue('backup_s3_key', (string) $data['s3_access_key'], 'string', 'backup');
        }
        if (isset($data['s3_secret_key']) && ! empty($data['s3_secret_key'])) {
            Setting::setValue('backup_s3_secret', (string) $data['s3_secret_key'], 'string', 'backup');
        }
        if (isset($data['s3_bucket'])) {
            Setting::setValue('backup_s3_bucket', (string) $data['s3_bucket'], 'string', 'backup');
        }
        if (isset($data['s3_region'])) {
            Setting::setValue('backup_s3_region', (string) $data['s3_region'], 'string', 'backup');
        }
        if (isset($data['s3_endpoint'])) {
            Setting::setValue('backup_s3_endpoint', rtrim((string) $data['s3_endpoint'], '/'), 'string', 'backup');
        }
        if (isset($data['s3_use_path_style'])) {
            Setting::setValue('backup_s3_path_style', (string) (bool) $data['s3_use_path_style'], 'boolean', 'backup');
        }

        // FTP
        if (isset($data['ftp_host'])) {
            Setting::setValue('backup_ftp_host', (string) $data['ftp_host'], 'string', 'backup');
        }
        if (isset($data['ftp_port'])) {
            Setting::setValue('backup_ftp_port', (string) (int) $data['ftp_port'], 'integer', 'backup');
        }
        if (isset($data['ftp_username'])) {
            Setting::setValue('backup_ftp_user', (string) $data['ftp_username'], 'string', 'backup');
        }
        if (isset($data['ftp_password']) && ! empty($data['ftp_password'])) {
            Setting::setValue('backup_ftp_pass', (string) $data['ftp_password'], 'string', 'backup');
        }
        if (isset($data['ftp_ssl'])) {
            Setting::setValue('backup_ftp_ssl', (string) (bool) $data['ftp_ssl'], 'boolean', 'backup');
        }
        if (isset($data['ftp_root'])) {
            Setting::setValue('backup_ftp_root', (string) $data['ftp_root'], 'string', 'backup');
        }

        // SFTP
        if (isset($data['sftp_host'])) {
            Setting::setValue('backup_sftp_host', (string) $data['sftp_host'], 'string', 'backup');
        }
        if (isset($data['sftp_port'])) {
            Setting::setValue('backup_sftp_port', (string) (int) $data['sftp_port'], 'integer', 'backup');
        }
        if (isset($data['sftp_username'])) {
            Setting::setValue('backup_sftp_user', (string) $data['sftp_username'], 'string', 'backup');
        }
        if (isset($data['sftp_password']) && ! empty($data['sftp_password'])) {
            Setting::setValue('backup_sftp_pass', (string) $data['sftp_password'], 'string', 'backup');
        }
        if (isset($data['sftp_root'])) {
            Setting::setValue('backup_sftp_root', (string) $data['sftp_root'], 'string', 'backup');
        }

        // Google Drive Settings
        if (isset($data['gdrive_mode'])) {
            Setting::setValue('backup_gdrive_mode', (string) $data['gdrive_mode'], 'string', 'backup');
        }
        if (isset($data['gdrive_webhook_url'])) {
            Setting::setValue('backup_gdrive_webhook_url', trim((string) $data['gdrive_webhook_url']), 'string', 'backup');
        }
        if (isset($data['gdrive_client_id'])) {
            Setting::setValue('backup_gdrive_client_id', (string) $data['gdrive_client_id'], 'string', 'backup');
        }
        if (isset($data['gdrive_client_secret']) && ! empty($data['gdrive_client_secret'])) {
            Setting::setValue('backup_gdrive_client_secret', (string) $data['gdrive_client_secret'], 'string', 'backup');
        }
    }

    /**
     * Generate ready-to-use Google Apps Script for personal Drive sync (0 API keys needed).
     */
    public function getPersonalDriveScriptCode(): string
    {
        return <<<'JS'
function doPost(e) {
  try {
    var data = JSON.parse(e.postData.contents);
    var filename = data.filename || 'maccpro-backup-' + new Date().toISOString() + '.zip';
    var folderName = 'MaccPro ERP Backups';
    
    var folders = DriveApp.getFoldersByName(folderName);
    var folder = folders.hasNext() ? folders.next() : DriveApp.createFolder(folderName);
    
    var bytes = Utilities.base64Decode(data.content);
    var blob = Utilities.newBlob(bytes, data.mimeType || 'application/zip', filename);
    var file = folder.createFile(blob);
    
    return ContentService.createTextOutput(JSON.stringify({
      success: true,
      file_id: file.getId(),
      file_url: file.getUrl(),
      filename: filename
    })).setMimeType(ContentService.MimeType.JSON);
  } catch (err) {
    return ContentService.createTextOutput(JSON.stringify({
      success: false,
      error: err.toString()
    })).setMimeType(ContentService.MimeType.JSON);
  }
}

function doGet(e) {
  return ContentService.createTextOutput(JSON.stringify({
    success: true,
    status: 'MaccPro ERP Google Drive Sync Endpoint Active'
  })).setMimeType(ContentService.MimeType.JSON);
}
JS;
    }

    /**
     * Get Central OAuth Gateway URL for seamless multi-tenant 1-click Google authentication.
     */
    public function getCentralOAuthUrl(string $returnUrl): string
    {
        $tenantId = function_exists('tenant') && tenant() ? tenant('id') : null;

        if (Route::has('central.oauth.google.connect')) {
            return route('central.oauth.google.connect', [
                'tenant_id' => $tenantId,
                'return_url' => $returnUrl,
            ]);
        }

        return $this->getGoogleDriveAuthUrl(route('settings.backup-restore.gdrive.callback'));
    }

    /**
     * Generate 1-Click Google OAuth Authorization URL.
     */
    public function getGoogleDriveAuthUrl(string $redirectUri): string
    {
        $config = $this->getRemoteConfig();
        $clientId = trim((string) ($config['gdrive_client_id'] ?? ''));

        if (empty($clientId)) {
            throw new \InvalidArgumentException('Google Drive Client ID is not configured. Please enter your Google OAuth Client ID first.');
        }

        $state = bin2hex(random_bytes(16));
        session()->put('gdrive_oauth_state', $state);

        $params = [
            'client_id' => $clientId,
            'redirect_uri' => trim($redirectUri),
            'response_type' => 'code',
            'scope' => 'openid email https://www.googleapis.com/auth/drive.file',
            'access_type' => 'offline',
            'prompt' => 'consent',
            'include_granted_scopes' => 'true',
            'state' => $state,
        ];

        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Handle OAuth authorization code exchange from Google.
     */
    public function handleGoogleDriveCallback(string $code, string $redirectUri): array
    {
        $config = $this->getRemoteConfig();
        $clientId = $config['gdrive_client_id'];
        $clientSecret = $config['gdrive_client_secret'];

        if (empty($clientId) || empty($clientSecret)) {
            throw new \InvalidArgumentException('Google OAuth Client ID or Client Secret is missing.');
        }

        $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $redirectUri,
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
            throw new \RuntimeException('Google did not return a valid access token.');
        }

        $userResponse = Http::withToken($accessToken)->get('https://www.googleapis.com/oauth2/v2/userinfo');
        $userEmail = $userResponse->json('email') ?? 'connected_account';

        Setting::setValue('backup_gdrive_access_token', (string) $accessToken, 'string', 'backup');
        if ($refreshToken) {
            Setting::setValue('backup_gdrive_refresh_token', (string) $refreshToken, 'string', 'backup');
        }
        Setting::setValue('backup_gdrive_token_expires_at', (string) (time() + $expiresIn - 60), 'string', 'backup');
        Setting::setValue('backup_gdrive_connected_email', (string) $userEmail, 'string', 'backup');
        Setting::setValue('backup_gdrive_mode', 'oauth', 'string', 'backup');
        Setting::setValue('backup_remote_provider', self::PROVIDER_GDRIVE, 'string', 'backup');

        try {
            $folderId = $this->ensureGoogleDriveBackupFolder($accessToken);
            Setting::setValue('backup_gdrive_folder_id', (string) $folderId, 'string', 'backup');
        } catch (\Throwable $e) {
            Log::warning('Google Drive: Could not create backup folder automatically', ['error' => $e->getMessage()]);
        }

        return [
            'success' => true,
            'email' => $userEmail,
        ];
    }

    /**
     * Disconnect Google Drive account.
     */
    public function disconnectGoogleDrive(): void
    {
        Setting::setValue('backup_gdrive_access_token', '', 'string', 'backup');
        Setting::setValue('backup_gdrive_refresh_token', '', 'string', 'backup');
        Setting::setValue('backup_gdrive_token_expires_at', '', 'string', 'backup');
        Setting::setValue('backup_gdrive_connected_email', '', 'string', 'backup');
        Setting::setValue('backup_gdrive_folder_id', '', 'string', 'backup');
        Setting::setValue('backup_gdrive_webhook_url', '', 'string', 'backup');

        if (Setting::getValue('backup_remote_provider') === self::PROVIDER_GDRIVE) {
            Setting::setValue('backup_remote_provider', self::PROVIDER_LOCAL, 'string', 'backup');
        }
    }

    /**
     * Get valid Google Drive access token, automatically refreshing if expired.
     */
    public function getValidGoogleDriveAccessToken(): ?string
    {
        $accessToken = Setting::getValue('backup_gdrive_access_token');
        $expiresAt = (int) Setting::getValue('backup_gdrive_token_expires_at', 0);
        $refreshToken = Setting::getValue('backup_gdrive_refresh_token');

        if (! empty($accessToken) && time() < $expiresAt) {
            return $accessToken;
        }

        if (empty($refreshToken)) {
            return null;
        }

        $config = $this->getRemoteConfig();
        $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'client_id' => $config['gdrive_client_id'],
            'client_secret' => $config['gdrive_client_secret'],
            'refresh_token' => $refreshToken,
            'grant_type' => 'refresh_token',
        ]);

        if (! $response->successful()) {
            Log::error('Google Drive token refresh failed', ['body' => $response->body()]);

            return null;
        }

        $data = $response->json();
        $newAccessToken = $data['access_token'] ?? null;
        $expiresIn = (int) ($data['expires_in'] ?? 3600);

        if ($newAccessToken) {
            Setting::setValue('backup_gdrive_access_token', (string) $newAccessToken, 'string', 'backup');
            Setting::setValue('backup_gdrive_token_expires_at', (string) (time() + $expiresIn - 60), 'string', 'backup');

            return $newAccessToken;
        }

        return null;
    }

    /**
     * Ensure or create "MaccPro ERP Backups" folder on user's Google Drive.
     */
    public function ensureGoogleDriveBackupFolder(string $accessToken): string
    {
        $folderName = 'MaccPro ERP Backups';

        $search = Http::withToken($accessToken)->get('https://www.googleapis.com/drive/v3/files', [
            'q' => "name = '{$folderName}' and mimeType = 'application/vnd.google-apps.folder' and trashed = false",
            'fields' => 'files(id, name)',
        ]);

        if ($search->successful()) {
            $files = $search->json('files') ?? [];
            if (! empty($files)) {
                return $files[0]['id'];
            }
        }

        $create = Http::withToken($accessToken)->post('https://www.googleapis.com/drive/v3/files', [
            'name' => $folderName,
            'mimeType' => 'application/vnd.google-apps.folder',
        ]);

        if ($create->successful()) {
            return (string) $create->json('id');
        }

        return 'root';
    }

    /**
     * Test remote connection with provided or saved configuration.
     */
    public function testConnection(?array $customConfig = null): array
    {
        $config = $customConfig ?? $this->getRemoteConfig();
        $provider = $config['provider'] ?? self::PROVIDER_LOCAL;

        if ($provider === self::PROVIDER_LOCAL) {
            return [
                'success' => true,
                'message' => 'Local storage is active on this server (storage/app/backups).',
            ];
        }

        if ($provider === self::PROVIDER_S3_R2) {
            return $this->testS3R2Connection($config);
        }

        if ($provider === self::PROVIDER_FTP) {
            return $this->testFtpConnection($config);
        }

        if ($provider === self::PROVIDER_SFTP) {
            return $this->testSftpConnection($config);
        }

        if ($provider === self::PROVIDER_GDRIVE) {
            return $this->testGDriveConnection($config);
        }

        return [
            'success' => false,
            'message' => "Unsupported remote storage provider: {$provider}",
        ];
    }

    /**
     * Upload a local backup file to the configured remote cloud storage.
     */
    public function uploadToRemote(string $localFilePath, string $remoteFilename): array
    {
        $config = $this->getRemoteConfig();
        $provider = $config['provider'] ?? self::PROVIDER_LOCAL;

        if ($provider === self::PROVIDER_LOCAL) {
            return [
                'success' => true,
                'provider' => 'local',
                'message' => 'Backup stored locally on server.',
                'path' => $localFilePath,
            ];
        }

        if ($provider === self::PROVIDER_S3_R2) {
            return $this->uploadToS3R2($config, $localFilePath, $remoteFilename);
        }

        if ($provider === self::PROVIDER_FTP) {
            return $this->uploadToFtp($config, $localFilePath, $remoteFilename);
        }

        if ($provider === self::PROVIDER_SFTP) {
            return $this->uploadToSftp($config, $localFilePath, $remoteFilename);
        }

        if ($provider === self::PROVIDER_GDRIVE) {
            return $this->uploadToGDrive($config, $localFilePath, $remoteFilename);
        }

        return [
            'success' => false,
            'message' => "Upload not implemented for provider: {$provider}",
        ];
    }

    /**
     * Upload backup file to Google Drive (supports both Webhook and OAuth methods).
     */
    protected function uploadToGDrive(array $config, string $localFilePath, string $remoteFilename): array
    {
        $mode = $config['gdrive_mode'] ?? 'webhook';
        $webhookUrl = $config['gdrive_webhook_url'] ?? '';

        // 1. Direct Webhook Method (Easiest for Personal Google Drive)
        if ($mode === 'webhook' || (! empty($webhookUrl) && empty($config['gdrive_client_id']))) {
            if (empty($webhookUrl)) {
                return [
                    'success' => false,
                    'message' => 'Google Drive Webhook URL is not configured. Please paste your Google Apps Script Web App URL.',
                ];
            }

            $contentBase64 = base64_encode(file_get_contents($localFilePath));
            $response = Http::timeout(120)->post($webhookUrl, [
                'filename' => $remoteFilename,
                'mimeType' => 'application/zip',
                'content' => $contentBase64,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if (! empty($data['success'])) {
                    return [
                        'success' => true,
                        'provider' => 'gdrive_webhook',
                        'message' => "Successfully uploaded {$remoteFilename} to personal Google Drive folder 'MaccPro ERP Backups'.",
                        'file_url' => $data['file_url'] ?? null,
                    ];
                }

                return ['success' => false, 'message' => 'Google Drive script error: '.($data['error'] ?? 'Unknown error')];
            }

            return ['success' => false, 'message' => 'Google Drive Webhook transfer failed: HTTP '.$response->status()];
        }

        // 2. OAuth Method
        $accessToken = $this->getValidGoogleDriveAccessToken();
        if (! $accessToken) {
            return [
                'success' => false,
                'message' => 'Google Drive is not authenticated or token expired. Please click "Connect with Google Drive" to re-authorize.',
            ];
        }

        $folderId = Setting::getValue('backup_gdrive_folder_id') ?: $this->ensureGoogleDriveBackupFolder($accessToken);

        $metadata = [
            'name' => $remoteFilename,
            'parents' => [$folderId],
        ];

        $boundary = '-------'.uniqid();
        $delimiter = "\r\n--".$boundary."\r\n";
        $closeDelimiter = "\r\n--".$boundary.'--';

        $multipartBody = $delimiter;
        $multipartBody .= "Content-Type: application/json; charset=UTF-8\r\n\r\n";
        $multipartBody .= json_encode($metadata);
        $multipartBody .= $delimiter;
        $multipartBody .= "Content-Type: application/zip\r\n";
        $multipartBody .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $multipartBody .= chunk_split(base64_encode((string) file_get_contents($localFilePath)));
        $multipartBody .= $closeDelimiter;

        $response = Http::withToken($accessToken)
            ->withHeaders([
                'Content-Type' => 'multipart/related; boundary='.$boundary,
                'Content-Length' => (string) strlen($multipartBody),
            ])
            ->withBody($multipartBody, 'multipart/related; boundary='.$boundary)
            ->post('https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart');

        if ($response->successful()) {
            $fileId = $response->json('id');

            return [
                'success' => true,
                'provider' => 'gdrive',
                'message' => "Successfully uploaded {$remoteFilename} to Google Drive folder 'MaccPro ERP Backups' (File ID: {$fileId}).",
                'file_id' => $fileId,
            ];
        }

        return [
            'success' => false,
            'message' => 'Google Drive upload failed: '.($response->json('error.message') ?? $response->body()),
        ];
    }

    /**
     * Test Google Drive connection.
     */
    protected function testGDriveConnection(array $config): array
    {
        $mode = $config['gdrive_mode'] ?? 'webhook';
        $webhookUrl = $config['gdrive_webhook_url'] ?? '';

        // Test Webhook
        if ($mode === 'webhook' || (! empty($webhookUrl) && empty($config['gdrive_client_id']))) {
            if (empty($webhookUrl)) {
                return [
                    'success' => false,
                    'message' => 'Google Drive Webhook URL is empty. Please paste your Google Apps Script Web App URL.',
                ];
            }

            try {
                $response = Http::timeout(15)->get($webhookUrl);
                if ($response->successful() && ! empty($response->json('status'))) {
                    return [
                        'success' => true,
                        'message' => 'Successfully connected to personal Google Drive Webhook! Ready for automatic backup synchronization.',
                    ];
                }

                return [
                    'success' => false,
                    'message' => 'Google Drive Webhook responded with unexpected output. Ensure deployment access is set to "Anyone".',
                ];
            } catch (\Throwable $e) {
                return ['success' => false, 'message' => 'Could not reach Google Drive Webhook: '.$e->getMessage()];
            }
        }

        // Test OAuth
        $accessToken = $this->getValidGoogleDriveAccessToken();
        if (! $accessToken) {
            return [
                'success' => false,
                'message' => 'Google Drive OAuth is not authenticated. Please click "Connect with Google Drive" or switch to the Instant Webhook method.',
            ];
        }

        $response = Http::withToken($accessToken)->get('https://www.googleapis.com/drive/v3/about', [
            'fields' => 'user,storageQuota',
        ]);

        if ($response->successful()) {
            $user = $response->json('user.emailAddress') ?? 'Authenticated User';

            return [
                'success' => true,
                'message' => "Successfully connected to Google Drive account ({$user})!",
            ];
        }

        return [
            'success' => false,
            'message' => 'Google Drive API error: '.($response->json('error.message') ?? 'Invalid token'),
        ];
    }

    /**
     * Test Cloudflare R2 / Amazon S3 / MinIO connection using S3 REST SigV4 Probe.
     */
    protected function testS3R2Connection(array $config): array
    {
        $key = $config['s3_access_key'] ?? '';
        $secret = $config['s3_secret_key'] ?? '';
        $bucket = $config['s3_bucket'] ?? '';
        $endpoint = $config['s3_endpoint'] ?? '';

        if (empty($key) || empty($secret) || empty($bucket)) {
            return [
                'success' => false,
                'message' => 'S3 / R2 Configuration incomplete. Access Key, Secret Key, and Bucket are required.',
            ];
        }

        $probeName = 'probe-'.uniqid().'.txt';
        $probeContent = 'MaccPro ERP Cloud Storage Test at '.now()->toIso8601String();

        $putResult = $this->executeS3RestRequest('PUT', $config, $probeName, $probeContent);
        if (! $putResult['success']) {
            return [
                'success' => false,
                'message' => 'S3 / R2 Connection failed: '.$putResult['message'],
            ];
        }

        $this->executeS3RestRequest('DELETE', $config, $probeName);

        return [
            'success' => true,
            'message' => "Connected successfully to bucket '{$bucket}' via ".($endpoint ? 'Custom Endpoint (R2/MinIO)' : 'AWS S3').'!',
        ];
    }

    /**
     * Upload file to Cloudflare R2 / Amazon S3 using SigV4 REST client.
     */
    protected function uploadToS3R2(array $config, string $localFilePath, string $remoteFilename): array
    {
        $fileContent = file_get_contents($localFilePath);
        $result = $this->executeS3RestRequest('PUT', $config, $remoteFilename, $fileContent, 'application/zip');

        if ($result['success']) {
            return [
                'success' => true,
                'provider' => 's3_r2',
                'message' => "Successfully uploaded {$remoteFilename} to bucket {$config['s3_bucket']}.",
                'filename' => $remoteFilename,
            ];
        }

        return [
            'success' => false,
            'message' => 'Upload failed: '.$result['message'],
        ];
    }

    /**
     * Execute AWS SigV4 REST Request (Works with AWS S3, Cloudflare R2, MinIO, Wasabi, DigitalOcean Spaces).
     */
    protected function executeS3RestRequest(string $httpMethod, array $config, string $objectKey, ?string $body = null, string $contentType = 'text/plain'): array
    {
        $accessKey = $config['s3_access_key'];
        $secretKey = $config['s3_secret_key'];
        $bucket = $config['s3_bucket'];
        $region = empty($config['s3_region']) ? 'auto' : $config['s3_region'];
        $endpoint = rtrim($config['s3_endpoint'] ?? '', '/');
        $service = 's3';

        $body = $body ?? '';
        $payloadHash = hash('sha256', $body);
        $amzDate = gmdate('Ymd\THis\Z');
        $dateStamp = gmdate('Ymd');

        if (! empty($endpoint)) {
            $parsedUrl = parse_url($endpoint);
            $host = $parsedUrl['host'] ?? $endpoint;
            $scheme = $parsedUrl['scheme'] ?? 'https';
            $uri = '/'.$bucket.'/'.ltrim($objectKey, '/');
            $url = $scheme.'://'.$host.$uri;
        } else {
            $host = "{$bucket}.s3.{$region}.amazonaws.com";
            $uri = '/'.ltrim($objectKey, '/');
            $url = "https://{$host}{$uri}";
        }

        $canonicalHeaders = "host:{$host}\nx-amz-content-sha256:{$payloadHash}\nx-amz-date:{$amzDate}\n";
        $signedHeaders = 'host;x-amz-content-sha256;x-amz-date';

        $canonicalRequest = "{$httpMethod}\n{$uri}\n\n{$canonicalHeaders}\n{$signedHeaders}\n{$payloadHash}";

        $algorithm = 'AWS4-HMAC-SHA256';
        $credentialScope = "{$dateStamp}/{$region}/{$service}/aws4_request";
        $stringToSign = "{$algorithm}\n{$amzDate}\n{$credentialScope}\n".hash('sha256', $canonicalRequest);

        $kDate = hash_hmac('sha256', $dateStamp, 'AWS4'.$secretKey, true);
        $kRegion = hash_hmac('sha256', $region, $kDate, true);
        $kService = hash_hmac('sha256', $service, $kRegion, true);
        $kSigning = hash_hmac('sha256', 'aws4_request', $kService, true);
        $signature = hash_hmac('sha256', $stringToSign, $kSigning);

        $authorizationHeader = "{$algorithm} Credential={$accessKey}/{$credentialScope}, SignedHeaders={$signedHeaders}, Signature={$signature}";

        $headers = [
            'Host' => $host,
            'x-amz-date' => $amzDate,
            'x-amz-content-sha256' => $payloadHash,
            'Authorization' => $authorizationHeader,
        ];

        if ($httpMethod === 'PUT' && ! empty($body)) {
            $headers['Content-Type'] = $contentType;
            $headers['Content-Length'] = (string) strlen($body);
        }

        try {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $httpMethod);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 60);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

            if ($httpMethod === 'PUT') {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
            }

            $curlHeaders = [];
            foreach ($headers as $k => $v) {
                $curlHeaders[] = "{$k}: {$v}";
            }
            curl_setopt($ch, CURLOPT_HTTPHEADER, $curlHeaders);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);

            if ($curlError) {
                return ['success' => false, 'message' => "cURL error: {$curlError}"];
            }

            if ($httpCode >= 200 && $httpCode < 300) {
                return ['success' => true, 'data' => $response];
            }

            return [
                'success' => false,
                'message' => "HTTP {$httpCode}: ".strip_tags((string) $response),
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Test FTP connection.
     */
    protected function testFtpConnection(array $config): array
    {
        $host = $config['ftp_host'] ?? '';
        $port = (int) ($config['ftp_port'] ?? 21);
        $user = $config['ftp_username'] ?? '';
        $pass = $config['ftp_password'] ?? '';
        $ssl = (bool) ($config['ftp_ssl'] ?? false);
        $root = rtrim($config['ftp_root'] ?? '/backups', '/');

        if (empty($host) || empty($user)) {
            return ['success' => false, 'message' => 'FTP Host and Username are required.'];
        }

        try {
            $conn = $ssl && function_exists('ftp_ssl_connect')
                ? @ftp_ssl_connect($host, $port, 15)
                : @ftp_connect($host, $port, 15);

            if (! $conn) {
                return ['success' => false, 'message' => "Could not connect to FTP host {$host}:{$port}."];
            }

            $login = @ftp_login($conn, $user, $pass);
            if (! $login) {
                @ftp_close($conn);

                return ['success' => false, 'message' => 'FTP authentication failed for user '.$user];
            }

            @ftp_pasv($conn, true);

            if (! empty($root)) {
                if (! @ftp_chdir($conn, $root)) {
                    @ftp_mkdir($conn, $root);
                }
            }

            @ftp_close($conn);

            return [
                'success' => true,
                'message' => "Successfully connected to FTP server {$host}!",
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => 'FTP Error: '.$e->getMessage()];
        }
    }

    /**
     * Upload file to FTP server.
     */
    protected function uploadToFtp(array $config, string $localFilePath, string $remoteFilename): array
    {
        $host = $config['ftp_host'] ?? '';
        $port = (int) ($config['ftp_port'] ?? 21);
        $user = $config['ftp_username'] ?? '';
        $pass = $config['ftp_password'] ?? '';
        $ssl = (bool) ($config['ftp_ssl'] ?? false);
        $root = rtrim($config['ftp_root'] ?? '/backups', '/');

        try {
            $conn = $ssl && function_exists('ftp_ssl_connect')
                ? @ftp_ssl_connect($host, $port, 30)
                : @ftp_connect($host, $port, 30);

            if (! $conn) {
                return ['success' => false, 'message' => "Could not connect to FTP host {$host}."];
            }

            if (! @ftp_login($conn, $user, $pass)) {
                @ftp_close($conn);

                return ['success' => false, 'message' => 'FTP Login failed.'];
            }

            @ftp_pasv($conn, true);

            if (! empty($root)) {
                @ftp_mkdir($conn, $root);
                @ftp_chdir($conn, $root);
            }

            $uploaded = @ftp_put($conn, $remoteFilename, $localFilePath, FTP_BINARY);
            @ftp_close($conn);

            if ($uploaded) {
                return [
                    'success' => true,
                    'provider' => 'ftp',
                    'message' => "Successfully uploaded {$remoteFilename} to FTP server {$host}.",
                ];
            }

            return ['success' => false, 'message' => 'FTP upload transfer failed.'];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => 'FTP Error: '.$e->getMessage()];
        }
    }

    /**
     * Test SFTP connection.
     */
    protected function testSftpConnection(array $config): array
    {
        $host = $config['sftp_host'] ?? '';
        $port = (int) ($config['sftp_port'] ?? 22);
        $user = $config['sftp_username'] ?? '';
        $pass = $config['sftp_password'] ?? '';

        if (empty($host) || empty($user)) {
            return ['success' => false, 'message' => 'SFTP Host and Username are required.'];
        }

        if (! function_exists('ssh2_connect')) {
            return [
                'success' => false,
                'message' => 'PHP SSH2 extension is not enabled on this server. Please use FTP or Cloudflare R2 / S3 instead.',
            ];
        }

        try {
            $connection = @ssh2_connect($host, $port);
            if (! $connection) {
                return ['success' => false, 'message' => "Could not connect to SFTP host {$host}:{$port}."];
            }

            if (! @ssh2_auth_password($connection, $user, $pass)) {
                return ['success' => false, 'message' => 'SFTP Authentication failed for user '.$user];
            }

            return ['success' => true, 'message' => "Successfully connected to SFTP server {$host}!"];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => 'SFTP Error: '.$e->getMessage()];
        }
    }

    /**
     * Upload file to SFTP server.
     */
    protected function uploadToSftp(array $config, string $localFilePath, string $remoteFilename): array
    {
        $host = $config['sftp_host'] ?? '';
        $port = (int) ($config['sftp_port'] ?? 22);
        $user = $config['sftp_username'] ?? '';
        $pass = $config['sftp_password'] ?? '';
        $root = rtrim($config['sftp_root'] ?? '/backups', '/');

        if (! function_exists('ssh2_connect')) {
            return ['success' => false, 'message' => 'PHP SSH2 extension not installed.'];
        }

        try {
            $connection = @ssh2_connect($host, $port);
            if (! $connection || ! @ssh2_auth_password($connection, $user, $pass)) {
                return ['success' => false, 'message' => 'SFTP Authentication failed.'];
            }

            $sftp = @ssh2_sftp($connection);
            if (! $sftp) {
                return ['success' => false, 'message' => 'Failed to initialize SFTP subsystem.'];
            }

            $remotePath = "ssh2.sftp://{$sftp}".$root.'/'.$remoteFilename;
            $src = fopen($localFilePath, 'r');
            $dst = fopen($remotePath, 'w');

            if (! $src || ! $dst) {
                return ['success' => false, 'message' => 'Failed opening SFTP stream.'];
            }

            stream_copy_to_stream($src, $dst);
            fclose($src);
            fclose($dst);

            return [
                'success' => true,
                'provider' => 'sftp',
                'message' => "Successfully uploaded {$remoteFilename} to SFTP {$host}.",
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => 'SFTP Upload Error: '.$e->getMessage()];
        }
    }
}
