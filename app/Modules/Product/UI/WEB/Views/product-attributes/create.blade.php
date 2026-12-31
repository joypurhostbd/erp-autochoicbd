@extends('app')

@section('content')
<div class="p-6 max-w-2xl">
    <h1 class="text-2xl font-bold mb-6">Create Attribute</h1>
    <form method="POST" action="{{ route('product-attributes.store') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium">Name *</label>
                <input type="text" name="name" required class="w-full border rounded-lg p-2.5 focus:ring-2 focus:ring-orange-500">
            </div>
            <div>
                <label class="block text-sm font-medium">Type</label>
                <select name="type" class="w-full border rounded-lg p-2.5 focus:ring-2 focus:ring-orange-500">
                    <option value="select">Select</option>
                    <option value="text">Text</option>
                    <option value="number">Number</option>
                    <option value="color">Color</option>
                    <option value="image">Image</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium">Sort Order</label>
                <input type="number" name="sort_order" value="0" class="w-full border rounded-lg p-2.5">
            </div>
            <div class="flex items-center pt-5">
                <label class="flex items-center gap-2"><input type="checkbox" name="is_required" value="1"> Required</label>
            </div>
        </div>

        <div class="border-t pt-4">
            <h3 class="font-semibold mb-2">Values</h3>
            <div id="values-container" class="space-y-2">
                <div class="value-row flex gap-2 items-center">
                    <input type="text" name="values[0][value]" placeholder="Value" class="border rounded-lg p-2 flex-1">
                    <input type="text" name="values[0][display_value]" placeholder="Display" class="border rounded-lg p-2 flex-1">
                    <input type="text" name="values[0][color_code]" placeholder="#hex" class="border rounded-lg p-2 w-24">
                    <input type="number" name="values[0][sort_order]" value="0" class="border rounded-lg p-2 w-20">
                    <button type="button" onclick="removeValue(this)" class="text-red-500 px-2">x</button>
                </div>
            </div>
            <button type="button" onclick="addValue()" class="mt-2 text-orange-600 hover:underline text-sm">+ Add Value</button>
        </div>

        <button type="submit" class="bg-orange-600 text-white px-6 py-2.5 rounded-lg hover:bg-orange-700 transition">Save Attribute</button>
    </form>
</div>

<script>
let valueIndex = 1;
function addValue() {
    const container = document.getElementById('values-container');
    const row = document.createElement('div');
    row.className = 'value-row flex gap-2 items-center';
    row.innerHTML = `<input type="text" name="values[${valueIndex}][value]" placeholder="Value" class="border rounded-lg p-2 flex-1">
        <input type="text" name="values[${valueIndex}][display_value]" placeholder="Display" class="border rounded-lg p-2 flex-1">
        <input type="text" name="values[${valueIndex}][color_code]" placeholder="#hex" class="border rounded-lg p-2 w-24">
        <input type="number" name="values[${valueIndex}][sort_order]" value="0" class="border rounded-lg p-2 w-20">
        <button type="button" onclick="removeValue(this)" class="text-red-500 px-2">x</button>`;
    container.appendChild(row);
    valueIndex++;
}
function removeValue(btn) { btn.parentElement.remove(); }
</script>
@endsection
