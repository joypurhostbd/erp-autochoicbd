@extends('app')

@section('content')
<div class="p-6 max-w-2xl">
    <h1 class="text-2xl font-bold mb-6">Create Composite Product</h1>
    <form method="POST" action="{{ route('composite-products.store') }}" class="space-y-4">
        @csrf
        <div class="grid grid-cols-2 gap-4">
            <input type="text" name="name" placeholder="Name *" required class="border rounded-lg p-2.5">
            <input type="text" name="sku" placeholder="SKU" class="border rounded-lg p-2.5">
            <input type="number" name="price" step="0.01" value="0" placeholder="Price" class="border rounded-lg p-2.5">
            <div class="flex items-center"><label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" checked> Active</label></div>
        </div>
        <div><label class="block text-sm font-medium mb-1">Description</label><textarea name="description" rows="2" class="w-full border rounded-lg p-2.5"></textarea></div>
        <div class="border-t pt-4"><h3 class="font-semibold mb-2">Bundle Items</h3>
            <div id="items-container" class="space-y-2">
                <div class="flex gap-2 items-center">
                    <select name="items[0][product_id]" class="border rounded p-2 flex-1">
                        <option value="">Select Product</option>
                        @foreach(\App\Modules\Product\Models\Product::where('is_active', true)->get() as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                    </select>
                    <input type="number" name="items[0][quantity]" value="1" min="1" class="border rounded p-2 w-24">
                </div>
            </div>
            <button type="button" onclick="addItem()" class="mt-2 text-orange-600 text-sm">+ Add Item</button>
        </div>
        <button type="submit" class="bg-orange-600 text-white px-6 py-2.5 rounded-lg">Save</button>
    </form>
</div>
<script>let itemIdx=1;function addItem(){const d=document.createElement('div');d.className='flex gap-2 items-center';d.innerHTML=document.getElementById('items-container').children[0].innerHTML.replaceAll('items[0]','items['+itemIdx+']').replaceAll('value="1"','');document.getElementById('items-container').appendChild(d);itemIdx++}</script>
@endsection
