<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Contracts\SuperAdminRepositoryInterface;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Initiate a time-limited, audited tenant impersonation session.
 */
class ImpersonateTenantAction extends Action
{
    public const DEFAULT_DURATION_MINUTES = 30;

    public function __construct(
        protected SuperAdminRepositoryInterface $superAdminRepository,
    ) {}

    /**
     * @param  Tenant  $tenant  Route-bound tenant model.
     */
    public function run(Tenant $tenant): array
    {
        $durationMinutes = (int) config('superadmin.impersonation_duration_minutes', self::DEFAULT_DURATION_MINUTES);

        // Build the impersonation token payload
        $token = encrypt([
            'type' => 'impersonation',
            'super_admin_id' => Auth::id(),
            'tenant_id' => $tenant->id,
            'issued_at' => now()->timestamp,
            'expires_at' => now()->addMinutes($durationMinutes)->timestamp,
            'jti' => Str::uuid()->toString(),  // unique token ID for revocation
        ]);

        // Write audit log
        $this->superAdminRepository->recordAuditLog([
            'super_admin_user_id' => Auth::id(),
            'action' => 'impersonation.started',
            'route_name' => request()?->route()?->getName(),
            'method' => 'POST',
            'url' => request()?->fullUrl(),
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'request_payload' => [
                'tenant_id' => $tenant->id,
                'tenant_org' => $tenant->organization ?? null,
                'duration_minutes' => $durationMinutes,
                'expires_at' => now()->addMinutes($durationMinutes)->toIso8601String(),
            ],
            'status_code' => 200,
        ]);

        return [
            'token' => $token,
            'tenant_id' => $tenant->id,
            'expires_at' => now()->addMinutes($durationMinutes)->toIso8601String(),
            'duration_min' => $durationMinutes,
        ];
    }

    public function rules(): array
    {
        return [];
    }

    public function htmlResponse($data = null)
    {
        $tenantId = $data['tenant_id'] ?? null;
        $tenant = $tenantId ? $this->superAdminRepository->findTenantById($tenantId) : null;
        $domain = $tenant?->domains?->first()?->domain;

        if (! $domain) {
            return back()->with('error', 'Tenant has no domain configured.');
        }

        $protocol = request()->getScheme();
        $port = request()->getPort();
        $portStr = ($port && $port != 80 && $port != 443) ? ':'.$port : '';
        $url = $protocol.'://'.$domain.$portStr.'/impersonate?token='.urlencode($data['token']);

        return redirect($url)->with('success', "Impersonation active for {$data['duration_min']} minutes.");
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json([
            'message' => 'Impersonation token issued.',
            'data' => $data,
        ], $status);
    }
}
