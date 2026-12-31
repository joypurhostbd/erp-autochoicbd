<?php

declare(strict_types=1);

namespace App\Modules\Integrations\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sales\Models\PaymentGateway;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentGatewayController extends Controller
{
    public function index(Request $request)
    {
        $query = PaymentGateway::when($request->gateway_name, fn ($q, $name) => $q->where('gateway_name', $name))
            ->when($request->is_active !== null, fn ($q, $active) => $q->where('is_active', $active))
            ->when($request->environment, fn ($q, $env) => $q->where('environment', $env))
            ->orderBy('gateway_name');

        $gateways = $query->paginate(20);

        $gatewayNames = [
            PaymentGateway::GATEWAY_BKASH => 'bKash',
            PaymentGateway::GATEWAY_NAGAD => 'Nagad',
            PaymentGateway::GATEWAY_ROCKET => 'Rocket',
            PaymentGateway::GATEWAY_SSLCOMMERZ => 'SSLCommerz',
        ];

        return view('payment-gateways.index', compact('gateways', 'gatewayNames'));
    }

    public function create()
    {
        $availableGateways = [
            PaymentGateway::GATEWAY_BKASH => 'bKash',
            PaymentGateway::GATEWAY_NAGAD => 'Nagad',
            PaymentGateway::GATEWAY_ROCKET => 'Rocket',
            PaymentGateway::GATEWAY_SSLCOMMERZ => 'SSLCommerz',
        ];

        // Get already configured gateways
        $configuredGateways = PaymentGateway::pluck('gateway_name')->toArray();
        $availableGateways = array_diff_key($availableGateways, array_flip($configuredGateways));

        return view('payment-gateways.create', compact('availableGateways'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'gateway_name' => [
                'required',
                Rule::in([
                    PaymentGateway::GATEWAY_BKASH,
                    PaymentGateway::GATEWAY_NAGAD,
                    PaymentGateway::GATEWAY_ROCKET,
                    PaymentGateway::GATEWAY_SSLCOMMERZ,
                ]),
                Rule::unique('payment_gateways', 'gateway_name')->whereNull('deleted_at'),
            ],
            'display_name' => 'required|string|max:255',
            'is_active' => 'boolean',
            'environment' => ['required', Rule::in([PaymentGateway::ENV_SANDBOX, PaymentGateway::ENV_PRODUCTION])],
            'merchant_id' => 'nullable|string|max:255',
            'merchant_key' => 'nullable|string|max:255',
            'merchant_secret' => 'nullable|string|max:255',
            'store_id' => 'nullable|string|max:255',
            'api_url' => 'nullable|url|max:500',
            'callback_url' => 'nullable|url|max:500',
            'success_url' => 'nullable|url|max:500',
            'fail_url' => 'nullable|url|max:500',
            'cancel_url' => 'nullable|url|max:500',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'fixed_fee' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        $validated['is_active'] = $request->has('is_active') ? (bool) $request->input('is_active') : false;

        $existing = PaymentGateway::withTrashed()->where('gateway_name', $validated['gateway_name'])->first();
        if ($existing) {
            $existing->restore();
            $existing->update($validated);
            $gateway = $existing;
        } else {
            // Encrypt sensitive fields before saving (handled by model boot)
            $gateway = PaymentGateway::create($validated);
        }

        return redirect()->route('payment-gateways.show', $gateway->id)
            ->with('success', 'Payment gateway created successfully!');
    }

    public function show($id)
    {
        $gateway = PaymentGateway::findOrFail($id);

        // Get decrypted values for display (not for editing, just to show if configured)
        $hasSecret = ! empty($gateway->merchant_secret);
        $hasKey = ! empty($gateway->merchant_key);

        return view('payment-gateways.show', compact('gateway', 'hasSecret', 'hasKey'));
    }

    public function edit($id)
    {
        $gateway = PaymentGateway::findOrFail($id);

        // Get decrypted values for editing (but don't display them, just show if configured)
        $hasSecret = ! empty($gateway->merchant_secret);
        $hasKey = ! empty($gateway->merchant_key);

        return view('payment-gateways.edit', compact('gateway', 'hasSecret', 'hasKey'));
    }

    public function update(Request $request, $id)
    {
        $gateway = PaymentGateway::findOrFail($id);

        $validated = $request->validate([
            'display_name' => 'required|string|max:255',
            'is_active' => 'boolean',
            'environment' => ['required', Rule::in([PaymentGateway::ENV_SANDBOX, PaymentGateway::ENV_PRODUCTION])],
            'merchant_id' => 'nullable|string|max:255',
            'merchant_key' => 'nullable|string|max:255',
            'merchant_secret' => 'nullable|string|max:255',
            'store_id' => 'nullable|string|max:255',
            'api_url' => 'nullable|url|max:500',
            'callback_url' => 'nullable|url|max:500',
            'success_url' => 'nullable|url|max:500',
            'fail_url' => 'nullable|url|max:500',
            'cancel_url' => 'nullable|url|max:500',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'fixed_fee' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
            'update_credentials' => 'boolean', // Flag to update credentials
        ]);

        $validated['is_active'] = $request->has('is_active') ? (bool) $request->input('is_active') : false;

        // Only update credentials if explicitly requested
        if (! $request->has('update_credentials') || ! $request->input('update_credentials')) {
            unset($validated['merchant_key'], $validated['merchant_secret']);
        }

        // If credentials are empty, don't update them
        if (empty($validated['merchant_key'])) {
            unset($validated['merchant_key']);
        }
        if (empty($validated['merchant_secret'])) {
            unset($validated['merchant_secret']);
        }

        $gateway->update($validated);

        return redirect()->route('payment-gateways.show', $gateway->id)
            ->with('success', 'Payment gateway updated successfully!');
    }

    public function destroy($id)
    {
        $gateway = PaymentGateway::findOrFail($id);
        $gateway->delete();

        return redirect()->route('payment-gateways.index')
            ->with('success', 'Payment gateway deleted successfully!');
    }

    public function toggleStatus($id)
    {
        $gateway = PaymentGateway::findOrFail($id);
        $gateway->update(['is_active' => ! $gateway->is_active]);

        $status = $gateway->is_active ? 'activated' : 'deactivated';

        return redirect()->back()
            ->with('success', "Payment gateway {$status} successfully!");
    }
}
