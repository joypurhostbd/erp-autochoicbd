@php
    $hideLayoutAlerts = true;
@endphp
@extends('layouts.app')

@section('title', 'Warehouses')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <div class="w-14 h-14 bg-gradient-to-r from-orange-500 to-orange-600 rounded-xl flex items-center justify-center shadow-lg">
                    <i class="fas fa-warehouse text-white text-2xl"></i>
                </div>
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Warehouses</h1>
                    <p class="text-sm text-gray-600 mt-1">Manage your warehouse locations</p>
                </div>
            </div>
            <a href="{{ route('warehouses.create') }}" class="inline-flex items-center px-4 py-2 bg-gradient-to-r from-orange-500 to-orange-600 text-white rounded-lg hover:from-orange-600 hover:to-orange-700 shadow-sm transition-all">
                <i class="fas fa-plus mr-2"></i> Add Warehouse
            </a>
        </div>
    </div>

    @if(session('success'))
        <div id="alert-success" class="mb-6 bg-gradient-to-r from-green-50 to-green-100 border-l-4 border-green-500 text-green-800 px-6 py-4 rounded-lg shadow-lg flex items-center justify-between animate-slide-in">
            <div class="flex items-center">
                <i class="fas fa-check-circle mr-3 text-green-500"></i>
                <p class="font-medium">{{ session('success') }}</p>
            </div>
            <button onclick="document.getElementById('alert-success').remove()" class="text-green-600 hover:text-green-800">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    @if($errors->has('error'))
        <div id="alert-error" class="mb-6 bg-gradient-to-r from-red-50 to-red-100 border-l-4 border-red-500 text-red-800 px-6 py-4 rounded-lg shadow-lg flex items-center justify-between animate-slide-in">
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle mr-3 text-red-500"></i>
                <p class="font-medium">{{ $errors->first('error') }}</p>
            </div>
            <button onclick="document.getElementById('alert-error').remove()" class="text-red-600 hover:text-red-800">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    <!-- Summary Statistics -->
    @php
        $totalWarehouses = $totalWarehouses ?? \App\Modules\Inventory\Models\Warehouse::count();
        $activeWarehouses = $activeWarehouses ?? \App\Modules\Inventory\Models\Warehouse::where('is_active', true)->count();
        $defaultWarehouse = $defaultWarehouse ?? \App\Modules\Inventory\Models\Warehouse::where('is_default', true)->first();
        $totalStockLedgers = $totalStockLedgers ?? \App\Modules\Inventory\Models\StockLedger::distinct('warehouse_id')->count('warehouse_id');
    @endphp

    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4 mb-6">
        <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-xl p-6 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-orange-100 mb-1">Total Warehouses</p>
                    <p class="text-2xl font-bold">{{ number_format($totalWarehouses) }}</p>
                </div>
                <div class="w-12 h-12 bg-white bg-opacity-20 rounded-lg flex items-center justify-center backdrop-blur-sm">
                    <i class="fas fa-warehouse text-2xl"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl p-6 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-green-100 mb-1">Active Warehouses</p>
                    <p class="text-2xl font-bold">{{ number_format($activeWarehouses) }}</p>
                </div>
                <div class="w-12 h-12 bg-white bg-opacity-20 rounded-lg flex items-center justify-center backdrop-blur-sm">
                    <i class="fas fa-check-circle text-2xl"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl p-6 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-blue-100 mb-1">Default Warehouse</p>
                    <p class="text-2xl font-bold">{{ $defaultWarehouse ? $defaultWarehouse->name : 'None' }}</p>
                </div>
                <div class="w-12 h-12 bg-white bg-opacity-20 rounded-lg flex items-center justify-center backdrop-blur-sm">
                    <i class="fas fa-star text-2xl"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl p-6 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-purple-100 mb-1">With Stock Activity</p>
                    <p class="text-2xl font-bold">{{ number_format($totalStockLedgers) }}</p>
                </div>
                <div class="w-12 h-12 bg-white bg-opacity-20 rounded-lg flex items-center justify-center backdrop-blur-sm">
                    <i class="fas fa-boxes text-2xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6 mb-6">
        <form method="GET" action="{{ route('warehouses.index') }}" class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <label for="search" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-search mr-1 text-gray-400"></i>Search
                    </label>
                    <input type="text" name="search" id="search" value="{{ request('search') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm"
                        placeholder="Search by name, code, or address...">
                </div>
                <div>
                    <label for="is_active" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-toggle-on mr-1 text-gray-400"></i>Status
                    </label>
                    <select name="is_active" id="is_active" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                        <option value="">All</option>
                        <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>Active</option>
                        <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
            </div>

            <div class="flex justify-end space-x-3">
                <a href="{{ route('warehouses.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition-colors">
                    <i class="fas fa-redo mr-2"></i> Clear
                </a>
                <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 transition-colors">
                    <i class="fas fa-filter mr-2"></i> Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Warehouses Table -->
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gradient-to-r from-gray-50 to-gray-100">
                    <tr>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-warehouse mr-2 text-gray-500"></i>Warehouse
                        </th>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-hashtag mr-2 text-gray-500"></i>Code
                        </th>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-map-marker-alt mr-2 text-gray-500"></i>Location
                        </th>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-phone mr-2 text-gray-500"></i>Contact
                        </th>
                        <th scope="col" class="px-6 py-4 text-center text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-star mr-2 text-gray-500"></i>Default
                        </th>
                        <th scope="col" class="px-6 py-4 text-center text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-toggle-on mr-2 text-gray-500"></i>Status
                        </th>
                        <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-cog mr-2 text-gray-500"></i>Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($warehouses as $warehouse)
                    @php
                        $borderColor = $warehouse->is_active ? 'border-l-4 border-green-500' : 'border-l-4 border-gray-400';
                    @endphp
                    <tr class="{{ $borderColor }} hover:bg-gray-50 smooth-transition">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="flex-shrink-0 w-10 h-10 bg-orange-100 rounded-full flex items-center justify-center">
                                    <i class="fas fa-warehouse text-orange-600"></i>
                                </div>
                                <div class="ml-3">
                                    <div class="text-sm font-semibold text-gray-900">{{ $warehouse->name }}</div>
                                    @if($warehouse->description)
                                    <div class="text-sm text-gray-500">{{ Str::limit($warehouse->description, 40) }}</div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="text-sm text-gray-500 font-mono">{{ $warehouse->code }}</span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-sm text-gray-900">
                                @if($warehouse->address)
                                <div class="flex items-center mb-1">
                                    <i class="fas fa-map-marker-alt mr-2 text-gray-400"></i>
                                    <span>{{ Str::limit($warehouse->address, 30) }}</span>
                                </div>
                                @endif
                                @if($warehouse->city)
                                <div class="text-sm text-gray-500">
                                    {{ $warehouse->city }}{{ $warehouse->state ? ', ' . $warehouse->state : '' }}{{ $warehouse->country ? ', ' . $warehouse->country : '' }}
                                </div>
                                @endif
                                @if(!$warehouse->address && !$warehouse->city)
                                <span class="text-gray-400 italic">No location info</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">
                                @if($warehouse->phone)
                                <div class="flex items-center mb-1">
                                    <i class="fas fa-phone mr-2 text-gray-400"></i>
                                    <a href="tel:{{ $warehouse->phone }}" class="text-orange-600 hover:text-orange-800">{{ $warehouse->phone }}</a>
                                </div>
                                @endif
                                @if($warehouse->email)
                                <div class="flex items-center">
                                    <i class="fas fa-envelope mr-2 text-gray-400"></i>
                                    <a href="mailto:{{ $warehouse->email }}" class="text-orange-600 hover:text-orange-800">{{ Str::limit($warehouse->email, 25) }}</a>
                                </div>
                                @endif
                                @if(!$warehouse->phone && !$warehouse->email)
                                <span class="text-gray-400 italic">No contact info</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-center">
                            @if($warehouse->is_default)
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                <i class="fas fa-star mr-1"></i>
                                Default
                            </span>
                            @else
                            <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-center">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold
                                {{ $warehouse->is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                <i class="fas {{ $warehouse->is_active ? 'fa-check-circle' : 'fa-times-circle' }} mr-1"></i>
                                {{ $warehouse->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <div class="flex items-center justify-end gap-1.5">
                                {{-- View Details --}}
                                <a href="{{ route('warehouses.show', $warehouse->id) }}"
                                   class="p-2 text-blue-600 bg-blue-50/80 hover:bg-blue-600 hover:text-white rounded-lg border border-blue-100 transition-all duration-150 shadow-xs group"
                                   title="View Details">
                                    <svg class="w-4 h-4 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                </a>

                                {{-- Stock Ledger --}}
                                <a href="{{ route('stock-ledger.index', ['warehouse_id' => $warehouse->id]) }}"
                                   class="p-2 text-emerald-600 bg-emerald-50/80 hover:bg-emerald-600 hover:text-white rounded-lg border border-emerald-100 transition-all duration-150 shadow-xs group"
                                   title="Stock Ledger Activity">
                                    <svg class="w-4 h-4 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                </a>

                                {{-- Edit Warehouse --}}
                                <a href="{{ route('warehouses.edit', $warehouse->id) }}"
                                   class="p-2 text-amber-600 bg-amber-50/80 hover:bg-amber-600 hover:text-white rounded-lg border border-amber-100 transition-all duration-150 shadow-xs group"
                                   title="Edit Warehouse">
                                    <svg class="w-4 h-4 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </a>

                                {{-- Delete Warehouse --}}
                                <button type="button"
                                        onclick="showDeleteConfirm({{ $warehouse->id }}, '{{ addslashes($warehouse->name) }}')"
                                        class="p-2 text-rose-600 bg-rose-50/80 hover:bg-rose-600 hover:text-white rounded-lg border border-rose-100 transition-all duration-150 shadow-xs group"
                                        title="Delete Warehouse">
                                    <svg class="w-4 h-4 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center">
                                <i class="fas fa-warehouse text-gray-400 text-5xl mb-4"></i>
                                <h3 class="text-lg font-semibold text-gray-900 mb-2">No Warehouses Found</h3>
                                <p class="text-gray-600 mb-6">Get started by creating your first warehouse.</p>
                                <a href="{{ route('warehouses.create') }}" class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-orange-500 to-orange-600 text-white rounded-lg hover:from-orange-600 hover:to-orange-700 transition-colors">
                                    <i class="fas fa-plus mr-2"></i>Add Warehouse
                                </a>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination -->
    @if(method_exists($warehouses, 'links'))
    <div class="mt-6">
        {{ $warehouses->appends(request()->query())->links() }}
    </div>
    @endif
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteConfirmModal" class="hidden fixed inset-0 bg-gray-900 bg-opacity-50 z-50 items-center justify-center" style="display: none;">
    <div class="bg-white rounded-xl shadow-2xl max-w-md w-full mx-4 transform transition-all">
        <div class="p-6">
            <div class="flex items-center mb-4">
                <div class="flex-shrink-0 w-12 h-12 bg-red-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-lg font-semibold text-gray-900">Delete Warehouse</h3>
                </div>
            </div>
            <p class="text-sm text-gray-600 mb-2">
                Are you sure you want to delete the warehouse <strong id="deleteWarehouseName"></strong>?
            </p>
            <p class="text-sm text-red-600 mb-2 font-medium">
                <i class="fas fa-exclamation-triangle mr-1"></i>This warehouse cannot be deleted if it has stock transactions.
            </p>
            <p class="text-sm text-gray-500 mb-6">
                This action cannot be undone. All warehouse data will be permanently deleted.
            </p>
            <form id="deleteWarehouseForm" method="POST">
                @csrf
                @method('DELETE')
                <div class="flex justify-end gap-3">
                    <button type="button" onclick="closeDeleteConfirm()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-red-600 border border-transparent rounded-lg hover:bg-red-700 transition-colors">
                        <i class="fas fa-trash mr-2"></i> Delete Warehouse
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function showDeleteConfirm(warehouseId, warehouseName) {
    const modal = document.getElementById('deleteConfirmModal');
    const form = document.getElementById('deleteWarehouseForm');
    const nameElement = document.getElementById('deleteWarehouseName');
    
    nameElement.textContent = warehouseName;
    form.action = '{{ url("warehouses") }}/' + warehouseId;
    
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeDeleteConfirm() {
    const modal = document.getElementById('deleteConfirmModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}

// Close modal when clicking outside
document.getElementById('deleteConfirmModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeDeleteConfirm();
    }
});

// Close modal on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeDeleteConfirm();
    }
});
</script>

<style>
.smooth-transition {
    transition: all 0.3s ease-in-out;
}

@keyframes slideIn {
    from {
        transform: translateX(-100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

.animate-slide-in {
    animation: slideIn 0.3s ease-out;
}
</style>
@endsection
