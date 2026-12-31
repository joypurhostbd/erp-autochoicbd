@extends('app')

@section('content')
<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Local Payment Gateways (bKash, Nagad, Rocket, SSLCommerz)</h1>

    <div class="grid grid-cols-2 gap-6">
        @foreach(['bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket', 'sslcommerz' => 'SSLCommerz'] as $key => $name)
        @php
            $gw = $gateways->where('gateway_name', $key)->first();
        @endphp
        <div class="p-6 border rounded bg-gray-50">
            <div class="flex justify-between items-center mb-4">
                <h2 class="font-bold text-lg">{{ $name }} Gateway</h2>
                <span class="px-2 py-1 text-xs rounded {{ $gw && $gw->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-700' }}">
                    {{ $gw && $gw->is_active ? 'Active' : 'Inactive' }}
                </span>
            </div>
            <form method="POST" action="{{ route('integrations.gateways.save') }}">
                @csrf
                <input type="hidden" name="gateway_name" value="{{ $key }}">
                <div class="mb-3">
                    <label class="block text-xs font-medium">Environment</label>
                    <select name="environment" class="w-full border rounded p-1 text-sm">
                        <option value="sandbox" {{ ($gw->environment ?? 'sandbox') == 'sandbox' ? 'selected' : '' }}>Sandbox / Test</option>
                        <option value="production" {{ ($gw->environment ?? '') == 'production' ? 'selected' : '' }}>Production</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="block text-xs font-medium">Merchant ID / Store ID</label>
                    <input type="text" name="merchant_id" value="{{ $gw->merchant_id ?? '' }}" class="w-full border rounded p-1 text-sm">
                </div>
                <div class="mb-3">
                    <label class="block text-xs font-medium">Merchant Secret / API Key</label>
                    <input type="password" name="merchant_secret" placeholder="Encrypted" class="w-full border rounded p-1 text-sm">
                </div>
                <button type="submit" class="bg-orange-600 text-white px-4 py-1 text-xs rounded">Save {{ $name }} Config</button>
            </form>
        </div>
        @endforeach
    </div>
</div>
@endsection
