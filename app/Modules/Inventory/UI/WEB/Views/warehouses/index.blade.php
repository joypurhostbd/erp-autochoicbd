@extends('app')

@section('content')
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Warehouses</h1>
        <button onclick="document.getElementById('warehouseForm').classList.toggle('hidden')" class="bg-orange-600 text-white px-4 py-2 rounded">Add Warehouse</button>
    </div>

    <div id="warehouseForm" class="hidden mb-6 p-4 border rounded bg-gray-50">
        <form method="POST" action="{{ route('warehouses.store') }}">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <input type="text" name="name" placeholder="Name *" required class="border rounded p-2">
                <input type="text" name="code" placeholder="Code" class="border rounded p-2">
                <input type="text" name="city" placeholder="City" class="border rounded p-2">
                <input type="text" name="phone" placeholder="Phone" class="border rounded p-2">
            </div>
            <input type="text" name="address" placeholder="Address" class="border rounded p-2 w-full mt-2">
            <div class="mt-2 flex gap-4">
                <label class="flex items-center gap-1"><input type="checkbox" name="is_default" value="1"> Default</label>
                <label class="flex items-center gap-1"><input type="checkbox" name="is_active" value="1" checked> Active</label>
            </div>
            <button type="submit" class="mt-2 bg-orange-600 text-white px-4 py-1 rounded">Save</button>
        </form>
    </div>

    <table class="w-full border">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">Name</th>
                <th class="p-2 text-left">Code</th>
                <th class="p-2 text-left">City</th>
                <th class="p-2 text-left">Phone</th>
                <th class="p-2 text-center">Active</th>
                <th class="p-2">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($warehouses as $wh)
            <tr class="border-t">
                <td class="p-2">{{ $wh->name }}</td>
                <td class="p-2">{{ $wh->code ?? '-' }}</td>
                <td class="p-2">{{ $wh->city ?? '-' }}</td>
                <td class="p-2">{{ $wh->phone ?? '-' }}</td>
                <td class="p-2 text-center">{{ $wh->is_active ? 'Yes' : 'No' }}</td>
                <td class="p-2">
                    <form method="POST" action="{{ route('warehouses.destroy', $wh) }}" onsubmit="return confirm('Delete?')">
                        @csrf @method('DELETE')
                        <button class="text-red-600">Delete</button>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
