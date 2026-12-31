@extends('layouts.super-admin')

@section('title', 'Read-Only Compliance Mode')
@section('subtitle', 'Block all write operations for compliance')

@section('content')
<div class="space-y-6">
    <div class="bg-gradient-to-r from-amber-500 to-amber-600 rounded-xl shadow-lg p-6 text-white">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold mb-1">Read-Only Compliance Mode</h1>
                <p class="text-amber-100">Temporarily block create, update, and delete operations during audit windows.</p>
            </div>
            <a href="{{ route('super-admin.settings') }}"
               class="px-4 py-2 bg-white text-amber-700 rounded-lg font-semibold hover:bg-amber-50 smooth-transition">
                <i class="fas fa-arrow-left mr-2"></i>Back to Settings
            </a>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-5">
        <form method="POST" action="{{ route('super-admin.settings.read-only-compliance.update') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
            @csrf
            <div class="md:col-span-3">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Super Admin Read-Only Compliance Mode</label>
                <select name="SUPER_ADMIN_READ_ONLY_COMPLIANCE_MODE" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-amber-500 focus:ring-amber-500">
                    <option value="true" {{ $enabled ? 'selected' : '' }}>Enabled</option>
                    <option value="false" {{ !$enabled ? 'selected' : '' }}>Disabled</option>
                </select>
                <p class="text-xs text-gray-500 mt-2">
                    When enabled, super-admin create/update/delete actions are blocked. Tenant read-only mode remains separate.
                </p>
            </div>
            <button type="submit" class="px-4 py-2 bg-amber-600 text-white rounded-lg font-semibold hover:bg-amber-700 smooth-transition">
                <i class="fas fa-save mr-1"></i>Save
            </button>
        </form>
    </div>

    <div class="bg-amber-50 border border-amber-200 rounded-lg p-4">
        <p class="text-sm text-amber-900">
            <i class="fas fa-info-circle mr-1"></i>
            This mode applies only to super-admin routes. Tenant-level read-only compliance settings are not changed by this toggle.
        </p>
    </div>
</div>
@endsection

