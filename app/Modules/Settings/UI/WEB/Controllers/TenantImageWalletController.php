<?php

declare(strict_types=1);

namespace App\Modules\Settings\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Ship\Services\CentralPlatform\Contracts\CentralPlatformClientInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TenantImageWalletController extends Controller
{
    /**
     * Display the in-store Image & AI Wallet, available packages, and credit history.
     */
    public function index(CentralPlatformClientInterface $centralClient): View
    {
        $data = $centralClient->getImageWalletDetails();

        return view('settings.image-wallet.index', $data);
    }

    /**
     * Recharge Image & AI Wallet with a selected Package.
     */
    public function recharge(Request $request, CentralPlatformClientInterface $centralClient): RedirectResponse
    {
        $request->validate([
            'package_id' => 'required|integer',
            'payment_method' => 'nullable|string|in:bkash,piprapay,uddoktapay,manual',
        ]);

        $packageId = (int) $request->input('package_id');
        $paymentMethod = (string) $request->input('payment_method', 'bkash');

        $result = $centralClient->rechargeImageWallet($packageId, $paymentMethod);

        if (! empty($result['success']) && ! empty($result['payment_url'])) {
            return redirect()->away($result['payment_url']);
        }

        if ($result['success'] ?? false) {
            $msg = $result['message'] ?? 'Successfully recharged image credits!';

            return redirect()->route('settings.image-wallet.index')->with('success', $msg);
        }

        return redirect()->route('settings.image-wallet.index')
            ->with('error', $result['message'] ?? 'Failed to initiate recharge checkout.');
    }
}
