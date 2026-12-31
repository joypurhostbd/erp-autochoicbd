@extends('layouts.app')

@section('title', 'Create User')

@section('content')
<div class="px-4 sm:px-6 lg:px-8">
    <div class="sm:flex sm:items-center">
        <div class="sm:flex-auto">
            <h1 class="text-2xl font-semibold text-gray-900">Create User</h1>
            <p class="mt-2 text-sm text-gray-700">Create a new system user</p>
        </div>
        <div class="mt-4 sm:mt-0 sm:ml-16 sm:flex-none">
            <a href="{{ route('users.index') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 transition-colors">
                Cancel
            </a>
        </div>
    </div>

    @if($errors->any())
        <div class="mt-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('users.store') }}" method="POST" class="mt-8">
        @csrf
        <div class="bg-white shadow rounded-lg p-6 max-w-2xl">
            <div class="space-y-6">
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-2">Name *</label>
                    <input type="text" name="name" id="name" value="{{ old('name') }}" required class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email *</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" required class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                </div>

                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-2">Password *</label>
                        <input type="password" name="password" id="password" required class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    </div>
                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-2">Confirm Password *</label>
                        <input type="password" name="password_confirmation" id="password_confirmation" required class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-3">Assign Roles</label>
                    <div class="space-y-2 border border-gray-200 rounded-lg p-4 max-h-64 overflow-y-auto">
                        @forelse($roles as $role)
                        <div class="flex items-center">
                            <input type="checkbox" name="roles[]" id="role_{{ $role->id }}" value="{{ $role->id }}" {{ in_array($role->id, old('roles', [])) ? 'checked' : '' }} class="h-4 w-4 text-orange-600 focus:ring-orange-500 border-gray-300 rounded">
                            <label for="role_{{ $role->id }}" class="ml-2 block text-sm text-gray-700">
                                {{ $role->name }}
                                @if($role->is_system)
                                <span class="text-xs text-gray-500">(System)</span>
                                @endif
                            </label>
                        </div>
                        @empty
                        <p class="text-sm text-gray-500">No roles available. Create roles first.</p>
                        @endforelse
                    </div>
                </div>

                <!-- Auto Create Employee Profile Section -->
                <div class="border border-orange-200 bg-orange-50/50 rounded-xl p-5" x-data="{ createEmployee: {{ old('create_employee', '1') == '1' ? 'true' : 'false' }} }">
                    <div class="flex items-start">
                        <div class="flex items-center h-5">
                            <input type="hidden" name="create_employee" value="0">
                            <input type="checkbox" name="create_employee" id="create_employee" value="1" x-model="createEmployee" class="h-4 w-4 text-orange-600 focus:ring-orange-500 border-gray-300 rounded">
                        </div>
                        <div class="ml-3 text-sm">
                            <label for="create_employee" class="font-semibold text-gray-900 cursor-pointer">
                                <i class="fas fa-id-badge text-orange-500 mr-1"></i> Auto-create Employee Profile in HR
                            </label>
                            <p class="text-xs text-gray-500 mt-0.5">Automatically establishes an employee profile in the HR module and synchronizes employment position with the assigned role.</p>
                        </div>
                    </div>

                    <div x-show="createEmployee" class="mt-4 pt-4 border-t border-orange-100 grid grid-cols-1 sm:grid-cols-2 gap-4" style="{{ old('create_employee', '1') == '1' ? '' : 'display: none;' }}">
                        <div>
                            <label for="position" class="block text-xs font-medium text-gray-700 mb-1">Designation / Position</label>
                            <input type="text" name="position" id="position" value="{{ old('position') }}" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-xs" placeholder="Leave empty to use Role name">
                        </div>
                        <div>
                            <label for="department" class="block text-xs font-medium text-gray-700 mb-1">Department</label>
                            <input type="text" name="department" id="department" value="{{ old('department', 'General') }}" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-xs" placeholder="e.g. Sales, Accounts">
                        </div>
                        <div>
                            <label for="phone" class="block text-xs font-medium text-gray-700 mb-1">Phone Number</label>
                            <input type="text" name="phone" id="phone" value="{{ old('phone') }}" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-xs" placeholder="+8801...">
                        </div>
                        <div>
                            <label for="salary" class="block text-xs font-medium text-gray-700 mb-1">Monthly Salary (BDT)</label>
                            <input type="number" step="0.01" name="salary" id="salary" value="{{ old('salary', '0.00') }}" min="0" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-xs" placeholder="0.00">
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-gray-200">
                    <a href="{{ route('users.index') }}" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50">
                        Cancel
                    </a>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-orange-600 border border-transparent rounded-md hover:bg-orange-700">
                        Create User
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection









