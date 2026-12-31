@extends('layouts.super-admin')

@section('content')
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Plans</h1>
        <button onclick="document.getElementById('planForm').classList.toggle('hidden')" class="bg-orange-600 text-white px-4 py-2 rounded">Add Plan</button>
    </div>

    <div id="planForm" class="hidden mb-6 p-4 border rounded bg-gray-50">
        <form method="POST" action="{{ route('superadmin.plans.store') }}">
            @csrf
            <div class="grid grid-cols-3 gap-3">
                <input type="text" name="name" placeholder="Plan Name" required class="border rounded p-2">
                <input type="number" name="price" step="0.01" placeholder="Price" class="border rounded p-2">
                <select name="billing_period" class="border rounded p-2">
                    <option value="monthly">Monthly</option>
                    <option value="yearly">Yearly</option>
                    <option value="lifetime">Lifetime</option>
                </select>
                <input type="number" name="max_tenants" placeholder="Max Tenants" class="border rounded p-2">
            </div>
            <button type="submit" class="mt-2 bg-orange-600 text-white px-4 py-1 rounded">Create</button>
        </form>
    </div>

    <table class="w-full border">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">Name</th>
                <th class="p-2 text-right">Price</th>
                <th class="p-2 text-left">Billing</th>
                <th class="p-2 text-center">Active</th>
                <th class="p-2">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($plans as $plan)
            <tr class="border-t">
                <td class="p-2">{{ $plan->name }}</td>
                <td class="p-2 text-right">{{ number_format($plan->price, 2) }}</td>
                <td class="p-2">{{ ucfirst($plan->billing_period) }}</td>
                <td class="p-2 text-center">{{ $plan->is_active ? 'Yes' : 'No' }}</td>
                <td class="p-2">
                    <form method="POST" action="{{ route('superadmin.plans.destroy', $plan) }}" onsubmit="return confirm('Delete?')">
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
