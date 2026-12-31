@extends('app')

@section('content')
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Bank Fund Transfers</h1>
        <button onclick="document.getElementById('transferForm').classList.toggle('hidden')" class="bg-orange-600 text-white px-4 py-2 rounded">New Fund Transfer</button>
    </div>

    <div id="transferForm" class="hidden mb-6 p-4 border rounded bg-gray-50">
        <form method="POST" action="{{ route('banking.transfers.store') }}">
            @csrf
            <div class="grid grid-cols-4 gap-3">
                <select name="from_bank_id" required class="border rounded p-2">
                    <option value="">-- From Bank --</option>
                    @foreach($banks as $b)
                        <option value="{{ $b->id }}">{{ $b->name }} ({{ $b->account_number }})</option>
                    @endforeach
                </select>
                <select name="to_bank_id" required class="border rounded p-2">
                    <option value="">-- To Bank --</option>
                    @foreach($banks as $b)
                        <option value="{{ $b->id }}">{{ $b->name }} ({{ $b->account_number }})</option>
                    @endforeach
                </select>
                <input type="number" name="amount" step="0.01" placeholder="Amount *" required class="border rounded p-2">
                <input type="text" name="reference_number" placeholder="Reference #" class="border rounded p-2">
            </div>
            <button type="submit" class="mt-2 bg-orange-600 text-white px-4 py-1 rounded">Transfer Funds</button>
        </form>
    </div>

    <table class="w-full border">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">Date</th>
                <th class="p-2 text-left">Reference #</th>
                <th class="p-2 text-left">From Bank</th>
                <th class="p-2 text-left">To Bank</th>
                <th class="p-2 text-right">Amount</th>
                <th class="p-2 text-left">Transferred By</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transfers as $trf)
            <tr class="border-t">
                <td class="p-2 font-mono">{{ $trf->transferred_at ? $trf->transferred_at->format('Y-m-d') : '-' }}</td>
                <td class="p-2 font-mono">{{ $trf->reference_number }}</td>
                <td class="p-2 font-medium">{{ $trf->fromBank->name ?? '-' }}</td>
                <td class="p-2 font-medium">{{ $trf->toBank->name ?? '-' }}</td>
                <td class="p-2 text-right font-bold text-green-700">${{ number_format($trf->amount, 2) }}</td>
                <td class="p-2">{{ $trf->createdByUser->name ?? '-' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{ $transfers->links() }}
</div>
@endsection
