<?php

namespace App\Ship\Middleware;

use App\Modules\SuperAdmin\Models\SuperAdminAuditLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Response;

class SuperAdminAuditMiddleware
{
    /**
     * Sensitive keys are masked before persistence.
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'master_password',
        'api_key',
        'api_secret',
        'app_secret',
        'secret',
        'token',
        'consumer_key',
        'consumer_secret',
        'webhook_secret',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $shouldLog = in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true);
        $statusCode = null;

        try {
            $response = $next($request);
            $statusCode = $response->getStatusCode();

            return $response;
        } finally {
            if ($shouldLog) {
                $this->writeAuditLog($request, $statusCode);
            }
        }
    }

    private function writeAuditLog(Request $request, ?int $statusCode): void
    {
        if (! Schema::connection('central')->hasTable('super_admin_audit_logs')) {
            return;
        }

        try {
            $route = $request->route();
            $routeName = $route?->getName();
            $action = $routeName
                ? str_replace(['super-admin.', '.'], ['', ' '], $routeName)
                : trim($request->method().' '.$request->path());

            SuperAdminAuditLog::query()->create([
                'super_admin_user_id' => Auth::id(),
                'action' => $action,
                'route_name' => $routeName,
                'method' => $request->method(),
                'url' => $request->fullUrl(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'request_payload' => $this->sanitizePayload($request->except(['_token', '_method'])),
                'status_code' => $statusCode,
            ]);
        } catch (\Throwable $e) {
            // Never block user flows if audit persistence fails.
            \Log::warning('Failed to write super-admin audit log', [
                'message' => $e->getMessage(),
            ]);
        }
    }

    private function sanitizePayload(array $payload): array
    {
        $sanitized = [];

        foreach ($payload as $key => $value) {
            if ($this->isSensitiveKey((string) $key)) {
                $sanitized[$key] = '***';

                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = $this->sanitizePayload($value);

                continue;
            }

            if ($value instanceof UploadedFile) {
                $sanitized[$key] = [
                    'uploaded_file' => $value->getClientOriginalName(),
                ];

                continue;
            }

            if (is_object($value)) {
                $sanitized[$key] = [
                    'object' => get_class($value),
                ];

                continue;
            }

            $sanitized[$key] = $value;
        }

        return $sanitized;
    }

    private function isSensitiveKey(string $key): bool
    {
        $key = strtolower($key);
        foreach (self::SENSITIVE_KEYS as $sensitiveKey) {
            if (str_contains($key, $sensitiveKey)) {
                return true;
            }
        }

        return false;
    }
}
