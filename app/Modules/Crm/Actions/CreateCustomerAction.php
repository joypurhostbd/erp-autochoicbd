<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Modules\Crm\Contracts\CrmRepositoryInterface;
use App\Modules\Crm\Dtos\CreateCustomerDto;
use App\Modules\Crm\Models\Customer;
use App\Modules\SuperAdmin\Services\ResourceLimitService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

class CreateCustomerAction extends Action
{
    public function __construct(
        protected CrmRepositoryInterface $crmRepository,
    ) {}

    public function run(CreateCustomerDto $dto): Customer
    {
        if (class_exists(ResourceLimitService::class)) {
            $limitError = ResourceLimitService::getLimitError('customers');
            if ($limitError) {
                throw new RuntimeException($limitError);
            }
        }

        return $this->transaction(function () use ($dto) {
            return $this->crmRepository->create($dto->toArray());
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
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('customers', 'email')->where(function ($query) {
                    $q = $query->whereNull('deleted_at');
                    if (tenant('id')) {
                        $q->where('tenant_id', tenant('id'));
                    }

                    return $q;
                }),
            ],
            'phone' => [
                'required',
                'string',
                'max:50',
                Rule::unique('customers', 'phone')->where(function ($query) {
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
            'initial_due_balance' => ['nullable', 'numeric', 'min:0'],
            'due_balance' => ['nullable', 'numeric', 'min:0'],
            'initial_due_note' => ['nullable', 'string', 'max:255'],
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
            ->with('success', 'Customer created successfully.');
    }

    public function jsonResponse($customer = null, $status = 201)
    {
        return response()->json([
            'message' => 'Customer created successfully.',
            'data' => $customer->loadMissing(['assignedUser', 'assignedEmployee']),
        ], $status);
    }
}
