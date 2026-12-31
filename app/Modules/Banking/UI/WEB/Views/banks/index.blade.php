@extends('app')

@section('content')
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Bank Accounts</h1>
        <a href="{{ route('banking.banks.create') }}" class="bg-orange-600 text-white px-4 py-2 rounded">New Bank Account</a>
    </div>

    <form method="GET" class="mb-4 flex gap-2">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Bank Name, Code, Account #..." class="border rounded p-2 w-64">
        <button type="submit" class="bg-gray-200 px-4 py-2 rounded">Search</button>
    </form>

    <table class="w-full border">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">Code</th>
                <th class="p-2 text-left">Bank Name</th>
                <th class="p-2 text-left">Branch</th>
                <th class="p-2 text-left">Account #</th>
                <th class="p-2 text-left">Holder</th>
                <th class="p-2 text-right">Opening Balance</th>
                <th class="p-2 text-center">Status</th>
                <th class="p-2">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($banks as $bank)
            <tr class="border-t">
                <td class="p-2 font-mono">{{ $bank->code ?? '-' }}</td>
                <td class="p-2 font-medium">{{ $bank->name }}</td>
                <td class="p-2">{{ $bank->branch_name ?? '-' }}</td>
                <td class="p-2 font-mono">{{ $bank->account_number ?? '-' }}</td>
                <td class="p-2">{{ $bank->account_holder_name ?? '-' }}</td>
                <td class="p-2 text-right font-bold text-green-700">${{ number_format($bank->opening_balance, 2) }}</td>
                <td class="p-2 text-center">
                    <span class="px-2 py-1 text-xs rounded {{ $bank->is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                        {{ $bank->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </td>
                <td class="p-2">
                    <a href="{{ route('banking.banks.show', $bank) }}" class="text-orange-600">View</a>
                    <a href="{{ route('banking.banks.edit', $bank) }}" class="text-blue-600 ml-2">Edit</a>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{ $banks->links() }}
</div>
@endsection
