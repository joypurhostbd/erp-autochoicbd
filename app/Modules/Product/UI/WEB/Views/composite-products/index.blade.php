@extends('app')

@section('content')
<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Composite Products</h1>
    <a href="{{ route('composite-products.create') }}" class="bg-orange-600 text-white px-4 py-2 rounded-lg inline-block mb-4">Add Composite</a>
    <table class="w-full border rounded-lg">
        <thead class="bg-gray-100"><tr>
            <th class="p-2 text-left">Name</th><th class="p-2">SKU</th><th class="p-2 text-right">Price</th><th class="p-2 text-center">Items</th><th class="p-2">Actions</th>
        </tr></thead>
        <tbody>
            @foreach(\App\Modules\Product\Models\CompositeProduct::withCount('items')->latest()->get() as $c)
            <tr class="border-t">
                <td class="p-2">{{ $c->name }}</td><td class="p-2">{{ $c->sku ?? '-' }}</td>
                <td class="p-2 text-right">{{ number_format($c->price, 2) }}</td><td class="p-2 text-center">{{ $c->items_count }}</td>
                <td class="p-2"><a href="{{ route('composite-products.show', $c) }}" class="text-blue-600 mr-2">View</a></td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
