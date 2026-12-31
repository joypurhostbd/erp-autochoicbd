@extends('app')

@section('content')
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Chart of Accounts</h1>
        <button onclick="document.getElementById('accountForm').classList.toggle('hidden')" class="bg-orange-600 text-white px-4 py-2 rounded">Add Account</button>
    </div>

    <div id="accountForm" class="hidden mb-6 p-4 border rounded bg-gray-50">
        <form method="POST" action="{{ route('accounting.accounts.store') }}">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <input type="text" name="name" placeholder="Account Name *" required class="border rounded p-2">
                <input type="text" name="code" placeholder="Code (e.g. 1001)" class="border rounded p-2">
                <select name="type" class="border rounded p-2">
                    <option value="asset">Asset</option>
                    <option value="liability">Liability</option>
                    <option value="equity">Equity</option>
                    <option value="income">Income</option>
                    <option value="expense">Expense</option>
                </select>
                <select name="balance_type" class="border rounded p-2">
                    <option value="debit">Debit</option>
                    <option value="credit">Credit</option>
                </select>
            </div>
            <input type="number" name="opening_balance" step="0.01" placeholder="Opening Balance" class="border rounded p-2 w-full mt-2">
            <button type="submit" class="mt-2 bg-orange-600 text-white px-4 py-1 rounded">Save Account</button>
        </form>
    </div>

    <table class="w-full border">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">Code</th>
                <th class="p-2 text-left">Name</th>
                <th class="p-2 text-left">Type</th>
                <th class="p-2 text-left">Balance Type</th>
                <th class="p-2 text-right">Current Balance</th>
                <th class="p-2">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($accounts as $account)
            <tr class="border-t">
                <td class="p-2 font-mono">{{ $account->code ?? '-' }}</td>
                <td class="p-2 font-medium">{{ $account->name }}</td>
                <td class="p-2 uppercase text-xs font-bold">{{ $account->type }}</td>
                <td class="p-2 capitalize">{{ $account->balance_type }}</td>
                <td class="p-2 text-right font-bold">${{ number_format($account->current_balance, 2) }}</td>
                <td class="p-2">
                    <form method="POST" action="{{ route('accounting.accounts.destroy', $account) }}" onsubmit="return confirm('Delete account?')">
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
