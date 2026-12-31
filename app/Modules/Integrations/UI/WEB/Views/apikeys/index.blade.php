@extends('app')

@section('content')
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">API Keys Management</h1>
        <button onclick="document.getElementById('keyForm').classList.toggle('hidden')" class="bg-orange-600 text-white px-4 py-2 rounded">Generate API Key</button>
    </div>

    <div id="keyForm" class="hidden mb-6 p-4 border rounded bg-gray-50">
        <form method="POST" action="{{ route('integrations.apikeys.generate') }}">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <input type="text" name="name" placeholder="Key Description / App Name *" required class="border rounded p-2">
                <input type="date" name="expires_at" class="border rounded p-2">
            </div>
            <button type="submit" class="mt-2 bg-orange-600 text-white px-4 py-1 rounded">Generate Key</button>
        </form>
    </div>

    @php
        $keys = \App\Modules\Identity\Models\ApiKey::where('tenant_id', tenant('id'))->latest()->get();
    @endphp

    <table class="w-full border">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">Name</th>
                <th class="p-2 text-left">Created At</th>
                <th class="p-2 text-left">Expires At</th>
                <th class="p-2 text-center">Status</th>
                <th class="p-2">Action</th>
            </tr>
        </thead>
        <tbody>
            @foreach($keys as $k)
            <tr class="border-t">
                <td class="p-2 font-medium">{{ $k->name }}</td>
                <td class="p-2 font-mono">{{ $k->created_at ? $k->created_at->format('Y-m-d') : '-' }}</td>
                <td class="p-2 font-mono">{{ $k->expires_at ? $k->expires_at->format('Y-m-d') : 'Never' }}</td>
                <td class="p-2 text-center">
                    <span class="px-2 py-1 text-xs rounded {{ $k->is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                        {{ $k->is_active ? 'Active' : 'Revoked' }}
                    </span>
                </td>
                <td class="p-2">
                    <form method="POST" action="{{ route('integrations.apikeys.revoke', $k) }}" class="inline" onsubmit="return confirm('Revoke this API Key?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-red-600 text-xs">Revoke Key</button>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
