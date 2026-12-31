@extends('layouts.app')

@section('title', 'User Details')

@section('content')
<div class="px-4 sm:px-6 lg:px-8">
    <div class="sm:flex sm:items-center">
        <div class="sm:flex-auto">
            <h1 class="text-2xl font-semibold text-gray-900">{{ $user->name }}</h1>
            <p class="mt-2 text-sm text-gray-700">User details and role assignments</p>
        </div>
        <div class="mt-4 sm:mt-0 sm:ml-16 sm:flex-none flex gap-2">
            <a href="{{ route('users.edit', $user->id) }}" class="inline-flex items-center justify-center rounded-lg bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-orange-700 transition-colors">
                Edit User
            </a>
            <a href="{{ route('users.index') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 transition-colors">
                Back to Users
            </a>
        </div>
    </div>

    <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- User Information -->
        <div class="lg:col-span-2">
            <div class="bg-white shadow-sm border border-gray-200 rounded-lg p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-6 pb-4 border-b border-gray-200">User Information</h2>
                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Name</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $user->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Staff name</dt>
                        <dd class="mt-1 text-sm text-gray-900">
                            @if($user->employee)
                                <a href="{{ route('employees.show', $user->employee->id) }}" class="text-orange-600 hover:text-orange-800">{{ $user->employee->full_name }}</a>
                                @if($user->employee->position)
                                    <span class="text-gray-500">({{ $user->employee->position }})</span>
                                @endif
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Email</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $user->email }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Status</dt>
                        <dd class="mt-1 text-sm">
                            <span class="inline-flex rounded-full px-2 text-xs font-semibold leading-5 bg-green-100 text-green-800">
                                Active
                            </span>
                            @if($user->is_super_admin)
                            <span class="inline-flex rounded-full px-2 text-xs font-semibold leading-5 bg-orange-100 text-orange-800 ml-2">
                                Super Admin
                            </span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Created At</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $user->created_at->format('M d, Y') }}</dd>
                    </div>
                </dl>
            </div>

            <!-- Assigned Roles -->
            <div class="mt-6 bg-white shadow-sm border border-gray-200 rounded-lg p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-6 pb-4 border-b border-gray-200">Assigned Roles ({{ $user->roles->count() }})</h2>
                <div class="space-y-3">
                    @forelse($user->roles as $role)
                    <div class="flex items-center justify-between p-3 rounded-lg border border-gray-200 hover:bg-gray-50">
                        <div>
                            <div class="text-sm font-medium text-gray-900">{{ $role->name }}</div>
                            <div class="text-xs text-gray-500 mt-1">{{ $role->description ?? 'No description' }}</div>
                        </div>
                        <div class="flex items-center gap-2">
                            @if($role->is_system)
                            <span class="text-xs text-gray-500">System Role</span>
                            @endif
                            <form action="{{ route('roles.remove-user', $role->id) }}" method="POST" class="inline" onsubmit="return confirm('Remove this role from the user?')">
                                @csrf
                                <input type="hidden" name="user_id" value="{{ $user->id }}">
                                <button type="submit" class="text-red-600 hover:text-red-900 text-xs">Remove</button>
                            </form>
                        </div>
                    </div>
                    @empty
                    <p class="text-sm text-gray-500 text-center py-4">No roles assigned to this user</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Assign Roles -->
        <div class="lg:col-span-1">
            <div class="bg-white shadow-sm border border-gray-200 rounded-lg p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-6 pb-4 border-b border-gray-200">Assign Roles</h2>
                <form action="{{ route('users.assign-roles', $user->id) }}" method="POST">
                    @csrf
                    <div class="space-y-2 max-h-96 overflow-y-auto">
                        @forelse($roles as $role)
                        <div class="flex items-center">
                            <input type="checkbox" name="roles[]" id="assign_role_{{ $role->id }}" value="{{ $role->id }}" {{ $user->roles->contains($role->id) ? 'checked' : '' }} class="h-4 w-4 text-orange-600 focus:ring-orange-500 border-gray-300 rounded">
                            <label for="assign_role_{{ $role->id }}" class="ml-2 block text-sm text-gray-700">
                                {{ $role->name }}
                            </label>
                        </div>
                        @empty
                        <p class="text-sm text-gray-500">No roles available</p>
                        @endforelse
                    </div>
                    <div class="mt-6 pt-4 border-t border-gray-200">
                        <button type="submit" class="w-full inline-flex justify-center items-center rounded-lg border border-transparent bg-orange-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-orange-700">
                            Update Roles
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection









