@extends('app')

@section('content')
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Shift History & Tracking</h1>
        <button onclick="document.getElementById('shiftForm').classList.toggle('hidden')" class="bg-orange-600 text-white px-4 py-2 rounded">Start New Shift</button>
    </div>

    <div id="shiftForm" class="hidden mb-6 p-4 border rounded bg-gray-50">
        <form method="POST" action="{{ route('hr.shifts.start') }}">
            @csrf
            <div class="grid grid-cols-3 gap-3">
                <select name="employee_id" required class="border rounded p-2">
                    <option value="">-- Select Employee --</option>
                    @foreach($activeEmployees as $emp)
                        <option value="{{ $emp->id }}">{{ $emp->full_name }}</option>
                    @endforeach
                </select>
                <input type="number" name="starting_cash" step="0.01" value="0" placeholder="Starting Cash" class="border rounded p-2">
                <button type="submit" class="bg-orange-600 text-white px-4 py-2 rounded">Start Shift</button>
            </div>
        </form>
    </div>

    <table class="w-full border">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">Employee</th>
                <th class="p-2 text-left">Started At</th>
                <th class="p-2 text-left">Ended At</th>
                <th class="p-2 text-right">Start Cash</th>
                <th class="p-2 text-right">End Cash</th>
                <th class="p-2 text-center">Status</th>
                <th class="p-2">Action</th>
            </tr>
        </thead>
        <tbody>
            @foreach($shifts as $shift)
            <tr class="border-t">
                <td class="p-2 font-medium">{{ $shift->employee->full_name ?? '-' }}</td>
                <td class="p-2">{{ $shift->started_at ? $shift->started_at->format('Y-m-d H:i') : '-' }}</td>
                <td class="p-2">{{ $shift->ended_at ? $shift->ended_at->format('Y-m-d H:i') : '-' }}</td>
                <td class="p-2 text-right">${{ number_format($shift->starting_cash, 2) }}</td>
                <td class="p-2 text-right">${{ number_format($shift->ending_cash, 2) }}</td>
                <td class="p-2 text-center font-bold uppercase">{{ $shift->status }}</td>
                <td class="p-2">
                    @if($shift->status === 'open')
                    <form method="POST" action="{{ route('hr.shifts.end', $shift) }}" class="inline">
                        @csrf
                        <input type="number" name="ending_cash" step="0.01" placeholder="Cash" required class="border rounded p-1 w-20 text-xs">
                        <button type="submit" class="text-xs bg-red-600 text-white px-2 py-1 rounded">End Shift</button>
                    </form>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{ $shifts->links() }}
</div>
@endsection
