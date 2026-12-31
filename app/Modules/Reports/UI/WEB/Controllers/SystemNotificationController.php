<?php

declare(strict_types=1);

namespace App\Modules\Reports\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SuperAdmin\Models\SupportRequest;
use App\Modules\SuperAdmin\Models\SystemNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;

class SystemNotificationController extends Controller
{
    public function index(): View
    {
        $notifications = new LengthAwarePaginator([], 0, 20);
        $supportRequests = collect();
        $supportEmail = (string) config('app.super_admin_support_email', '');
        $supportPhone = (string) config('app.super_admin_support_phone', '');

        if ($supportEmail === '') {
            $supportEmail = (string) config('mail.from.address', '');
        }

        if (Schema::hasTable('system_notifications')) {
            $notifications = SystemNotification::query()
                ->where(function ($query) {
                    $query->whereNull('expires_at')
                        ->orWhere('expires_at', '>=', now());
                })
                ->latest('id')
                ->paginate(20);
        }

        if (tenant() && Schema::connection('central')->hasTable('support_requests')) {
            $supportRequests = SupportRequest::query()
                ->where('tenant_id', (string) tenant('id'))
                ->latest('id')
                ->limit(10)
                ->get([
                    'id',
                    'subject',
                    'status',
                    'admin_reply',
                    'created_at',
                    'replied_at',
                ]);
        }

        return view('notifications.index', compact('notifications', 'supportRequests', 'supportEmail', 'supportPhone'));
    }

    public function open(SystemNotification $notification): RedirectResponse
    {
        if (! $notification->is_read) {
            $notification->forceFill([
                'is_read' => true,
                'read_at' => now(),
            ])->save();
        }

        $target = $notification->action_url ?: route('dashboard');

        return redirect($target);
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        if (Schema::hasTable('system_notifications')) {
            SystemNotification::query()
                ->where('is_read', false)
                ->where(function ($query) {
                    $query->whereNull('expires_at')
                        ->orWhere('expires_at', '>=', now());
                })
                ->update([
                    'is_read' => true,
                    'read_at' => now(),
                    'updated_at' => now(),
                ]);
        }

        return redirect()
            ->back()
            ->with('success', 'All notifications marked as read.');
    }
}
