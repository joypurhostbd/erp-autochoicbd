@extends('app')

@section('content')
<div class="p-6 max-w-2xl">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">{{ $composite->name }}</h1>
        <div>
            <form method="POST" action="{{ route('composite-products.destroy', $composite) }}" onsubmit="return confirm('Delete?')">
                @csrf @method('DELETE')
                <button class="bg-red-600 text-white px-4 py-2 rounded-lg">Delete</button>
            </form>
        </div>
    </div>
    <div class="grid grid-cols-2 gap-4 mb-6">
        <div><p class="text-gray-500">SKU</p><p class="font-medium">{{ $composite->sku ?? '-' }}</p></div>
        <div><p class="text-gray-500">Price</p><p class="font-medium">{{ number_format($composite->price, 2) }}</p></div>
    </div>
    <h3 class="font-semibold mb-2">Items</h3>
    <table class="w-full border"><thead class="bg-gray-100"><tr><th class="p-2 text-left">Product</th><th class="p-2 text-right">Qty</th></tr></thead>
        <tbody>@foreach($composite->items as $item)<tr class="border-t"><td class="p-2">{{ $item->product->name ?? '-' }}</td><td class="p-2 text-right">{{ $item->quantity }}</td></tr>@endforeach</tbody>
    </table>
    <a href="{{ route('composite-products.index') }}" class="mt-6 inline-block text-orange-600">Back</a>
</div>
@endsection
