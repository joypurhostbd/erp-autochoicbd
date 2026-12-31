<?php

namespace App\Modules\Inventory\UI\API\Controllers;

use App\Modules\Inventory\Models\Warehouse;
use App\Modules\SuperAdmin\Models\Tenant;
use App\Services\QuerySearchService;
use App\Ship\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WarehouseController extends BaseController
{
    /**
     * Display a listing of warehouses.
     */
    public function index(Request $request)
    {
        $query = Warehouse::when($request->search, fn ($q, $search) => app(QuerySearchService::class)->applyNameSearch($q, $search, ['code', 'address']))
            ->when($request->is_active !== null, fn ($q, $active) => $q->where('is_active', $active));

        if ($request->per_page) {
            $warehouses = $query->paginate($request->per_page);

            return $this->sendPaginatedResponse($warehouses, 'Warehouses retrieved successfully');
        }

        $warehouses = $query->get();

        return $this->sendResponse($warehouses, 'Warehouses retrieved successfully');
    }

    /**
     * Store a newly created warehouse.
     */
    public function store(Request $request)
    {
        $limitError = $this->getWarehouseLimitError();
        if ($limitError) {
            return $this->sendError($limitError, [], 422);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:255|unique:warehouses,code',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'zip_code' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'description' => 'nullable|string',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ]);

        $warehouse = Warehouse::query()->create($validated);

        return $this->sendResponse($warehouse, 'Warehouse created successfully', 201);
    }

    protected function getWarehouseLimitError(): ?string
    {
        $limit = $this->resolveWarehouseLimit();
        if ($limit === null) {
            return null;
        }

        $currentCount = Warehouse::count();
        if ($currentCount >= $limit) {
            return "Warehouse limit reached ({$currentCount}/{$limit}) for your current plan.";
        }

        return null;
    }

    protected function resolveWarehouseLimit(): ?int
    {
        $currentTenant = tenant();
        if (! $currentTenant) {
            return null;
        }

        $limits = $this->normalizeResourceLimits($currentTenant->resource_limits ?? []);
        if (empty($limits)) {
            $limits = Tenant::getDefaultLimitsForPlan((string) ($currentTenant->plan ?? Tenant::PLAN_BASIC));
        }

        $rawLimit = $limits['warehouse_limit'] ?? $limits['outlet_limit'] ?? null;
        if ($rawLimit === null || $rawLimit === '') {
            return null;
        }

        return max(0, (int) $rawLimit);
    }

    protected function normalizeResourceLimits($value): array
    {
        if (is_array($value)) {
            $nonEmpty = array_filter($value, static fn ($v) => $v !== null && $v !== '');

            return empty($nonEmpty) ? [] : $value;
        }

        if ($value === null || $value === '') {
            return [];
        }

        $decoded = $value;
        for ($i = 0; $i < 6; $i++) {
            if (is_array($decoded)) {
                return $decoded;
            }
            if (! is_string($decoded)) {
                break;
            }

            $candidate = json_decode($decoded, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $decoded = $candidate;

                continue;
            }

            $stripped = stripcslashes($decoded);
            if ($stripped === $decoded) {
                break;
            }
            $decoded = $stripped;
        }

        if (! is_array($decoded)) {
            return [];
        }

        $nonEmpty = array_filter($decoded, static fn ($v) => $v !== null && $v !== '');

        return empty($nonEmpty) ? [] : $decoded;
    }

    /**
     * Display the specified warehouse.
     */
    public function show($id)
    {
        $warehouse = Warehouse::findOrFail($id);

        return $this->sendResponse($warehouse, 'Warehouse retrieved successfully');
    }

    /**
     * Update the specified warehouse.
     */
    public function update(Request $request, $id)
    {
        $warehouse = Warehouse::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'code' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('warehouses')->ignore($warehouse->id)],
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'zip_code' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'description' => 'nullable|string',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ]);

        $warehouse->update($validated);

        return $this->sendResponse($warehouse, 'Warehouse updated successfully');
    }

    /**
     * Remove the specified warehouse.
     */
    public function destroy($id)
    {
        $warehouse = Warehouse::findOrFail($id);
        $warehouse->delete();

        return $this->sendResponse([], 'Warehouse deleted successfully');
    }
}
