<?php

namespace App\Modules\Sales\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Crm\Models\Customer;
use App\Modules\Settings\Models\Setting;
use App\Services\QuerySearchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class LoyaltyPointsController extends Controller
{
    /**
     * Show overview of all customers with loyalty points.
     */
    public function overview(Request $request)
    {
        $query = Customer::query()->where('loyalty_points', '>', 0)
            ->when($request->search, fn ($q, $search) => app(QuerySearchService::class)->applyCustomerSearch($q, $search))
            ->when($request->loyalty_level, fn ($q, $level) => $q->where('loyalty_level', $level))
            ->orderBy('loyalty_points', 'desc');

        $customersWithPoints = $query->paginate(20);

        // Summary statistics
        $totalPoints = Customer::query()->sum('loyalty_points');
        $customerCount = Customer::query()->where('loyalty_points', '>', 0)->count();
        $averagePoints = $customerCount > 0 ? $totalPoints / $customerCount : 0;

        // Count by loyalty level
        $loyaltyLevels = [
            'bronze' => Customer::query()->where('loyalty_level', 'bronze')->where('loyalty_points', '>', 0)->count(),
            'silver' => Customer::query()->where('loyalty_level', 'silver')->where('loyalty_points', '>', 0)->count(),
            'gold' => Customer::query()->where('loyalty_level', 'gold')->where('loyalty_points', '>', 0)->count(),
            'platinum' => Customer::query()->where('loyalty_level', 'platinum')->where('loyalty_points', '>', 0)->count(),
        ];

        // Default loyalty configuration: 0 (disabled) until tenant explicitly configures
        $loyaltyPointsEarnRate = (float) Setting::getValue('loyalty_points_earn_rate', 0.0);
        $loyaltyPointsRedeemRate = (float) Setting::getValue('loyalty_points_redeem_rate', 0.0);

        return view('loyalty-points.overview', compact(
            'customersWithPoints',
            'totalPoints',
            'customerCount',
            'averagePoints',
            'loyaltyLevels',
            'loyaltyPointsEarnRate',
            'loyaltyPointsRedeemRate'
        ));
    }

    /**
     * Manually adjust loyalty points for a customer.
     */
    public function adjust(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'action' => 'required|in:add,deduct,set',
            'points' => 'required|numeric|min:0.01',
            'reason' => 'nullable|string|max:500',
        ]);

        $currentPoints = (float) $customer->loyalty_points;
        $points = (float) $validated['points'];
        $action = (string) $validated['action'];

        if ($action === 'deduct' && $points > $currentPoints) {
            return redirect()
                ->route('loyalty-points.overview')
                ->withErrors(['error' => 'Cannot deduct more points than available.']);
        }

        $newPoints = match ($action) {
            'add' => $currentPoints + $points,
            'deduct' => $currentPoints - $points,
            default => $points,
        };

        $customer->loyalty_points = max(0, $newPoints);
        $customer->save();

        Log::info('Loyalty points adjusted manually', [
            'tenant_id' => tenant('id'),
            'customer_id' => $customer->id,
            'action' => $action,
            'points' => $points,
            'before' => $currentPoints,
            'after' => (float) $customer->loyalty_points,
            'reason' => $validated['reason'] ?? null,
            'performed_by' => auth()->id(),
        ]);

        return redirect()
            ->route('loyalty-points.overview')
            ->with('success', 'Loyalty points updated successfully.');
    }

    /**
     * Update loyalty earn/redeem configuration for this tenant.
     */
    public function updateConfig(Request $request)
    {
        $validated = $request->validate([
            'loyalty_points_earn_rate' => 'required|numeric|min:0|max:1000',
            'loyalty_points_redeem_rate' => 'required|numeric|min:0|max:100000',
        ]);

        Setting::setValue(
            'loyalty_points_earn_rate',
            (string) $validated['loyalty_points_earn_rate'],
            'float',
            'loyalty',
            'Loyalty points earned per 100 BDT spent'
        );

        Setting::setValue(
            'loyalty_points_redeem_rate',
            (string) $validated['loyalty_points_redeem_rate'],
            'float',
            'loyalty',
            'BDT value for each loyalty point redeemed'
        );

        return redirect()
            ->route('loyalty-points.overview')
            ->with('success', 'Loyalty point rules updated successfully.');
    }
}
