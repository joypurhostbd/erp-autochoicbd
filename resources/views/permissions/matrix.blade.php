@extends('layouts.app')

@section('title', 'Permission Matrix')

@section('content')
<div class="px-4 sm:px-6 lg:px-8">
    <div class="sm:flex sm:items-center sm:justify-between">
        <div class="sm:flex-auto">
            <h1 class="text-2xl font-semibold text-gray-900">Permission Matrix</h1>
            <p class="mt-2 text-sm text-gray-700">CRUD + module-level permissions by role. Select a role and tick View / Create / Edit / Delete or other actions, then save.</p>
        </div>
        <div class="mt-4 sm:mt-0 sm:ml-16 sm:flex-none flex gap-2">
            <a href="{{ route('permissions.index') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50">All Permissions</a>
            <a href="{{ route('roles.index') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50">Roles</a>
        </div>
    </div>

    @if(session('success'))
        <div class="mt-4 rounded-lg bg-green-50 border border-green-200 text-green-800 px-4 py-3">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mt-4 rounded-lg bg-red-50 border border-red-200 text-red-800 px-4 py-3">{{ session('error') }}</div>
    @endif

    <form action="{{ route('permissions.matrix.update') }}" method="POST" class="mt-6">
        @csrf
        <div class="bg-white shadow-sm border border-gray-200 rounded-lg overflow-hidden">
            <div class="px-6 py-4 bg-gray-50 border-b border-gray-200 flex flex-wrap items-center gap-4">
                <label for="role_select" class="text-sm font-medium text-gray-700">Role</label>
                <select id="role_select" onchange="window.location='{{ route('permissions.matrix') }}?role_id='+this.value" class="rounded-md border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    @foreach($roles as $r)
                        <option value="{{ $r->id }}" {{ $role && $role->id == $r->id ? 'selected' : '' }}>{{ $r->name }}</option>
                    @endforeach
                </select>
                @if($role)
                <input type="hidden" name="role_id" value="{{ $role->id }}">
                @endif
            </div>
            <div class="overflow-x-auto max-h-[70vh] overflow-y-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-100 sticky top-0">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase">Module</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-700 uppercase w-24">View</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-700 uppercase w-24">Create</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-700 uppercase w-24">Edit</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-gray-700 uppercase w-24">Delete</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 uppercase">Other</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @foreach($grouped as $group => $actions)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm font-medium text-gray-900 whitespace-nowrap">{{ $group }}</td>
                            @foreach(['view','create','edit','delete'] as $action)
                            <td class="px-4 py-3 text-center">
                                @foreach($actions[$action] ?? [] as $perm)
                                    <input type="checkbox" name="permissions[]" value="{{ $perm->id }}" {{ in_array($perm->id, $rolePermissionIds) ? 'checked' : '' }} class="h-4 w-4 text-orange-600 focus:ring-orange-500 border-gray-300 rounded" title="{{ $perm->name }}">
                                @endforeach
                            </td>
                            @endforeach
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-x-4 gap-y-1">
                                    @foreach($actions['other'] ?? [] as $perm)
                                        <label class="inline-flex items-center text-sm">
                                            <input type="checkbox" name="permissions[]" value="{{ $perm->id }}" {{ in_array($perm->id, $rolePermissionIds) ? 'checked' : '' }} class="h-4 w-4 text-orange-600 focus:ring-orange-500 border-gray-300 rounded">
                                            <span class="ml-1 text-gray-700">{{ $perm->name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-gray-200 bg-gray-50">
                <button type="submit" class="inline-flex justify-center rounded-lg bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-orange-700">Save permissions for this role</button>
            </div>
        </div>
    </form>
</div>
@endsection
