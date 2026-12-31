@extends('app')

@section('content')
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Product Attributes</h1>
        <a href="{{ route('product-attributes.create') }}" class="bg-orange-600 text-white px-4 py-2 rounded-lg hover:bg-orange-700 transition">Add Attribute</a>
    </div>

    <div class="grid gap-4">
        @foreach($attributes as $attribute)
        <div class="border rounded-lg p-4 bg-white shadow-sm">
            <div class="flex justify-between items-start">
                <div>
                    <h3 class="font-semibold text-lg">{{ $attribute->name }}</h3>
                    <p class="text-sm text-gray-500">Type: {{ ucfirst($attribute->type) }} | Sort: {{ $attribute->sort_order }}</p>
                    <div class="flex flex-wrap gap-2 mt-2">
                        @foreach($attribute->values as $value)
                            <span class="px-2 py-1 text-xs rounded-full border" style="@if($value->color_code) background:{{ $value->color_code }}; color:#fff @endif">
                                {{ $value->display_value }}
                                @if($attribute->type === 'image' && $value->image)
                                    <img src="{{ asset('storage/' . $value->image) }}" class="inline h-4 w-4 ml-1 rounded">
                                @endif
                            </span>
                        @endforeach
                    </div>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('product-attributes.show', $attribute) }}" class="text-blue-600 hover:underline text-sm">View</a>
                    <a href="{{ route('product-attributes.edit', $attribute) }}" class="text-green-600 hover:underline text-sm">Edit</a>
                    <form method="POST" action="{{ route('product-attributes.destroy', $attribute) }}" onsubmit="return confirm('Delete this attribute?')">
                        @csrf @method('DELETE')
                        <button class="text-red-600 hover:underline text-sm">Delete</button>
                    </form>
                </div>
            </div>
        </div>
        @endforeach
    </div>
</div>
@endsection
