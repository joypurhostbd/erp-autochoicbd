@extends('layouts.app')

@section('title', 'Variant Details - ' . $variant->name)

@section('content')
<div class="max-w-4xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between mb-6">
        <div class="flex items-center space-x-2">
            <a href="{{ route('products.variants.index', $product) }}" class="text-orange-600 hover:text-orange-700">
                <i class="fas fa-arrow-left"></i>
            </a>
            <h1 class="text-3xl font-bold text-gray-900">Variant Details</h1>
        </div>
        <div class="flex space-x-2">
            @hasPermission('products.edit')
            <a href="{{ route('products.variants.edit', [$product, $variant]) }}" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                <i class="fas fa-edit mr-2"></i>Edit
            </a>
            @endhasPermission
        </div>
    </div>

    <div class="bg-white shadow-lg rounded-lg overflow-hidden">
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    @if($variant->image)
                        <img src="{{ Storage::url($variant->image) }}" alt="{{ $variant->name }}" class="w-full h-64 object-cover rounded-lg">
                    @else
                        <div class="w-full h-64 bg-gray-200 rounded-lg flex items-center justify-center">
                            <i class="fas fa-image text-gray-400 text-4xl"></i>
                        </div>
                    @endif
                </div>
                <div>
                    <h2 class="text-2xl font-bold text-gray-900 mb-4">{{ $variant->name ?: $variant->display_name }}</h2>
                    <dl class="space-y-4">
                        <div>
                            <dt class="text-sm font-medium text-gray-500">SKU</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $variant->sku_or_generated }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Barcode</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $variant->barcode ?: 'N/A' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Price</dt>
                            <dd class="mt-1 text-lg font-semibold text-gray-900">${{ number_format($variant->price, 2) }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Cost</dt>
                            <dd class="mt-1 text-sm text-gray-900">${{ number_format($variant->cost, 2) }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Stock Quantity</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $variant->stock_quantity }}</dd>
                        </div>
                        @if($variant->warehouse)
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Warehouse</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $variant->warehouse->name }}</dd>
                        </div>
                        @endif
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Status</dt>
                            <dd class="mt-1">
                                @if($variant->is_active)
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Active</span>
                                @else
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">Inactive</span>
                                @endif
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            @if($variant->attributeValues->count() > 0)
            <div class="mt-6 pt-6 border-t border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Attributes</h3>
                <div class="flex flex-wrap gap-2">
                    @foreach($variant->attributeValues as $value)
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-orange-100 text-orange-800">
                            {{ $value->attribute->name }}: {{ $value->display_value ?: $value->value }}
                        </span>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection









