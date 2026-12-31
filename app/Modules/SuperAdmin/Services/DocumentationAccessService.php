<?php

namespace App\Modules\SuperAdmin\Services;

use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DocumentationAccessService
{
    public function hasFullAccess(Request $request): bool
    {
        if ($request->session()->get('docs_authenticated') === true) {
            return true;
        }

        if (! $request->session()->get('docs_skip_super_admin_auto') && $this->isAuthenticatedSuperAdmin()) {
            $request->session()->put('docs_authenticated', true);
            $request->session()->put('docs_user_email', Auth::user()->email ?? 'Super Admin');
            $request->session()->put('docs_auth_via', 'super_admin_session');

            return true;
        }

        return false;
    }

    public function hasTenantAccess(Request $request): bool
    {
        if ($this->hasFullAccess($request)) {
            return true;
        }

        if ($request->session()->get('docs_tenant_authenticated') === true) {
            return true;
        }

        if (tenant() && Auth::check() && ! Auth::user()->isSuperAdmin()) {
            return true;
        }

        return false;
    }

    public function isTenantOnlyAccess(Request $request): bool
    {
        if ($this->hasFullAccess($request)) {
            return false;
        }

        return $request->session()->get('docs_tenant_authenticated') === true
            || (tenant() && Auth::check() && ! Auth::user()->isSuperAdmin());
    }

    public function grantFullAccess(Request $request, string $email, string $via): void
    {
        $request->session()->forget('docs_skip_super_admin_auto');
        $request->session()->put('docs_authenticated', true);
        $request->session()->put('docs_user_email', $email);
        $request->session()->put('docs_auth_via', $via);
    }

    public function grantTenantAccess(Request $request, string $email, string $tenantId): void
    {
        $request->session()->forget('docs_skip_tenant_auto');
        $request->session()->put('docs_tenant_authenticated', true);
        $request->session()->put('docs_user_email', $email);
        $request->session()->put('docs_tenant_id', $tenantId);
        $request->session()->put('docs_auth_via', 'tenant');
    }

    public function clearFullAccess(Request $request): void
    {
        $request->session()->forget([
            'docs_authenticated',
            'docs_auth_via',
        ]);
        $request->session()->put('docs_skip_super_admin_auto', true);

        if (! $request->session()->get('docs_tenant_authenticated')) {
            $request->session()->forget('docs_user_email');
        }
    }

    public function clearTenantAccess(Request $request): void
    {
        $request->session()->forget([
            'docs_tenant_authenticated',
            'docs_tenant_id',
        ]);
        $request->session()->put('docs_skip_tenant_auto', true);

        if (! $request->session()->get('docs_authenticated')) {
            $request->session()->forget(['docs_user_email', 'docs_auth_via']);
        }
    }

    public function resolveTenant(string $input): ?Tenant
    {
        $input = strtolower(trim($input));

        if ($input === '') {
            return null;
        }

        $tenant = Tenant::find($input);
        if ($tenant) {
            return $tenant;
        }

        $domainRecord = Domain::query()->where('domain', $input)->first();
        if ($domainRecord) {
            return Tenant::find($domainRecord->tenant_id);
        }

        $hostOnly = preg_replace('/:\d+$/', '', $input);
        if ($hostOnly !== $input) {
            $domainRecord = Domain::query()->where('domain', $hostOnly)->first();
            if ($domainRecord) {
                return Tenant::find($domainRecord->tenant_id);
            }
        }

        return null;
    }

    private function isAuthenticatedSuperAdmin(): bool
    {
        if (! Auth::check()) {
            return false;
        }

        $user = Auth::user();

        if (isset($user->is_super_admin) && $user->is_super_admin) {
            return true;
        }

        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return true;
        }

        return DB::connection('central')
            ->table('users')
            ->where('id', $user->id)
            ->where('is_super_admin', true)
            ->exists();
    }
}
