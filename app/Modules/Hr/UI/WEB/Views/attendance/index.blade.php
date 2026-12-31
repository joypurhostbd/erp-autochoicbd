@extends('app')

@section('content')
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Attendance Records</h1>
        <button onclick="document.getElementById('attendanceForm').classList.toggle('hidden')" class="bg-orange-600 text-white px-4 py-2 rounded">Record Attendance</button>
    </div>

    <div id="attendanceForm" class="hidden mb-6 p-4 border rounded bg-gray-50">
        <form method="POST" action="{{ route('hr.attendance.record') }}">
            @csrf
            <div class="grid grid-cols-4 gap-3">
                <select name="employee_id" required class="border rounded p-2">
                    <option value="">-- Select Employee --</option>
                    @foreach($activeEmployees as $emp)
                        <option value="{{ $emp->id }}">{{ $emp->full_name }}</option>
                    @endforeach
                </select>
                <input type="date" name="date" value="{{ date('Y-m-d') }}" required class="border rounded p-2">
                <input type="time" name="clock_in" class="border rounded p-2">
                <select name="status" class="border rounded p-2">
                    <option value="present">Present</option>
                    <option value="late">Late</option>
                    <option value="absent">Absent</option>
                    <option value="on_leave">On Leave</option>
                </select>
            </div>
            <button type="submit" class="mt-2 bg-orange-600 text-white px-4 py-1 rounded">Submit Attendance</button>
        </form>
    </div>

    <table class="w-full border">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">Date</th>
                <th class="p-2 text-left">Employee</th>
                <th class="p-2 text-left">Clock In</th>
                <th class="p-2 text-left">Clock Out</th>
                <th class="p-2 text-center">Status</th>
                <th class="p-2">Action</th>
            </tr>
        </thead>
        <tbody>
            @foreach($records as $record)
            <tr class="border-t">
                <td class="p-2 font-mono">{{ $record->date }}</td>
                <td class="p-2 font-medium">{{ $record->employee->full_name ?? '-' }}</td>
                <td class="p-2">{{ $record->clock_in ?? '-' }}</td>
                <td class="p-2">{{ $record->clock_out ?? '-' }}</td>
                <td class="p-2 text-center font-bold capitalize">{{ $record->status }}</td>
                <td class="p-2">
                    <form method="POST" action="{{ route('hr.attendance.destroy', $record) }}" class="inline" onsubmit="return confirm('Delete record?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-red-600 text-xs">Delete</button>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{ $records->links() }}
</div>
@endsection
