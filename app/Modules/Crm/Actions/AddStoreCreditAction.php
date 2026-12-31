<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Modules\Crm\Models\Customer;
use App\Ship\Abstracts\Actions\Action;

class AddStoreCreditAction extends Action
{
    public function run(Customer $customer, float $amount, ?string $notes = null): Customer
    {
        return $this->transaction(function () use ($customer, $amount, $notes) {
            $customer->addStoreCredit($amount, 'credit', notes: $notes);

            return $customer->fresh();
        });
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'gt:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function htmlResponse($customer = null)
    {
        return redirect()
            ->route('customers.show', $customer)
            ->with('success', 'Store credit added successfully.');
    }

    public function jsonResponse($customer = null, $status = 200)
    {
        return response()->json([
            'message' => 'Store credit added.',
            'data' => $customer->getWalletSummary(),
        ]);
    }
}
