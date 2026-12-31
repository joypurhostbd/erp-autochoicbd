<?php

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SuperAdmin\Models\SupportRequest;
use App\Modules\SuperAdmin\Models\SystemNotification;
use App\Modules\SuperAdmin\Models\Tenant;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class SupportRequestController extends Controller
{
    public function index(): View
    {
        $supportRequests = SupportRequest::query()
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 WHEN status = 'replied' THEN 1 ELSE 2 END")
            ->latest('id')
            ->paginate(20);

        return view('super-admin.support-requests', compact('supportRequests'));
    }

    public function reply(Request $request, SupportRequest $supportRequest): RedirectResponse
    {
        $validated = $request->validate([
            'admin_reply' => ['required', 'string', 'max:5000'],
            'status' => ['nullable', 'in:replied,closed'],
        ]);

        $status = (string) ($validated['status'] ?? 'replied');
        $reply = (string) $validated['admin_reply'];

        $supportRequest->forceFill([
            'admin_reply' => $reply,
            'status' => $status,
            'replied_by' => Auth::id(),
            'replied_at' => now(),
        ])->save();

        $emailFailures = 0;
        if (filter_var((string) $supportRequest->requester_email, FILTER_VALIDATE_EMAIL)) {
            try {
                Mail::raw(
                    "Your support request has a reply from Super Admin.\n\n"
                    ."Subject: {$supportRequest->subject}\n\n"
                    ."Reply:\n{$reply}\n\n"
                    .'Status: '.strtoupper($status)."\n",
                    function ($mail) use ($supportRequest) {
                        $mail->to((string) $supportRequest->requester_email)
                            ->subject('Support Reply - '.config('app.name'));
                    }
                );
            } catch (\Throwable $e) {
                $emailFailures++;
                \Log::warning('Failed sending support reply email', [
                    'support_request_id' => $supportRequest->id,
                    'email' => $supportRequest->requester_email,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $inAppSent = false;
        try {
            $tenant = Tenant::query()->find((string) $supportRequest->tenant_id);
            if ($tenant) {
                $inAppSent = (bool) $tenant->run(function () use ($supportRequest, $reply, $status) {
                    if (! Schema::hasTable('system_notifications')) {
                        return false;
                    }

                    SystemNotification::query()->create([
                        'type' => 'support-reply',
                        'title' => 'Support reply from Super Admin',
                        'message' => "Subject: {$supportRequest->subject}\nReply: {$reply}\nStatus: ".strtoupper($status),
                        'action_url' => '/notifications',
                        'payload' => [
                            'source' => 'super-admin-support-reply',
                            'support_request_id' => $supportRequest->id,
                            'status' => $status,
                        ],
                        'is_read' => false,
                    ]);

                    return true;
                });
            }
        } catch (\Throwable $e) {
            \Log::warning('Failed creating support reply in-app notification', [
                'support_request_id' => $supportRequest->id,
                'tenant_id' => $supportRequest->tenant_id,
                'error' => $e->getMessage(),
            ]);
        }

        $message = 'Reply sent to tenant support request.';
        if ($emailFailures > 0) {
            $message .= ' Email delivery failed.';
        }
        if ($inAppSent) {
            $message .= ' Tenant notification box updated.';
        } else {
            $message .= ' Tenant notification box update failed.';
        }

        return redirect()
            ->route('super-admin.support-requests.index')
            ->with('success', $message);
    }
}
