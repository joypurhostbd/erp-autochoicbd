@extends('app')

@section('content')
<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Employee Commissions</h1>

    <table class="w-full border">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">Date</th>
                <th class="p-2 text-left">Employee</th>
                <th class="p-2 text-right">Commission Amount</th>
                <th class="p-2 text-center">Status</th>
                <th class="p-2">Action</th>
            </tr>
        </thead>
        <tbody>
            @foreach($commissions as $comm)
            <tr class="border-t">
                <td class="p-2 font-mono">{{ $comm->created_at ? $comm->created_at->format('Y-m-d') : '-' }}</td>
                <td class="p-2 font-medium">{{ $comm->employee->full_name ?? '-' }}</td>
                <td class="p-2 text-right font-bold text-green-700">${{ number_format($comm->amount, 2) }}</td>
                <td class="p-2 text-center font-bold uppercase">{{ $comm->status }}</td>
                <td class="p-2">
                    @if($comm->status !== 'paid')
                    <form method="POST" action="{{ route('hr.commissions.markPaid', $comm) }}" class="inline" onsubmit="return confirm('Mark commission as paid?')">
                        @csrf
                        <button type="submit" class="text-xs bg-green-600 text-white px-2 py-1 rounded">Mark Paid</button>
                    </form>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{ $commissions->links() }}
</div>
@endsection
