<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Actions;

use App\Modules\SuperAdmin\Contracts\SuperAdminRepositoryInterface;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Auth;

/**
 * End an active impersonation session.
 */
class EndImpersonationAction extends Action
{
    public function __construct(
        protected SuperAdminRepositoryInterface $superAdminRepository,
    ) {}

    public function run(string $token): array
    {
        $payload = $this->decryptToken($token);

        // Verify the token belongs to the current super-admin
        if (($payload['super_admin_id'] ?? null) !== Auth::id()) {
            abort(403, 'This impersonation token does not belong to you.');
        }

        // Write audit log for session end
        $this->superAdminRepository->recordAuditLog([
            'super_admin_user_id' => Auth::id(),
            'action' => 'impersonation.ended',
            'route_name' => request()?->route()?->getName(),
            'method' => 'POST',
            'url' => request()?->fullUrl(),
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'request_payload' => [
                'tenant_id' => $payload['tenant_id'] ?? null,
                'jti' => $payload['jti'] ?? null,
                'issued_at' => $payload['issued_at'] ?? null,
            ],
            'status_code' => 200,
        ]);

        return [
            'success' => true,
            'tenant_id' => $payload['tenant_id'] ?? null,
            'ended_at' => now()->toIso8601String(),
        ];
    }

    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
        ];
    }

    public function htmlResponse($data = null)
    {
        return redirect()
            ->route('superadmin.dashboard')
            ->with('success', 'Impersonation session ended.');
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json(['message' => 'Impersonation session ended.', 'data' => $data], $status);
    }

    private function decryptToken(string $token): array
    {
        try {
            $payload = decrypt($token);

            if (! is_array($payload) || ($payload['type'] ?? null) !== 'impersonation') {
                abort(422, 'Invalid impersonation token.');
            }

            if (($payload['expires_at'] ?? 0) < now()->timestamp) {
                abort(410, 'Impersonation session has expired.');
            }

            return $payload;
        } catch (\Throwable $e) {
            abort(422, 'Invalid or tampered impersonation token.');
        }
    }
}
