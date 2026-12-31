@extends('app')

@section('content')
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Categories</h1>
        <div class="flex items-center gap-2">
            <a href="{{ route('categories.export', request()->query()) }}" class="bg-gray-100 hover:bg-gray-200 text-gray-800 px-3 py-2 rounded text-sm font-medium">Export CSV</a>
            <button onclick="document.getElementById('categoryImportForm').classList.toggle('hidden')" class="bg-orange-50 hover:bg-orange-100 text-orange-700 border border-orange-200 px-3 py-2 rounded text-sm font-medium">Import CSV</button>
            <button onclick="document.getElementById('categoryForm').classList.toggle('hidden')" class="bg-orange-600 text-white px-4 py-2 rounded">Add Category</button>
        </div>
    </div>

    <div id="categoryImportForm" class="hidden mb-6 p-4 border rounded bg-orange-50/50">
        <div class="flex items-center justify-between mb-3">
            <h2 class="font-bold text-gray-800">Import Categories from CSV</h2>
            <a href="{{ route('categories.bulk-upload.template') }}" class="text-sm text-orange-600 hover:underline">Download Sample CSV</a>
        </div>
        <form method="POST" action="{{ route('categories.bulk-upload') }}" enctype="multipart/form-data" class="flex items-center gap-3">
            @csrf
            <input type="file" name="file" accept=".csv,.txt" required class="border rounded p-2 bg-white flex-1 text-sm">
            <button type="submit" class="bg-orange-600 text-white px-4 py-2 rounded text-sm font-bold">Upload CSV</button>
        </form>
    </div>

    <div id="categoryForm" class="hidden mb-6 p-4 border rounded bg-gray-50">
        <h2 class="font-bold mb-2">New Category</h2>
        <form method="POST" action="{{ route('categories.store') }}">
            @csrf
            <div class="flex gap-2">
                <input type="text" name="name" placeholder="Category name" required class="border rounded p-2 flex-1">
                <input type="text" name="slug" placeholder="Slug (auto)" class="border rounded p-2 w-48">
                <select name="parent_id" class="border rounded p-2">
                    <option value="">No Parent</option>
                    @foreach(\App\Modules\Product\Models\Category::whereNull('parent_id')->get() as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="bg-orange-600 text-white px-4 py-2 rounded">Save</button>
            </div>
        </form>
    </div>

    <table class="w-full border">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">Name</th>
                <th class="p-2 text-left">Slug</th>
                <th class="p-2 text-left">Parent</th>
                <th class="p-2 text-center">Active</th>
                <th class="p-2">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($categories as $category)
            <tr class="border-t">
                <td class="p-2">{{ $category->name }}</td>
                <td class="p-2">{{ $category->slug }}</td>
                <td class="p-2">{{ $category->parent->name ?? '-' }}</td>
                <td class="p-2 text-center">{{ $category->is_active ? 'Yes' : 'No' }}</td>
                <td class="p-2">
                    <button onclick="editCategory({{ $category->id }}, '{{ $category->name }}', '{{ $category->slug }}', {{ $category->parent_id ?? 0 }})" class="text-blue-600">Edit</button>
                    <form method="POST" action="{{ route('categories.destroy', $category) }}" class="inline" onsubmit="return confirm('Delete this category?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-red-600 ml-2">Delete</button>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
