<?php

declare(strict_types=1);

namespace App\Modules\Settings\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SuperAdmin\Services\CentralPaymentGatewayService;
use App\Ship\Services\CentralPlatform\Contracts\CentralPlatformClientInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TenantSmsWalletController extends Controller
{
    /**
     * Display the in-store SMS Wallet, available packages, and credit transactions.
     */
    public function index(CentralPlatformClientInterface $centralClient): View
    {
        $data = $centralClient->getSmsWalletDetails();

        return view('settings.sms-wallet.index', $data);
    }

    /**
     * Recharge SMS Wallet by creating a pending invoice and redirecting to payment checkout.
     */
    public function recharge(
        Request $request,
        CentralPlatformClientInterface|CentralPaymentGatewayService $centralClient,
        ?CentralPlatformClientInterface $platformClient = null
    ): RedirectResponse {
        $client = $centralClient instanceof CentralPlatformClientInterface
            ? $centralClient
            : ($platformClient ?? app(CentralPlatformClientInterface::class));

        $request->validate([
            'package_id' => 'nullable|integer',
            'custom_amount' => 'nullable|numeric|min:10|max:100000',
            'payment_method' => 'nullable|string',
        ]);

        $packageId = $request->filled('package_id') ? (int) $request->input('package_id') : null;
        $customAmount = $request->filled('custom_amount') ? (float) $request->input('custom_amount') : null;
        $paymentMethod = $request->filled('payment_method') ? (string) $request->input('payment_method') : null;

        $result = $client->rechargeSmsWallet(
            packageId: $packageId,
            customAmount: $customAmount,
            paymentMethod: $paymentMethod
        );

        if (! empty($result['success']) && ! empty($result['payment_url'])) {
            return redirect()->away($result['payment_url']);
        }

        return redirect()->route('settings.sms-wallet.index')
            ->with('error', $result['message'] ?? 'Failed to initiate recharge checkout.');
    }

    /**
     * Purchase elastic resource addons (Users, Warehouses, Orders).
     */
    public function purchaseAddon(Request $request, CentralPlatformClientInterface $centralClient): RedirectResponse
    {
        $request->validate([
            'addon_type' => 'required|string|in:users,warehouses,orders',
            'quantity' => 'required|integer|min:1|max:100',
        ]);

        $addonType = (string) $request->input('addon_type');
        $quantity = (int) $request->input('quantity');

        $result = $centralClient->purchaseResourceAddon($addonType, $quantity);

        if (! empty($result['success'])) {
            return redirect()->route('settings.subscription.index')
                ->with('success', $result['message'] ?? "Resource capacity for {$addonType} increased successfully!");
        }

        return redirect()->route('settings.subscription.index')
            ->with('error', $result['message'] ?? 'Failed to purchase resource add-on.');
    }
}
