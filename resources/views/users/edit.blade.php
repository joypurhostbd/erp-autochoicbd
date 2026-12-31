@extends('layouts.app')

@section('title', 'Edit User')

@section('content')
<div class="px-4 sm:px-6 lg:px-8">
    <div class="sm:flex sm:items-center">
        <div class="sm:flex-auto">
            <h1 class="text-2xl font-semibold text-gray-900">Edit User</h1>
            <p class="mt-2 text-sm text-gray-700">Update user information and roles</p>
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

    <form action="{{ route('users.update', $user->id) }}" method="POST" class="mt-8">
        @csrf
        @method('PUT')
        <div class="bg-white shadow rounded-lg p-6 max-w-2xl">
            <div class="space-y-6">
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-2">Name *</label>
                    <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}" required class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email *</label>
                    <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}" required class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                </div>

                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-2">New Password</label>
                        <input type="password" name="password" id="password" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm" placeholder="Leave blank to keep current">
                        <p class="mt-1 text-xs text-gray-500">Leave blank to keep current password</p>
                    </div>
                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-2">Confirm Password</label>
                        <input type="password" name="password_confirmation" id="password_confirmation" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-3">Assign Roles</label>
                    <div class="space-y-2 border border-gray-200 rounded-lg p-4 max-h-64 overflow-y-auto">
                        @forelse($roles as $role)
                        <div class="flex items-center">
                            <input type="checkbox" name="roles[]" id="role_{{ $role->id }}" value="{{ $role->id }}" {{ in_array($role->id, old('roles', $user->roles->pluck('id')->toArray())) ? 'checked' : '' }} class="h-4 w-4 text-orange-600 focus:ring-orange-500 border-gray-300 rounded">
                            <label for="role_{{ $role->id }}" class="ml-2 block text-sm text-gray-700">
                                {{ $role->name }}
                                @if($role->is_system)
                                <span class="text-xs text-gray-500">(System)</span>
                                @endif
                            </label>
                        </div>
                        @empty
                        <p class="text-sm text-gray-500">No roles available</p>
                        @endforelse
                    </div>
                </div>

                <!-- Linked HR Employee Profile Status -->
                <div class="border border-gray-200 bg-gray-50 rounded-xl p-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-3">
                            <div class="w-9 h-9 bg-orange-100 text-orange-600 rounded-lg flex items-center justify-center font-bold text-sm">
                                <i class="fas fa-id-badge"></i>
                            </div>
                            <div>
                                <h4 class="text-sm font-semibold text-gray-900">Linked HR Employee Profile</h4>
                                @if($user->employee)
                                    <p class="text-xs text-gray-600">
                                        <span class="font-medium text-gray-900">{{ $user->employee->full_name }}</span> 
                                        ({{ $user->employee->employee_id }}) · 
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-orange-100 text-orange-800">
                                            {{ $user->employee->position ?? 'No Position Set' }}
                                        </span>
                                    </p>
                                @else
                                    <p class="text-xs text-amber-600">No linked employee profile. Saving will auto-create or link profile.</p>
                                @endif
                            </div>
                        </div>
                        @if($user->employee)
                            <a href="{{ route('employees.show', $user->employee->id) }}" class="text-xs font-semibold text-orange-600 hover:text-orange-700 underline">
                                View Profile <i class="fas fa-external-link-alt ml-0.5"></i>
                            </a>
                        @endif
                    </div>
                    <p class="text-[11px] text-gray-500 mt-2">Updating roles will automatically synchronize the employment position in HR.</p>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-gray-200">
                    <a href="{{ route('users.index') }}" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50">
                        Cancel
                    </a>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-orange-600 border border-transparent rounded-md hover:bg-orange-700">
                        Update User
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection









