<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Ship\Services\CentralPlatform\Contracts\CentralPlatformClientInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TenantSupportController extends Controller
{
    public function store(Request $request, CentralPlatformClientInterface $centralClient): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $user = Auth::user();

        $result = $centralClient->submitSupportRequest([
            'subject' => (string) $validated['subject'],
            'message' => (string) $validated['message'],
            'requester_name' => (string) ($user?->name ?? ''),
            'requester_email' => (string) ($user?->email ?? ''),
        ]);

        if (! empty($result['success'])) {
            return redirect()
                ->route('notifications.index')
                ->with('success', 'Support request sent. Super admin will reply soon.');
        }

        return redirect()
            ->route('notifications.index')
            ->with('error', $result['message'] ?? 'Failed to send support request.');
    }
}
