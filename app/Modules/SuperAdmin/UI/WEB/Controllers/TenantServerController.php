<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SuperAdmin\Actions\Git\DeployTenantDedicatedServerAction;
use App\Modules\SuperAdmin\Actions\LookupServerCredentialsAction;
use App\Modules\SuperAdmin\Actions\TestTenantServerConnectionAction;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Modules\SuperAdmin\Requests\GenerateSshBootstrapCommandRequest;
use App\Modules\SuperAdmin\Requests\LookupServerCredentialsRequest;
use App\Modules\SuperAdmin\Requests\TestTenantServerRequest;
use App\Modules\SuperAdmin\Services\SshKeyManagerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TenantServerController extends Controller
{
    /**
     * Generate a one-line remote VPS bootstrap command and load private key for the Super Admin.
     */
    public function generateSshBootstrapCommand(
        GenerateSshBootstrapCommandRequest $request,
        SshKeyManagerService $sshKeyService
    ): JsonResponse {
        $this->authorize('create', Tenant::class);

        $username = (string) ($request->input('ssh_username') ?: 'root');
        $keyType = (string) ($request->input('key_type') ?: 'ed25519');

        $result = $sshKeyService->generateBootstrapCommand($username, $keyType);

        return response()->json($result);
    }

    /**
     * Look up previously used SSH credentials for matching host and username.
     */
    public function lookupServerCredentials(
        LookupServerCredentialsRequest $request,
        LookupServerCredentialsAction $action
    ): JsonResponse {
        $this->authorize('create', Tenant::class);

        $result = $action->run($request->validated());

        return response()->json($result);
    }

    /**
     * Test dedicated server and SSH connection credentials via AJAX.
     */
    public function testServerConnection(
        TestTenantServerRequest $request,
        TestTenantServerConnectionAction $action
    ): JsonResponse {
        $this->authorize('create', Tenant::class);

        $result = $action->run($request->validated());

        return response()->json($result, ($result['success'] ?? false) ? 200 : 422);
    }

    /**
     * Fetch the server provisioning status and diagnostic log of a tenant.
     */
    public function provisionStatus(string $tenantId): JsonResponse
    {
        $this->authorize('viewAny', Tenant::class);

        $tenant = Tenant::on('central')->findOrFail($tenantId);

        return response()->json([
            'tenant_id' => $tenant->id,
            'use_dedicated_server' => (bool) $tenant->use_dedicated_server,
            'server_deployment_mode' => $tenant->server_deployment_mode,
            'server_status' => $tenant->server_status ?? 'pending',
            'server_provisioned_at' => $tenant->server_provisioned_at?->toIso8601String(),
            'server_error_log' => $tenant->server_error_log,
        ]);
    }

    /**
     * Trigger deployment, update, or provisioning on a dedicated server tenant via AJAX.
     */
    public function deploy(
        Request|string $requestOrTenantId,
        string|DeployTenantDedicatedServerAction $tenantIdOrAction = '',
        ?DeployTenantDedicatedServerAction $action = null
    ): JsonResponse {
        // Normalize flexible parameter resolution
        if ($requestOrTenantId instanceof Request) {
            $request = $requestOrTenantId;
            $tenantId = (string) $tenantIdOrAction;
            $actionInstance = $action ?? app(DeployTenantDedicatedServerAction::class);
        } else {
            $tenantId = (string) $requestOrTenantId;
            $actionInstance = $tenantIdOrAction instanceof DeployTenantDedicatedServerAction
                ? $tenantIdOrAction
                : ($action ?? app(DeployTenantDedicatedServerAction::class));
            $request = request();
        }

        $tenant = Tenant::on('central')->findOrFail($tenantId);

        $this->authorize('update', $tenant);

        if (! $tenant->use_dedicated_server) {
            return response()->json([
                'success' => false,
                'message' => "Tenant '{$tenant->id}' is not configured with a dedicated server.",
            ], 422);
        }

        // Lift web execution timeouts for deployment operations
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }
        if (function_exists('ignore_user_abort')) {
            @ignore_user_abort(true);
        }

        $actionType = (string) ($request->input('action_type') ?: 'auto');

        try {
            $result = $actionInstance->run($tenantId, $actionType);

            return response()->json($result, 200);
        } catch (\Throwable $e) {
            Log::error("TenantServerController::deploy failed for tenant [{$tenantId}]: ".$e->getMessage(), [
                'tenant_id' => $tenantId,
                'action_type' => $actionType,
                'exception' => $e,
            ]);

            return response()->json([
                'success' => false,
                'output' => ">> [FATAL EXCEPTION] Execution halted:\n".$e->getMessage()."\n\nTrace:\n".$e->getTraceAsString(),
                'message' => 'Deployment/Update failed: '.$e->getMessage(),
            ], 200);
        }
    }
}
