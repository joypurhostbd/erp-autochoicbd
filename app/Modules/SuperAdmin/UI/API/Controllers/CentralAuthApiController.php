<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\UI\API\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CentralAuthApiController extends Controller
{
    /**
     * Verify Super Admin credentials and platform privileges for remote impersonation.
     */
    public function verifySuperAdmin(Request $request): JsonResponse
    {
        $request->validate([
            'super_admin_id' => 'required|integer',
        ]);

        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('central_tenant');
        $superAdminId = (int) $request->input('super_admin_id');

        $superAdmin = DB::connection('central')
            ->table('users')
            ->where('id', $superAdminId)
            ->where('is_super_admin', true)
            ->first();

        if (! $superAdmin) {
            return new JsonResponse([
                'valid' => false,
                'message' => 'Super admin user not found or does not have super admin privileges.',
            ], 403);
        }

        return new JsonResponse([
            'valid' => true,
            'super_admin' => [
                'id' => $superAdmin->id,
                'name' => $superAdmin->name,
                'email' => $superAdmin->email,
            ],
            'message' => 'Super admin privileges verified successfully.',
        ]);
    }

    /**
     * Verify Partner Support session token and authorization for remote support login.
     */
    public function verifyPartnerSupport(Request $request): JsonResponse
    {
        $request->validate([
            'session_id' => 'required|string',
            'partner_id' => 'required|integer',
        ]);

        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('central_tenant');
        $sessionId = (string) $request->input('session_id');
        $partnerId = (int) $request->input('partner_id');

        if (! Schema::connection('central')->hasTable('partner_support_sessions')) {
            return new JsonResponse([
                'valid' => false,
                'message' => 'Partner support subsystem is not configured on central.',
            ], 404);
        }

        $session = DB::connection('central')
            ->table('partner_support_sessions')
            ->where('session_token_id', $sessionId)
            ->where('partner_id', $partnerId)
            ->where('tenant_id', $tenant->id)
            ->where('status', 'active')
            ->whereNull('revoked_at')
            ->first();

        if (! $session) {
            return new JsonResponse([
                'valid' => false,
                'message' => 'Support session is invalid, expired, or has been revoked.',
            ], 403);
        }

        return new JsonResponse([
            'valid' => true,
            'session' => [
                'id' => $session->id,
                'partner_id' => $session->partner_id,
                'status' => $session->status,
            ],
            'message' => 'Partner support session verified successfully.',
        ]);
    }
}
