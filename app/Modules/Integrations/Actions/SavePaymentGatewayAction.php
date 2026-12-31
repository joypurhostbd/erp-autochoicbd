<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Actions;

use App\Modules\Integrations\Contracts\IntegrationsRepositoryInterface;
use App\Modules\Integrations\Dtos\SavePaymentGatewayDto;
use App\Modules\Sales\Models\PaymentGateway;
use App\Ship\Abstracts\Actions\Action;

class SavePaymentGatewayAction extends Action
{
    public function __construct(
        protected IntegrationsRepositoryInterface $repository,
    ) {}

    public function run(SavePaymentGatewayDto $dto): PaymentGateway
    {
        return $this->transaction(function () use ($dto) {
            $tenantId = function_exists('tenant') ? tenant('id') : null;

            return $this->repository->createOrUpdatePaymentGateway($dto->gateway_name, [
                'tenant_id' => $tenantId,
                'display_name' => $dto->display_name ?: ucfirst($dto->gateway_name),
                'environment' => $dto->environment ?? 'sandbox',
                'merchant_id' => $dto->merchant_id,
                'merchant_key' => $dto->merchant_key,
                'merchant_secret' => $dto->merchant_secret,
                'store_id' => $dto->store_id,
                'is_active' => $dto->is_active ?? true,
                'commission_rate' => $dto->commission_rate ?? 0.0,
            ]);
        });
    }

    public function rules(): array
    {
        return [
            'gateway_name' => ['required', 'string', 'max:50'],
            'display_name' => ['nullable', 'string', 'max:100'],
            'environment' => ['nullable', 'string', 'in:sandbox,production'],
            'merchant_id' => ['nullable', 'string', 'max:255'],
            'merchant_key' => ['nullable', 'string', 'max:255'],
            'merchant_secret' => ['nullable', 'string', 'max:255'],
            'commission_rate' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function htmlResponse($gateway = null)
    {
        return redirect()
            ->route('integrations.gateways.index')
            ->with('success', 'Payment gateway settings saved.');
    }

    public function jsonResponse($gateway = null, $status = 200)
    {
        return response()->json([
            'message' => 'Payment gateway settings saved.',
            'data' => $gateway,
        ], $status);
    }
}
