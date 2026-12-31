<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Modules\Crm\Contracts\CrmRepositoryInterface;
use App\Modules\Crm\Dtos\UpdateCustomerDto;
use App\Modules\Crm\Models\Customer;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UpdateCustomerAction extends Action
{
    public function __construct(
        protected CrmRepositoryInterface $crmRepository,
    ) {}

    public function run(Customer $customer, UpdateCustomerDto $dto): Customer
    {
        return $this->transaction(function () use ($customer, $dto) {
            return $this->crmRepository->update($customer, $dto->onlyChanged());
        });
    }

    protected function prepareForValidation(Request $request): void
    {
        if ($request->has('phone')) {
            $request->merge([
                'phone' => Customer::normalizePhoneNumber($request->input('phone')),
            ]);
        }
    }

    public function rules(): array
    {
        $customerId = request()->route('customer') instanceof Customer
            ? request()->route('customer')->id
            : (request()->route('customer') ?? request()->route('id'));

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('customers', 'email')
                    ->ignore($customerId)
                    ->where(function ($query) {
                        $q = $query->whereNull('deleted_at');
                        if (tenant('id')) {
                            $q->where('tenant_id', tenant('id'));
                        }

                        return $q;
                    }),
            ],
            'phone' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('customers', 'phone')
                    ->ignore($customerId)
                    ->where(function ($query) {
                        $q = $query->whereNull('deleted_at');
                        if (tenant('id')) {
                            $q->where('tenant_id', tenant('id'));
                        }

                        return $q;
                    }),
            ],
            'business_name' => ['nullable', 'string', 'max:255'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:male,female,other'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:255'],
            'zip_code' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
            'loyalty_points' => ['nullable', 'numeric', 'min:0'],
            'customer_group' => ['nullable', 'string', 'max:255'],
            'assigned_employee_id' => ['nullable', 'integer'],
            'assigned_user_id' => ['nullable', 'integer'],
            'store_credit_balance' => ['nullable', 'numeric', 'min:0'],
            'due_balance' => ['nullable', 'numeric', 'min:0'],
            'add_due_amount' => ['nullable', 'numeric', 'min:0'],
            'add_due_note' => ['nullable', 'string', 'max:255'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'payment_terms' => ['nullable', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required' => 'Phone number is required.',
            'phone.unique' => 'A customer with this phone number already exists.',
            'email.unique' => 'A customer with this email already exists.',
        ];
    }

    public function htmlResponse($customer = null)
    {
        return redirect()
            ->route('customers.show', $customer)
            ->with('success', 'Customer updated successfully.');
    }

    public function jsonResponse($customer = null, $status = 200)
    {
        return response()->json([
            'message' => 'Customer updated successfully.',
            'data' => $customer->loadMissing(['assignedUser', 'assignedEmployee']),
        ]);
    }
}
