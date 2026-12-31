<?php

declare(strict_types=1);

namespace App\Modules\Settings\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Models\Invoice;
use App\Ship\Services\CentralPlatform\Contracts\CentralPlatformClientInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TenantSubscriptionController extends Controller
{
    /**
     * Show in-store subscription overview and usage meters.
     */
    public function index(CentralPlatformClientInterface $centralClient): View
    {
        $data = $centralClient->getSubscriptionDetails();

        return view('settings.subscription.index', $data);
    }

    /**
     * Show package comparison and upgrade options.
     */
    public function upgrade(CentralPlatformClientInterface $centralClient): View
    {
        $data = $centralClient->getSubscriptionDetails();

        return view('settings.subscription.upgrade', $data);
    }

    /**
     * Change tenant subscription package or proceed to payment.
     */
    public function changePlan(Request $request, CentralPlatformClientInterface $centralClient): RedirectResponse
    {
        $request->validate([
            'plan' => 'required|string',
            'billing_period' => 'nullable|string|in:monthly,yearly',
        ]);

        $result = $centralClient->changePlan(
            planSlug: (string) $request->input('plan'),
            billingPeriod: (string) $request->input('billing_period', 'monthly')
        );

        if (! empty($result['is_redirect']) && ! empty($result['payment_url'])) {
            return redirect()->away($result['payment_url']);
        }

        if (! empty($result['success'])) {
            return redirect()->route('settings.subscription.index')->with('success', $result['message']);
        }

        return redirect()->route('settings.subscription.index')
            ->with('error', $result['message'] ?? 'Failed to update subscription plan.');
    }

    /**
     * Redirect to central invoice payment gateway.
     */
    public function payInvoice(int $id, CentralPlatformClientInterface $centralClient): RedirectResponse
    {
        $paymentUrl = $centralClient->getInvoicePaymentUrl($id);

        return redirect()->away($paymentUrl);
    }

    /**
     * Show official printable tax invoice / payment receipt.
     */
    public function printInvoice(int $id, ?CentralPlatformClientInterface $centralClient = null)
    {
        $client = $centralClient ?? app(CentralPlatformClientInterface::class);
        $invoiceData = $client->getInvoice($id);
        if (! $invoiceData || empty($invoiceData['invoice'])) {
            throw (new ModelNotFoundException)->setModel(Invoice::class, [$id]);
        }

        $invoice = is_array($invoiceData['invoice']) ? (object) $invoiceData['invoice'] : $invoiceData['invoice'];
        $tenant = ! empty($invoiceData['tenant'])
            ? (is_array($invoiceData['tenant']) ? (object) $invoiceData['tenant'] : $invoiceData['tenant'])
            : null;

        return view('settings.subscription.print', compact('invoice', 'tenant'));
    }
}
