@extends('layouts.app')

@section('title', 'Create Composite Product')

@php
    $hideLayoutAlerts = true;
@endphp

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <div class="flex items-center space-x-2 mb-6">
        <a href="{{ route('composite-products.index') }}" class="text-orange-600 hover:text-orange-700">
            <i class="fas fa-arrow-left"></i>
        </a>
        <h1 class="text-3xl font-bold text-gray-900">Create Composite Product</h1>
    </div>

    @if(session('info'))
        <div class="mb-6 bg-blue-50 border-l-4 border-blue-500 text-blue-800 px-6 py-4 rounded-lg">
            {{ session('info') }}
        </div>
    @endif

    @if(session('error'))
        <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-800 px-6 py-4 rounded-lg">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-800 px-6 py-4 rounded-lg">
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('composite-products.store') }}" method="POST" class="bg-white shadow-lg rounded-lg p-6">
        @csrf

        <div class="space-y-6">
            <div>
                <label for="product_id" class="block text-sm font-medium text-gray-700 mb-2">Base Product *</label>
                <select name="product_id" id="product_id" required class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                    <option value="">Select Product</option>
                    @foreach($baseProducts as $product)
                        <option value="{{ $product->id }}" {{ (int) old('product_id', $prefillProductId ?? 0) === $product->id ? 'selected' : '' }}>
                            {{ $product->name }} ({{ $product->sku }})
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-gray-500">The product record that represents this bundle in inventory and sales</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-2">Bundle Name *</label>
                    <input type="text" name="name" id="name" value="{{ old('name') }}" required class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                </div>

                <div>
                    <label for="price" class="block text-sm font-medium text-gray-700 mb-2">Bundle Price ({{ $storeCurrency ?? 'BDT' }})</label>
                    <input type="number" step="0.01" min="0" name="price" id="price" value="{{ old('price', 0) }}" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                    <p class="mt-1 text-xs text-gray-500">Used when "Calculate price from components" is off. Leave 0 to use component totals.</p>
                </div>
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                <textarea name="description" id="description" rows="3" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">{{ old('description') }}</textarea>
            </div>

            <div class="flex items-center">
                <input type="hidden" name="use_component_prices" value="0">
                <input type="checkbox" name="use_component_prices" id="use_component_prices" value="1" {{ old('use_component_prices', '1') ? 'checked' : '' }} class="h-4 w-4 text-orange-600 focus:ring-orange-500 border-gray-300 rounded">
                <label for="use_component_prices" class="ml-2 block text-sm text-gray-900">Calculate price from components</label>
            </div>

            <div class="flex items-center">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', '1') ? 'checked' : '' }} class="h-4 w-4 text-orange-600 focus:ring-orange-500 border-gray-300 rounded">
                <label for="is_active" class="ml-2 block text-sm text-gray-900">Active</label>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Components *</label>
                <div id="components-container" class="space-y-4"></div>
                <button type="button" onclick="addComponent()" class="mt-4 px-4 py-2 bg-gray-200 text-gray-700 rounded-md hover:bg-gray-300">
                    <i class="fas fa-plus mr-2"></i>Add Component
                </button>
            </div>
        </div>

        <div class="mt-6 flex items-center justify-end space-x-3">
            <a href="{{ route('composite-products.index') }}" class="px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                Cancel
            </a>
            <button type="submit" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-orange-600 hover:bg-orange-700">
                Create Composite Product
            </button>
        </div>
    </form>
</div>

@php
    $initialRows = old('items', [['product_id' => '', 'variant_id' => '', 'quantity' => 1, 'price_override' => '']]);
@endphp
<script>
const compositeInitialRows = @json(array_values($initialRows));
</script>
@include('composite-products.partials.component-scripts', ['componentProducts' => $componentProducts, 'variantsByProduct' => $variantsByProduct, 'componentIndex' => count($initialRows)])
@endsection
