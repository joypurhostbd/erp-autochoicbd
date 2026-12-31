@extends('layouts.super-admin')

@section('content')
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Tenants</h1>
        <button onclick="document.getElementById('tenantForm').classList.toggle('hidden')" class="bg-orange-600 text-white px-4 py-2 rounded">Add Tenant</button>
    </div>

    <div id="tenantForm" class="hidden mb-6 p-4 border rounded bg-gray-50">
        <form method="POST" action="{{ route('superadmin.tenants.store') }}">
            @csrf
            <div class="grid grid-cols-3 gap-3">
                <input type="text" name="organization" placeholder="Organization Name" required class="border rounded p-2">
                <input type="text" name="domain" placeholder="Domain (e.g. shop1.maccpro.com)" class="border rounded p-2">
                <input type="email" name="email" placeholder="Email" class="border rounded p-2">
                <input type="text" name="phone" placeholder="Phone" class="border rounded p-2">
                <input type="text" name="plan" placeholder="Plan" class="border rounded p-2">
                <input type="date" name="trial_ends_at" class="border rounded p-2">
            </div>
            <button type="submit" class="mt-2 bg-orange-600 text-white px-4 py-1 rounded">Create</button>
        </form>
    </div>

    <table class="w-full border">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">Organization</th>
                <th class="p-2 text-left">Domain</th>
                <th class="p-2 text-left">Plan</th>
                <th class="p-2 text-center">Status</th>
                <th class="p-2">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($tenants as $t)
            <tr class="border-t">
                <td class="p-2">{{ $t->organization }}</td>
                <td class="p-2">{{ $t->domains->first()->domain ?? '-' }}</td>
                <td class="p-2">{{ $t->plan }}</td>
                <td class="p-2 text-center">
                    @if($t->is_suspended) <span class="text-red-600">Suspended</span>
                    @elseif(!$t->is_active) <span class="text-gray-500">Inactive</span>
                    @else <span class="text-green-600">Active</span>
                    @endif
                </td>
                <td class="p-2">
                    <a href="{{ route('superadmin.tenants.show', $t) }}" class="text-blue-600 mr-2">View</a>
                    @if($t->is_suspended)
                        <a href="{{ route('superadmin.tenants.activate', $t) }}" class="text-green-600">Activate</a>
                    @else
                        <a href="{{ route('superadmin.tenants.suspend', $t) }}" class="text-red-600">Suspend</a>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    {{ $tenants->links() }}
</div>
@endsection
