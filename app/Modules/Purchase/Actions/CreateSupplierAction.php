<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Actions;

use App\Modules\Purchase\Contracts\PurchaseRepositoryInterface;
use App\Modules\Purchase\Dtos\CreateSupplierDto;
use App\Modules\Purchase\Models\Supplier;
use App\Modules\SuperAdmin\Services\ResourceLimitService;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CreateSupplierAction extends Action
{
    public function __construct(
        protected PurchaseRepositoryInterface $purchaseRepository,
    ) {}

    public function run(CreateSupplierDto $dto): Supplier
    {
        if (class_exists(ResourceLimitService::class)) {
            $limitError = ResourceLimitService::getLimitError('suppliers');
            if ($limitError) {
                throw ValidationException::withMessages([
                    'name' => [$limitError],
                ]);
            }
        }

        return $this->transaction(function () use ($dto) {
            $data = $dto->toArray();
            $openingBalance = (float) ($data['opening_balance'] ?? $data['balance_due'] ?? 0);
            $data['opening_balance'] = $openingBalance;
            $data['balance_due'] = $openingBalance;

            return $this->purchaseRepository->createSupplier($data);
        });
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('suppliers', 'email')->where(function ($query) {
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
                Rule::unique('suppliers', 'phone')->where(function ($query) {
                    $q = $query->whereNull('deleted_at');
                    if (tenant('id')) {
                        $q->where('tenant_id', tenant('id'));
                    }

                    return $q;
                }),
            ],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:255'],
            'zip_code' => ['nullable', 'string', 'max:20'],
            'country' => ['nullable', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:50'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'opening_balance' => ['nullable', 'numeric', 'min:0'],
            'balance_due' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required' => 'Phone number is required.',
            'phone.unique' => 'A supplier with this phone number already exists.',
            'email.unique' => 'A supplier with this email already exists.',
        ];
    }

    public function htmlResponse($supplier = null)
    {
        return redirect()
            ->route('suppliers.index')
            ->with('success', 'Supplier created successfully.');
    }

    public function jsonResponse($supplier = null, $status = 201)
    {
        return response()->json([
            'message' => 'Supplier created successfully.',
            'data' => $supplier,
        ], $status);
    }
}
