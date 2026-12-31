@extends('layouts.app')

@section('title', 'Verify Manager PIN')

@section('content')
<div class="max-w-md mx-auto py-8 px-4">
    <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
        <!-- Header -->
        <div class="bg-gradient-to-r from-orange-500 to-orange-600 px-8 py-6">
            <h1 class="text-2xl font-bold text-white flex items-center">
                <i class="fas fa-lock mr-3"></i>
                Manager PIN Required
            </h1>
            <p class="text-orange-100 text-sm mt-1">Enter your manager PIN to export sales report as PDF</p>
        </div>

        <!-- Form -->
        <form method="POST" action="{{ route('reports.sales.verify-pdf-pin') }}" class="p-8 space-y-6">
            @csrf

            @if($errors->any())
                <div class="bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        <div>
                            @foreach($errors->all() as $error)
                                <p class="text-sm">{{ $error }}</p>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            @if(session('error'))
                <div class="bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-lg">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        <p class="text-sm">{{ session('error') }}</p>
                    </div>
                </div>
            @endif

            <!-- Info Box -->
            <div class="bg-blue-50 border-l-4 border-blue-500 rounded-lg p-4">
                <div class="flex items-start">
                    <i class="fas fa-info-circle text-blue-500 mt-1 mr-3"></i>
                    <div class="text-sm text-blue-700">
                        <p class="font-semibold mb-1">PDF Export Protection</p>
                        <p>Manager PIN is required to export the sales report as PDF. This ensures sensitive financial data is protected.</p>
                    </div>
                </div>
            </div>

            <!-- PIN Input -->
            <div>
                <label for="pin" class="block text-sm font-medium text-gray-700 mb-2">
                    Manager PIN <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <input 
                        type="password" 
                        id="pin" 
                        name="pin" 
                        required
                        autofocus
                        minlength="4"
                        maxlength="8"
                        class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:border-orange-500 focus:ring-2 focus:ring-orange-200 transition-colors @error('pin') border-red-500 @enderror"
                        placeholder="Enter 4-8 digit PIN"
                    >
                    <button 
                        type="button" 
                        onclick="togglePinVisibility()" 
                        class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-500 hover:text-gray-700 focus:outline-none"
                        title="Show/Hide PIN"
                    >
                        <i class="fas fa-eye" id="pinToggleIcon"></i>
                    </button>
                </div>
                @error('pin')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
                <p class="mt-2 text-xs text-gray-500">
                    <i class="fas fa-shield-alt mr-1"></i>
                    Your PIN is encrypted and secure.
                </p>
            </div>

            <!-- Buttons -->
            <div class="flex space-x-3 pt-4">
                <a 
                    href="{{ route('reports.sales') }}"
                    class="flex-1 bg-gray-200 text-gray-700 font-semibold py-3 px-6 rounded-lg hover:bg-gray-300 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition-colors text-center"
                >
                    <i class="fas fa-arrow-left mr-2"></i>Cancel
                </a>
                <button 
                    type="submit"
                    class="flex-1 bg-gradient-to-r from-orange-500 to-orange-600 text-white font-semibold py-3 px-6 rounded-lg hover:from-orange-600 hover:to-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 transition-all transform hover:scale-[1.02]"
                >
                    <i class="fas fa-check mr-2"></i>Verify PIN
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function togglePinVisibility() {
    const pinInput = document.getElementById('pin');
    const icon = document.getElementById('pinToggleIcon');
    
    if (pinInput.type === 'password') {
        pinInput.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        pinInput.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// Auto-focus PIN input on load
document.addEventListener('DOMContentLoaded', function() {
    const pinInput = document.getElementById('pin');
    if (pinInput) {
        pinInput.focus();
    }
});

// Allow Enter key to submit form
const pinInput = document.getElementById('pin');
if (pinInput) {
    pinInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            this.form.submit();
        }
    });
}
</script>
@endsection
