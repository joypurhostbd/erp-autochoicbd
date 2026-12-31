@extends('app')

@section('content')
<div class="p-6 max-w-2xl">
    <h1 class="text-2xl font-bold mb-6">Edit Attribute: {{ $attribute->name }}</h1>
    <form method="POST" action="{{ route('product-attributes.update', $attribute) }}" enctype="multipart/form-data" class="space-y-4">
        @csrf @method('PUT')
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium">Name *</label>
                <input type="text" name="name" value="{{ $attribute->name }}" required class="w-full border rounded-lg p-2.5">
            </div>
            <div>
                <label class="block text-sm font-medium">Type</label>
                <select name="type" class="w-full border rounded-lg p-2.5">
                    @foreach(['select','text','number','color','image'] as $t)
                        <option value="{{ $t }}" {{ $attribute->type === $t ? 'selected' : '' }}>{{ ucfirst($t) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium">Sort Order</label>
                <input type="number" name="sort_order" value="{{ $attribute->sort_order }}" class="w-full border rounded-lg p-2.5">
            </div>
            <div class="flex items-center pt-5">
                <label class="flex items-center gap-2"><input type="checkbox" name="is_required" value="1" {{ $attribute->is_required ? 'checked' : '' }}> Required</label>
            </div>
        </div>

        <div class="border-t pt-4">
            <h3 class="font-semibold mb-2">Values</h3>
            <div id="values-container" class="space-y-2">
                @foreach($attribute->values as $i => $value)
                <div class="value-row flex gap-2 items-center">
                    <input type="hidden" name="values[{{ $i }}][id]" value="{{ $value->id }}">
                    <input type="text" name="values[{{ $i }}][value]" value="{{ $value->value }}" class="border rounded-lg p-2 flex-1">
                    <input type="text" name="values[{{ $i }}][display_value]" value="{{ $value->display_value }}" class="border rounded-lg p-2 flex-1">
                    <input type="text" name="values[{{ $i }}][color_code]" value="{{ $value->color_code }}" class="border rounded-lg p-2 w-24">
                    <input type="number" name="values[{{ $i }}][sort_order]" value="{{ $value->sort_order }}" class="border rounded-lg p-2 w-20">
                    <button type="button" onclick="removeValue(this)" class="text-red-500 px-2">x</button>
                </div>
                @endforeach
            </div>
            <button type="button" onclick="addValue()" class="mt-2 text-orange-600 hover:underline text-sm">+ Add Value</button>
        </div>

        <button type="submit" class="bg-orange-600 text-white px-6 py-2.5 rounded-lg hover:bg-orange-700">Update Attribute</button>
    </form>
</div>
<script>
let valueIndex = {{ $attribute->values->count() }};
function addValue() {
    const row = document.createElement('div');
    row.className = 'value-row flex gap-2 items-center';
    row.innerHTML = `<input type="text" name="values[${valueIndex}][value]" placeholder="Value" class="border rounded-lg p-2 flex-1">
        <input type="text" name="values[${valueIndex}][display_value]" placeholder="Display" class="border rounded-lg p-2 flex-1">
        <input type="text" name="values[${valueIndex}][color_code]" placeholder="#hex" class="border rounded-lg p-2 w-24">
        <input type="number" name="values[${valueIndex}][sort_order]" value="0" class="border rounded-lg p-2 w-20">
        <button type="button" onclick="removeValue(this)" class="text-red-500 px-2">x</button>`;
    document.getElementById('values-container').appendChild(row);
    valueIndex++;
}
function removeValue(btn) { btn.parentElement.remove(); }
</script>
@endsection
