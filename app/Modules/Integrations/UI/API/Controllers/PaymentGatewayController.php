<?php

declare(strict_types=1);

namespace App\Modules\Integrations\UI\API\Controllers;

use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\PaymentGateway;
use App\Ship\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentGatewayController extends BaseController
{
    /**
     * Display a listing of payment gateways.
     */
    public function index(Request $request)
    {
        $query = PaymentGateway::when($request->is_active !== null, fn ($q, $active) => $q->where('is_active', $active))
            ->when($request->gateway_name, fn ($q, $name) => $q->where('gateway_name', $name))
            ->orderBy('gateway_name');

        if ($request->per_page) {
            $gateways = $query->paginate($request->per_page);

            return $this->sendPaginatedResponse($gateways, 'Payment gateways retrieved successfully');
        }

        $gateways = $query->get();
        // Remove sensitive data from response
        $gateways->transform(function ($gateway) {
            $gateway->makeHidden(['merchant_secret', 'merchant_key']);

            return $gateway;
        });

        return $this->sendResponse($gateways, 'Payment gateways retrieved successfully');
    }

    /**
     * Store a newly created payment gateway.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'gateway_name' => ['required', Rule::in([
                PaymentGateway::GATEWAY_BKASH,
                PaymentGateway::GATEWAY_NAGAD,
                PaymentGateway::GATEWAY_ROCKET,
                PaymentGateway::GATEWAY_SSLCOMMERZ,
            ]), 'unique:payment_gateways,gateway_name'],
            'display_name' => 'required|string|max:255',
            'is_active' => 'boolean',
            'environment' => ['required', Rule::in([PaymentGateway::ENV_SANDBOX, PaymentGateway::ENV_PRODUCTION])],
            'merchant_id' => 'nullable|string',
            'merchant_key' => 'nullable|string',
            'merchant_secret' => 'nullable|string',
            'store_id' => 'nullable|string',
            'api_url' => 'nullable|url',
            'callback_url' => 'nullable|url',
            'success_url' => 'nullable|url',
            'fail_url' => 'nullable|url',
            'cancel_url' => 'nullable|url',
            'settings' => 'nullable|array',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'fixed_fee' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        $gateway = PaymentGateway::create($validated);

        $gateway->makeHidden(['merchant_secret', 'merchant_key']);

        return $this->sendResponse($gateway, 'Payment gateway created successfully', 201);
    }

    /**
     * Display the specified payment gateway.
     */
    public function show($id)
    {
        $gateway = PaymentGateway::findOrFail($id);
        $gateway->makeHidden(['merchant_secret', 'merchant_key']);

        return $this->sendResponse($gateway, 'Payment gateway retrieved successfully');
    }

    /**
     * Update the specified payment gateway.
     */
    public function update(Request $request, $id)
    {
        $gateway = PaymentGateway::findOrFail($id);

        $validated = $request->validate([
            'display_name' => 'sometimes|required|string|max:255',
            'is_active' => 'boolean',
            'environment' => ['sometimes', 'required', Rule::in([PaymentGateway::ENV_SANDBOX, PaymentGateway::ENV_PRODUCTION])],
            'merchant_id' => 'nullable|string',
            'merchant_key' => 'nullable|string',
            'merchant_secret' => 'nullable|string',
            'store_id' => 'nullable|string',
            'api_url' => 'nullable|url',
            'callback_url' => 'nullable|url',
            'success_url' => 'nullable|url',
            'fail_url' => 'nullable|url',
            'cancel_url' => 'nullable|url',
            'settings' => 'nullable|array',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'fixed_fee' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        $gateway->update($validated);
        $gateway->makeHidden(['merchant_secret', 'merchant_key']);

        return $this->sendResponse($gateway, 'Payment gateway updated successfully');
    }

    /**
     * Remove the specified payment gateway.
     */
    public function destroy($id)
    {
        $gateway = PaymentGateway::findOrFail($id);
        $gateway->delete();

        return $this->sendResponse([], 'Payment gateway deleted successfully');
    }
}
