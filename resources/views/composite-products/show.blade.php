@extends('layouts.app')

@section('title', 'Composite Product Details')

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between mb-6">
        <div class="flex items-center space-x-2">
            <a href="{{ route('composite-products.index') }}" class="text-orange-600 hover:text-orange-700">
                <i class="fas fa-arrow-left"></i>
            </a>
            <h1 class="text-3xl font-bold text-gray-900">Composite Product Details</h1>
        </div>
        <div class="flex space-x-2">
            @hasPermission('products.edit')
            <a href="{{ route('composite-products.edit', $compositeProduct) }}" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                <i class="fas fa-edit mr-2"></i>Edit
            </a>
            @endhasPermission
        </div>
    </div>

    <div class="bg-white shadow-lg rounded-lg overflow-hidden">
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <h2 class="text-2xl font-bold text-gray-900 mb-4">{{ $compositeProduct->name }}</h2>
                    <dl class="space-y-4">
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Base Product</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $compositeProduct->product->name }} ({{ $compositeProduct->product->sku }})</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Bundle Price</dt>
                            <dd class="mt-1 text-lg font-semibold text-gray-900">{{ number_format($compositeProduct->final_price, 2) }} {{ $storeCurrency ?? 'BDT' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Price Calculation</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                @if($compositeProduct->use_component_prices)
                                    Calculated from components
                                @else
                                    Fixed bundle price
                                @endif
                            </dd>
                        </div>
                        @if($compositeProduct->description)
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Description</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $compositeProduct->description }}</dd>
                        </div>
                        @endif
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Status</dt>
                            <dd class="mt-1">
                                @if($compositeProduct->is_active)
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Active</span>
                                @else
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">Inactive</span>
                                @endif
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            <!-- Components -->
            <div class="mt-6 pt-6 border-t border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Components</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Product</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Variant</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Quantity</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Price Override</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Item Price</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($compositeProduct->items as $item)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $item->product->name }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    @if($item->variant)
                                        {{ $item->variant->name }}
                                    @else
                                        <span class="text-gray-400">N/A</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 text-right">{{ $item->quantity }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 text-right">
                                    {{ $item->price_override ? number_format($item->price_override, 2) . ' ' . ($storeCurrency ?? 'BDT') : '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 text-right">{{ number_format($item->item_price, 2) }} {{ $storeCurrency ?? 'BDT' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection









