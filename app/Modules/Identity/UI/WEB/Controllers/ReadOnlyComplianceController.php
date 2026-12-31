<?php

declare(strict_types=1);

namespace App\Modules\Identity\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Settings\Models\Setting;
use App\Modules\Settings\Services\ManagerPinService;
use Illuminate\Http\Request;

class ReadOnlyComplianceController extends Controller
{
    public function __construct(
        protected ManagerPinService $managerPinService
    ) {}

    /**
     * Show the read-only compliance mode settings page.
     */
    public function index()
    {
        $enabled = (bool) Setting::getValue('read_only_compliance_mode', false);

        return view('settings.read-only-compliance', [
            'enabled' => $enabled,
            'hideLayoutAlerts' => true,
        ]);
    }

    /**
     * Toggle read-only compliance mode (requires Manager PIN).
     */
    public function toggle(Request $request)
    {
        $request->validate([
            'manager_pin' => 'required|string|min:4|max:8',
            'enable' => 'required|boolean',
        ]);

        if (! $this->managerPinService->verifyPin($request->input('manager_pin'))) {
            return redirect()->route('settings.read-only-compliance')
                ->with('error', 'Invalid Manager PIN.');
        }

        Setting::setValue(
            'read_only_compliance_mode',
            $request->boolean('enable') ? '1' : '0',
            'boolean',
            'compliance',
            'Read-only compliance mode: blocks all create/update/delete operations'
        );

        $message = $request->boolean('enable')
            ? 'Read-only compliance mode is now enabled. Modifications are blocked.'
            : 'Read-only compliance mode is now disabled. Modifications are allowed.';

        return redirect()->route('settings.read-only-compliance')
            ->with('success', $message);
    }
}
