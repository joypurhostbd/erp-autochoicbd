<?php

namespace App\Modules\Crm\UI\API\Controllers;

use App\Modules\Crm\Models\Customer;
use App\Services\QuerySearchService;
use App\Ship\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends BaseController
{
    /**
     * Display a listing of customers.
     */
    public function index(Request $request)
    {
        $query = Customer::when($request->search, fn ($q, $search) => app(QuerySearchService::class)->applyCustomerSearch($q, $search))
            ->when($request->loyalty_level, fn ($q, $level) => $q->where('loyalty_level', $level))
            ->when($request->is_active !== null, fn ($q, $active) => $q->where('is_active', $active));

        if ($request->per_page) {
            $customers = $query->paginate($request->per_page);

            return $this->sendPaginatedResponse($customers, 'Customers retrieved successfully');
        }

        $customers = $query->get();

        return $this->sendResponse($customers, 'Customers retrieved successfully');
    }

    /**
     * Store a newly created customer.
     */
    public function store(Request $request)
    {
        if ($request->has('phone')) {
            $request->merge([
                'phone' => Customer::normalizePhoneNumber($request->input('phone')),
            ]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['nullable', 'email', 'max:255', Rule::unique('customers')->where(function ($query) {
                $q = $query->whereNull('deleted_at');
                if (tenant('id')) {
                    $q->where('tenant_id', tenant('id'));
                }

                return $q;
            })],
            'phone' => ['required', 'string', 'max:50', Rule::unique('customers', 'phone')->where(function ($query) {
                $q = $query->whereNull('deleted_at');
                if (tenant('id')) {
                    $q->where('tenant_id', tenant('id'));
                }

                return $q;
            })],
            'date_of_birth' => 'nullable|date',
            'gender' => ['nullable', Rule::in(['male', 'female', 'other'])],
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'zip_code' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'is_active' => 'boolean',
        ], [
            'phone.required' => 'Phone number is required.',
            'phone.unique' => 'A customer with this phone number already exists.',
            'email.unique' => 'A customer with this email already exists.',
        ]);

        $customer = Customer::query()->create($validated);
        $customer->updateLoyaltyLevel();

        return $this->sendResponse($customer, 'Customer created successfully', 201);
    }

    /**
     * Display the specified customer.
     */
    public function show($id)
    {
        $customer = Customer::findOrFail($id);

        return $this->sendResponse($customer, 'Customer retrieved successfully');
    }

    /**
     * Update the specified customer.
     */
    public function update(Request $request, $id)
    {
        $customer = Customer::findOrFail($id);

        if ($request->has('phone')) {
            $request->merge([
                'phone' => Customer::normalizePhoneNumber($request->input('phone')),
            ]);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => ['nullable', 'email', 'max:255', Rule::unique('customers')->ignore($customer->id)->where(function ($query) {
                $q = $query->whereNull('deleted_at');
                if (tenant('id')) {
                    $q->where('tenant_id', tenant('id'));
                }

                return $q;
            })],
            'phone' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('customers', 'phone')->ignore($customer->id)->where(function ($query) {
                $q = $query->whereNull('deleted_at');
                if (tenant('id')) {
                    $q->where('tenant_id', tenant('id'));
                }

                return $q;
            })],
            'date_of_birth' => 'nullable|date',
            'gender' => ['nullable', Rule::in(['male', 'female', 'other'])],
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'zip_code' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'is_active' => 'boolean',
        ], [
            'phone.required' => 'Phone number is required.',
            'phone.unique' => 'A customer with this phone number already exists.',
            'email.unique' => 'A customer with this email already exists.',
        ]);

        $customer->update($validated);
        if ($request->has('total_spent')) {
            $customer->updateLoyaltyLevel();
        }

        return $this->sendResponse($customer, 'Customer updated successfully');
    }

    /**
     * Remove the specified customer.
     */
    public function destroy($id)
    {
        $customer = Customer::findOrFail($id);
        $customer->delete();

        return $this->sendResponse([], 'Customer deleted successfully');
    }
}
