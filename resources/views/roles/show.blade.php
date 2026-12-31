@extends('layouts.app')

@section('title', 'Role Details - ' . $role->name)

@section('content')
<div class="px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-6">
    <!-- Header -->
    <div class="sm:flex sm:items-center sm:justify-between">
        <div class="sm:flex-auto">
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-bold text-gray-900">{{ $role->name }}</h1>
                @if($role->is_system)
                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                    <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                    System Protected Role
                </span>
                @else
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                    Custom Role
                </span>
                @endif
            </div>
            <p class="mt-1 text-sm text-gray-600 font-mono text-xs">{{ $role->slug }}</p>
        </div>

        <!-- Action Buttons -->
        <div class="mt-4 sm:mt-0 sm:ml-16 sm:flex-none flex items-center gap-2">
            <!-- Clone -->
            <a href="{{ route('roles.create', ['clone_from' => $role->id]) }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 transition-colors">
                <svg class="w-4 h-4 mr-1.5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"></path>
                </svg>
                Clone Role
            </a>

            <!-- Edit (Custom Roles only) -->
            @if(!$role->is_system)
            <a href="{{ route('roles.edit', $role->id) }}" class="inline-flex items-center justify-center rounded-lg bg-orange-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-orange-700 transition-colors">
                <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                </svg>
                Edit Role
            </a>

            <!-- Delete -->
            @if($role->users_count == 0)
            <form action="{{ route('roles.destroy', $role->id) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to permanently delete role \'{{ $role->name }}\'?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm font-semibold text-red-700 shadow-sm hover:bg-red-100 transition-colors">
                    <svg class="w-4 h-4 mr-1 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                    Delete
                </button>
            </form>
            @endif
            @endif

            <a href="{{ route('roles.index') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 transition-colors">
                Back to Roles
            </a>
        </div>
    </div>

    <!-- Flash Notifications -->
    @if(session('success'))
    <div class="rounded-xl bg-emerald-50 p-4 border border-emerald-200 flex items-start justify-between">
        <div class="flex items-center">
            <svg class="h-5 w-5 text-emerald-600 mr-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <p class="text-sm font-medium text-emerald-800">{{ session('success') }}</p>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
        </button>
    </div>
    @endif

    @if(session('error'))
    <div class="rounded-xl bg-red-50 p-4 border border-red-200 flex items-start justify-between">
        <div class="flex items-center">
            <svg class="h-5 w-5 text-red-600 mr-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <p class="text-sm font-medium text-red-800">{{ session('error') }}</p>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-red-500 hover:text-red-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
        </button>
    </div>
    @endif

    <!-- Metric Cards for this Role -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Permissions Granted -->
        <div class="bg-white shadow-sm border border-gray-200 rounded-xl p-4">
            <div class="flex items-center">
                <div class="p-2.5 bg-indigo-50 text-indigo-600 rounded-lg">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                </div>
                <div class="ml-3">
                    <p class="text-xs font-medium text-gray-500 uppercase">Granted Privileges</p>
                    <p class="text-xl font-bold text-gray-900">{{ $role->permissions_count }} / {{ $totalPermissionsCount }}</p>
                </div>
            </div>
        </div>

        <!-- Assigned Members -->
        <div class="bg-white shadow-sm border border-gray-200 rounded-xl p-4">
            <div class="flex items-center">
                <div class="p-2.5 bg-blue-50 text-blue-600 rounded-lg">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                </div>
                <div class="ml-3">
                    <p class="text-xs font-medium text-gray-500 uppercase">Assigned Members</p>
                    <p class="text-xl font-bold text-gray-900">{{ $role->users_count }} users</p>
                </div>
            </div>
        </div>

        <!-- Role Type -->
        <div class="bg-white shadow-sm border border-gray-200 rounded-xl p-4">
            <div class="flex items-center">
                <div class="p-2.5 bg-amber-50 text-amber-600 rounded-lg">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                </div>
                <div class="ml-3">
                    <p class="text-xs font-medium text-gray-500 uppercase">Role Type</p>
                    <p class="text-base font-bold text-gray-900">{{ $role->is_system ? 'Core System' : 'Custom Defined' }}</p>
                </div>
            </div>
        </div>

        <!-- Status -->
        <div class="bg-white shadow-sm border border-gray-200 rounded-xl p-4">
            <div class="flex items-center">
                <div class="p-2.5 {{ $role->is_active ? 'bg-emerald-50 text-emerald-600' : 'bg-gray-100 text-gray-500' }} rounded-lg">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
                <div class="ml-3">
                    <p class="text-xs font-medium text-gray-500 uppercase">Status</p>
                    <p class="text-base font-bold {{ $role->is_active ? 'text-emerald-700' : 'text-gray-600' }}">{{ $role->is_active ? 'Active' : 'Inactive' }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Layout -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Permissions List (2 Columns) -->
        <div class="lg:col-span-2 space-y-4">
            <!-- Permissions Explorer Card -->
            <div class="bg-white shadow-sm border border-gray-200 rounded-xl p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-gray-100">
                    <div>
                        <h2 class="text-base font-semibold text-gray-900">Configured Privileges</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Permissions currently granted or restricted for this role.</p>
                    </div>

                    <!-- Filter Tabs -->
                    <div class="inline-flex rounded-lg p-1 bg-gray-100 text-xs font-medium">
                        <button type="button" onclick="setPermissionFilter('all')" id="tab-all" class="px-3 py-1 rounded-md bg-white text-gray-900 shadow-xs font-semibold">
                            All ({{ $totalPermissionsCount }})
                        </button>
                        <button type="button" onclick="setPermissionFilter('granted')" id="tab-granted" class="px-3 py-1 rounded-md text-gray-600 hover:text-gray-900">
                            Granted ({{ $role->permissions_count }})
                        </button>
                        <button type="button" onclick="setPermissionFilter('denied')" id="tab-denied" class="px-3 py-1 rounded-md text-gray-600 hover:text-gray-900">
                            Restricted ({{ $totalPermissionsCount - $role->permissions_count }})
                        </button>
                    </div>
                </div>

                <!-- Live Search Box -->
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </div>
                    <input type="text" id="permission-search" placeholder="Search permissions in this role..." class="block w-full pl-9 pr-3 py-1.5 text-xs border border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500">
                </div>

                <!-- Groups List -->
                @php
                    $rolePermissionIds = $role->permissions->pluck('id')->toArray();
                @endphp

                <div class="space-y-4 pt-2" id="groups-wrapper">
                    @foreach($permissions as $group => $groupPermissions)
                    <div class="permission-group border border-gray-200/80 rounded-xl overflow-hidden" data-group="{{ strtolower($group) }}">
                        <div class="bg-gray-50/80 px-4 py-2.5 flex items-center justify-between">
                            <h4 class="text-xs font-bold text-gray-800 uppercase tracking-wider">{{ $group }}</h4>
                            <span class="text-xs text-gray-500 font-medium group-badge">
                                {{ $groupPermissions->whereIn('id', $rolePermissionIds)->count() }} / {{ $groupPermissions->count() }} granted
                            </span>
                        </div>
                        <div class="p-3 grid grid-cols-1 sm:grid-cols-2 gap-2 bg-white">
                            @foreach($groupPermissions as $permission)
                            @php
                                $isGranted = in_array($permission->id, $rolePermissionIds);
                            @endphp
                            <div class="permission-item flex items-center justify-between p-2 rounded-lg border {{ $isGranted ? 'border-emerald-200 bg-emerald-50/20' : 'border-gray-100 bg-gray-50/40 opacity-70' }}" data-status="{{ $isGranted ? 'granted' : 'denied' }}" data-name="{{ strtolower($permission->name) }}" data-slug="{{ strtolower($permission->slug) }}">
                                <div class="min-w-0 pr-2">
                                    <p class="text-xs font-semibold {{ $isGranted ? 'text-gray-900' : 'text-gray-500' }} truncate">{{ $permission->name }}</p>
                                    <p class="text-[10px] font-mono text-gray-400 truncate">{{ $permission->slug }}</p>
                                </div>
                                <div class="flex-shrink-0">
                                    @if($isGranted)
                                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 bg-emerald-100/80 px-2 py-0.5 rounded-full">
                                        <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                        Granted
                                    </span>
                                    @else
                                    <span class="inline-flex items-center gap-1 text-[11px] font-medium text-gray-400 bg-gray-100 px-2 py-0.5 rounded-full">
                                        <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 12H6"></path></svg>
                                        Restricted
                                    </span>
                                    @endif
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Sidebar: Assigned Users & Assign Member Form -->
        <div class="lg:col-span-1 space-y-6">
            <!-- Assign User Form Card -->
            <div class="bg-white shadow-sm border border-gray-200 rounded-xl p-5">
                <h3 class="text-sm font-semibold text-gray-900 pb-3 border-b border-gray-100 flex items-center gap-2">
                    <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
                    Assign Member to Role
                </h3>

                @if($unassignedUsers->isNotEmpty())
                <form action="{{ route('roles.assign-user', $role->id) }}" method="POST" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label for="user_id" class="block text-xs font-medium text-gray-700 mb-1">Select User</label>
                        <select name="user_id" id="user_id" required class="block w-full rounded-lg border-gray-300 text-xs shadow-sm focus:border-orange-500 focus:ring-orange-500 py-2">
                            <option value="">-- Choose User to Assign --</option>
                            @foreach($unassignedUsers as $unassignedUser)
                            <option value="{{ $unassignedUser->id }}">{{ $unassignedUser->name }} ({{ $unassignedUser->email }})</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="w-full inline-flex items-center justify-center px-4 py-2 text-xs font-semibold text-white bg-slate-800 hover:bg-slate-900 rounded-lg shadow-sm transition-colors">
                        <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        Assign to Role
                    </button>
                </form>
                @else
                <div class="mt-4 p-3 bg-gray-50 rounded-lg text-center">
                    <p class="text-xs text-gray-500">All tenant users are already assigned to this role.</p>
                </div>
                @endif
            </div>

            <!-- Assigned Members List -->
            <div class="bg-white shadow-sm border border-gray-200 rounded-xl p-5">
                <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                    <h3 class="text-sm font-semibold text-gray-900 flex items-center gap-2">
                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                        Assigned Users ({{ $role->users->count() }})
                    </h3>
                </div>

                <div class="mt-4 space-y-2 divide-y divide-gray-100">
                    @forelse($role->users as $user)
                    <div class="pt-2 first:pt-0 flex items-center justify-between">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-full bg-slate-100 text-slate-700 flex items-center justify-center font-bold text-xs flex-shrink-0">
                                {{ strtoupper(substr($user->name, 0, 2)) }}
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-gray-900 truncate">{{ $user->name }}</p>
                                <p class="text-[10px] text-gray-500 truncate">{{ $user->email }}</p>
                            </div>
                        </div>

                        <!-- Remove Button -->
                        @if(!$role->is_system)
                        <form action="{{ route('roles.remove-user', $role->id) }}" method="POST" class="inline" onsubmit="return confirm('Remove user \'{{ $user->name }}\' from this role?')">
                            @csrf
                            <input type="hidden" name="user_id" value="{{ $user->id }}">
                            <button type="submit" class="p-1.5 text-gray-400 hover:text-red-600 rounded-md hover:bg-red-50 transition-colors" title="Remove member">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            </button>
                        </form>
                        @endif
                    </div>
                    @empty
                    <div class="py-6 text-center">
                        <p class="text-xs text-gray-500">No users are currently assigned to this role.</p>
                    </div>
                    @endforelse
                </div>
            </div>

            <!-- Role Scope & Metadata Card -->
            <div class="bg-white shadow-sm border border-gray-200 rounded-xl p-5">
                <h3 class="text-sm font-semibold text-gray-900 pb-3 border-b border-gray-100">Role Information</h3>
                <dl class="mt-3 space-y-2 text-xs">
                    <div>
                        <dt class="text-gray-500 font-medium">Description</dt>
                        <dd class="mt-0.5 text-gray-900">{{ $role->description ?: 'No operational description provided.' }}</dd>
                    </div>
                    <div class="pt-2 border-t border-gray-100">
                        <dt class="text-gray-500 font-medium">Created On</dt>
                        <dd class="mt-0.5 text-gray-900">{{ $role->created_at?->format('M d, Y h:i A') ?: 'System Default' }}</dd>
                    </div>
                    <div class="pt-2 border-t border-gray-100">
                        <dt class="text-gray-500 font-medium">Last Updated</dt>
                        <dd class="mt-0.5 text-gray-900">{{ $role->updated_at?->format('M d, Y h:i A') ?: 'System Default' }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
</div>

<!-- Interactive Explorer Logic -->
<script>
    let activeFilter = 'all';

    function setPermissionFilter(filter) {
        activeFilter = filter;

        // Update tab styles
        ['all', 'granted', 'denied'].forEach(tab => {
            const btn = document.getElementById(`tab-${tab}`);
            if (tab === filter) {
                btn.className = 'px-3 py-1 rounded-md bg-white text-gray-900 shadow-xs font-semibold';
            } else {
                btn.className = 'px-3 py-1 rounded-md text-gray-600 hover:text-gray-900';
            }
        });

        applyFilters();
    }

    function applyFilters() {
        const term = document.getElementById('permission-search').value.toLowerCase().trim();

        document.querySelectorAll('.permission-group').forEach(group => {
            let visibleInGroup = 0;
            const items = group.querySelectorAll('.permission-item');

            items.forEach(item => {
                const status = item.getAttribute('data-status');
                const name = item.getAttribute('data-name') || '';
                const slug = item.getAttribute('data-slug') || '';

                const matchesStatus = (activeFilter === 'all') || (status === activeFilter);
                const matchesTerm = (term === '') || name.includes(term) || slug.includes(term);

                if (matchesStatus && matchesTerm) {
                    item.style.display = '';
                    visibleInGroup++;
                } else {
                    item.style.display = 'none';
                }
            });

            group.style.display = visibleInGroup > 0 ? '' : 'none';
        });
    }

    document.getElementById('permission-search').addEventListener('input', applyFilters);
</script>
@endsection










