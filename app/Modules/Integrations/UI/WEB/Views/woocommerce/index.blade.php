@extends('app')

@section('content')
<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">WooCommerce Store Integration</h1>

    @php
        $config = \App\Modules\Integrations\Models\WooCommerceSyncConfig::where('tenant_id', tenant('id'))->first();
    @endphp

    <div class="grid grid-cols-2 gap-6">
        <div class="p-6 border rounded bg-gray-50">
            <h2 class="font-bold text-lg mb-4">Store Connection Settings</h2>
            <form method="POST" action="{{ route('integrations.woocommerce.save') }}">
                @csrf
                <div class="mb-4">
                    <label class="block text-sm font-medium">Store URL *</label>
                    <input type="url" name="store_url" value="{{ old('store_url', $config->store_url ?? '') }}" placeholder="https://yourstore.com" required class="w-full border rounded p-2">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium">Consumer Key *</label>
                    <input type="text" name="consumer_key" value="{{ old('consumer_key', $config->consumer_key ?? '') }}" placeholder="ck_..." required class="w-full border rounded p-2">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium">Consumer Secret *</label>
                    <input type="password" name="consumer_secret" value="{{ old('consumer_secret', $config->consumer_secret ?? '') }}" placeholder="cs_..." required class="w-full border rounded p-2">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium">Sync Mode</label>
                    <select name="sync_mode" class="w-full border rounded p-2">
                        <option value="manual" {{ old('sync_mode', $config->sync_mode ?? '') == 'manual' ? 'selected' : '' }}>Manual</option>
                        <option value="realtime" {{ old('sync_mode', $config->sync_mode ?? '') == 'realtime' ? 'selected' : '' }}>Real-time (Webhook)</option>
                        <option value="scheduled" {{ old('sync_mode', $config->sync_mode ?? '') == 'scheduled' ? 'selected' : '' }}>Scheduled</option>
                    </select>
                </div>
                <button type="submit" class="bg-orange-600 text-white px-6 py-2 rounded">Save & Test Connection</button>
            </form>
        </div>

        <div class="p-6 border rounded bg-white">
            <h2 class="font-bold text-lg mb-4">Manual Sync Actions</h2>
            <p class="text-sm text-gray-500 mb-6">Status: <span class="font-bold {{ $config && $config->isConnected() ? 'text-green-600' : 'text-red-600' }}">{{ $config && $config->isConnected() ? 'CONNECTED' : 'NOT CONNECTED' }}</span></p>

            <div class="flex flex-col gap-4">
                <form method="POST" action="{{ route('integrations.woocommerce.syncProducts') }}">
                    @csrf
                    <button type="submit" class="w-full bg-blue-600 text-white px-4 py-2 rounded text-left flex justify-between items-center">
                        <span>Sync Products</span>
                        <span class="text-xs bg-blue-700 px-2 py-1 rounded">Run Now</span>
                    </button>
                </form>
                <form method="POST" action="{{ route('integrations.woocommerce.syncOrders') }}">
                    @csrf
                    <button type="submit" class="w-full bg-green-600 text-white px-4 py-2 rounded text-left flex justify-between items-center">
                        <span>Sync Orders</span>
                        <span class="text-xs bg-green-700 px-2 py-1 rounded">Run Now</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
