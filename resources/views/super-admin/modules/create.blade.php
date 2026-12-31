@extends('layouts.super-admin')

@section('title', 'Create Module')
@section('subtitle', 'Create a new system module')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Create New Module</h1>
            <p class="text-sm text-gray-600 mt-1">Define a new feature module for plans</p>
        </div>
        <a href="{{ route('super-admin.modules.index') }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 shadow-sm transition-all">
            <i class="fas fa-arrow-left mr-2"></i>Back to Modules
        </a>
    </div>

    <!-- Module Type Info -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <div class="rounded-xl border border-orange-200 bg-orange-50 p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-orange-700">Main Module</p>
            <p class="text-sm text-orange-900 mt-1">Top-level area like Master Data or Orders.</p>
            <p class="text-xs text-orange-700 mt-2">Leave parent empty.</p>
        </div>
        <div class="rounded-xl border border-purple-200 bg-purple-50 p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-purple-700">Sub-Module</p>
            <p class="text-sm text-purple-900 mt-1">Feature group under a main module.</p>
            <p class="text-xs text-purple-700 mt-2">Choose a main module parent.</p>
        </div>
        <div class="rounded-xl border border-indigo-200 bg-indigo-50 p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-indigo-700">Sub-Sub Module (Page)</p>
            <p class="text-sm text-indigo-900 mt-1">Actual page where permission actions are set.</p>
            <p class="text-xs text-indigo-700 mt-2">Choose a sub-module parent.</p>
        </div>
    </div>

    <form action="{{ route('super-admin.modules.store') }}" method="POST" class="bg-white rounded-2xl shadow-lg border border-gray-200 overflow-hidden">
        @csrf

        <div class="p-6 space-y-6">
            <!-- Basic Information Section -->
            <div class="pb-6 border-b border-gray-200">
                <div class="flex items-center space-x-3 mb-6">
                    <div class="w-12 h-12 bg-gradient-to-br from-orange-100 to-orange-200 rounded-xl flex items-center justify-center shadow-md">
                        <i class="fas fa-info-circle text-orange-600 text-xl"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">Basic Information</h2>
                        <p class="text-sm text-gray-600">Module name, slug, and description</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="name" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-tag text-gray-400 mr-1"></i>Module Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="name" id="name" value="{{ old('name') }}" required
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 transition-all @error('name') border-red-500 @enderror"
                            placeholder="e.g., Master Data, Products, Sales Orders">
                        @error('name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        <p class="mt-1 text-xs text-gray-500">Enter the display name for this module</p>
                    </div>

                    <div>
                        <label for="slug" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-hashtag text-gray-400 mr-1"></i>Slug
                        </label>
                        <input type="text" name="slug" id="slug" value="{{ old('slug') }}"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 font-mono transition-all @error('slug') border-red-500 @enderror"
                            placeholder="auto-generated from name">
                        @error('slug')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        <p class="mt-1 text-xs text-gray-500">URL-friendly identifier (auto-generated if empty)</p>
                    </div>
                </div>

                <div class="mt-6">
                    <label for="description" class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-align-left text-gray-400 mr-1"></i>Description
                    </label>
                    <textarea name="description" id="description" rows="3"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 transition-all @error('description') border-red-500 @enderror"
                        placeholder="Brief description of what this module does...">{{ old('description') }}</textarea>
                    @error('description')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Module Hierarchy Section -->
            <div class="pb-6 border-b border-gray-200">
                <div class="flex items-center space-x-3 mb-6">
                    <div class="w-12 h-12 bg-gradient-to-br from-purple-100 to-purple-200 rounded-xl flex items-center justify-center shadow-md">
                        <i class="fas fa-sitemap text-purple-600 text-xl"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">Module Hierarchy</h2>
                        <p class="text-sm text-gray-600">Set parent module to create a sub-module</p>
                    </div>
                </div>

                <div>
                    @php
                        $mainParentOptions = $parentModules->filter(fn($m) => $m->getDepth() === 0)->values();
                        $subParentOptions = $parentModules->filter(fn($m) => $m->getDepth() === 1)->values();
                    @endphp
                    <label for="parent_id" class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-folder text-gray-400 mr-1"></i>Parent Module
                    </label>
                    <select name="parent_id" id="parent_id"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 transition-all @error('parent_id') border-red-500 @enderror">
                        <option value="">None (Main Module)</option>
                        @if($mainParentOptions->count() > 0)
                            <optgroup label="Create Sub-Module under Main Module">
                                @foreach($mainParentOptions as $parent)
                                <option value="{{ $parent->id }}" data-depth="0" {{ old('parent_id') == $parent->id ? 'selected' : '' }}>
                                    {{ $parent->name }}
                                </option>
                                @endforeach
                            </optgroup>
                        @endif
                        @if($subParentOptions->count() > 0)
                            <optgroup label="Create Sub-Sub-Module Page under Sub-Module">
                                @foreach($subParentOptions as $parent)
                                <option value="{{ $parent->id }}" data-depth="1" {{ old('parent_id') == $parent->id ? 'selected' : '' }}>
                                    {{ $parent->name }}
                                </option>
                                @endforeach
                            </optgroup>
                        @endif
                    </select>
                    @error('parent_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                    <div id="moduleTypeHint" class="mt-3 rounded-lg border border-orange-200 bg-orange-50 px-3 py-2 text-sm text-orange-800">
                        You are creating a <strong>Main Module</strong>.
                    </div>
                </div>

                <div class="mt-6 hidden" id="actionsSection">
                    <label for="actions_input" class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-bolt text-gray-400 mr-1"></i>Page Actions (for sub-sub-module)
                    </label>
                    <textarea name="actions_input" id="actions_input" rows="3"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 transition-all @error('actions_input') border-red-500 @enderror"
                        placeholder="view, create, edit, delete">{{ old('actions_input') }}</textarea>
                    @error('actions_input')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                    <p class="mt-1 text-xs text-gray-500">Use comma or new line separated action names. Example: view, create, update, approve.</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <button type="button" class="quick-actions-btn px-2.5 py-1 rounded-md border border-indigo-200 bg-indigo-50 text-xs font-semibold text-indigo-700 hover:bg-indigo-100" data-actions="view,create,edit,delete">CRUD</button>
                        <button type="button" class="quick-actions-btn px-2.5 py-1 rounded-md border border-indigo-200 bg-indigo-50 text-xs font-semibold text-indigo-700 hover:bg-indigo-100" data-actions="view,create,approve,reject">Approval</button>
                        <button type="button" class="quick-actions-btn px-2.5 py-1 rounded-md border border-indigo-200 bg-indigo-50 text-xs font-semibold text-indigo-700 hover:bg-indigo-100" data-actions="view,print,export">Reporting</button>
                    </div>
                </div>
            </div>

            <!-- Category & Settings Section -->
            <div class="pb-6 border-b border-gray-200">
                <div class="flex items-center space-x-3 mb-6">
                    <div class="w-12 h-12 bg-gradient-to-br from-green-100 to-green-200 rounded-xl flex items-center justify-center shadow-md">
                        <i class="fas fa-cog text-green-600 text-xl"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">Category & Settings</h2>
                        <p class="text-sm text-gray-600">Module category and configuration</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="category" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-folder-open text-gray-400 mr-1"></i>Category
                        </label>
                        <select name="category" id="category"
                            class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 transition-all @error('category') border-red-500 @enderror">
                            <option value="">Select Category</option>
                            @foreach($categories as $cat)
                            <option value="{{ $cat }}" {{ old('category') == $cat ? 'selected' : '' }}>{{ ucfirst($cat) }}</option>
                            @endforeach
                        </select>
                        @error('category')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        <p id="categoryHint" class="mt-1 text-xs text-gray-500">Category will be inherited from parent if not specified.</p>
                    </div>

                    <div>
                        <label for="icon" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-icons text-gray-400 mr-1"></i>Icon (FontAwesome class)
                        </label>
                        <div class="flex items-center space-x-2">
                            <input type="text" name="icon" id="icon" value="{{ old('icon', 'fas fa-cube') }}"
                                class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 font-mono transition-all @error('icon') border-red-500 @enderror"
                                placeholder="fas fa-cube">
                            <div id="iconPreview" class="w-10 h-10 bg-gray-100 rounded-lg flex items-center justify-center border-2 border-gray-300 flex-shrink-0">
                                <i class="fas fa-cube text-gray-600"></i>
                            </div>
                        </div>
                        @error('icon')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        <p class="mt-1 text-xs text-gray-500">Example: fas fa-shopping-cart, fas fa-chart-bar, fas fa-users</p>
                    </div>
                </div>

                <div class="mt-6">
                    <label for="sort_order" class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-sort-numeric-down text-gray-400 mr-1"></i>Sort Order
                    </label>
                    <input type="number" name="sort_order" id="sort_order" value="{{ old('sort_order', 0) }}" min="0"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 transition-all @error('sort_order') border-red-500 @enderror"
                        placeholder="0">
                    @error('sort_order')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                    <p class="mt-1 text-xs text-gray-500">Lower numbers appear first in listings</p>
                </div>
            </div>

            <!-- Module Status Section -->
            <div>
                <div class="flex items-center space-x-3 mb-6">
                    <div class="w-12 h-12 bg-gradient-to-br from-red-100 to-red-200 rounded-xl flex items-center justify-center shadow-md">
                        <i class="fas fa-toggle-on text-red-600 text-xl"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">Module Status</h2>
                        <p class="text-sm text-gray-600">Module permissions and activation</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <label class="flex items-start p-4 bg-gray-50 rounded-xl border-2 border-gray-200 hover:border-orange-300 transition-all cursor-pointer group">
                        <input type="checkbox" name="is_core" id="is_core" value="1" {{ old('is_core') ? 'checked' : '' }}
                            class="mt-1 rounded border-gray-300 text-orange-600 focus:ring-orange-500 w-5 h-5">
                        <div class="ml-3 flex-1">
                            <div class="flex items-center">
                                <span class="text-sm font-semibold text-gray-900">Core Module</span>
                                <span class="ml-2 px-2 py-0.5 bg-red-100 text-red-700 text-xs font-bold rounded">Cannot be deleted</span>
                            </div>
                            <p class="text-xs text-gray-600 mt-1">Core modules are essential system modules that cannot be removed</p>
                        </div>
                        <i class="fas fa-shield-alt text-gray-300 group-hover:text-red-500 transition-colors ml-2"></i>
                    </label>

                    <label class="flex items-start p-4 bg-gray-50 rounded-xl border-2 border-gray-200 hover:border-green-300 transition-all cursor-pointer group">
                        <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }}
                            class="mt-1 rounded border-gray-300 text-green-600 focus:ring-green-500 w-5 h-5">
                        <div class="ml-3 flex-1">
                            <div class="flex items-center">
                                <span class="text-sm font-semibold text-gray-900">Active</span>
                                <span class="ml-2 px-2 py-0.5 bg-green-100 text-green-700 text-xs font-semibold rounded">Enabled</span>
                            </div>
                            <p class="text-xs text-gray-600 mt-1">Active modules are available for assignment to plans</p>
                        </div>
                        <i class="fas fa-check-circle text-gray-300 group-hover:text-green-500 transition-colors ml-2"></i>
                    </label>
                </div>
            </div>
        </div>

        <!-- Form Actions -->
        <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 flex items-center justify-between">
            <div class="text-sm text-gray-600">
                <i class="fas fa-info-circle text-blue-500 mr-1"></i>
                <span>Fields marked with <span class="text-red-500">*</span> are required</span>
            </div>
            <div class="flex items-center space-x-3">
                <a href="{{ route('super-admin.modules.index') }}" class="px-6 py-2.5 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 shadow-sm transition-all">
                    <i class="fas fa-times mr-2"></i>Cancel
                </a>
                <button type="submit" class="px-6 py-2.5 bg-gradient-to-r from-orange-500 to-orange-600 text-white rounded-lg text-sm font-medium hover:from-orange-600 hover:to-orange-700 shadow-lg transition-all transform hover:scale-105">
                    <i class="fas fa-save mr-2"></i>Create Module
                </button>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const iconInput = document.getElementById('icon');
    const iconPreview = document.getElementById('iconPreview');
    
    // Update icon preview when icon input changes
    if (iconInput && iconPreview) {
        iconInput.addEventListener('input', function() {
            const iconClass = this.value.trim() || 'fas fa-cube';
            const iconElement = iconPreview.querySelector('i');
            if (iconElement) {
                // Remove all existing classes and add new ones
                iconElement.className = iconClass;
            }
        });
    }

    // Auto-generate slug from name
    const nameInput = document.getElementById('name');
    const slugInput = document.getElementById('slug');
    
    if (nameInput && slugInput) {
        nameInput.addEventListener('input', function() {
            if (!slugInput.value || slugInput.dataset.autoGenerated === 'true') {
                const slug = this.value
                    .toLowerCase()
                    .trim()
                    .replace(/[^\w\s-]/g, '')
                    .replace(/[\s_-]+/g, '-')
                    .replace(/^-+|-+$/g, '');
                slugInput.value = slug;
                slugInput.dataset.autoGenerated = 'true';
            }
        });

        // Clear auto-generated flag when user manually edits slug
        slugInput.addEventListener('input', function() {
            this.dataset.autoGenerated = 'false';
        });
    }

    const parentSelect = document.getElementById('parent_id');
    const actionsSection = document.getElementById('actionsSection');
    const moduleTypeHint = document.getElementById('moduleTypeHint');
    const categoryHint = document.getElementById('categoryHint');
    const actionsInput = document.getElementById('actions_input');

    function mergeActions(existing, incoming) {
        const items = (existing + ',' + incoming)
            .split(/[\r\n,]+/)
            .map(item => item.trim().toLowerCase())
            .filter(Boolean);
        return [...new Set(items)].join(', ');
    }

    function toggleActionsSection() {
        if (!parentSelect || !actionsSection) {
            return;
        }
        const selected = parentSelect.options[parentSelect.selectedIndex];
        const parentDepth = selected ? Number(selected.dataset.depth || 0) : 0;
        const isSubSubModule = parentSelect.value !== '' && parentDepth === 1;
        actionsSection.classList.toggle('hidden', !isSubSubModule);

        if (moduleTypeHint) {
            if (parentSelect.value === '') {
                moduleTypeHint.className = 'mt-3 rounded-lg border border-orange-200 bg-orange-50 px-3 py-2 text-sm text-orange-800';
                moduleTypeHint.innerHTML = 'You are creating a <strong>Main Module</strong>.';
            } else if (parentDepth === 0) {
                moduleTypeHint.className = 'mt-3 rounded-lg border border-purple-200 bg-purple-50 px-3 py-2 text-sm text-purple-800';
                moduleTypeHint.innerHTML = 'You are creating a <strong>Sub-Module</strong> under <strong>' + selected.text.trim() + '</strong>.';
            } else {
                moduleTypeHint.className = 'mt-3 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-sm text-indigo-800';
                moduleTypeHint.innerHTML = 'You are creating a <strong>Sub-Sub-Module (Page)</strong> under <strong>' + selected.text.trim() + '</strong>. Define actions below.';
            }
        }

        if (categoryHint) {
            categoryHint.textContent = parentSelect.value === ''
                ? 'Choose any category for this main module.'
                : 'If left blank, category is inherited automatically from selected parent.';
        }
    }
    parentSelect?.addEventListener('change', toggleActionsSection);

    document.querySelectorAll('.quick-actions-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            if (!actionsInput) return;
            actionsInput.value = mergeActions(actionsInput.value, this.dataset.actions || '');
            actionsInput.dispatchEvent(new Event('input'));
        });
    });

    toggleActionsSection();
});
</script>

<style>
input[type="checkbox"] {
    width: 1.25rem;
    height: 1.25rem;
}
</style>
@endsection
