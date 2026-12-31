@extends('layouts.app')

@section('title', 'Login Security')

@section('content')
<div class="max-w-5xl mx-auto">
    <div class="mb-6">
        <div class="flex items-center space-x-4">
            <div class="w-14 h-14 bg-gradient-to-r from-emerald-500 to-teal-600 rounded-xl flex items-center justify-center shadow-lg">
                <i class="fas fa-sign-in-alt text-white text-2xl"></i>
            </div>
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Login notifications & failed attempt logs</h1>
                <p class="text-sm text-gray-600 mt-1">Monitor logins and receive email alerts for new sign-ins</p>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-6 bg-green-50 border-l-4 border-green-500 text-green-800 px-4 py-3 rounded-r-lg flex items-center">
            <i class="fas fa-check-circle text-green-500 mr-2"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    {{-- Login notification toggle --}}
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden mb-6">
        <div class="px-6 py-4 bg-gradient-to-r from-gray-50 to-gray-100 border-b border-gray-100">
            <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                <i class="fas fa-bell text-orange-500"></i>
                Login notifications
            </h2>
            <p class="text-sm text-gray-500 mt-1">Get an email when someone logs in to your account</p>
        </div>
        <div class="p-6">
            <form action="{{ route('settings.login-security.toggle') }}" method="POST" class="flex items-center justify-between">
                @csrf
                <input type="hidden" name="enabled" value="{{ $loginNotifyEnabled ? '0' : '1' }}">
                <div>
                    <h3 class="text-sm font-medium text-gray-900">Email on new login</h3>
                    <p class="text-xs text-gray-500">Receive an email notification when a successful login occurs</p>
                </div>
                <button type="submit" class="relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 {{ $loginNotifyEnabled ? 'bg-orange-600' : 'bg-gray-200' }}">
                    <span class="sr-only">Toggle</span>
                    <span class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition {{ $loginNotifyEnabled ? 'translate-x-5' : 'translate-x-1' }}" style="margin-top: 2px;"></span>
                </button>
            </form>
        </div>
    </div>

    {{-- Login & failed attempt logs --}}
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 bg-gradient-to-r from-gray-50 to-gray-100 border-b border-gray-100">
            <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                <i class="fas fa-history text-orange-500"></i>
                Recent login activity
            </h2>
            <p class="text-sm text-gray-500 mt-1">Successful logins and failed attempt logs</p>
        </div>
        <div class="p-6">
            <form method="GET" action="{{ route('settings.login-security') }}" class="flex flex-wrap gap-4 mb-6">
                <select name="action" class="rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm">
                    <option value="">All</option>
                    <option value="login" {{ request('action') === 'login' ? 'selected' : '' }}>Successful login</option>
                    <option value="login_failed" {{ request('action') === 'login_failed' ? 'selected' : '' }}>Failed attempt</option>
                </select>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="rounded-lg border-gray-300 shadow-sm text-sm">
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="rounded-lg border-gray-300 shadow-sm text-sm">
                <button type="submit" class="px-4 py-2 rounded-lg text-sm font-medium text-white bg-orange-600 hover:bg-orange-700">
                    <i class="fas fa-filter mr-1"></i> Filter
                </button>
            </form>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Time</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Email / User</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($logs as $log)
                            <tr>
                                <td class="px-4 py-3 text-sm text-gray-600">{{ $log->created_at->format('M d, Y H:i') }}</td>
                                <td class="px-4 py-3">
                                    @if($log->action === 'login')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800">Login</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-800">Failed</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-900">{{ $log->model_name ?? $log->user?->email ?? '—' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-500">{{ $log->ip_address ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-gray-500">No login activity yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $logs->withQueryString()->links() }}</div>
        </div>
    </div>

    <div class="mt-6 flex justify-end">
        <a href="{{ route('settings.index') }}" class="inline-flex items-center px-4 py-2 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">
            <i class="fas fa-arrow-left mr-2"></i> Back to Settings
        </a>
    </div>
</div>
@endsection
