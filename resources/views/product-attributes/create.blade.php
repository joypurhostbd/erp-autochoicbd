@extends('layouts.app')

@section('title', 'Create Product Attribute')

@php
    $hideLayoutAlerts = true;
@endphp

@section('content')
<div class="max-w-4xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <div class="mb-6">
        <a href="{{ route('product-attributes.index') }}" class="text-orange-600 hover:text-orange-700">
            <i class="fas fa-arrow-left mr-2"></i> Back to Attributes
        </a>
    </div>

    <div class="bg-white shadow-lg rounded-lg overflow-hidden">
        <div class="px-6 py-4 bg-gradient-to-r from-orange-500 to-orange-600">
            <h1 class="text-2xl font-bold text-white">Create Product Attribute</h1>
        </div>

        <form action="{{ route('product-attributes.store') }}" method="POST" enctype="multipart/form-data" class="p-6">
            @csrf

            <div class="space-y-6">
                <!-- Name -->
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                        Attribute Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="name" id="name" value="{{ old('name') }}" required
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('name') border-red-300 @enderror">
                    @error('name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Slug -->
                <div>
                    <label for="slug" class="block text-sm font-medium text-gray-700 mb-2">
                        Slug (auto-generated if empty)
                    </label>
                    <input type="text" name="slug" id="slug" value="{{ old('slug') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('slug') border-red-300 @enderror">
                    @error('slug')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Type -->
                <div>
                    <label for="type" class="block text-sm font-medium text-gray-700 mb-2">
                        Attribute Type <span class="text-red-500">*</span>
                    </label>
                    <select name="type" id="type" required onchange="toggleValuesSection()"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('type') border-red-300 @enderror">
                        @foreach(\App\Modules\Product\Models\ProductAttribute::getTypes() as $key => $label)
                            <option value="{{ $key }}" {{ old('type', 'select') == $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="mt-2 text-sm text-gray-600 rounded-lg bg-orange-50 border border-orange-100 px-3 py-2">
                        For options like <strong>Small / Medium / Large / XL</strong> or <strong>Red / Blue</strong>, keep type as <strong>Select</strong>, then use <strong>Add Value</strong> below for each option.
                    </p>
                    <p class="mt-2 text-sm text-indigo-700 rounded-lg bg-indigo-50 border border-indigo-100 px-3 py-2">
                        Set <strong>Base Qty per Unit</strong> on each value to define conversion. Example: value <strong>Box</strong> with qty <strong>12</strong> means 1 box = 12 pieces in stock calculations.
                    </p>
                    @error('type')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Required -->
                <div>
                    <label class="flex items-center">
                        <input type="checkbox" name="is_required" value="1" {{ old('is_required') ? 'checked' : '' }}
                            class="rounded border-gray-300 text-orange-600 focus:ring-orange-500">
                        <span class="ml-2 text-sm text-gray-700">Required attribute</span>
                    </label>
                </div>

                <!-- Sort Order -->
                <div>
                    <label for="sort_order" class="block text-sm font-medium text-gray-700 mb-2">
                        Sort Order
                    </label>
                    <input type="number" name="sort_order" id="sort_order" value="{{ old('sort_order', 0) }}" min="0"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                </div>

                <!-- Values Section (for select type) -->
                <div id="valuesSection" style="display: block;">
                    <div class="border-t border-gray-200 pt-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-medium text-gray-900">Attribute Values</h3>
                            <button type="button" onclick="addValueRow()" class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-white bg-orange-600 hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500">
                                <i class="fas fa-plus mr-2"></i> Add Value
                            </button>
                        </div>

                        <div id="valuesContainer" class="space-y-4">
                            <!-- Values will be added here dynamically -->
                        </div>
                    </div>
                </div>

                <!-- Form Actions -->
                <div class="flex items-center justify-end space-x-3 pt-6 border-t border-gray-200">
                    <a href="{{ route('product-attributes.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">
                        Cancel
                    </a>
                    <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700">
                        <i class="fas fa-save mr-2"></i> Create Attribute
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
let valueIndex = 0;

function toggleValuesSection() {
    const valuesSection = document.getElementById('valuesSection');
    valuesSection.style.display = 'block';
    if (document.getElementById('valuesContainer').children.length === 0) {
        addValueRow();
    }
}

function addValueRow() {
    const container = document.getElementById('valuesContainer');
    const index = valueIndex++;
    
    const row = document.createElement('div');
    row.className = 'bg-gray-50 p-4 rounded-lg border border-gray-200';
    row.setAttribute('data-attribute-value-row', '1');
    row.innerHTML = `
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Value <span class="text-red-500">*</span></label>
                <input type="text" name="values[${index}][value]" required
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Display Value</label>
                <input type="text" name="values[${index}][display_value]"
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Base Qty per Unit <span class="text-red-500">*</span></label>
                <input type="number" step="0.0001" min="0.0001" name="values[${index}][unit_quantity]" value="1" required
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                <p class="mt-1 text-xs text-gray-500">Use 1 for normal values, 12 for box-of-12, 50 for pack-of-50, etc.</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Color Code (optional)</label>
                <input type="text" name="values[${index}][color_code]" placeholder="#ff6600"
                    class="block w-full h-10 rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Image (for image type)</label>
                <input type="file" name="values[${index}][image]" accept="image/*"
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
            </div>
        </div>
        <div class="mt-4 flex justify-end">
            <button type="button" onclick="this.closest('[data-attribute-value-row]').remove()" class="text-red-600 hover:text-red-800 text-sm">
                <i class="fas fa-trash mr-1"></i> Remove
            </button>
        </div>
    `;
    
    container.appendChild(row);
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    toggleValuesSection();
});
</script>
@endsection









