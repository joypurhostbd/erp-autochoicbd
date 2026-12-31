<?php

namespace App\Modules\Purchase\UI\API\Controllers;

use App\Modules\Purchase\Models\Supplier;
use App\Services\QuerySearchService;
use App\Ship\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SupplierController extends BaseController
{
    /**
     * Display a listing of suppliers.
     */
    public function index(Request $request)
    {
        $query = Supplier::when($request->search, fn ($q, $search) => app(QuerySearchService::class)->applySupplierSearch($q, (string) $search))
            ->when($request->is_active !== null, fn ($q, $active) => $q->where('is_active', $active));

        if ($request->per_page) {
            $suppliers = $query->paginate($request->per_page);

            return $this->sendPaginatedResponse($suppliers, 'Suppliers retrieved successfully');
        }

        $suppliers = $query->get();

        return $this->sendResponse($suppliers, 'Suppliers retrieved successfully');
    }

    /**
     * Store a newly created supplier.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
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
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'zip_code' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:255',
            'tax_id' => 'nullable|string|max:255',
            'credit_limit' => 'nullable|numeric|min:0',
            'opening_balance' => 'nullable|numeric|min:0',
            'balance_due' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'is_active' => 'boolean',
        ], [
            'phone.required' => 'Phone number is required.',
            'phone.unique' => 'A supplier with this phone number already exists.',
            'email.unique' => 'A supplier with this email already exists.',
        ]);

        $openingBalance = (float) ($validated['opening_balance'] ?? $validated['balance_due'] ?? 0);
        $validated['opening_balance'] = $openingBalance;
        $validated['balance_due'] = $openingBalance;

        $supplier = Supplier::query()->create($validated);

        return $this->sendResponse($supplier, 'Supplier created successfully', 201);
    }

    /**
     * Display the specified supplier.
     */
    public function show($id)
    {
        $supplier = Supplier::findOrFail($id);

        return $this->sendResponse($supplier, 'Supplier retrieved successfully');
    }

    /**
     * Update the specified supplier.
     */
    public function update(Request $request, $id)
    {
        $supplier = Supplier::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('suppliers', 'email')->ignore($supplier->id)->where(function ($query) {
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
                Rule::unique('suppliers', 'phone')->ignore($supplier->id)->where(function ($query) {
                    $q = $query->whereNull('deleted_at');
                    if (tenant('id')) {
                        $q->where('tenant_id', tenant('id'));
                    }

                    return $q;
                }),
            ],
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'zip_code' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:255',
            'tax_id' => 'nullable|string|max:255',
            'credit_limit' => 'nullable|numeric|min:0',
            'opening_balance' => 'nullable|numeric|min:0',
            'balance_due' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'is_active' => 'boolean',
        ], [
            'phone.required' => 'Phone number is required.',
            'phone.unique' => 'A supplier with this phone number already exists.',
            'email.unique' => 'A supplier with this email already exists.',
        ]);

        if (array_key_exists('opening_balance', $validated) || array_key_exists('balance_due', $validated)) {
            $validated['opening_balance'] = (float) ($validated['opening_balance'] ?? $validated['balance_due'] ?? $supplier->opening_balance ?? 0);
            unset($validated['balance_due']);
        }

        DB::transaction(function () use ($supplier, $validated) {
            $supplier->update($validated);
            $supplier->syncBalanceDue();
        });

        return $this->sendResponse($supplier, 'Supplier updated successfully');
    }

    /**
     * Remove the specified supplier.
     */
    public function destroy($id)
    {
        $supplier = Supplier::findOrFail($id);
        $supplier->delete();

        return $this->sendResponse([], 'Supplier deleted successfully');
    }
}
