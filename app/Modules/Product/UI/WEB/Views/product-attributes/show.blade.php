@extends('app')

@section('content')
<div class="p-6 max-w-2xl">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">{{ $attribute->name }}</h1>
        <div class="flex gap-2">
            <a href="{{ route('product-attributes.edit', $attribute) }}" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">Edit</a>
            <form method="POST" action="{{ route('product-attributes.destroy', $attribute) }}" onsubmit="return confirm('Delete?')">
                @csrf @method('DELETE')
                <button class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700">Delete</button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4 mb-6">
        <div><p class="text-gray-500 text-sm">Type</p><p class="font-medium">{{ ucfirst($attribute->type) }}</p></div>
        <div><p class="text-gray-500 text-sm">Sort Order</p><p class="font-medium">{{ $attribute->sort_order }}</p></div>
        <div><p class="text-gray-500 text-sm">Required</p><p class="font-medium">{{ $attribute->is_required ? 'Yes' : 'No' }}</p></div>
    </div>

    <h3 class="font-semibold mb-2">Values ({{ $attribute->values->count() }})</h3>
    <div class="flex flex-wrap gap-2">
        @foreach($attribute->values as $value)
        <span class="px-3 py-1.5 rounded-full text-sm border" style="@if($value->color_code) background:{{ $value->color_code }}; color:#fff @endif">
            {{ $value->display_value }}
        </span>
        @endforeach
    </div>

    <a href="{{ route('product-attributes.index') }}" class="mt-6 inline-block text-orange-600 hover:underline">Back to Attributes</a>
</div>
@endsection
