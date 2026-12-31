@extends('app')

@section('content')
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold">{{ $employee->full_name }}</h1>
            <p class="text-sm text-gray-500">ID: {{ $employee->employee_id }} | {{ $employee->position }} ({{ $employee->department }})</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('hr.employees.edit', $employee) }}" class="bg-blue-600 text-white px-4 py-2 rounded">Edit</a>
            <a href="{{ route('hr.employees.index') }}" class="text-orange-600 self-center">Back to List</a>
        </div>
    </div>

    <div class="grid grid-cols-3 gap-6 mb-6 p-6 border rounded bg-gray-50">
        <div><p class="text-gray-500">Email</p><p class="font-medium">{{ $employee->email ?? '-' }}</p></div>
        <div><p class="text-gray-500">Phone</p><p class="font-medium">{{ $employee->phone ?? '-' }}</p></div>
        <div><p class="text-gray-500">Salary</p><p class="font-bold text-green-700">${{ number_format($employee->salary, 2) }}</p></div>
        <div><p class="text-gray-500">Employment Type</p><p class="font-medium capitalize">{{ $employee->employment_type }}</p></div>
        <div><p class="text-gray-500">Hire Date</p><p class="font-medium">{{ $employee->hire_date ? $employee->hire_date->format('Y-m-d') : '-' }}</p></div>
        <div><p class="text-gray-500">Status</p><p class="font-bold uppercase">{{ $employee->status }}</p></div>
    </div>

    <h2 class="font-bold text-lg mb-3">Recent Attendance Records</h2>
    <table class="w-full border mb-6 text-sm">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">Date</th>
                <th class="p-2 text-left">Clock In</th>
                <th class="p-2 text-left">Clock Out</th>
                <th class="p-2 text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($employee->attendanceRecords as $rec)
            <tr class="border-t">
                <td class="p-2">{{ $rec->date }}</td>
                <td class="p-2">{{ $rec->clock_in ?? '-' }}</td>
                <td class="p-2">{{ $rec->clock_out ?? '-' }}</td>
                <td class="p-2 text-center capitalize">{{ $rec->status }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
