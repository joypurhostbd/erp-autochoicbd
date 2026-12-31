<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\UI\API\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SuperAdmin\Models\SupportRequest;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class CentralSupportApiController extends Controller
{
    /**
     * Submit a support ticket from dedicated tenant to central helpdesk.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
            'requester_name' => ['nullable', 'string', 'max:255'],
            'requester_email' => ['nullable', 'email', 'max:255'],
        ]);

        /** @var Tenant $tenant */
        $tenant = $request->attributes->get('central_tenant');

        if (! Schema::connection('central')->hasTable('support_requests')) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Central support desk is currently unavailable. Please contact administration directly.',
            ], 503);
        }

        $ticket = SupportRequest::on('central')->create([
            'tenant_id' => (string) $tenant->id,
            'tenant_name' => (string) $tenant->id,
            'tenant_contact_email' => (string) ($tenant->contact_email ?? ''),
            'tenant_contact_phone' => (string) ($tenant->contact_phone ?? ''),
            'requester_name' => (string) ($validated['requester_name'] ?? $tenant->admin_name ?? ''),
            'requester_email' => (string) ($validated['requester_email'] ?? $tenant->admin_email ?? ''),
            'subject' => (string) $validated['subject'],
            'message' => (string) $validated['message'],
            'status' => 'open',
        ]);

        return new JsonResponse([
            'success' => true,
            'ticket_id' => $ticket->id,
            'message' => 'Support request submitted to Central Platform successfully.',
        ]);
    }
}
