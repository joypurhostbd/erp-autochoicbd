<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Models\User;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class GetSystemBrandingAction extends Action
{
    /**
     * Retrieve all branding data from .env and current Super Admin user.
     *
     * @return array{branding: array, currentUser: ?User, logoExists: bool, faviconExists: bool}
     */
    public function run(): array
    {
        $envAction = UpdatePlatformSettingsAction::make();
        $env = $envAction->readEnv();

        $logoPath = $env['SUPER_ADMIN_LOGO_PATH'] ?? config('app.super_admin_logo_path', '');
        $faviconPath = $env['SUPER_ADMIN_FAVICON_PATH'] ?? config('app.super_admin_favicon_path', '');

        $branding = [
            'app_name' => $env['APP_NAME'] ?? config('app.name', 'Laravel'),
            'brand_tagline' => $env['SUPER_ADMIN_BRAND_TAGLINE'] ?? config('app.brand_tagline', ''),
            'maintenance_title' => $env['SUPER_ADMIN_MAINTENANCE_TITLE'] ?? config('app.maintenance_title', "We'll Be Back Shortly"),
            'maintenance_message' => $env['SUPER_ADMIN_MAINTENANCE_MESSAGE'] ?? '',
            'support_email' => $env['SUPER_ADMIN_SUPPORT_EMAIL'] ?? config('app.super_admin_support_email', ''),
            'support_phone' => $env['SUPER_ADMIN_SUPPORT_PHONE'] ?? config('app.super_admin_support_phone', ''),
            'logo_path' => $logoPath,
            'favicon_path' => $faviconPath,
            'primary_color' => $env['BRAND_PRIMARY_COLOR'] ?? '#ec4899',
            'secondary_color' => $env['BRAND_SECONDARY_COLOR'] ?? '#8b5cf6',
        ];

        $logoExists = ! empty($logoPath) && Storage::disk('public')->exists($logoPath);
        $faviconExists = ! empty($faviconPath) && Storage::disk('public')->exists($faviconPath);

        $currentUser = $this->getCurrentSuperAdminUser();

        return compact('branding', 'currentUser', 'logoExists', 'faviconExists');
    }

    /**
     * Resolve the current authenticated Super Admin user from central DB.
     */
    private function getCurrentSuperAdminUser(): ?User
    {
        $authId = Auth::id();
        if (! $authId) {
            return null;
        }

        return User::on('central')->find($authId);
    }
}
