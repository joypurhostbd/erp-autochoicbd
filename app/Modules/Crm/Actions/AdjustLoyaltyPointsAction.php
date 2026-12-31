<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Modules\Crm\Contracts\CrmRepositoryInterface;
use App\Modules\Crm\Models\Customer;
use App\Ship\Abstracts\Actions\Action;

class AdjustLoyaltyPointsAction extends Action
{
    public function __construct(
        protected CrmRepositoryInterface $crmRepository,
    ) {}

    public function run(Customer $customer, float $points, ?string $reason = null): Customer
    {
        return $this->transaction(function () use ($customer, $points) {
            $customer->loyalty_points = max(0, $customer->loyalty_points + $points);
            $customer->updateLoyaltyLevel();

            return $this->crmRepository->saveCustomer($customer);
        });
    }

    public function rules(): array
    {
        return [
            'points' => ['required', 'numeric'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function htmlResponse($customer = null)
    {
        return redirect()
            ->route('customers.show', $customer)
            ->with('success', 'Loyalty points adjusted successfully.');
    }

    public function jsonResponse($customer = null, $status = 200)
    {
        return response()->json([
            'message' => 'Loyalty points adjusted.',
            'data' => $customer,
        ]);
    }
}
