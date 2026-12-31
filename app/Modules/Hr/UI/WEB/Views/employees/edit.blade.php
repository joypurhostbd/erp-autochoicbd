@extends('app')

@section('content')
<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Edit Employee: {{ $employee->full_name }}</h1>
    <form method="POST" action="{{ route('hr.employees.update', $employee) }}">
        @csrf @method('PUT')
        <div class="grid grid-cols-2 gap-4 mb-4">
            <div>
                <label class="block text-sm font-medium">First Name *</label>
                <input type="text" name="first_name" value="{{ old('first_name', $employee->first_name) }}" required class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Last Name *</label>
                <input type="text" name="last_name" value="{{ old('last_name', $employee->last_name) }}" required class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Email</label>
                <input type="email" name="email" value="{{ old('email', $employee->email) }}" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Phone</label>
                <input type="text" name="phone" value="{{ old('phone', $employee->phone) }}" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Department</label>
                <input type="text" name="department" value="{{ old('department', $employee->department) }}" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Position</label>
                <input type="text" name="position" value="{{ old('position', $employee->position) }}" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Salary</label>
                <input type="number" name="salary" step="0.01" value="{{ old('salary', $employee->salary) }}" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Status</label>
                <select name="status" class="w-full border rounded p-2">
                    <option value="active" {{ old('status', $employee->status) == 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ old('status', $employee->status) == 'inactive' ? 'selected' : '' }}>Inactive</option>
                    <option value="on_leave" {{ old('status', $employee->status) == 'on_leave' ? 'selected' : '' }}>On Leave</option>
                    <option value="terminated" {{ old('status', $employee->status) == 'terminated' ? 'selected' : '' }}>Terminated</option>
                </select>
            </div>
        </div>

        <button type="submit" class="bg-orange-600 text-white px-6 py-2 rounded">Update Employee</button>
    </form>
</div>
@endsection
