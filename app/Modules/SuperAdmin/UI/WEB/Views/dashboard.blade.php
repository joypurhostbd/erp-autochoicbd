@extends('layouts.super-admin')

@section('content')
<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Super Admin Dashboard</h1>
    <div class="grid grid-cols-4 gap-4">
        <div class="p-4 border rounded bg-blue-50">
            <p class="text-sm text-gray-600">Total Tenants</p>
            <p class="text-2xl font-bold">{{ $stats['totalTenants'] }}</p>
        </div>
        <div class="p-4 border rounded bg-green-50">
            <p class="text-sm text-gray-600">Active</p>
            <p class="text-2xl font-bold">{{ $stats['activeTenants'] }}</p>
        </div>
        <div class="p-4 border rounded bg-red-50">
            <p class="text-sm text-gray-600">Suspended</p>
            <p class="text-2xl font-bold">{{ $stats['suspendedTenants'] }}</p>
        </div>
        <div class="p-4 border rounded bg-yellow-50">
            <p class="text-sm text-gray-600">On Trial</p>
            <p class="text-2xl font-bold">{{ $stats['trialTenants'] }}</p>
        </div>
    </div>
</div>
@endsection
