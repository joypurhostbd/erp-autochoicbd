<?php

declare(strict_types=1);

namespace App\Modules\Hr\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Hr\Contracts\CommissionSettingsServiceInterface;
use App\Modules\Hr\Requests\UpdateCommissionSettingsRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommissionSettingsController extends Controller
{
    public function __construct(
        protected CommissionSettingsServiceInterface $commissionSettingsService,
    ) {}

    /**
     * Show the Employee Commission settings page (Marketing module).
     */
    public function index(): View
    {
        $data = $this->commissionSettingsService->getSettingsForView();

        return view('marketing.commission-settings.index', [
            'settings' => $data['settings'],
            'selectedProducts' => $data['selectedProducts'],
            'categories' => $data['categories'] ?? collect(),
            'customerGroups' => $data['customerGroups'] ?? ['retail', 'wholesale', 'vip'],
            'hideLayoutAlerts' => true,
        ]);
    }

    /**
     * Search products for fixed commission autocompletion.
     */
    public function searchProducts(Request $request): JsonResponse
    {
        $query = (string) $request->query('q', '');
        $results = $this->commissionSettingsService->searchProducts($query, 20);

        return response()->json([
            'data' => $results,
        ]);
    }

    /**
     * Update commission settings.
     */
    public function update(UpdateCommissionSettingsRequest $request): RedirectResponse
    {
        $dto = $request->toDto();
        $this->commissionSettingsService->updateSettings($dto);

        return redirect()
            ->route('marketing.commission-settings.index')
            ->with('success', 'Commission settings saved successfully.');
    }
}
