@extends('app')

@section('content')
<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Employees</h1>
        <a href="{{ route('hr.employees.create') }}" class="bg-orange-600 text-white px-4 py-2 rounded">New Employee</a>
    </div>

    <form method="GET" class="mb-4 flex gap-2">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Name, ID, Email, Phone..." class="border rounded p-2 w-64">
        <select name="department" class="border rounded p-2">
            <option value="">All Departments</option>
            <option value="Sales" {{ request('department') == 'Sales' ? 'selected' : '' }}>Sales</option>
            <option value="Inventory" {{ request('department') == 'Inventory' ? 'selected' : '' }}>Inventory</option>
            <option value="Accounts" {{ request('department') == 'Accounts' ? 'selected' : '' }}>Accounts</option>
            <option value="Management" {{ request('department') == 'Management' ? 'selected' : '' }}>Management</option>
        </select>
        <button type="submit" class="bg-gray-200 px-4 py-2 rounded">Search</button>
    </form>

    <table class="w-full border">
        <thead class="bg-gray-100">
            <tr>
                <th class="p-2 text-left">EMP ID</th>
                <th class="p-2 text-left">Name</th>
                <th class="p-2 text-left">Position</th>
                <th class="p-2 text-left">Department</th>
                <th class="p-2 text-left">Phone</th>
                <th class="p-2 text-right">Salary</th>
                <th class="p-2 text-center">Status</th>
                <th class="p-2">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($employees as $emp)
            <tr class="border-t">
                <td class="p-2 font-mono">{{ $emp->employee_id }}</td>
                <td class="p-2 font-medium">{{ $emp->full_name }}</td>
                <td class="p-2">{{ $emp->position ?? '-' }}</td>
                <td class="p-2">{{ $emp->department ?? '-' }}</td>
                <td class="p-2">{{ $emp->phone ?? '-' }}</td>
                <td class="p-2 text-right">${{ number_format($emp->salary, 2) }}</td>
                <td class="p-2 text-center">
                    <span class="px-2 py-1 text-xs rounded bg-gray-100">{{ ucfirst($emp->status) }}</span>
                </td>
                <td class="p-2">
                    <a href="{{ route('hr.employees.show', $emp) }}" class="text-orange-600">View</a>
                    <a href="{{ route('hr.employees.edit', $emp) }}" class="text-blue-600 ml-2">Edit</a>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{ $employees->links() }}
</div>
@endsection
