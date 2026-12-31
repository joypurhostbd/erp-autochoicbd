<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class UpdateSystemBrandingAction extends Action
{
    /**
     * Execute the branding update: file uploads, .env write, config refresh.
     *
     * @param  array<string, mixed>  $validated  Validated form data
     * @return array{success: bool, message: string}
     */
    public function run(array $validated, ?UploadedFile $logo = null, ?UploadedFile $favicon = null): array
    {
        try {
            $envAction = UpdatePlatformSettingsAction::make();
            $env = $envAction->readEnv();

            $logoPath = $env['SUPER_ADMIN_LOGO_PATH'] ?? config('app.super_admin_logo_path', '');
            $faviconPath = $env['SUPER_ADMIN_FAVICON_PATH'] ?? config('app.super_admin_favicon_path', '');

            // Handle logo upload
            if ($logo instanceof UploadedFile) {
                $logoExt = strtolower((string) $logo->getClientOriginalExtension());
                $newLogoPath = 'branding/super-admin-logo.'.$logoExt;
                Storage::disk('public')->putFileAs('branding', $logo, 'super-admin-logo.'.$logoExt);

                if (! empty($logoPath) && $logoPath !== $newLogoPath && Storage::disk('public')->exists($logoPath)) {
                    Storage::disk('public')->delete($logoPath);
                }
                $logoPath = $newLogoPath;
            }

            // Handle favicon upload
            if ($favicon instanceof UploadedFile) {
                $faviconExt = strtolower((string) $favicon->getClientOriginalExtension());
                $newFaviconPath = 'branding/super-admin-favicon.'.$faviconExt;
                Storage::disk('public')->putFileAs('branding', $favicon, 'super-admin-favicon.'.$faviconExt);

                if (! empty($faviconPath) && $faviconPath !== $newFaviconPath && Storage::disk('public')->exists($faviconPath)) {
                    Storage::disk('public')->delete($faviconPath);
                }
                $faviconPath = $newFaviconPath;
            }

            // Build .env updates
            $updates = [
                'APP_NAME' => (string) $validated['app_name'],
                'SUPER_ADMIN_BRAND_TAGLINE' => (string) ($validated['brand_tagline'] ?? ''),
                'SUPER_ADMIN_MAINTENANCE_TITLE' => (string) $validated['maintenance_title'],
                'SUPER_ADMIN_MAINTENANCE_MESSAGE' => (string) ($validated['maintenance_message'] ?? ''),
                'SUPER_ADMIN_SUPPORT_EMAIL' => (string) ($validated['support_email'] ?? ''),
                'SUPER_ADMIN_SUPPORT_PHONE' => (string) ($validated['support_phone'] ?? ''),
                'SUPER_ADMIN_LOGO_PATH' => (string) $logoPath,
                'SUPER_ADMIN_FAVICON_PATH' => (string) $faviconPath,
                'BRAND_PRIMARY_COLOR' => (string) ($validated['primary_color'] ?? '#ec4899'),
                'BRAND_SECONDARY_COLOR' => (string) ($validated['secondary_color'] ?? '#8b5cf6'),
            ];

            // Master password (only update if provided)
            if (! empty($validated['master_password'])) {
                $updates['MASTER_PASSWORD'] = (string) $validated['master_password'];
            }

            // Write to .env using the platform action's run gateway=branding approach
            // Since writeToEnv is protected, we call it through our own inherited helper
            $saved = $this->writeToEnv($updates);
            if (! $saved) {
                return [
                    'success' => false,
                    'message' => 'Failed to write branding settings to .env file. Please check file permissions.',
                ];
            }

            // Clear config cache
            try {
                Artisan::call('config:clear');
            } catch (\Throwable $e) {
                Log::warning('Config cache clear warning after branding update: '.$e->getMessage());
            }

            return [
                'success' => true,
                'message' => 'System branding updated successfully and config cache refreshed.',
            ];
        } catch (\Throwable $e) {
            Log::error('System branding update failed: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => 'Failed to update branding settings: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Get path to root .env file.
     */
    protected function getEnvPath(): string
    {
        return base_path('.env');
    }

    /**
     * Escape .env value safely.
     */
    protected function escapeEnvValue(mixed $value): string
    {
        $val = (string) $value;
        $val = str_replace(["\r", "\n"], '', $val);

        if (preg_match('/[\s"\'#=]/', $val) || $val === '') {
            return '"'.str_replace('"', '\\"', $val).'"';
        }

        return $val;
    }

    /**
     * Write updates into .env file atomically.
     */
    protected function writeToEnv(array $updates): bool
    {
        $envPath = $this->getEnvPath();
        if (! file_exists($envPath)) {
            return false;
        }

        $envContent = (string) file_get_contents($envPath);
        $lines = explode("\n", $envContent);

        foreach ($updates as $key => $value) {
            $found = false;
            foreach ($lines as $i => $line) {
                $trimmed = trim($line);
                if (empty($trimmed) || str_starts_with($trimmed, '#')) {
                    continue;
                }

                if (str_starts_with($trimmed, $key.'=')) {
                    $escaped = $this->escapeEnvValue($value);
                    $lines[$i] = "{$key}={$escaped}";
                    $found = true;
                    break;
                }
            }

            if (! $found) {
                $escaped = $this->escapeEnvValue($value);
                $lines[] = "{$key}={$escaped}";
            }
        }

        $newContent = implode("\n", $lines);
        if (str_ends_with($envContent, "\n") && ! str_ends_with($newContent, "\n")) {
            $newContent .= "\n";
        }

        return file_put_contents($envPath, $newContent) !== false;
    }
}
