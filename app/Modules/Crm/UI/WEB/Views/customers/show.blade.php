@extends('app')

@section('content')
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">{{ $customer->name }}</h1>
        <div>
            <a href="{{ route('customers.edit', $customer) }}" class="text-blue-600 mr-4">Edit</a>
            <form method="POST" action="{{ route('customers.destroy', $customer) }}" class="inline" onsubmit="return confirm('Delete this customer?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-red-600">Delete</button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-6">
        <div>
            <p class="text-gray-600">Email</p>
            <p class="font-medium">{{ $customer->email ?? '-' }}</p>
        </div>
        <div>
            <p class="text-gray-600">Phone</p>
            <p class="font-medium">{{ $customer->phone ?? '-' }}</p>
        </div>
        <div>
            <p class="text-gray-600">City</p>
            <p class="font-medium">{{ $customer->city ?? '-' }}</p>
        </div>
        <div>
            <p class="text-gray-600">Postal Code</p>
            <p class="font-medium">{{ $customer->postal_code ?? '-' }}</p>
        </div>
        <div>
            <p class="text-gray-600">Address</p>
            <p class="font-medium">{{ $customer->address ?? '-' }}</p>
        </div>
        <div>
            <p class="text-gray-600">Balance</p>
            <p class="font-medium">{{ number_format($customer->balance, 2) }}</p>
        </div>
    </div>

    <a href="{{ route('customers.index') }}" class="mt-6 inline-block text-orange-600">Back to Customers</a>
</div>
@endsection
