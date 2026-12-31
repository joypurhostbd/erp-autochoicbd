@extends('layouts.super-admin')

@section('content')
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">{{ $tenant->organization }}</h1>
        <div>
            @if($tenant->is_suspended)
                <a href="{{ route('superadmin.tenants.activate', $tenant) }}" class="bg-green-600 text-white px-4 py-1 rounded">Activate</a>
            @else
                <a href="{{ route('superadmin.tenants.suspend', $tenant) }}" class="bg-red-600 text-white px-4 py-1 rounded">Suspend</a>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-2 gap-6">
        <div><p class="text-gray-600">Organization</p><p class="font-medium">{{ $tenant->organization }}</p></div>
        <div><p class="text-gray-600">Plan</p><p class="font-medium">{{ $tenant->plan }}</p></div>
        <div><p class="text-gray-600">Email</p><p class="font-medium">{{ $tenant->email ?? '-' }}</p></div>
        <div><p class="text-gray-600">Phone</p><p class="font-medium">{{ $tenant->phone ?? '-' }}</p></div>
        <div><p class="text-gray-600">Domain</p><p class="font-medium">{{ $tenant->domains->first()->domain ?? '-' }}</p></div>
        <div><p class="text-gray-600">Status</p><p class="font-medium">{{ $tenant->is_active ? ($tenant->is_suspended ? 'Suspended' : 'Active') : 'Inactive' }}</p></div>
        <div><p class="text-gray-600">Trial Ends</p><p class="font-medium">{{ $tenant->trial_ends_at ?? '-' }}</p></div>
        <div><p class="text-gray-600">Subscription Ends</p><p class="font-medium">{{ $tenant->subscription_ends_at ?? '-' }}</p></div>
    </div>

    <a href="{{ route('superadmin.tenants.index') }}" class="mt-6 inline-block text-orange-600">Back to Tenants</a>
</div>
@endsection
