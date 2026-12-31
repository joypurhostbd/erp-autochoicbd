@extends('layouts.super-admin')

@section('title', 'Edit Module')
@section('subtitle', 'Update module details')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Edit Module: {{ $module->name }}</h1>
            <p class="text-sm text-gray-600 mt-1">Update module information and hierarchy</p>
        </div>
        <a href="{{ route('super-admin.modules.index') }}" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">
            <i class="fas fa-arrow-left mr-2"></i>Back
        </a>
    </div>

    @php
        $currentDepth = $module->getDepth();
        $currentType = $currentDepth === 0 ? 'Main Module' : ($currentDepth === 1 ? 'Sub-Module' : 'Sub-Sub-Module (Page)');
        $mainParentOptions = $parentModules->filter(fn($m) => $m->getDepth() === 0)->values();
        $subParentOptions = $parentModules->filter(fn($m) => $m->getDepth() === 1)->values();
    @endphp

    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <div class="rounded-xl border border-orange-200 bg-orange-50 p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-orange-700">Main Module</p>
            <p class="text-sm text-orange-900 mt-1">Top-level area like Master Data or Orders.</p>
        </div>
        <div class="rounded-xl border border-purple-200 bg-purple-50 p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-purple-700">Sub-Module</p>
            <p class="text-sm text-purple-900 mt-1">Feature group under a main module.</p>
        </div>
        <div class="rounded-xl border border-indigo-200 bg-indigo-50 p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-indigo-700">Sub-Sub Module (Page)</p>
            <p class="text-sm text-indigo-900 mt-1">Page-level module with action permissions.</p>
        </div>
    </div>

    <form action="{{ route('super-admin.modules.update', $module) }}" method="POST" class="bg-white rounded-xl shadow-lg p-6 max-w-3xl">
        @csrf
        @method('PUT')

        <div class="space-y-6">
            <div class="rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-700">
                Current type:
                <span class="ml-1 inline-flex items-center rounded-md border border-gray-300 bg-white px-2 py-0.5 font-semibold text-gray-800">
                    {{ $currentType }}
                </span>
            </div>

            <div>
                <label for="name" class="block text-sm font-medium text-gray-700 mb-2">Module Name *</label>
                <input type="text" name="name" id="name" value="{{ old('name', $module->name) }}" required
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                @error('name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="slug" class="block text-sm font-medium text-gray-700 mb-2">Slug</label>
                <input type="text" name="slug" id="slug" value="{{ old('slug', $module->slug) }}"
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                @error('slug')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="icon" class="block text-sm font-medium text-gray-700 mb-2">Icon (FontAwesome class)</label>
                <input type="text" name="icon" id="icon" value="{{ old('icon', $module->icon) }}"
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500"
                    placeholder="fas fa-cube">
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                <textarea name="description" id="description" rows="3"
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">{{ old('description', $module->description) }}</textarea>
            </div>

            <div>
                <label for="parent_id" class="block text-sm font-medium text-gray-700 mb-2">Parent Module (Optional)</label>
                <select name="parent_id" id="parent_id"
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                    <option value="">None (Top-level Module)</option>
                    @if($mainParentOptions->count() > 0)
                        <optgroup label="Create Sub-Module under Main Module">
                            @foreach($mainParentOptions as $parent)
                            <option value="{{ $parent->id }}" data-depth="0" {{ old('parent_id', $module->parent_id) == $parent->id ? 'selected' : '' }}>
                                {{ $parent->name }}
                            </option>
                            @endforeach
                        </optgroup>
                    @endif
                    @if($subParentOptions->count() > 0)
                        <optgroup label="Create Sub-Sub-Module Page under Sub-Module">
                            @foreach($subParentOptions as $parent)
                            <option value="{{ $parent->id }}" data-depth="1" {{ old('parent_id', $module->parent_id) == $parent->id ? 'selected' : '' }}>
                                {{ $parent->name }}
                            </option>
                            @endforeach
                        </optgroup>
                    @endif
                </select>
                <div id="moduleTypeHint" class="mt-3 rounded-lg border border-orange-200 bg-orange-50 px-3 py-2 text-sm text-orange-800">
                    You are editing a <strong>{{ $currentType }}</strong>.
                </div>
            </div>

            <div id="actionsSection" class="hidden">
                <label for="actions_input" class="block text-sm font-medium text-gray-700 mb-2">Page Actions (for sub-sub-module)</label>
                <textarea name="actions_input" id="actions_input" rows="3"
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500"
                    placeholder="view, create, edit, delete">{{ old('actions_input', is_array($module->actions) ? implode(', ', $module->actions) : '') }}</textarea>
                <p class="mt-1 text-xs text-gray-500">Actions are used for page-level permissions and should be defined on sub-sub-modules.</p>
                <div class="mt-2 flex flex-wrap gap-2">
                    <button type="button" class="quick-actions-btn px-2.5 py-1 rounded-md border border-indigo-200 bg-indigo-50 text-xs font-semibold text-indigo-700 hover:bg-indigo-100" data-actions="view,create,edit,delete">CRUD</button>
                    <button type="button" class="quick-actions-btn px-2.5 py-1 rounded-md border border-indigo-200 bg-indigo-50 text-xs font-semibold text-indigo-700 hover:bg-indigo-100" data-actions="view,create,approve,reject">Approval</button>
                    <button type="button" class="quick-actions-btn px-2.5 py-1 rounded-md border border-indigo-200 bg-indigo-50 text-xs font-semibold text-indigo-700 hover:bg-indigo-100" data-actions="view,print,export">Reporting</button>
                </div>
            </div>

            <div>
                <label for="category" class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                <select name="category" id="category"
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">
                    <option value="">Select Category</option>
                    @foreach($categories as $cat)
                    <option value="{{ $cat }}" {{ old('category', $module->category) == $cat ? 'selected' : '' }}>{{ ucfirst($cat) }}</option>
                    @endforeach
                </select>
                <p id="categoryHint" class="mt-1 text-xs text-gray-500">Category will be inherited from parent module if not specified.</p>
            </div>

            <div class="flex items-center space-x-6">
                <label class="flex items-center">
                    <input type="checkbox" name="is_core" id="is_core" value="1" {{ old('is_core', $module->is_core) ? 'checked' : '' }}
                        class="rounded border-gray-300 text-orange-600 focus:ring-orange-500" {{ $module->is_core ? 'disabled' : '' }}>
                    <span class="ml-2 text-sm text-gray-700">Core Module</span>
                </label>

                <label class="flex items-center">
                    <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $module->is_active) ? 'checked' : '' }}
                        class="rounded border-gray-300 text-orange-600 focus:ring-orange-500">
                    <span class="ml-2 text-sm text-gray-700">Active</span>
                </label>
            </div>

            <div>
                <label for="sort_order" class="block text-sm font-medium text-gray-700 mb-2">Sort Order</label>
                <input type="number" name="sort_order" id="sort_order" value="{{ old('sort_order', $module->sort_order) }}"
                    class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500">
            </div>
        </div>

        <div class="mt-8 flex items-center justify-end space-x-3 pt-6 border-t border-gray-200">
            <a href="{{ route('super-admin.modules.index') }}" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">
                Cancel
            </a>
            <button type="submit" class="px-6 py-2 bg-gradient-to-r from-orange-500 to-orange-600 text-white rounded-lg text-sm font-medium hover:from-orange-600 hover:to-orange-700 shadow-lg">
                <i class="fas fa-save mr-2"></i>Update Module
            </button>
        </div>
    </form>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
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
                moduleTypeHint.innerHTML = 'This will be a <strong>Main Module</strong>.';
            } else if (parentDepth === 0) {
                moduleTypeHint.className = 'mt-3 rounded-lg border border-purple-200 bg-purple-50 px-3 py-2 text-sm text-purple-800';
                moduleTypeHint.innerHTML = 'This will be a <strong>Sub-Module</strong> under <strong>' + selected.text.trim() + '</strong>.';
            } else {
                moduleTypeHint.className = 'mt-3 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-sm text-indigo-800';
                moduleTypeHint.innerHTML = 'This will be a <strong>Sub-Sub-Module (Page)</strong> under <strong>' + selected.text.trim() + '</strong>.';
            }
        }

        if (categoryHint) {
            categoryHint.textContent = parentSelect.value === ''
                ? 'Choose any category for this main module.'
                : 'If left blank, category is inherited automatically from selected parent.';
        }
    }

    document.querySelectorAll('.quick-actions-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            if (!actionsInput) return;
            actionsInput.value = mergeActions(actionsInput.value, this.dataset.actions || '');
            actionsInput.dispatchEvent(new Event('input'));
        });
    });

    parentSelect?.addEventListener('change', toggleActionsSection);
    toggleActionsSection();
});
</script>
@endsection









