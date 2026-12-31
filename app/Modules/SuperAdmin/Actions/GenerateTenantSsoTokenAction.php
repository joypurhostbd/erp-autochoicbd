<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class GenerateTenantSsoTokenAction extends Action
{
    /**
     * Generate a secure, short-lived SSO launch URL into a specific tenant workspace.
     */
    public function run(User $user, Tenant $tenant): string
    {
        $isSuperAdmin = method_exists($user, 'isSuperAdmin') ? $user->isSuperAdmin() : (bool) ($user->is_super_admin ?? false);
        $isOwner = $tenant->isOwnedBy($user);

        if (! $isSuperAdmin && ! $isOwner) {
            throw new AccessDeniedHttpException('Unauthorized. You do not own this tenant store.');
        }

        // Get primary domain
        $primaryDomain = $tenant->domains()->first()?->domain;
        if (empty($primaryDomain)) {
            $centralDomain = config('app.central_domain', 'localhost');
            $primaryDomain = $tenant->id.'.'.$centralDomain;
        }

        // Generate encrypted ephemeral payload (valid for 2 minutes)
        $payload = [
            'sso_user_id' => $user->id,
            'sso_email' => $user->email,
            'sso_name' => $user->name,
            'tenant_id' => $tenant->id,
            'expires_at' => now()->addMinutes(2)->timestamp,
            'nonce' => Str::random(32),
        ];

        $token = Crypt::encrypt($payload);

        $protocol = request()->isSecure() ? 'https://' : 'http://';
        $port = request()->getPort();
        $portSuffix = ($port && ! in_array($port, [80, 443])) ? (':'.$port) : '';

        // If domain already includes port, remove duplicate
        $cleanDomain = preg_replace('/:\d+$/', '', (string) $primaryDomain);

        return "{$protocol}{$cleanDomain}{$portSuffix}/login?sso_token=".urlencode($token);
    }
}
