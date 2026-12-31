@extends('layouts.app')

@section('title', 'View Product Attribute')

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
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-bold text-white">Product Attribute Details</h1>
                <div class="flex items-center space-x-2">
                    @hasPermission('products.edit')
                    <a href="{{ route('product-attributes.edit', $productAttribute) }}" class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-orange-600 bg-white hover:bg-orange-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-white">
                        <i class="fas fa-edit mr-2"></i> Edit
                    </a>
                    @endhasPermission
                </div>
            </div>
        </div>

        <div class="p-6">
            <dl class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                <div>
                    <dt class="text-sm font-medium text-gray-500">Name</dt>
                    <dd class="mt-1 text-sm text-gray-900">{{ $productAttribute->name }}</dd>
                </div>

                <div>
                    <dt class="text-sm font-medium text-gray-500">Slug</dt>
                    <dd class="mt-1 text-sm text-gray-900 font-mono">{{ $productAttribute->slug }}</dd>
                </div>

                <div>
                    <dt class="text-sm font-medium text-gray-500">Type</dt>
                    <dd class="mt-1">
                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                            {{ ucfirst($productAttribute->type) }}
                        </span>
                    </dd>
                </div>

                <div>
                    <dt class="text-sm font-medium text-gray-500">Required</dt>
                    <dd class="mt-1">
                        @if($productAttribute->is_required)
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Required</span>
                        @else
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">Optional</span>
                        @endif
                    </dd>
                </div>

                <div>
                    <dt class="text-sm font-medium text-gray-500">Sort Order</dt>
                    <dd class="mt-1 text-sm text-gray-900">{{ $productAttribute->sort_order }}</dd>
                </div>
            </dl>

            @if($productAttribute->type === 'select' && $productAttribute->values->count() > 0)
                <div class="mt-8 border-t border-gray-200 pt-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Attribute Values</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach($productAttribute->values as $value)
                            <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                                <div class="flex items-center justify-between mb-2">
                                    <div class="flex items-center space-x-2">
                                        @if($value->color_code)
                                            <span class="w-6 h-6 rounded-full border-2 border-gray-300" style="background-color: {{ $value->color_code }}"></span>
                                        @endif
                                        <span class="text-sm font-medium text-gray-900">{{ $value->display_value ?: $value->value }}</span>
                                    </div>
                                </div>
                                <div class="text-xs text-gray-500">
                                    Value: <span class="font-mono">{{ $value->value }}</span>
                                </div>
                                <div class="text-xs text-indigo-700 mt-1">
                                    Base Qty per Unit: <span class="font-semibold">{{ rtrim(rtrim(number_format((float) ($value->unit_quantity ?? 1), 4, '.', ''), '0'), '.') }}</span>
                                </div>
                                @if($value->image)
                                    <div class="mt-2">
                                        <img src="{{ url('/storage/' . $value->image) }}" alt="{{ $value->value }}" class="h-16 w-16 object-cover rounded border border-gray-300">
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection









