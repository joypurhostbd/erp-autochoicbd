<?php

declare(strict_types=1);

namespace App\Modules\Identity\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Reports\Models\AuditLog;
use App\Modules\Settings\Models\Setting;
use Illuminate\Http\Request;

class LoginSecurityController extends Controller
{
    /**
     * Show login notifications and failed attempt logs.
     */
    public function index(Request $request)
    {
        $loginNotifyEnabled = Setting::getValue('login_notify_email', false);

        $query = AuditLog::with('user')
            ->whereIn('action', [AuditLog::ACTION_LOGIN, AuditLog::ACTION_LOGIN_FAILED])
            ->orderBy('created_at', 'desc');

        $query->when($request->action, fn ($q, $a) => $q->where('action', $a));
        $query->when($request->date_from, fn ($q, $d) => $q->whereDate('created_at', '>=', $d));
        $query->when($request->date_to, fn ($q, $d) => $q->whereDate('created_at', '<=', $d));

        $logs = $query->paginate(30);

        return view('settings.login-security', compact('logs', 'loginNotifyEnabled') + ['hideLayoutAlerts' => true]);
    }

    /**
     * Toggle login notification email.
     */
    public function toggleNotify(Request $request)
    {
        $request->validate(['enabled' => 'required|boolean']);

        Setting::setValue(
            'login_notify_email',
            $request->boolean('enabled'),
            'boolean',
            'security',
            'Email on new login'
        );

        return redirect()->route('settings.login-security')
            ->with('success', $request->boolean('enabled')
                ? 'You will receive an email when someone logs in.'
                : 'Login notifications have been disabled.');
    }
}
