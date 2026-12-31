@extends('layouts.app')

@section('title', 'E-commerce Integration (WooCommerce)')

@section('content')
<div class="max-w-4xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <div class="mb-6">
        <div class="flex items-center justify-between flex-wrap gap-4">
            <div class="flex items-center space-x-4">
                <div class="w-14 h-14 bg-gradient-to-r from-purple-500 to-indigo-600 rounded-xl flex items-center justify-center shadow-lg">
                    <i class="fab fa-wordpress-simple text-white text-2xl"></i>
                </div>
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">WooCommerce integration</h1>
                    <p class="text-sm text-gray-600 mt-1">Connect your WooCommerce store and sync orders</p>
                </div>
            </div>
            <a href="{{ route('settings.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border-2 border-gray-200 bg-white text-gray-700 font-semibold hover:border-orange-400 hover:bg-orange-50 hover:text-orange-700 transition-all duration-200 shadow-sm">
                <i class="fas fa-arrow-left text-orange-500"></i>
                <span>Back to Settings</span>
            </a>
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
    @if($errors->any())
        <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-800 px-4 py-3 rounded-r-lg">
            <ul class="list-disc list-inside text-sm">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden mb-6">
        <div class="px-6 py-4 bg-gradient-to-r from-purple-50 to-indigo-50 border-b border-gray-100">
            <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                <i class="fas fa-plug text-purple-600"></i>
                Connection
            </h2>
            <p class="text-sm text-gray-500 mt-1">Use WooCommerce REST API credentials from WordPress admin.</p>
        </div>
        <div class="p-6">
            <form action="{{ route('settings.woocommerce.credentials') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Store URL</label>
                    <input type="url" name="store_url" value="{{ old('store_url', $config->store_url ?? '') }}"
                           class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm"
                           placeholder="https://yourstore.com">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Consumer Key {{ $config ? '(leave blank to keep)' : '' }}</label>
                        <input type="text" name="consumer_key" value=""
                               class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm"
                               placeholder="{{ $config ? 'ck_xxxxx (optional)' : 'ck_xxxxx' }}">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Consumer Secret {{ $config ? '(leave blank to keep)' : '' }}</label>
                        <input type="password" name="consumer_secret" value=""
                               class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm"
                               placeholder="{{ $config ? '••••••••' : 'cs_xxxxx' }}">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Sync mode</label>
                        <select name="sync_mode" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm">
                            @foreach(\App\Models\WooCommerceSyncConfig::syncModes() as $mode => $label)
                                <option value="{{ $mode }}" {{ old('sync_mode', $config->sync_mode ?? 'manual') === $mode ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end">
                        <label class="inline-flex items-center gap-2 mb-1">
                            <input type="checkbox" name="is_active" value="1" {{ old('is_active', ($config->is_active ?? true) ? '1' : '0') === '1' ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                            <span class="text-sm text-gray-700 font-medium">Enable WooCommerce integration</span>
                        </label>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="px-4 py-2 rounded-lg text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700">
                        <i class="fas fa-save mr-1"></i> Save credentials
                    </button>
                </div>
                <p class="text-xs text-gray-500">Create keys in WooCommerce: Settings -> Advanced -> REST API.</p>
            </form>

            <div class="mt-4 rounded-lg border border-indigo-100 bg-indigo-50 p-4">
                <h4 class="text-sm font-semibold text-indigo-900 mb-2">Webhook endpoint</h4>
                <p class="text-xs text-indigo-700 mb-2">Configure these events in WooCommerce: <span class="font-medium">order.created, order.updated, order.refunded, product.updated, stock.updated</span></p>
                <div class="grid grid-cols-1 gap-2">
                    <div>
                        <label class="block text-xs text-indigo-700 mb-1">URL</label>
                        <input type="text" readonly value="{{ $webhookUrl }}" class="block w-full rounded-lg border-indigo-200 bg-white text-xs text-indigo-900">
                    </div>
                    <div>
                        <label class="block text-xs text-indigo-700 mb-1">Secret</label>
                        <div class="grid grid-cols-1 sm:grid-cols-[1fr_auto_auto] gap-2">
                            <input id="woocommerce-webhook-secret" type="text" readonly value="{{ $config?->webhook_secret ?? 'Will be generated on save' }}" class="block w-full rounded-lg border-indigo-200 bg-white text-xs text-indigo-900">
                            <button type="button"
                                    onclick="(function(){const el=document.getElementById('woocommerce-webhook-secret'); if(!el || !el.value || el.value==='Will be generated on save'){return;} if(navigator.clipboard && window.isSecureContext){navigator.clipboard.writeText(el.value);} else {el.removeAttribute('readonly'); el.select(); document.execCommand('copy'); el.setAttribute('readonly','readonly'); window.getSelection().removeAllRanges();}})();"
                                    class="px-3 py-2 rounded-lg text-xs font-medium border border-indigo-200 text-indigo-700 hover:bg-indigo-100">
                                Copy
                            </button>
                            <form action="{{ route('settings.woocommerce.webhook-secret.regenerate') }}" method="POST" onsubmit="return confirm('Regenerate webhook secret? You must update the WooCommerce webhook secret immediately.');">
                                @csrf
                                <button type="submit" class="px-3 py-2 rounded-lg text-xs font-medium border border-amber-300 text-amber-800 hover:bg-amber-100">
                                    Regenerate
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-4 flex items-center gap-2">
                <form action="{{ route('settings.woocommerce.test') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-lg text-sm font-medium border border-indigo-200 text-indigo-700 hover:bg-indigo-50">
                        <i class="fas fa-plug mr-1"></i> Test connection
                    </button>
                </form>
                <form action="{{ route('settings.woocommerce.sync') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-lg text-sm font-medium bg-purple-600 text-white hover:bg-purple-700">
                        <i class="fas fa-sync-alt mr-1"></i> Sync now
                    </button>
                </form>
                @if($config)
                    <form action="{{ route('settings.woocommerce.disconnect') }}" method="POST" class="inline" onsubmit="return confirm('Disconnect WooCommerce?');">
                        @csrf
                        <button type="submit" class="px-4 py-2 rounded-lg text-sm font-medium text-red-600 hover:bg-red-50 border border-red-200">
                            Disconnect
                        </button>
                    </form>
                @endif
            </div>

            <form action="{{ route('settings.woocommerce.resync-order') }}" method="POST" class="mt-4 grid grid-cols-1 sm:grid-cols-[1fr_auto] gap-2">
                @csrf
                <input type="text" name="woo_order_id" placeholder="Manual re-sync by Woo order ID (e.g. 12345)"
                       class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm">
                <button type="submit" class="px-4 py-2 rounded-lg text-sm font-medium border border-gray-300 text-gray-700 hover:bg-gray-50">
                    Re-sync order
                </button>
            </form>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 bg-gray-50 border-b border-gray-100">
            <h3 class="text-lg font-semibold text-gray-900">Recent sync activity</h3>
        </div>
        <div class="p-6">
            @if($logs->isEmpty())
                <p class="text-sm text-gray-500">No sync activity yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-200">
                                <th class="text-left py-2 font-medium text-gray-700">Date</th>
                                <th class="text-left py-2 font-medium text-gray-700">Status</th>
                                <th class="text-left py-2 font-medium text-gray-700">Entity</th>
                                <th class="text-left py-2 font-medium text-gray-700">Records</th>
                                <th class="text-left py-2 font-medium text-gray-700">Error</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($logs as $log)
                                <tr class="border-b border-gray-100">
                                    <td class="py-2 text-gray-600">{{ $log->created_at->format('M d, Y H:i') }}</td>
                                    <td class="py-2">
                                        @if($log->status === 'success')
                                            <span class="text-green-600">Success</span>
                                        @elseif($log->status === 'partial')
                                            <span class="text-amber-600">Partial</span>
                                        @else
                                            <span class="text-red-600">Failed</span>
                                        @endif
                                    </td>
                                    <td class="py-2">{{ $log->entity_type }}</td>
                                    <td class="py-2">{{ $log->records_synced }} synced, {{ $log->records_failed }} failed</td>
                                    <td class="py-2 text-gray-500">{{ \Illuminate\Support\Str::limit($log->error_message, 60) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden mt-6">
        <div class="px-6 py-4 bg-gray-50 border-b border-gray-100">
            <h3 class="text-lg font-semibold text-gray-900">Webhook event history</h3>
        </div>
        <div class="p-6">
            @if(($events ?? collect())->isEmpty())
                <p class="text-sm text-gray-500">No webhook events received yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-200">
                                <th class="text-left py-2 font-medium text-gray-700">Date</th>
                                <th class="text-left py-2 font-medium text-gray-700">Event</th>
                                <th class="text-left py-2 font-medium text-gray-700">Status</th>
                                <th class="text-left py-2 font-medium text-gray-700">Attempts</th>
                                <th class="text-left py-2 font-medium text-gray-700">Error</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($events as $event)
                                <tr class="border-b border-gray-100">
                                    <td class="py-2 text-gray-600">{{ $event->created_at->format('M d, Y H:i') }}</td>
                                    <td class="py-2">{{ $event->event_type ?: '-' }}</td>
                                    <td class="py-2">{{ ucfirst($event->status) }}</td>
                                    <td class="py-2">{{ $event->attempts }}</td>
                                    <td class="py-2 text-gray-500">{{ \Illuminate\Support\Str::limit($event->error_message, 60) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
