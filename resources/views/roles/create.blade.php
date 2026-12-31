@extends('layouts.app')

@section('title', 'Create Role')

@section('content')
<div class="px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-6">
    <!-- Header -->
    <div class="sm:flex sm:items-center sm:justify-between">
        <div class="sm:flex-auto">
            <h1 class="text-2xl font-bold text-gray-900">Create New Security Role</h1>
            <p class="mt-1 text-sm text-gray-600">Define a custom role, set its operational scope, and configure granular access privileges.</p>
        </div>
        <div class="mt-4 sm:mt-0 sm:ml-16 sm:flex-none flex items-center gap-3">
            <a href="{{ route('roles.index') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 transition-colors">
                Cancel
            </a>
        </div>
    </div>

    <!-- Clone Notice Banner -->
    @if($clonedRole)
    <div class="rounded-xl bg-indigo-50 border border-indigo-200 p-4 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="p-2 bg-indigo-100 rounded-lg text-indigo-700">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"></path>
                </svg>
            </div>
            <div>
                <h4 class="text-sm font-semibold text-indigo-900">Cloning Role: {{ $clonedRole->name }}</h4>
                <p class="text-xs text-indigo-700">Permissions from the original role have been pre-selected below. You can customize them before saving.</p>
            </div>
        </div>
        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-indigo-200 text-indigo-800">
            {{ count($clonedPermissionIds) }} Permissions Copied
        </span>
    </div>
    @endif

    <!-- Validation Errors -->
    @if($errors->any())
    <div class="rounded-xl bg-red-50 border border-red-200 p-4">
        <div class="flex items-start">
            <svg class="h-5 w-5 text-red-600 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <div>
                <h3 class="text-sm font-semibold text-red-800">Please correct the following errors:</h3>
                <ul class="mt-2 list-disc list-inside text-xs text-red-700 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
    @endif

    <form action="{{ route('roles.store') }}" method="POST" id="role-form" class="space-y-6">
        @csrf

        <!-- Role Basic Info Card -->
        <div class="bg-white shadow-sm border border-gray-200 rounded-xl p-6">
            <h2 class="text-base font-semibold text-gray-900 mb-4 pb-3 border-b border-gray-100 flex items-center gap-2">
                <svg class="w-5 h-5 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                Role Information
            </h2>
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                <!-- Name -->
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Role Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" id="name" value="{{ old('name', $clonedRole ? 'Copy of ' . $clonedRole->name : '') }}" required placeholder="e.g. Senior Cashier, Floor Manager" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                    <p class="mt-1 text-xs text-gray-500">A clear, human-readable name identifying this role.</p>
                </div>

                <!-- Slug -->
                <div>
                    <label for="slug" class="block text-sm font-medium text-gray-700 mb-1">Unique Slug</label>
                    <input type="text" name="slug" id="slug" value="{{ old('slug') }}" placeholder="auto-generated from name" class="block w-full font-mono text-sm rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                    <p class="mt-1 text-xs text-gray-500">Leave blank to automatically generate from role name.</p>
                </div>

                <!-- Description -->
                <div class="sm:col-span-2">
                    <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                    <textarea name="description" id="description" rows="2" placeholder="Briefly describe the operational duties, restrictions, and department scope..." class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">{{ old('description', $clonedRole?->description) }}</textarea>
                </div>

                <!-- Active Toggle -->
                <div class="sm:col-span-2 flex items-center gap-3 pt-2">
                    <input type="hidden" name="is_active" value="0">
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }} class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-orange-600"></div>
                        <span class="ml-3 text-sm font-medium text-gray-900">Active Role</span>
                    </label>
                    <span class="text-xs text-gray-500">(Active roles can be immediately assigned to staff members)</span>
                </div>
            </div>
        </div>

        <!-- Permissions Section -->
        <div class="bg-white shadow-sm border border-gray-200 rounded-xl p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-gray-100">
                <div>
                    <h2 class="text-base font-semibold text-gray-900 flex items-center gap-2">
                        <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                        Access Control Privileges
                    </h2>
                    <p class="mt-0.5 text-xs text-gray-500">Configure what actions users with this role are authorized to execute.</p>
                </div>
                <!-- Selection Counter Badge -->
                <div class="flex items-center gap-2">
                    <span id="counter-badge" class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold bg-orange-100 text-orange-800 border border-orange-200">
                        Selected: <span id="selected-count" class="mx-1 font-bold">0</span> / {{ $totalPermissionsCount }} (<span id="selected-percent">0</span>%)
                    </span>
                </div>
            </div>

            <!-- Quick-Fill Presets -->
            <div class="bg-slate-50/80 rounded-lg p-3 border border-slate-200/80">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold text-slate-700 flex items-center gap-1 mr-1">
                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                        Quick Presets:
                    </span>
                    <button type="button" onclick="applyPreset('all')" class="px-2.5 py-1 text-xs font-medium bg-white hover:bg-slate-100 text-slate-700 rounded-md border border-slate-300 shadow-xs transition-colors">
                        Full Admin (All)
                    </button>
                    <button type="button" onclick="applyPreset('manager')" class="px-2.5 py-1 text-xs font-medium bg-white hover:bg-slate-100 text-slate-700 rounded-md border border-slate-300 shadow-xs transition-colors">
                        Store Manager
                    </button>
                    <button type="button" onclick="applyPreset('cashier')" class="px-2.5 py-1 text-xs font-medium bg-white hover:bg-slate-100 text-slate-700 rounded-md border border-slate-300 shadow-xs transition-colors">
                        POS / Cashier
                    </button>
                    <button type="button" onclick="applyPreset('inventory')" class="px-2.5 py-1 text-xs font-medium bg-white hover:bg-slate-100 text-slate-700 rounded-md border border-slate-300 shadow-xs transition-colors">
                        Inventory Clerk
                    </button>
                    <button type="button" onclick="applyPreset('accountant')" class="px-2.5 py-1 text-xs font-medium bg-white hover:bg-slate-100 text-slate-700 rounded-md border border-slate-300 shadow-xs transition-colors">
                        Accountant
                    </button>
                    <button type="button" onclick="applyPreset('hr')" class="px-2.5 py-1 text-xs font-medium bg-white hover:bg-slate-100 text-slate-700 rounded-md border border-slate-300 shadow-xs transition-colors">
                        HR Officer
                    </button>
                    <button type="button" onclick="applyPreset('clear')" class="px-2.5 py-1 text-xs font-medium bg-red-50 hover:bg-red-100 text-red-700 rounded-md border border-red-200 shadow-xs transition-colors ml-auto">
                        Clear All
                    </button>
                </div>
            </div>

            <!-- Permission Toolbar: Search & Bulk Toggles -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                <!-- Search -->
                <div class="relative flex-1 max-w-md">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </div>
                    <input type="text" id="permission-search" placeholder="Search permissions (e.g. void, refund, salary, pos)..." class="block w-full pl-9 pr-8 py-1.5 text-xs border border-gray-300 rounded-lg focus:ring-orange-500 focus:border-orange-500">
                    <button type="button" id="clear-search-btn" class="hidden absolute inset-y-0 right-0 pr-2.5 flex items-center text-gray-400 hover:text-gray-600">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <!-- Global Action Buttons -->
                <div class="flex items-center gap-2">
                    <button type="button" onclick="toggleAllVisible(true)" class="px-3 py-1.5 text-xs font-medium text-slate-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">
                        Select Visible
                    </button>
                    <button type="button" onclick="toggleAllVisible(false)" class="px-3 py-1.5 text-xs font-medium text-slate-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">
                        Deselect Visible
                    </button>
                    <button type="button" onclick="toggleAllGroupsCollapse()" id="toggle-collapse-btn" class="px-3 py-1.5 text-xs font-medium text-slate-600 bg-white border border-gray-300 hover:bg-gray-50 rounded-lg transition-colors">
                        Collapse All
                    </button>
                </div>
            </div>

            <!-- Permission Groups Container -->
            <div id="permissions-container" class="space-y-4 pt-2">
                @php
                    $initialSelected = old('permissions', $clonedPermissionIds);
                @endphp

                @foreach($permissions as $group => $groupPermissions)
                <div class="permission-group border border-gray-200 rounded-xl overflow-hidden bg-white shadow-2xs" data-group-name="{{ strtolower($group) }}">
                    <!-- Group Header -->
                    <div class="bg-gray-50/90 px-4 py-3 flex items-center justify-between cursor-pointer group select-none border-b border-gray-200/70" onclick="toggleGroupAccordion('{{ \Str::slug($group) }}')">
                        <div class="flex items-center gap-3">
                            <button type="button" class="text-gray-400 group-hover:text-gray-600 transition-transform duration-200 accordion-arrow" id="arrow-{{ \Str::slug($group) }}">
                                <svg class="w-4 h-4 transform rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                            </button>
                            <h3 class="text-sm font-semibold text-gray-900">{{ $group }}</h3>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-200/70 text-gray-700">
                                {{ $groupPermissions->count() }}
                            </span>
                        </div>
                        <div class="flex items-center gap-3" onclick="event.stopPropagation()">
                            <!-- Group Selected Counter -->
                            <span class="text-xs text-gray-500 font-medium group-counter" id="group-counter-{{ \Str::slug($group) }}">0 / {{ $groupPermissions->count() }} selected</span>
                            <!-- Group Toggle Button -->
                            <button type="button" onclick="toggleGroupCheckboxes('{{ \Str::slug($group) }}')" class="px-2 py-0.5 text-xs font-medium text-orange-700 bg-orange-50 hover:bg-orange-100 rounded border border-orange-200 transition-colors">
                                Toggle Group
                            </button>
                        </div>
                    </div>

                    <!-- Group Permission Items Grid -->
                    <div class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 accordion-content" id="group-body-{{ \Str::slug($group) }}">
                        @foreach($groupPermissions as $permission)
                        <label for="permission_{{ $permission->id }}" class="permission-card flex items-start p-2.5 rounded-lg border border-gray-200/80 hover:border-orange-300 hover:bg-orange-50/30 transition-all cursor-pointer select-none" data-name="{{ strtolower($permission->name) }}" data-slug="{{ strtolower($permission->slug) }}">
                            <div class="flex items-center h-5">
                                <input type="checkbox" name="permissions[]" id="permission_{{ $permission->id }}" value="{{ $permission->id }}" data-group="{{ \Str::slug($group) }}" data-slug="{{ $permission->slug }}" {{ in_array($permission->id, $initialSelected) ? 'checked' : '' }} class="permission-checkbox h-4 w-4 text-orange-600 focus:ring-orange-500 border-gray-300 rounded cursor-pointer">
                            </div>
                            <div class="ml-2.5 text-xs flex-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-medium text-gray-900 block permission-title">{{ $permission->name }}</span>
                                    @if(str_ends_with($permission->slug, '.all'))
                                        <span class="inline-flex items-center px-1.5 py-0.2 rounded text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">Scope: ALL</span>
                                    @elseif(str_ends_with($permission->slug, '.own'))
                                        <span class="inline-flex items-center px-1.5 py-0.2 rounded text-[10px] font-semibold bg-purple-50 text-purple-700 border border-purple-200">Scope: OWN</span>
                                    @elseif(str_contains($permission->slug, 'require-manager'))
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.2 rounded text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                            <svg class="w-3 h-3 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                            Requires PIN
                                        </span>
                                    @elseif(str_contains($permission->slug, 'approve-overrides'))
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.2 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                            <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                                            Manager Override
                                        </span>
                                    @endif
                                </div>
                                <span class="font-mono text-[10px] text-gray-400 block mt-0.5">{{ $permission->slug }}</span>
                                @if(!empty($permission->description))
                                    <p class="text-[11px] text-gray-500 mt-1 leading-tight">{{ $permission->description }}</p>
                                @endif
                            </div>
                        </label>
                        @endforeach
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        <!-- Sticky Footer Actions -->
        <div class="flex items-center justify-between pt-4 border-t border-gray-200">
            <a href="{{ route('roles.index') }}" class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                Cancel
            </a>
            <button type="submit" class="inline-flex items-center justify-center px-6 py-2.5 text-sm font-semibold text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 rounded-lg shadow-sm transition-all duration-200">
                <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
                Create Role
            </button>
        </div>
    </form>
</div>

<!-- JavaScript Logic for Smart Permission Matrix -->
<script>
    const presetsData = @json($presets ?? []);
    let allExpanded = true;

    // Auto-generate slug from name unless manually modified
    const nameInput = document.getElementById('name');
    const slugInput = document.getElementById('slug');
    let isSlugManual = slugInput.value.length > 0;

    slugInput.addEventListener('input', function() {
        isSlugManual = this.value.trim().length > 0;
    });

    nameInput.addEventListener('input', function() {
        if (!isSlugManual) {
            slugInput.value = this.value
                .toLowerCase()
                .trim()
                .replace(/[^\w\s-]/g, '')
                .replace(/[\s_-]+/g, '-')
                .replace(/^-+|-+$/g, '');
        }
    });

    // Update Counter Badges
    function updateCounters() {
        const allCheckboxes = document.querySelectorAll('.permission-checkbox');
        const checkedCount = document.querySelectorAll('.permission-checkbox:checked').length;
        const total = allCheckboxes.length;
        const percent = total > 0 ? Math.round((checkedCount / total) * 100) : 0;

        document.getElementById('selected-count').innerText = checkedCount;
        document.getElementById('selected-percent').innerText = percent;

        // Update group counters
        document.querySelectorAll('.permission-group').forEach(groupEl => {
            const groupCheckboxes = groupEl.querySelectorAll('.permission-checkbox');
            const groupChecked = groupEl.querySelectorAll('.permission-checkbox:checked').length;
            const counterEl = groupEl.querySelector('.group-counter');
            if (counterEl) {
                counterEl.innerText = `${groupChecked} / ${groupCheckboxes.length} selected`;
                if (groupChecked > 0) {
                    counterEl.classList.add('text-orange-600', 'font-semibold');
                    counterEl.classList.remove('text-gray-500');
                } else {
                    counterEl.classList.remove('text-orange-600', 'font-semibold');
                    counterEl.classList.add('text-gray-500');
                }
            }
        });
    }

    // Toggle Group Checkboxes
    function toggleGroupCheckboxes(groupId) {
        const body = document.getElementById(`group-body-${groupId}`);
        if (!body) return;
        const checkboxes = body.querySelectorAll('.permission-checkbox');
        const anyUnchecked = Array.from(checkboxes).some(cb => !cb.checked);

        checkboxes.forEach(cb => {
            // Only toggle visible if filtering
            const card = cb.closest('.permission-card');
            if (card && card.style.display !== 'none') {
                cb.checked = anyUnchecked;
            }
        });
        updateCounters();
    }

    // Toggle Group Accordion
    function toggleGroupAccordion(groupId) {
        const body = document.getElementById(`group-body-${groupId}`);
        const arrow = document.getElementById(`arrow-${groupId}`);
        if (!body || !arrow) return;

        if (body.classList.contains('hidden')) {
            body.classList.remove('hidden');
            arrow.classList.add('rotate-90');
        } else {
            body.classList.add('hidden');
            arrow.classList.remove('rotate-90');
        }
    }

    // Toggle All Groups Collapse / Expand
    function toggleAllGroupsCollapse() {
        allExpanded = !allExpanded;
        const btn = document.getElementById('toggle-collapse-btn');
        document.querySelectorAll('.accordion-content').forEach(el => {
            if (allExpanded) {
                el.classList.remove('hidden');
            } else {
                el.classList.add('hidden');
            }
        });
        document.querySelectorAll('.accordion-arrow').forEach(el => {
            if (allExpanded) {
                el.classList.add('rotate-90');
            } else {
                el.classList.remove('rotate-90');
            }
        });
        btn.innerText = allExpanded ? 'Collapse All' : 'Expand All';
    }

    // Toggle Visible Checkboxes
    function toggleAllVisible(select) {
        document.querySelectorAll('.permission-card').forEach(card => {
            if (card.style.display !== 'none') {
                const cb = card.querySelector('.permission-checkbox');
                if (cb) cb.checked = select;
            }
        });
        updateCounters();
    }

    // Apply Presets
    function applyPreset(presetKey) {
        if (presetKey === 'clear') {
            document.querySelectorAll('.permission-checkbox').forEach(cb => cb.checked = false);
        } else if (presetKey === 'all') {
            document.querySelectorAll('.permission-checkbox').forEach(cb => cb.checked = true);
        } else if (presetsData[presetKey]) {
            const allowedIds = presetsData[presetKey].map(String);
            document.querySelectorAll('.permission-checkbox').forEach(cb => {
                cb.checked = allowedIds.includes(String(cb.value));
            });
        }
        updateCounters();
    }

    // Live Search Filtering
    const searchInput = document.getElementById('permission-search');
    const clearSearchBtn = document.getElementById('clear-search-btn');

    searchInput.addEventListener('input', function() {
        const term = this.value.toLowerCase().trim();
        if (term.length > 0) {
            clearSearchBtn.classList.remove('hidden');
        } else {
            clearSearchBtn.classList.add('hidden');
        }

        document.querySelectorAll('.permission-group').forEach(group => {
            let visibleInGroup = 0;
            const cards = group.querySelectorAll('.permission-card');
            cards.forEach(card => {
                const name = card.getAttribute('data-name') || '';
                const slug = card.getAttribute('data-slug') || '';
                if (term === '' || name.includes(term) || slug.includes(term)) {
                    card.style.display = '';
                    visibleInGroup++;
                } else {
                    card.style.display = 'none';
                }
            });

            // If any card matches, show group and ensure expanded
            if (visibleInGroup > 0) {
                group.style.display = '';
                const body = group.querySelector('.accordion-content');
                if (body && term.length > 0) {
                    body.classList.remove('hidden');
                    const arrow = group.querySelector('.accordion-arrow');
                    if (arrow) arrow.classList.add('rotate-90');
                }
            } else {
                group.style.display = 'none';
            }
        });
    });

    clearSearchBtn.addEventListener('click', function() {
        searchInput.value = '';
        searchInput.dispatchEvent(new Event('input'));
        searchInput.focus();
    });

    // Listen to manual checkbox change
    document.querySelectorAll('.permission-checkbox').forEach(cb => {
        cb.addEventListener('change', updateCounters);
    });

    // Initial counter setup on page load
    document.addEventListener('DOMContentLoaded', updateCounters);
</script>
@endsection


