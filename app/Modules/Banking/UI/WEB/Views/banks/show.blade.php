@extends('app')

@section('content')
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold">{{ $bank->name }}</h1>
            <p class="text-sm text-gray-500">Account #: {{ $bank->account_number }} | Branch: {{ $bank->branch_name }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('banking.banks.edit', $bank) }}" class="bg-blue-600 text-white px-4 py-2 rounded">Edit</a>
            <a href="{{ route('banking.banks.index') }}" class="text-orange-600 self-center">Back to List</a>
        </div>
    </div>

    <div class="grid grid-cols-3 gap-6 mb-6 p-6 border rounded bg-gray-50">
        <div><p class="text-gray-500">Account Holder</p><p class="font-medium">{{ $bank->account_holder_name ?? '-' }}</p></div>
        <div><p class="text-gray-500">Bank Code</p><p class="font-mono">{{ $bank->code ?? '-' }}</p></div>
        <div><p class="text-gray-500">Opening Balance</p><p class="font-bold text-green-700">${{ number_format($bank->opening_balance, 2) }}</p></div>
    </div>

    <h2 class="font-bold text-lg mb-3">Transfers History</h2>
    <table class="w-full border mb-6 text-sm">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">Date</th>
                <th class="p-2 text-left">Reference #</th>
                <th class="p-2 text-left">From Bank</th>
                <th class="p-2 text-left">To Bank</th>
                <th class="p-2 text-right">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($bank->transfersOut as $trf)
            <tr class="border-t">
                <td class="p-2 font-mono">{{ $trf->transferred_at ? $trf->transferred_at->format('Y-m-d') : '-' }}</td>
                <td class="p-2 font-mono">{{ $trf->reference_number }}</td>
                <td class="p-2">{{ $bank->name }}</td>
                <td class="p-2 font-medium">{{ $trf->toBank->name ?? '-' }}</td>
                <td class="p-2 text-right font-bold text-red-600">-${{ number_format($trf->amount, 2) }}</td>
            </tr>
            @endforeach
            @foreach($bank->transfersIn as $trf)
            <tr class="border-t">
                <td class="p-2 font-mono">{{ $trf->transferred_at ? $trf->transferred_at->format('Y-m-d') : '-' }}</td>
                <td class="p-2 font-mono">{{ $trf->reference_number }}</td>
                <td class="p-2 font-medium">{{ $trf->fromBank->name ?? '-' }}</td>
                <td class="p-2">{{ $bank->name }}</td>
                <td class="p-2 text-right font-bold text-green-600">+${{ number_format($trf->amount, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
