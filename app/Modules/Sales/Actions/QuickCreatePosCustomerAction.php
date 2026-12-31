<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Modules\Crm\Models\Customer;
use App\Modules\Sales\Contracts\PosRepositoryInterface;
use App\Modules\Sales\Dtos\QuickCreateCustomerDto;
use App\Modules\SuperAdmin\Services\ResourceLimitService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class QuickCreatePosCustomerAction extends Action
{
    public function __construct(
        protected ResourceLimitService $resourceLimitService,
        protected PosRepositoryInterface $posRepository,
    ) {}

    public function authorize(): bool
    {
        return auth()->check();
    }

    public function run(QuickCreateCustomerDto $dto): Customer
    {
        $limitError = $this->resourceLimitService->getLimitError('customers');
        if ($limitError) {
            throw ValidationException::withMessages([
                'resource_limit' => [$limitError],
            ]);
        }

        return $this->transaction(function () use ($dto) {
            return $this->posRepository->quickCreateCustomer($dto);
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
            'name' => ['nullable', 'string', 'max:255'],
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
            'address' => ['nullable', 'string', 'max:255'],
            'assigned_employee_id' => ['nullable', 'integer', 'exists:employees,id'],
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

    public function jsonResponse($customer = null, $status = 200)
    {
        return response()->json([
            'success' => true,
            'data' => $customer,
            'message' => 'Customer created successfully.',
        ], $status);
    }
}
