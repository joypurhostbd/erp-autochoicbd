@extends('app')

@section('content')
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Webhooks</h1>
        <button onclick="document.getElementById('webhookForm').classList.toggle('hidden')" class="bg-orange-600 text-white px-4 py-2 rounded">Add Webhook</button>
    </div>

    <div id="webhookForm" class="hidden mb-6 p-4 border rounded bg-gray-50">
        <h2 class="font-bold mb-2">Create Webhook</h2>
        <form method="POST" action="{{ route('integrations.webhooks.store') }}">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <input type="text" name="name" placeholder="Webhook Name" required class="border rounded p-2">
                <input type="url" name="url" placeholder="https://example.com/webhook" required class="border rounded p-2">
                <select name="event" class="border rounded p-2">
                    <option value="order.created">Order Created</option>
                    <option value="order.updated">Order Updated</option>
                    <option value="payment.received">Payment Received</option>
                    <option value="customer.created">Customer Created</option>
                </select>
                <input type="text" name="secret" placeholder="Secret (auto-generated if empty)" class="border rounded p-2">
            </div>
            <button type="submit" class="mt-2 bg-orange-600 text-white px-4 py-1 rounded">Create</button>
        </form>
    </div>

    <table class="w-full border">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">Name</th>
                <th class="p-2 text-left">URL</th>
                <th class="p-2 text-left">Event</th>
                <th class="p-2 text-center">Active</th>
                <th class="p-2">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($webhooks as $wh)
            <tr class="border-t">
                <td class="p-2">{{ $wh->name }}</td>
                <td class="p-2 truncate max-w-xs">{{ $wh->url }}</td>
                <td class="p-2">{{ $wh->event }}</td>
                <td class="p-2 text-center">{{ $wh->is_active ? 'Yes' : 'No' }}</td>
                <td class="p-2">
                    <form method="POST" action="{{ route('integrations.webhooks.destroy', $wh) }}" onsubmit="return confirm('Delete?')">
                        @csrf @method('DELETE')
                        <button class="text-red-600">Delete</button>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
