<?php

declare(strict_types=1);

namespace App\Modules\Identity\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Settings\Actions\GetManagerPinSettingsAction;
use App\Modules\Settings\Actions\ListManagerPinOverridesAction;
use App\Modules\Settings\Actions\UpdateManagerPinSettingsAction;
use App\Modules\Settings\Dtos\ManagerPinSettingsDto;
use App\Modules\Settings\Requests\UpdateManagerPinSettingsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ManagerPinController extends Controller
{
    public function __construct(
        protected GetManagerPinSettingsAction $getSettingsAction,
        protected UpdateManagerPinSettingsAction $updateSettingsAction,
        protected ListManagerPinOverridesAction $listOverridesAction
    ) {}

    /**
     * Show PIN settings view.
     */
    public function settings(): View
    {
        $settings = $this->getSettingsAction->run();

        return view('settings.manager-pin', [
            'restrictedActions' => $settings['restricted_actions'],
            'actionLabels' => $settings['action_labels'],
            'lockTimeout' => $settings['lock_timeout'],
        ]);
    }

    /**
     * Update PIN settings.
     */
    public function updateSettings(UpdateManagerPinSettingsRequest $request): RedirectResponse
    {
        $dto = ManagerPinSettingsDto::fromRequest($request);

        $this->updateSettingsAction->run($dto);

        return redirect()
            ->route('settings.manager-pin')
            ->with('success', 'Manager PIN settings updated successfully!');
    }

    /**
     * View PIN override logs.
     */
    public function logs(Request $request): View
    {
        $filters = $request->only(['action_type', 'user_id', 'date_from', 'date_to']);
        $data = $this->listOverridesAction->run($filters, 20);

        return view('settings.manager-pin-logs', [
            'overrides' => $data['overrides'],
            'actionTypes' => $data['action_types'],
        ]);
    }
}
