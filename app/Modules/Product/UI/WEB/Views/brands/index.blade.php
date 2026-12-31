@extends('app')

@section('content')
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Brands</h1>
        <div class="flex items-center gap-2">
            <a href="{{ route('brands.export', request()->query()) }}" class="bg-gray-100 hover:bg-gray-200 text-gray-800 px-3 py-2 rounded text-sm font-medium">Export CSV</a>
            <button onclick="document.getElementById('brandImportForm').classList.toggle('hidden')" class="bg-orange-50 hover:bg-orange-100 text-orange-700 border border-orange-200 px-3 py-2 rounded text-sm font-medium">Import CSV</button>
            <button onclick="document.getElementById('brandForm').classList.toggle('hidden')" class="bg-orange-600 text-white px-4 py-2 rounded-lg">Add Brand</button>
        </div>
    </div>

    <div id="brandImportForm" class="hidden mb-6 p-4 border rounded bg-orange-50/50">
        <div class="flex items-center justify-between mb-3">
            <h2 class="font-bold text-gray-800">Import Brands from CSV</h2>
            <a href="{{ route('brands.bulk-upload.template') }}" class="text-sm text-orange-600 hover:underline">Download Sample CSV</a>
        </div>
        <form method="POST" action="{{ route('brands.bulk-upload') }}" enctype="multipart/form-data" class="flex items-center gap-3">
            @csrf
            <input type="file" name="file" accept=".csv,.txt" required class="border rounded p-2 bg-white flex-1 text-sm">
            <button type="submit" class="bg-orange-600 text-white px-4 py-2 rounded text-sm font-bold">Upload CSV</button>
        </form>
    </div>

    <div id="brandForm" class="hidden mb-6 p-4 border rounded-lg bg-gray-50">
        <form method="POST" action="{{ route('brands.store') }}">
            @csrf
            <div class="flex gap-2"><input type="text" name="name" placeholder="Name" required class="border rounded p-2 flex-1"><input type="text" name="slug" placeholder="Slug" class="border rounded p-2 w-48"><button type="submit" class="bg-orange-600 text-white px-4 py-1 rounded">Save</button></div>
        </form>
    </div>
    <table class="w-full border"><thead class="bg-gray-100"><tr><th class="p-2 text-left">Name</th><th class="p-2">Slug</th><th class="p-2">Active</th><th class="p-2">Actions</th></tr></thead>
        <tbody>
            @foreach(\App\Modules\Product\Models\Brand::latest()->get() as $brand)
            <tr class="border-t"><td class="p-2">{{ $brand->name }}</td><td class="p-2">{{ $brand->slug }}</td><td class="p-2 text-center">{{ $brand->is_active ? 'Yes' : 'No' }}</td><td class="p-2"><form method="POST" action="{{ route('brands.destroy', $brand) }}" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="text-red-600">Delete</button></form></td></tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
