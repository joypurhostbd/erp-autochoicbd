@extends('app')

@section('content')
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Deposit / Withdraw & Cash Movements</h1>
        <button onclick="document.getElementById('movementForm').classList.toggle('hidden')" class="bg-orange-600 text-white px-4 py-2 rounded">New Cash Movement</button>
    </div>

    <div id="movementForm" class="hidden mb-6 p-4 border rounded bg-gray-50">
        <form method="POST" action="{{ route('banking.movements.store') }}">
            @csrf
            <div class="grid grid-cols-4 gap-3">
                <select name="type" required class="border rounded p-2">
                    <option value="deposit">Deposit (Cash → Bank)</option>
                    <option value="withdrawal">Withdrawal (Bank → Cash)</option>
                    <option value="add_cash">Add Cash</option>
                    <option value="remove_cash">Remove Cash</option>
                </select>
                <select name="bank_id" class="border rounded p-2">
                    <option value="">-- Select Bank (Optional) --</option>
                    @foreach($banks as $b)
                        <option value="{{ $b->id }}">{{ $b->name }} ({{ $b->account_number }})</option>
                    @endforeach
                </select>
                <input type="number" name="amount" step="0.01" placeholder="Amount *" required class="border rounded p-2">
                <input type="text" name="reference_number" placeholder="Reference #" class="border rounded p-2">
            </div>
            <textarea name="notes" placeholder="Notes..." rows="2" class="w-full border rounded p-2 mt-2"></textarea>
            <button type="submit" class="mt-2 bg-orange-600 text-white px-4 py-1 rounded">Save Movement</button>
        </form>
    </div>

    <table class="w-full border">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">Date</th>
                <th class="p-2 text-left">Reference #</th>
                <th class="p-2 text-left">Type</th>
                <th class="p-2 text-left">Bank</th>
                <th class="p-2 text-right">Amount</th>
                <th class="p-2 text-left">Recorded By</th>
            </tr>
        </thead>
        <tbody>
            @foreach($movements as $m)
            <tr class="border-t">
                <td class="p-2 font-mono">{{ $m->transferred_at ? $m->transferred_at->format('Y-m-d') : '-' }}</td>
                <td class="p-2 font-mono">{{ $m->reference_number }}</td>
                <td class="p-2 font-bold uppercase text-xs">
                    <span class="px-2 py-1 rounded {{ in_array($m->type, ['deposit', 'add_cash']) ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                        {{ str_replace('_', ' ', $m->type) }}
                    </span>
                </td>
                <td class="p-2 font-medium">{{ $m->bank->name ?? '-' }}</td>
                <td class="p-2 text-right font-bold {{ in_array($m->type, ['deposit', 'add_cash']) ? 'text-green-700' : 'text-red-700' }}">
                    {{ in_array($m->type, ['deposit', 'add_cash']) ? '+' : '-' }}${{ number_format($m->amount, 2) }}
                </td>
                <td class="p-2">{{ $m->createdByUser->name ?? '-' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{ $movements->links() }}
</div>
@endsection
