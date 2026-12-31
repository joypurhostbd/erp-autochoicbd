<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Services\CustomerService;
use App\Modules\Settings\Models\Setting;
use App\Ship\Abstracts\Actions\Action;

class GetLoyaltyHistoryAction extends Action
{
    public function run(Customer|int|string $customer, int $perPage = 25): array
    {
        $customerModel = $customer instanceof Customer ? $customer : Customer::findOrFail($customer);

        $loyaltyHistory = $customerModel->salesOrders()
            ->where(function ($q) {
                $q->where('loyalty_points_earned', '>', 0)
                    ->orWhere('loyalty_points_used', '>', 0);
            })
            ->orderBy('order_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate($perPage);

        $actualTotalOrders = (int) $customerModel->salesOrders()->where('status', 'completed')->count();
        $actualTotalSpent = (float) ($customerModel->salesOrders()->where('status', 'completed')->sum('total_amount') ?? 0);
        $pointsEarned = (float) ($customerModel->salesOrders()->where('status', 'completed')->where('is_loyalty_eligible', true)->sum('loyalty_points_earned') ?? 0);
        $pointsUsed = (float) ($customerModel->salesOrders()->where('status', 'completed')->sum('loyalty_points_used') ?? 0);
        $actualLoyaltyPoints = max(0, $pointsEarned - $pointsUsed);

        $levels = ['bronze' => 0, 'silver' => 5000, 'gold' => 20000, 'platinum' => 50000];
        $calculatedLevel = 'bronze';
        foreach ($levels as $level => $threshold) {
            if ($actualTotalSpent >= $threshold) {
                $calculatedLevel = $level;
            }
        }

        $customerService = app(CustomerService::class);
        $loyaltyPointsEarnRate = $customerService->getPointsEarnRate();
        $loyaltyPointsRedeemRate = $customerService->getPointsRedeemRate();
        $storeCurrency = Setting::getValue('currency', 'BDT');

        return [
            'customer' => $customerModel,
            'loyaltyHistory' => $loyaltyHistory,
            'actualTotalOrders' => $actualTotalOrders,
            'actualTotalSpent' => $actualTotalSpent,
            'actualLoyaltyPoints' => $actualLoyaltyPoints,
            'calculatedLevel' => $calculatedLevel,
            'loyaltyPointsEarnRate' => $loyaltyPointsEarnRate,
            'loyaltyPointsRedeemRate' => $loyaltyPointsRedeemRate,
            'storeCurrency' => $storeCurrency,
        ];
    }

    public function htmlResponse($result = null)
    {
        return view('customers.loyalty-history', $result);
    }

    public function jsonResponse($result = null, $status = 200)
    {
        return response()->json($result);
    }
}
