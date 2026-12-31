@extends('layouts.app')

@section('title', 'Manager PIN Settings')

@section('content')
<div class="max-w-4xl mx-auto">
    {{-- Page Header --}}
    <div class="mb-6">
        <div class="flex items-center justify-between flex-wrap gap-4">
            <div class="flex items-center space-x-4">
                <div class="w-14 h-14 bg-gradient-to-r from-amber-500 to-orange-600 rounded-xl flex items-center justify-center shadow-lg">
                    <i class="fas fa-key text-white text-2xl"></i>
                </div>
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Manager PIN Settings</h1>
                    <p class="text-sm text-gray-600 mt-1">Configure PIN, lock time, and restricted actions</p>
                </div>
            </div>
            <a href="{{ route('settings.manager-pin.logs') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border-2 border-gray-200 bg-white text-gray-700 font-semibold hover:border-orange-400 hover:bg-orange-50 hover:text-orange-700 transition-all duration-200 shadow-sm">
                <i class="fas fa-history text-orange-500"></i>
                <span>View Logs</span>
            </a>
        </div>
    </div>

    <form action="{{ route('settings.manager-pin.update') }}" method="POST">
        @csrf
        @method('PUT')

        {{-- PIN Configuration Card --}}
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden mb-6">
            <div class="px-6 py-4 bg-gradient-to-r from-amber-50 to-orange-50 border-b border-gray-100">
                <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-lock text-amber-500"></i>
                    PIN Configuration
                </h2>
                <p class="text-sm text-gray-500 mt-1">Change your manager PIN. Leave blank to keep the current PIN.</p>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
                    <div>
                        <label for="current_pin" class="block text-sm font-medium text-gray-700 mb-1">
                            <i class="fas fa-unlock-alt text-gray-400 mr-1"></i> Current PIN
                        </label>
                        <input type="password" name="current_pin" id="current_pin" maxlength="8"
                            class="block w-full rounded-lg border-2 border-gray-200 px-4 py-2.5 focus:border-orange-500 focus:ring-2 focus:ring-orange-200 transition-colors sm:text-sm"
                            placeholder="Enter current PIN (if changing)">
                        <p class="mt-1 text-xs text-gray-500">Required only when changing PIN</p>
                    </div>
                    <div>
                        <label for="new_pin" class="block text-sm font-medium text-gray-700 mb-1">
                            <i class="fas fa-key text-gray-400 mr-1"></i> New PIN
                        </label>
                        <input type="password" name="new_pin" id="new_pin" maxlength="8" minlength="4"
                            class="block w-full rounded-lg border-2 border-gray-200 px-4 py-2.5 focus:border-orange-500 focus:ring-2 focus:ring-orange-200 transition-colors sm:text-sm"
                            placeholder="4–8 digits">
                        <p class="mt-1 text-xs text-gray-500">Leave empty to keep current PIN</p>
                    </div>
                    <div>
                        <label for="confirm_pin" class="block text-sm font-medium text-gray-700 mb-1">
                            <i class="fas fa-check-double text-gray-400 mr-1"></i> Confirm New PIN
                        </label>
                        <input type="password" name="confirm_pin" id="confirm_pin" maxlength="8"
                            class="block w-full rounded-lg border-2 border-gray-200 px-4 py-2.5 focus:border-orange-500 focus:ring-2 focus:ring-orange-200 transition-colors sm:text-sm"
                            placeholder="Confirm new PIN">
                    </div>
                </div>
            </div>
        </div>

        {{-- Lock Time Management Card --}}
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden mb-6">
            <div class="px-6 py-4 bg-gradient-to-r from-blue-50 to-indigo-50 border-b border-gray-100">
                <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-clock text-blue-500"></i>
                    Lock Time Management
                </h2>
                <p class="text-sm text-gray-500 mt-1">How long financial data stays unlocked after PIN verification before auto-locking.</p>
            </div>
            <div class="p-6">
                <div class="max-w-md">
                    <label for="lock_timeout" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-hourglass-half text-gray-400 mr-1"></i> Inactivity auto-lock timeout
                    </label>
                    <select name="lock_timeout" id="lock_timeout"
                        class="block w-full rounded-lg border-2 border-gray-200 px-4 py-2.5 focus:border-orange-500 focus:ring-2 focus:ring-orange-200 transition-colors sm:text-sm">
                        <option value="15" {{ ($lockTimeout ?? 15) == 15 ? 'selected' : '' }}>15 seconds</option>
                        <option value="30" {{ ($lockTimeout ?? 15) == 30 ? 'selected' : '' }}>30 seconds</option>
                        <option value="60" {{ ($lockTimeout ?? 15) == 60 ? 'selected' : '' }}>1 minute</option>
                        <option value="120" {{ ($lockTimeout ?? 15) == 120 ? 'selected' : '' }}>2 minutes</option>
                        <option value="300" {{ ($lockTimeout ?? 15) == 300 ? 'selected' : '' }}>5 minutes</option>
                        <option value="600" {{ ($lockTimeout ?? 15) == 600 ? 'selected' : '' }}>10 minutes</option>
                        <option value="0" {{ ($lockTimeout ?? 15) == 0 ? 'selected' : '' }}>Never (until page reload)</option>
                        <option value="-1" {{ ($lockTimeout ?? 15) == -1 ? 'selected' : '' }}>Until logout</option>
                        <option value="-2" {{ ($lockTimeout ?? 15) == -2 ? 'selected' : '' }}>Always Show</option>
                    </select>
                    <p class="mt-1.5 text-xs text-gray-500">After this period of inactivity, financial numbers lock again. Use "Until logout" to keep unlocked for the current session, or "Always Show" to show without PIN.</p>
                </div>
            </div>
        </div>

        {{-- Restricted Actions Card --}}
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden mb-6">
            <div class="px-6 py-4 bg-gradient-to-r from-red-50 to-rose-50 border-b border-gray-100">
                <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-shield-alt text-rose-500"></i>
                    Restricted Actions
                </h2>
                <p class="text-sm text-gray-500 mt-1">Actions that require manager PIN override before proceeding.</p>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @foreach($actionLabels as $action => $label)
                    <label class="flex items-center p-4 rounded-lg border-2 border-gray-100 hover:border-orange-200 hover:bg-orange-50/50 cursor-pointer transition-all duration-200">
                        <input type="checkbox" name="restricted_actions[]" value="{{ $action }}"
                            {{ in_array($action, $restrictedActions) ? 'checked' : '' }}
                            class="rounded border-gray-300 text-orange-600 shadow-sm focus:ring-orange-500 w-4 h-4">
                        <span class="ml-3 text-sm font-medium text-gray-700">{{ $label }}</span>
                    </label>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Save Button --}}
        <div class="flex justify-end">
            <button type="submit" class="inline-flex items-center gap-2 px-6 py-3 rounded-lg text-sm font-semibold text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 shadow-lg hover:shadow-xl transition-all duration-200 transform hover:scale-[1.02]">
                <i class="fas fa-save"></i>
                <span>Save Settings</span>
            </button>
        </div>
    </form>
</div>
@endsection
