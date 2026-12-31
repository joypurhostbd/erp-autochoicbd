@extends('app')

@section('content')
<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Add New Employee</h1>
    <form method="POST" action="{{ route('hr.employees.store') }}">
        @csrf
        <div class="grid grid-cols-2 gap-4 mb-4">
            <div>
                <label class="block text-sm font-medium">First Name *</label>
                <input type="text" name="first_name" required class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Last Name *</label>
                <input type="text" name="last_name" required class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Email</label>
                <input type="email" name="email" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Phone</label>
                <input type="text" name="phone" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Department</label>
                <input type="text" name="department" placeholder="e.g. Sales, Accounts" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Position</label>
                <input type="text" name="position" placeholder="e.g. Manager, Executive" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Salary</label>
                <input type="number" name="salary" step="0.01" value="0" class="w-full border rounded p-2">
            </div>
            <div>
                <label class="block text-sm font-medium">Hire Date</label>
                <input type="date" name="hire_date" value="{{ date('Y-m-d') }}" class="w-full border rounded p-2">
            </div>
        </div>

        <button type="submit" class="bg-orange-600 text-white px-6 py-2 rounded">Save Employee</button>
    </form>
</div>
@endsection
