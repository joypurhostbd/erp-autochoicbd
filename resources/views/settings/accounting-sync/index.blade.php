@extends('layouts.app')

@section('title', 'Accounting Sync – QuickBooks & Xero')

@section('content')
<div class="max-w-4xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <div class="mb-6">
        <div class="flex items-center space-x-4">
            <div class="w-14 h-14 bg-gradient-to-r from-green-500 to-emerald-600 rounded-xl flex items-center justify-center shadow-lg">
                <i class="fas fa-sync-alt text-white text-2xl"></i>
            </div>
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Accounting sync</h1>
                <p class="text-sm text-gray-600 mt-1">Connect QuickBooks or Xero to sync sales, purchases, and expenses</p>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-6 bg-green-50 border-l-4 border-green-500 text-green-800 px-4 py-3 rounded-r-lg flex items-center">
            <i class="fas fa-check-circle text-green-500 mr-2"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-800 px-4 py-3 rounded-r-lg flex items-center">
            <i class="fas fa-exclamation-circle text-red-500 mr-2"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <div class="space-y-6">
        @foreach(\App\Models\AccountingSyncConfig::providers() as $provider => $label)
            @php
                $config = $configs[$provider] ?? null;
                $connected = $config && $config->isConnected();
                $configured = ($providerConfigured ?? [])[$provider] ?? false;
            @endphp
            <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 flex items-center justify-between {{ $provider === 'quickbooks' ? 'bg-gradient-to-r from-green-50 to-emerald-50' : 'bg-gradient-to-r from-blue-50 to-indigo-50' }} border-b border-gray-100">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-lg flex items-center justify-center {{ $provider === 'quickbooks' ? 'bg-green-500' : 'bg-blue-500' }} text-white">
                            <i class="fas fa-{{ $provider === 'quickbooks' ? 'calculator' : 'building' }} text-xl"></i>
                        </div>
                        <div>
                            <h2 class="text-lg font-semibold text-gray-900">{{ $label }}</h2>
                            <p class="text-sm text-gray-600">
                                @if($connected)
                                    <span class="text-green-600 font-medium">Connected</span>
                                    @if($config->last_sync_at)
                                        · Last sync: {{ $config->last_sync_at->diffForHumans() }}
                                    @endif
                                @else
                                    <span class="text-gray-500">Not connected</span>
                                @endif
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        @if($connected)
                            <form action="{{ route('settings.accounting-sync.sync', $provider) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="px-4 py-2 rounded-lg text-sm font-medium text-white {{ $provider === 'quickbooks' ? 'bg-green-600 hover:bg-green-700' : 'bg-blue-600 hover:bg-blue-700' }}">
                                    <i class="fas fa-sync-alt mr-1"></i> Sync now
                                </button>
                            </form>
                            <form action="{{ route('settings.accounting-sync.disconnect', $provider) }}" method="POST" class="inline" onsubmit="return confirm('Disconnect from {{ $label }}?');">
                                @csrf
                                <button type="submit" class="px-4 py-2 rounded-lg text-sm font-medium text-red-600 hover:bg-red-50 border border-red-200">
                                    Disconnect
                                </button>
                            </form>
                        @elseif($configured)
                            <a href="{{ route('settings.accounting-sync.redirect', $provider) }}" class="inline-flex items-center px-4 py-2 rounded-lg text-sm font-medium text-white {{ $provider === 'quickbooks' ? 'bg-green-600 hover:bg-green-700' : 'bg-blue-600 hover:bg-blue-700' }}">
                                <i class="fas fa-plug mr-2"></i> Connect
                            </a>
                        @else
                            <span class="inline-flex items-center px-4 py-2 rounded-lg text-sm font-medium text-gray-500 bg-gray-100 cursor-not-allowed" title="Add credentials to .env">
                                <i class="fas fa-cog mr-2"></i> Setup required
                            </span>
                        @endif
                    </div>
                </div>
                <div class="p-6">
                    @if($provider === 'quickbooks')
                        <p class="text-sm text-gray-600">Sync your POS transactions to QuickBooks Online. Connect your Intuit account to authorize.</p>
                    @else
                        <p class="text-sm text-gray-600">Sync sales, purchases, and expenses to Xero. Connect your Xero organization to authorize.</p>
                    @endif
                    @if(!$connected)
                        <form action="{{ route('settings.accounting-sync.credentials') }}" method="POST" class="mt-3 space-y-3">
                            @csrf
                            <input type="hidden" name="provider" value="{{ $provider }}">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Client ID</label>
                                    <input type="text" name="client_id" value="{{ old('client_id', ($credentials[$provider]['client_id'] ?? '')) }}"
                                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm"
                                        placeholder="Get from {{ $provider === 'quickbooks' ? 'Intuit' : 'Xero' }} Developer Portal">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Client Secret {{ $configured ? '(leave blank to keep)' : '' }}</label>
                                    <input type="password" name="client_secret" value=""
                                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm"
                                        placeholder="{{ $configured ? '••••••••' : 'Required' }}">
                                </div>
                            </div>
                            @if($provider === 'quickbooks')
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Environment</label>
                                <select name="environment" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm">
                                    <option value="production" {{ old('environment', $credentials[$provider]['environment'] ?? 'production') === 'production' ? 'selected' : '' }}>Production</option>
                                    <option value="sandbox" {{ old('environment', $credentials[$provider]['environment'] ?? '') === 'sandbox' ? 'selected' : '' }}>Sandbox</option>
                                </select>
                            </div>
                            @endif
                            <div class="flex items-center gap-2">
                                <button type="submit" class="px-4 py-2 rounded-lg text-sm font-medium text-white {{ $provider === 'quickbooks' ? 'bg-green-600 hover:bg-green-700' : 'bg-blue-600 hover:bg-blue-700' }}">
                                    <i class="fas fa-save mr-1"></i> Save credentials
                                </button>
                                <a href="{{ $provider === 'quickbooks' ? 'https://developer.intuit.com/app/developer/qbo/docs/get-started' : 'https://developer.xero.com/app/manage' }}" target="_blank" rel="noopener" class="text-sm text-gray-500 hover:text-gray-700">
                                    Get credentials →
                                </a>
                            </div>
                            <p class="text-xs text-gray-500">Add redirect URI <code class="bg-gray-100 px-1 rounded">{{ url("/accounting-sync/{$provider}/callback") }}</code> in the developer portal.</p>
                        </form>
                    @endif
                    @if($connected && $config->isTokenExpired())
                        <p class="mt-2 text-sm text-amber-600"><i class="fas fa-exclamation-triangle mr-1"></i> Your token may have expired. Reconnect to refresh.</p>
                    @endif
                    @if($connected)
                        <p class="mt-2 text-sm text-gray-500">Sync now pushes completed sales orders as invoices. Up to 50 unsynced orders per run.</p>
                    @endif
                </div>
            </div>
        @endforeach

        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 bg-gray-50 border-b border-gray-100">
                <h3 class="text-lg font-semibold text-gray-900">Recent sync activity</h3>
            </div>
            <div class="p-6">
                @if($logs->isEmpty())
                    <p class="text-sm text-gray-500">No syncs yet. After connecting, use the sync button to push data.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b border-gray-200">
                                    <th class="text-left py-2 font-medium text-gray-700">Date</th>
                                    <th class="text-left py-2 font-medium text-gray-700">Provider</th>
                                    <th class="text-left py-2 font-medium text-gray-700">Status</th>
                                    <th class="text-left py-2 font-medium text-gray-700">Records</th>
                                    <th class="text-left py-2 font-medium text-gray-700">Error</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($logs as $log)
                                    <tr class="border-b border-gray-100">
                                        <td class="py-2 text-gray-600">{{ $log->created_at->format('M d, Y H:i') }}</td>
                                        <td class="py-2">{{ ucfirst($log->provider) }}</td>
                                        <td class="py-2">
                                            @if($log->status === 'success')
                                                <span class="text-green-600">Success</span>
                                            @elseif($log->status === 'partial')
                                                <span class="text-amber-600">Partial</span>
                                            @else
                                                <span class="text-red-600">Failed</span>
                                            @endif
                                        </td>
                                        <td class="py-2">{{ $log->records_synced }} synced, {{ $log->records_failed }} failed</td>
                                        <td class="py-2 text-gray-500">{{ Str::limit($log->error_message, 40) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="mt-6">
        <a href="{{ route('settings.index') }}" class="inline-flex items-center px-4 py-2 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">
            <i class="fas fa-arrow-left mr-2"></i> Back to Settings
        </a>
    </div>
</div>
@endsection
