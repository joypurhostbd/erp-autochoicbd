<?php

declare(strict_types=1);

namespace App\Modules\Purchase\Actions;

use App\Modules\Purchase\Contracts\PurchaseRepositoryInterface;
use App\Modules\Purchase\Dtos\UpdateSupplierDto;
use App\Modules\Purchase\Models\Supplier;
use App\Ship\Abstracts\Actions\Action;
use Illuminate\Validation\Rule;

class UpdateSupplierAction extends Action
{
    public function __construct(
        protected PurchaseRepositoryInterface $purchaseRepository,
    ) {}

    public function run(Supplier $supplier, UpdateSupplierDto $dto): Supplier
    {
        return $this->transaction(function () use ($supplier, $dto) {
            $data = $dto->onlyChanged();
            if (isset($data['opening_balance']) || isset($data['balance_due'])) {
                $openingBalance = (float) ($data['opening_balance'] ?? $data['balance_due'] ?? $supplier->opening_balance ?? 0);
                $data['opening_balance'] = $openingBalance;
            }
            $updated = $this->purchaseRepository->updateSupplier($supplier, $data);
            $updated->syncBalanceDue();

            return $updated;
        });
    }

    public function rules(): array
    {
        $supplierId = request()->route('supplier') instanceof Supplier
            ? request()->route('supplier')->id
            : (request()->route('supplier') ?? request()->route('id'));

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('suppliers', 'email')->ignore($supplierId)->where(function ($query) {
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
                Rule::unique('suppliers', 'phone')->ignore($supplierId)->where(function ($query) {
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
            ->with('success', 'Supplier updated successfully.');
    }

    public function jsonResponse($supplier = null, $status = 200)
    {
        return response()->json([
            'message' => 'Supplier updated successfully.',
            'data' => $supplier,
        ]);
    }
}
