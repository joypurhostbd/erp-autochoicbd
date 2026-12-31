@extends('app')

@section('content')
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Customers</h1>
        <a href="{{ route('customers.create') }}" class="bg-orange-600 text-white px-4 py-2 rounded">Add Customer</a>
    </div>

    <form method="GET" class="mb-4">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search..." class="border rounded p-2 w-64">
        <button type="submit" class="bg-gray-200 px-4 py-2 rounded">Search</button>
    </form>

    <table class="w-full border">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">Name</th>
                <th class="p-2 text-left">Email</th>
                <th class="p-2 text-left">Phone</th>
                <th class="p-2 text-right">Balance</th>
                <th class="p-2">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($customers as $customer)
            <tr class="border-t">
                <td class="p-2">{{ $customer->name }}</td>
                <td class="p-2">{{ $customer->email }}</td>
                <td class="p-2">{{ $customer->phone }}</td>
                <td class="p-2 text-right">{{ number_format($customer->balance, 2) }}</td>
                <td class="p-2">
                    <a href="{{ route('customers.show', $customer) }}" class="text-orange-600">View</a>
                    <a href="{{ route('customers.edit', $customer) }}" class="text-blue-600 ml-2">Edit</a>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{ $customers->links() }}
</div>
@endsection
