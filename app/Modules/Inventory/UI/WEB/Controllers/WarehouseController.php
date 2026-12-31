<?php

namespace App\Modules\Inventory\UI\WEB\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Models\StockLedger;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\SuperAdmin\Services\ResourceLimitService;
use App\Services\QuerySearchService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WarehouseController extends Controller
{
    public function __construct(
        protected ResourceLimitService $resourceLimitService,
    ) {}

    public function index(Request $request)
    {
        $query = Warehouse::when($request->search, fn ($q, $search) => app(QuerySearchService::class)->applyNameSearch($q, $search, ['code', 'address']))
            ->when($request->is_active !== null, fn ($q, $active) => $q->where('is_active', $active))
            ->orderBy('name');

        $warehouses = $query->paginate(20);

        // Summary statistics
        $totalWarehouses = Warehouse::count();
        $activeWarehouses = Warehouse::query()->where('is_active', true)->count();
        $defaultWarehouse = Warehouse::query()->where('is_default', true)->first();
        $totalStockLedgers = StockLedger::distinct('warehouse_id')->count('warehouse_id');

        return view('warehouses.index', compact('warehouses', 'totalWarehouses', 'activeWarehouses', 'defaultWarehouse', 'totalStockLedgers'));
    }

    public function create()
    {
        $limitError = $this->resourceLimitService->getLimitError('warehouses');
        if ($limitError) {
            return redirect()->route('warehouses.index')->withErrors(['error' => $limitError]);
        }

        return view('warehouses.create');
    }

    public function store(Request $request)
    {
        $limitError = $this->resourceLimitService->getLimitError('warehouses');
        if ($limitError) {
            return redirect()->route('warehouses.index')->withErrors(['error' => $limitError]);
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

        $validated['is_active'] = $request->has('is_active') ? (bool) $request->input('is_active') : true;
        $validated['is_default'] = $request->has('is_default') ? (bool) $request->input('is_default') : false;

        Warehouse::query()->create($validated);

        return redirect()->route('warehouses.index')->with('success', 'Warehouse created successfully!');
    }

    public function show($id)
    {
        $warehouse = Warehouse::withCount('stockLedgers')->findOrFail($id);

        return view('warehouses.show', compact('warehouse'));
    }

    public function edit($id)
    {
        $warehouse = Warehouse::findOrFail($id);

        return view('warehouses.edit', compact('warehouse'));
    }

    public function update(Request $request, $id)
    {
        $warehouse = Warehouse::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => ['required', 'string', 'max:255', Rule::unique('warehouses')->ignore($warehouse->id)],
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

        $validated['is_active'] = $request->has('is_active') ? (bool) $request->input('is_active') : false;
        $validated['is_default'] = $request->has('is_default') ? (bool) $request->input('is_default') : false;

        $warehouse->update($validated);

        return redirect()->route('warehouses.index')->with('success', 'Warehouse updated successfully!');
    }

    public function destroy($id)
    {
        $warehouse = Warehouse::findOrFail($id);

        // Check if warehouse has stock ledgers
        if ($warehouse->stockLedgers()->count() > 0) {
            return redirect()->route('warehouses.index')->withErrors(['error' => 'Cannot delete warehouse with stock transactions. Please transfer or clear stock first.']);
        }

        $warehouse->delete();

        return redirect()->route('warehouses.index')->with('success', 'Warehouse deleted successfully!');
    }
}
