@extends('app')

@section('content')
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Accounting Sync</h1>
        <button onclick="document.getElementById('syncForm').classList.toggle('hidden')" class="bg-orange-600 text-white px-4 py-2 rounded">Connect Provider</button>
    </div>

    <div id="syncForm" class="hidden mb-6 p-4 border rounded bg-gray-50">
        <h2 class="font-bold mb-2">Connect Accounting Provider</h2>
        <form method="POST" action="{{ route('integrations.accounting.connect') }}">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <select name="provider" class="border rounded p-2" required>
                    <option value="">Select Provider</option>
                    <option value="quickbooks">QuickBooks</option>
                    <option value="xero">Xero</option>
                </select>
                <input type="text" name="client_id" placeholder="Client ID" required class="border rounded p-2">
                <input type="password" name="client_secret" placeholder="Client Secret" required class="border rounded p-2">
                <input type="text" name="access_token" placeholder="Access Token" class="border rounded p-2">
                <input type="text" name="refresh_token" placeholder="Refresh Token" class="border rounded p-2">
                <input type="text" name="realm_id" placeholder="Realm ID / Tenant ID" class="border rounded p-2">
            </div>
            <button type="submit" class="mt-2 bg-orange-600 text-white px-4 py-1 rounded">Connect</button>
        </form>
    </div>

    <table class="w-full border">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">Provider</th>
                <th class="p-2 text-center">Status</th>
                <th class="p-2 text-left">Connected At</th>
                <th class="p-2 text-left">Last Sync</th>
                <th class="p-2">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($configs as $cfg)
            <tr class="border-t">
                <td class="p-2">{{ ucfirst($cfg->provider) }}</td>
                <td class="p-2 text-center">
                    @if($cfg->is_connected)
                        <span class="text-green-600 font-bold">Connected</span>
                    @else
                        <span class="text-red-600">Disconnected</span>
                    @endif
                </td>
                <td class="p-2">{{ $cfg->connected_at ?? '-' }}</td>
                <td class="p-2">{{ $cfg->last_sync_at ?? '-' }}</td>
                <td class="p-2">
                    @if($cfg->is_connected)
                        <form method="POST" action="{{ route('integrations.accounting.disconnect', $cfg) }}" onsubmit="return confirm('Disconnect?')">
                            @csrf @method('DELETE')
                            <button class="text-red-600">Disconnect</button>
                        </form>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
