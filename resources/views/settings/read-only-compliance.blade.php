@extends('layouts.app')

@section('title', 'Read-only Compliance Mode')

@section('content')
<div class="max-w-4xl mx-auto">
    {{-- Page Header --}}
    <div class="mb-6">
        <div class="flex items-center justify-between flex-wrap gap-4">
            <div class="flex items-center space-x-4">
                <div class="w-14 h-14 bg-gradient-to-r from-slate-600 to-slate-700 rounded-xl flex items-center justify-center shadow-lg">
                    <i class="fas fa-lock-open text-white text-2xl"></i>
                </div>
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Read-only Compliance Mode</h1>
                    <p class="text-sm text-gray-600 mt-1">Block all modifications during audits or compliance checks</p>
                </div>
            </div>
            <a href="{{ route('settings.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border-2 border-gray-200 bg-white text-gray-700 font-semibold hover:border-orange-400 hover:bg-orange-50 hover:text-orange-700 transition-all duration-200 shadow-sm">
                <i class="fas fa-arrow-left text-orange-500"></i>
                <span>Back to Settings</span>
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-6 bg-green-50 border-l-4 border-green-500 text-green-800 px-4 py-3 rounded-r-lg shadow-sm flex items-center">
            <i class="fas fa-check-circle text-green-500 mr-2"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-800 px-4 py-3 rounded-r-lg shadow-sm flex items-center">
            <i class="fas fa-exclamation-circle text-red-500 mr-2"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- Status & Toggle Card --}}
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden mb-6">
        <div class="px-6 py-4 bg-gradient-to-r from-slate-50 to-gray-100 border-b border-gray-100">
            <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                <i class="fas fa-shield-alt text-slate-600"></i>
                Current Status
            </h2>
            <p class="text-sm text-gray-500 mt-1">When enabled, all create, update, and delete operations are blocked. Only viewing is allowed.</p>
        </div>
        <div class="p-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-6">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-full flex items-center justify-center {{ $enabled ? 'bg-amber-100 text-amber-700' : 'bg-green-100 text-green-700' }}">
                        <i class="fas {{ $enabled ? 'fa-lock' : 'fa-unlock' }} text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-900">
                            {{ $enabled ? 'Read-only mode is ON' : 'Read-only mode is OFF' }}
                        </p>
                        <p class="text-xs text-gray-500">
                            {{ $enabled ? 'Modifications are blocked' : 'Normal operation' }}
                        </p>
                    </div>
                </div>

                <form action="{{ route('settings.read-only-compliance.toggle') }}" method="POST" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-4">
                    @csrf
                    <input type="hidden" name="enable" value="{{ $enabled ? '0' : '1' }}">
                    <div class="flex-1 sm:min-w-[160px]">
                        <label for="manager_pin" class="sr-only">Manager PIN</label>
                        <input type="password" name="manager_pin" id="manager_pin" maxlength="8" required
                            class="block w-full rounded-lg border-2 border-gray-200 px-4 py-2.5 focus:border-orange-500 focus:ring-2 focus:ring-orange-200 transition-colors sm:text-sm"
                            placeholder="Manager PIN">
                    </div>
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-lg text-sm font-semibold transition-all duration-200 {{ $enabled
                            ? 'bg-green-600 hover:bg-green-700 text-white'
                            : 'bg-amber-600 hover:bg-amber-700 text-white' }}">
                        <i class="fas {{ $enabled ? 'fa-unlock' : 'fa-lock' }}"></i>
                        <span>{{ $enabled ? 'Disable' : 'Enable' }} Read-only Mode</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Info Card --}}
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-gray-100">
            <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                <i class="fas fa-info-circle text-blue-500"></i>
                What is blocked
            </h2>
        </div>
        <div class="p-6">
            <ul class="space-y-2 text-sm text-gray-700">
                <li class="flex items-start gap-2">
                    <i class="fas fa-times text-red-500 mt-0.5"></i>
                    <span>Sales orders, purchase orders, POS transactions</span>
                </li>
                <li class="flex items-start gap-2">
                    <i class="fas fa-times text-red-500 mt-0.5"></i>
                    <span>Product, customer, supplier, and inventory edits</span>
                </li>
                <li class="flex items-start gap-2">
                    <i class="fas fa-times text-red-500 mt-0.5"></i>
                    <span>Adjustments, vouchers, and accounting entries</span>
                </li>
                <li class="flex items-start gap-2">
                    <i class="fas fa-check text-green-500 mt-0.5"></i>
                    <span>Viewing reports, dashboards, and all data remains available</span>
                </li>
                <li class="flex items-start gap-2">
                    <i class="fas fa-check text-green-500 mt-0.5"></i>
                    <span>Logout and Manager PIN verification continue to work</span>
                </li>
            </ul>
            <p class="mt-4 text-xs text-gray-500">
                A Manager PIN is required to enable or disable this mode.
            </p>
        </div>
    </div>
</div>
@endsection
