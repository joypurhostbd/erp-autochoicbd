@extends('layouts.app')

@section('title', 'Create Price Tier - ' . $product->name)

@php
    $hideLayoutAlerts = true;
@endphp

@section('content')
<div class="max-w-2xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <div class="mb-6">
        <a href="{{ route('product-price-tiers.index', $product) }}" class="text-orange-600 hover:text-orange-700">
            <i class="fas fa-arrow-left mr-2"></i> Back to Price Tiers
        </a>
    </div>

    <div class="bg-white shadow-lg rounded-lg overflow-hidden">
        <div class="px-6 py-4 bg-gradient-to-r from-{{ $tierType === 'customer_group' ? 'purple' : 'blue' }}-500 to-{{ $tierType === 'customer_group' ? 'purple' : 'blue' }}-600">
            <h1 class="text-2xl font-bold text-white">Create {{ $tierType === 'customer_group' ? 'Customer Group' : 'Quantity-Based' }} Price Tier</h1>
            <p class="text-{{ $tierType === 'customer_group' ? 'purple' : 'blue' }}-100 mt-1">{{ $product->name }}</p>
        </div>

        <form action="{{ route('product-price-tiers.store', $product) }}" method="POST" class="p-6">
            @csrf
            <input type="hidden" name="tier_type" value="{{ $tierType }}">

            <div class="space-y-6">
                @if($tierType === 'customer_group')
                    <div>
                        <label for="tier_name" class="block text-sm font-medium text-gray-700 mb-2">
                            Group Name <span class="text-red-500">*</span>
                        </label>
                        <select name="tier_name" id="tier_name" required class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                            <option value="Retail">Retail</option>
                            <option value="Wholesale">Wholesale</option>
                            <option value="VIP">VIP</option>
                        </select>
                        <input type="hidden" name="tier_key" id="tier_key">
                        <p class="mt-1 text-xs text-gray-500">The tier key will be auto-generated from the group name</p>
                    </div>
                @else
                    <div>
                        <label for="tier_name" class="block text-sm font-medium text-gray-700 mb-2">
                            Tier Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="tier_name" id="tier_name" value="{{ old('tier_name') }}" required
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm"
                            placeholder="e.g., Bulk 10+, Bulk 50+">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="min_quantity" class="block text-sm font-medium text-gray-700 mb-2">
                                Min Quantity <span class="text-red-500">*</span>
                            </label>
                            <input type="number" name="min_quantity" id="min_quantity" value="{{ old('min_quantity') }}" step="1" min="0" required
                                class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                        </div>
                        <div>
                            <label for="max_quantity" class="block text-sm font-medium text-gray-700 mb-2">
                                Max Quantity (leave empty for unlimited)
                            </label>
                            <input type="number" name="max_quantity" id="max_quantity" value="{{ old('max_quantity') }}" step="1" min="0"
                                class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                        </div>
                    </div>
                @endif

                <div>
                    <label for="price" class="block text-sm font-medium text-gray-700 mb-2">
                        Price <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <span class="text-gray-500 sm:text-sm">$</span>
                        </div>
                        <input type="number" name="price" id="price" value="{{ old('price') }}" step="0.01" min="0" required
                            class="block w-full pl-7 rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm"
                            placeholder="0.00">
                    </div>
                </div>

                <div>
                    <label class="flex items-center">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }}
                            class="rounded border-gray-300 text-orange-600 focus:ring-orange-500">
                        <span class="ml-2 text-sm text-gray-700">Active</span>
                    </label>
                </div>

                <div class="flex items-center justify-end space-x-3 pt-6 border-t border-gray-200">
                    <a href="{{ route('product-price-tiers.index', $product) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                        Cancel
                    </a>
                    <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700">
                        <i class="fas fa-save mr-2"></i> Create Price Tier
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

@if($tierType === 'customer_group')
<script>
document.getElementById('tier_name').addEventListener('change', function() {
    document.getElementById('tier_key').value = this.value.toLowerCase();
});
// Set initial value
document.getElementById('tier_key').value = document.getElementById('tier_name').value.toLowerCase();
</script>
@endif
@endsection









