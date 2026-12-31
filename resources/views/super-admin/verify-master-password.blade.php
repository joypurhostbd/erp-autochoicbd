@extends('layouts.super-admin')

@section('title', 'Verify Master Password')

@section('content')
<div class="max-w-md mx-auto py-8">
    <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
        <!-- Header -->
        <div class="bg-gradient-to-r from-orange-500 to-orange-600 px-8 py-6">
            <h1 class="text-2xl font-bold text-white">Master Password</h1>
            <p class="text-orange-100 text-sm mt-1">Verify master password to access tenant</p>
        </div>

        <!-- Form -->
        <form method="POST" action="{{ route('super-admin.verify-master-password.post') }}" class="p-8 space-y-6">
            @csrf
            <input type="hidden" name="tenant_id" value="{{ $tenant->id }}">

            @if($errors->any())
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
                    <ul class="list-disc list-inside text-sm">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Tenant Info -->
            <div class="bg-gray-50 rounded-lg p-4 mb-6">
                <p class="text-sm text-gray-600 mb-1">Accessing Tenant:</p>
                <p class="text-lg font-semibold text-gray-900">{{ $tenant->id }}</p>
                @if($primaryDomain)
                    <p class="text-sm text-gray-500 mt-1">{{ $primaryDomain->domain }}</p>
                @endif
            </div>

            <!-- Master Password -->
            <div>
                <label for="master_password" class="block text-sm font-medium text-gray-700 mb-2">
                    Master Password <span class="text-red-500">*</span>
                </label>
                <input 
                    type="password" 
                    id="master_password" 
                    name="master_password" 
                    required
                    autofocus
                    class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:border-orange-500 focus:ring-2 focus:ring-orange-200 transition-colors @error('master_password') border-red-500 @enderror"
                    placeholder="Enter master password"
                >
                @error('master_password')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
                <p class="mt-2 text-xs text-gray-500">
                    The master password allows Super Admin to access any tenant system.
                </p>
            </div>

            <!-- Buttons -->
            <div class="flex space-x-3">
                <a 
                    href="{{ route('super-admin.tenants') }}"
                    class="flex-1 bg-gray-200 text-gray-700 font-semibold py-3 px-6 rounded-lg hover:bg-gray-300 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition-colors text-center"
                >
                    Cancel
                </a>
                <button 
                    type="submit"
                    class="flex-1 bg-gradient-to-r from-orange-500 to-orange-600 text-white font-semibold py-3 px-6 rounded-lg hover:from-orange-600 hover:to-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 transition-all transform hover:scale-[1.02]"
                >
                    Verify & Access
                </button>
            </div>
        </form>
    </div>
</div>
@endsection



