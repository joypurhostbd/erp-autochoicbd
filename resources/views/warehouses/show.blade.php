@php
    $hideLayoutAlerts = true;
@endphp
@extends('layouts.app')

@section('title', 'Warehouse Details')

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
                    <h1 class="text-3xl font-bold text-gray-900">{{ $warehouse->name }}</h1>
                    <p class="text-sm text-gray-600 mt-1">Warehouse Code: {{ $warehouse->code }}</p>
                    @if($warehouse->is_default)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-800 mt-1">
                        <i class="fas fa-star mr-1"></i> Default Warehouse
                    </span>
                    @endif
                </div>
            </div>
            <div class="flex items-center space-x-3">
                <a href="{{ route('warehouses.edit', $warehouse->id) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                    <i class="fas fa-edit mr-2"></i> Edit
                </a>
                <a href="{{ route('warehouses.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 smooth-transition">
                    <i class="fas fa-arrow-left mr-2"></i> Back
                </a>
            </div>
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

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Warehouse Information Card -->
            <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
                <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-200">
                    <div class="w-12 h-12 bg-gradient-to-r from-orange-500 to-orange-600 rounded-xl flex items-center justify-center shadow-md">
                        <i class="fas fa-warehouse text-white text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">Warehouse Information</h2>
                        <p class="text-sm text-gray-600">Basic details and code</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-warehouse mr-1 text-gray-400"></i>Warehouse Name
                        </label>
                        <p class="text-sm font-semibold text-gray-900">{{ $warehouse->name }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-hashtag mr-1 text-gray-400"></i>Warehouse Code
                        </label>
                        <p class="text-sm font-semibold text-gray-900 font-mono">{{ $warehouse->code }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-toggle-on mr-1 text-gray-400"></i>Status
                        </label>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold
                            {{ $warehouse->is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                            <i class="fas {{ $warehouse->is_active ? 'fa-check-circle' : 'fa-times-circle' }} mr-1"></i>
                            {{ $warehouse->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-star mr-1 text-gray-400"></i>Default Warehouse
                        </label>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold
                            {{ $warehouse->is_default ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800' }}">
                            <i class="fas {{ $warehouse->is_default ? 'fa-star' : 'fa-star-o' }} mr-1"></i>
                            {{ $warehouse->is_default ? 'Yes' : 'No' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Address Information Card -->
            @if($warehouse->address || $warehouse->city || $warehouse->state || $warehouse->zip_code || $warehouse->country)
            <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
                <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-200">
                    <div class="w-12 h-12 bg-gradient-to-r from-blue-500 to-blue-600 rounded-xl flex items-center justify-center shadow-md">
                        <i class="fas fa-map-marker-alt text-white text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">Address Information</h2>
                        <p class="text-sm text-gray-600">Physical location details</p>
                    </div>
                </div>

                <div class="space-y-3">
                    @if($warehouse->address)
                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-home mr-1 text-gray-400"></i>Street Address
                        </label>
                        <p class="text-sm text-gray-900">{{ $warehouse->address }}</p>
                    </div>
                    @endif

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @if($warehouse->city)
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">
                                <i class="fas fa-city mr-1 text-gray-400"></i>City
                            </label>
                            <p class="text-sm text-gray-900">{{ $warehouse->city }}</p>
                        </div>
                        @endif

                        @if($warehouse->state)
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">
                                <i class="fas fa-map mr-1 text-gray-400"></i>State/Province
                            </label>
                            <p class="text-sm text-gray-900">{{ $warehouse->state }}</p>
                        </div>
                        @endif

                        @if($warehouse->zip_code)
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">
                                <i class="fas fa-mail-bulk mr-1 text-gray-400"></i>Zip/Postal Code
                            </label>
                            <p class="text-sm text-gray-900">{{ $warehouse->zip_code }}</p>
                        </div>
                        @endif

                        @if($warehouse->country)
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">
                                <i class="fas fa-globe mr-1 text-gray-400"></i>Country
                            </label>
                            <p class="text-sm text-gray-900">{{ $warehouse->country }}</p>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
            @endif

            <!-- Contact Information Card -->
            @if($warehouse->phone || $warehouse->email)
            <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
                <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-200">
                    <div class="w-12 h-12 bg-gradient-to-r from-green-500 to-green-600 rounded-xl flex items-center justify-center shadow-md">
                        <i class="fas fa-phone text-white text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">Contact Information</h2>
                        <p class="text-sm text-gray-600">Phone and email details</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @if($warehouse->phone)
                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-phone mr-1 text-gray-400"></i>Phone
                        </label>
                        <a href="tel:{{ $warehouse->phone }}" class="text-sm text-orange-600 hover:text-orange-800">{{ $warehouse->phone }}</a>
                    </div>
                    @endif

                    @if($warehouse->email)
                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-envelope mr-1 text-gray-400"></i>Email
                        </label>
                        <a href="mailto:{{ $warehouse->email }}" class="text-sm text-orange-600 hover:text-orange-800">{{ $warehouse->email }}</a>
                    </div>
                    @endif
                </div>
            </div>
            @endif

            <!-- Description Card -->
            @if($warehouse->description)
            <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
                <div class="flex items-center space-x-3 mb-4">
                    <div class="w-12 h-12 bg-gradient-to-r from-purple-500 to-purple-600 rounded-xl flex items-center justify-center shadow-md">
                        <i class="fas fa-align-left text-white text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">Description</h2>
                    </div>
                </div>
                <p class="text-sm text-gray-700 whitespace-pre-wrap">{{ $warehouse->description }}</p>
            </div>
            @endif
        </div>

        <!-- Sidebar -->
        <div class="lg:col-span-1 space-y-6">
            <!-- Quick Stats Card -->
            <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6 sticky top-6">
                <div class="flex items-center space-x-3 mb-6 pb-4 border-b border-gray-200">
                    <div class="w-12 h-12 bg-gradient-to-r from-orange-500 to-orange-600 rounded-xl flex items-center justify-center shadow-md">
                        <i class="fas fa-chart-bar text-white text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">Quick Stats</h2>
                        <p class="text-sm text-gray-600">Stock activity summary</p>
                    </div>
                </div>

                <div class="space-y-4">
                    @php
                        $stockLedgerCount = $warehouse->stockLedgers()->count();
                        $productsCount = \App\Modules\Inventory\Models\StockLedger::where('warehouse_id', $warehouse->id)
                            ->distinct('product_id')
                            ->count('product_id');
                    @endphp
                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-boxes mr-1 text-gray-400"></i>Total Transactions
                        </label>
                        <p class="text-2xl font-bold text-gray-900">{{ number_format($stockLedgerCount) }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-1">
                            <i class="fas fa-box mr-1 text-gray-400"></i>Products Tracked
                        </label>
                        <p class="text-2xl font-bold text-gray-900">{{ number_format($productsCount) }}</p>
                    </div>
                </div>
            </div>

            <!-- Quick Actions Card -->
            <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6">
                <div class="flex items-center space-x-3 mb-4">
                    <div class="w-12 h-12 bg-gradient-to-r from-orange-500 to-orange-600 rounded-xl flex items-center justify-center shadow-md">
                        <i class="fas fa-bolt text-white text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">Quick Actions</h2>
                    </div>
                </div>

                <div class="space-y-3">
                    <a href="{{ route('stock-ledger.index', ['warehouse_id' => $warehouse->id]) }}" class="block w-full text-center px-4 py-2 bg-gradient-to-r from-orange-500 to-orange-600 text-white rounded-lg hover:from-orange-600 hover:to-orange-700 transition-colors">
                        <i class="fas fa-book mr-2"></i>View Stock Ledger
                    </a>
                    <a href="{{ route('warehouses.edit', $warehouse->id) }}" class="block w-full text-center px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                        <i class="fas fa-edit mr-2"></i>Edit Warehouse
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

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


