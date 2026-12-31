@extends('app')

@section('content')
<div class="p-6 max-w-xl">
    <h1 class="text-2xl font-bold mb-6">Price Tiers</h1>
    <form method="POST" action="{{ route('product-price-tiers.store', request()->route('product')) }}" class="p-4 border rounded-lg bg-gray-50 mb-6">
        @csrf
        <div class="grid grid-cols-2 gap-3">
            <input type="number" name="min_quantity" placeholder="Min Quantity" required min="1" class="border rounded p-2">
            <input type="number" name="price" placeholder="Price" required step="0.01" class="border rounded p-2">
            <select name="type" class="border rounded p-2"><option value="fixed">Fixed</option><option value="discount">Discount</option></select>
            <input type="text" name="customer_group" placeholder="Group (optional)" class="border rounded p-2">
        </div>
        <button type="submit" class="mt-2 bg-orange-600 text-white px-4 py-1 rounded">Add Tier</button>
    </form>
    <table class="w-full border">
        <thead class="bg-gray-100"><tr><th class="p-2">Min Qty</th><th class="p-2">Price</th><th class="p-2">Type</th><th class="p-2">Group</th><th class="p-2">Actions</th></tr></thead>
        <tbody>
            @foreach($tiers as $tier)
            <tr class="border-t"><td class="p-2">{{ $tier->min_quantity }}</td><td class="p-2">{{ number_format($tier->price, 2) }}</td><td class="p-2">{{ ucfirst($tier->type) }}</td><td class="p-2">{{ $tier->customer_group ?? '-' }}</td>
                <td class="p-2"><form method="POST" action="{{ route('product-price-tiers.destroy', [request()->route('product'), $tier]) }}" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="text-red-600">Delete</button></form></td></tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
