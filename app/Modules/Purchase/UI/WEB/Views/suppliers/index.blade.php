@extends('app')

@section('content')
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Suppliers</h1>
        <button onclick="document.getElementById('supplierForm').classList.toggle('hidden')" class="bg-orange-600 text-white px-4 py-2 rounded">Add Supplier</button>
    </div>

    <div id="supplierForm" class="hidden mb-6 p-4 border rounded bg-gray-50">
        <form method="POST" action="{{ route('suppliers.store') }}">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <input type="text" name="name" placeholder="Name *" required class="border rounded p-2">
                <input type="text" name="company_name" placeholder="Company Name" class="border rounded p-2">
                <input type="email" name="email" placeholder="Email" class="border rounded p-2">
                <input type="text" name="phone" placeholder="Phone *" required class="border rounded p-2">
                <input type="text" name="city" placeholder="City" class="border rounded p-2">
                <input type="text" name="tax_id" placeholder="Tax ID" class="border rounded p-2">
            </div>
            <input type="text" name="address" placeholder="Address" class="border rounded p-2 w-full mt-2">
            <button type="submit" class="mt-2 bg-orange-600 text-white px-4 py-1 rounded">Save Supplier</button>
        </form>
    </div>

    <table class="w-full border">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">Name</th>
                <th class="p-2 text-left">Company</th>
                <th class="p-2 text-left">Phone</th>
                <th class="p-2 text-left">Email</th>
                <th class="p-2 text-left">City</th>
                <th class="p-2">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($suppliers as $supplier)
            <tr class="border-t">
                <td class="p-2 font-medium">{{ $supplier->name }}</td>
                <td class="p-2">{{ $supplier->company_name ?? '-' }}</td>
                <td class="p-2">{{ $supplier->phone ?? '-' }}</td>
                <td class="p-2">{{ $supplier->email ?? '-' }}</td>
                <td class="p-2">{{ $supplier->city ?? '-' }}</td>
                <td class="p-2">
                    <form method="POST" action="{{ route('suppliers.destroy', $supplier) }}" onsubmit="return confirm('Delete supplier?')">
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
