<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Modules\Crm\Contracts\CrmRepositoryInterface;
use App\Modules\Hr\Models\Employee;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class SearchCustomersAction extends Action
{
    public function __construct(
        protected CrmRepositoryInterface $crmRepository,
    ) {}

    public function run(Request $request): LengthAwarePaginator
    {
        $perPage = (int) $request->get('per_page', 25);

        return $this->crmRepository->search($request->all(), min($perPage, 100));
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
            'assigned_employee_id' => ['nullable', 'integer'],
        ];
    }

    public function htmlResponse($customers = null)
    {
        $customerIds = $customers->pluck('id')->toArray();
        $totals = $this->crmRepository->getCustomerIndexTotals($customerIds);
        $employees = Employee::where('status', 'active')->orderBy('first_name')->orderBy('last_name')->get();
        $canAssignAnyStaff = auth()->user() ? (auth()->user()->isSuperAdmin() || auth()->user()->canEditAllCustomers()) : false;

        return view('customers.index', [
            'customers' => $customers,
            'employees' => $employees,
            'canAssignAnyStaff' => $canAssignAnyStaff,
            'actualTotalSpent' => $totals['actualTotalSpent'],
            'actualTotalReturns' => $totals['actualTotalReturns'],
            'actualTotalNetSpent' => $totals['actualTotalNetSpent'],
            'actualTotalDues' => $totals['actualTotalDues'],
            'actualTotalLoyaltyPoints' => $totals['actualTotalLoyaltyPoints'],
            'customerTotals' => $totals['customerTotals'],
            'customerReturns' => $totals['customerReturns'],
        ]);
    }

    public function jsonResponse($customers = null, $status = 200)
    {
        if (request()->ajax() && ! request()->is('api/*')) {
            $customerIds = $customers ? $customers->pluck('id')->toArray() : [];
            $totals = $this->crmRepository->getCustomerIndexTotals($customerIds);
            $employees = Employee::where('status', 'active')->orderBy('first_name')->orderBy('last_name')->get();
            $canAssignAnyStaff = auth()->user() ? (auth()->user()->isSuperAdmin() || auth()->user()->canEditAllCustomers()) : false;
            $tbody = view('customers.partials.tbody', [
                'customers' => $customers,
                'employees' => $employees,
                'canAssignAnyStaff' => $canAssignAnyStaff,
                'customerTotals' => $totals['customerTotals'],
                'customerReturns' => $totals['customerReturns'],
            ])->render();
            $pagination = $customers ? view('customers.partials.pagination', ['customers' => $customers])->render() : '';

            return response()->json(compact('tbody', 'pagination'));
        }

        return response()->json($customers, $status);
    }
}
