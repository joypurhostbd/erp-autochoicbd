<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Modules\Crm\Contracts\CrmRepositoryInterface;
use App\Modules\Crm\Models\Customer;
use App\Ship\Abstracts\Actions\Action;

class DeleteCustomerAction extends Action
{
    public function __construct(
        protected CrmRepositoryInterface $crmRepository,
    ) {}

    public function run(Customer $customer): bool
    {
        return $this->transaction(function () use ($customer) {
            return $this->crmRepository->delete($customer);
        });
    }

    public function htmlResponse($data = null)
    {
        return redirect()
            ->route('customers.index')
            ->with('success', 'Customer deleted successfully.');
    }

    public function jsonResponse($data = null, $status = 200)
    {
        return response()->json(['message' => 'Customer deleted successfully.']);
    }
}
