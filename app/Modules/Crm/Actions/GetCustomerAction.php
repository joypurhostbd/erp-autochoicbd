<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Modules\Crm\Contracts\CrmRepositoryInterface;
use App\Modules\Crm\Models\Customer;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Support\Facades\Schema;

class GetCustomerAction extends Action
{
    public function __construct(
        protected CrmRepositoryInterface $crmRepository,
    ) {}

    public function run(Customer $customer): Customer
    {
        $customer->loadMissing(['assignedUser', 'assignedEmployee']);

        if (Schema::hasTable('customer_loyalty_points')) {
            $customer->load(['loyaltyPoints' => function ($q) {
                $q->with('creator')->limit(50);
            }]);
        } else {
            $customer->setRelation('loyaltyPoints', collect([]));
        }

        if (Schema::hasTable('customer_store_credit_transactions')) {
            $customer->load(['storeCreditTransactions' => function ($q) {
                $q->with('creator')->limit(50);
            }]);
        } else {
            $customer->setRelation('storeCreditTransactions', collect([]));
        }

        if (Schema::hasTable('customer_due_transactions')) {
            $customer->load(['dueTransactions' => function ($q) {
                $q->with('creator')->limit(50);
            }]);
        } else {
            $customer->setRelation('dueTransactions', collect([]));
        }

        return $customer;
    }

    public function htmlResponse($customer = null)
    {
        $data = $this->crmRepository->getCustomerDetailsData($customer);

        return view('customers.show', $data);
    }

    public function jsonResponse($customer = null, $status = 200)
    {
        return response()->json(['data' => $customer]);
    }
}
