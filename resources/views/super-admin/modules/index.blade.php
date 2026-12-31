@extends('layouts.super-admin')

@section('title', 'Modules')
@section('subtitle', 'Manage system modules')

@section('content')
<div class="space-y-6">
    <!-- Header with Actions -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Modules Management</h1>
            <p class="text-sm text-gray-600 mt-1">Manage module, sub-module, and sub-sub-module hierarchy</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <form action="{{ route('super-admin.modules.seed') }}" method="POST" class="inline" onsubmit="return confirm('This will reseed all default modules and preserve plan assignments by module slug. Continue?');">
                @csrf
                <button type="submit" class="inline-flex items-center space-x-2 px-4 py-2 bg-gradient-to-r from-green-500 to-green-600 text-white rounded-lg text-sm font-medium hover:from-green-600 hover:to-green-700 shadow-lg transition-all">
                    <i class="fas fa-seedling"></i>
                    <span>Seed All Modules</span>
                </button>
            </form>
            <a href="{{ route('super-admin.modules.create') }}" class="inline-flex items-center space-x-2 px-4 py-2 bg-gradient-to-r from-orange-500 to-orange-600 text-white rounded-lg text-sm font-medium hover:from-orange-600 hover:to-orange-700 shadow-lg transition-all">
                <i class="fas fa-plus-circle"></i>
                <span>Create Module</span>
            </a>
            <a href="{{ route('super-admin.plans.index') }}" class="inline-flex items-center space-x-2 px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 transition-all shadow-sm">
                <i class="fas fa-tags"></i>
                <span>Manage Plans</span>
            </a>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-6">
        <div class="bg-gradient-to-br from-blue-50 to-blue-100 rounded-xl shadow-lg p-4 border border-blue-200 hover:shadow-xl transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-blue-700">Total Modules</p>
                    <p class="text-2xl font-bold text-blue-900 mt-1">{{ $totalModules }}</p>
                </div>
                <div class="w-12 h-12 bg-blue-200 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-puzzle-piece text-blue-700 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-gradient-to-br from-purple-50 to-purple-100 rounded-xl shadow-lg p-4 border border-purple-200 hover:shadow-xl transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-purple-700">Main Modules</p>
                    <p class="text-2xl font-bold text-purple-900 mt-1">{{ $totalParentModules }}</p>
                </div>
                <div class="w-12 h-12 bg-purple-200 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-folder text-purple-700 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-gradient-to-br from-green-50 to-green-100 rounded-xl shadow-lg p-4 border border-green-200 hover:shadow-xl transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-green-700">Sub-Modules</p>
                    <p class="text-2xl font-bold text-green-900 mt-1">{{ $totalSubModules }}</p>
                </div>
                <div class="w-12 h-12 bg-green-200 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-folder-open text-green-700 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-gradient-to-br from-indigo-50 to-indigo-100 rounded-xl shadow-lg p-4 border border-indigo-200 hover:shadow-xl transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-indigo-700">Sub-Sub</p>
                    <p class="text-2xl font-bold text-indigo-900 mt-1">{{ $totalSubSubModules }}</p>
                </div>
                <div class="w-12 h-12 bg-indigo-200 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-file-alt text-indigo-700 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-gradient-to-br from-emerald-50 to-emerald-100 rounded-xl shadow-lg p-4 border border-emerald-200 hover:shadow-xl transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-emerald-700">Active</p>
                    <p class="text-2xl font-bold text-emerald-900 mt-1">{{ $activeModules }}</p>
                </div>
                <div class="w-12 h-12 bg-emerald-200 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-check-circle text-emerald-700 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-gradient-to-br from-red-50 to-red-100 rounded-xl shadow-lg p-4 border border-red-200 hover:shadow-xl transition-shadow">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-red-700">Core</p>
                    <p class="text-2xl font-bold text-red-900 mt-1">{{ $coreModules }}</p>
                </div>
                <div class="w-12 h-12 bg-red-200 rounded-xl flex items-center justify-center shadow-md">
                    <i class="fas fa-shield-alt text-red-700 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Modules List -->
    @forelse($parentModules as $parentModule)
    <div class="bg-white rounded-2xl shadow-lg overflow-hidden border-2 border-gray-200 hover:border-orange-300 transition-all">
        <!-- Main Module Header -->
        <div class="bg-gradient-to-r from-orange-500 to-orange-600 px-6 py-5">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-4 flex-1">
                    <div class="w-16 h-16 bg-white/20 backdrop-blur-sm rounded-xl flex items-center justify-center shadow-lg border-2 border-white/30">
                        <i class="{{ $parentModule->icon ?? 'fas fa-cube' }} text-white text-2xl"></i>
                    </div>
                    <div class="flex-1">
                        <div class="flex items-center space-x-3 mb-1">
                            <h2 class="text-2xl font-bold text-white">{{ $parentModule->name }}</h2>
                            @if($parentModule->is_core)
                            <span class="px-3 py-1 bg-red-500 text-white text-xs font-bold rounded-full shadow-md">
                                <i class="fas fa-shield-alt mr-1"></i>Core
                            </span>
                            @endif
                            @if($parentModule->is_active)
                            <span class="px-3 py-1 bg-green-500 text-white text-xs font-semibold rounded-full shadow-md">
                                <i class="fas fa-check-circle mr-1"></i>Active
                            </span>
                            @else
                            <span class="px-3 py-1 bg-gray-400 text-white text-xs font-semibold rounded-full">
                                <i class="fas fa-pause-circle mr-1"></i>Inactive
                            </span>
                            @endif
                        </div>
                        @if($parentModule->description)
                        <p class="text-orange-100 text-sm">{{ $parentModule->description }}</p>
                        @endif
                    </div>
                </div>
                <div class="flex items-center space-x-2 ml-4">
                    <a href="{{ route('super-admin.modules.show', $parentModule) }}" class="px-4 py-2 bg-white/20 backdrop-blur-sm text-white rounded-lg hover:bg-white/30 transition-all shadow-md" title="View">
                        <i class="fas fa-eye"></i>
                    </a>
                    <a href="{{ route('super-admin.modules.edit', $parentModule) }}" class="px-4 py-2 bg-white/20 backdrop-blur-sm text-white rounded-lg hover:bg-white/30 transition-all shadow-md" title="Edit">
                        <i class="fas fa-edit"></i>
                    </a>
                    @if(!$parentModule->is_core)
                    <form action="{{ route('super-admin.modules.destroy', $parentModule) }}" method="POST" class="inline" onsubmit="return showDeleteConfirm(event, '{{ $parentModule->name }}')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-4 py-2 bg-white/20 backdrop-blur-sm text-white rounded-lg hover:bg-red-500/30 transition-all shadow-md" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </form>
                    @endif
                </div>
            </div>
            <div class="mt-3 pt-3 border-t border-white/20 flex items-center space-x-6 text-sm text-orange-100">
                <span>
                    <i class="fas fa-tags mr-1"></i>
                    <span class="font-semibold">{{ $parentModule->plans->count() }}</span> plan(s)
                </span>
                @if($parentModule->children->count() > 0)
                <span>
                    <i class="fas fa-folder-open mr-1"></i>
                    <span class="font-semibold">{{ $parentModule->children->count() }}</span> sub-module(s)
                </span>
                @endif
                <span class="text-xs font-mono opacity-75">{{ $parentModule->slug }}</span>
            </div>
        </div>

        <!-- Sub-Modules Grid -->
        @if($parentModule->children->count() > 0)
        <div class="p-6 bg-gray-50">
            <div class="flex items-center mb-4">
                <div class="flex-1 h-px bg-gradient-to-r from-transparent via-gray-300 to-transparent"></div>
                <h3 class="px-4 text-sm font-bold text-gray-600 uppercase tracking-wider">
                    <i class="fas fa-indent mr-2 text-orange-500"></i>Sub-Modules
                </h3>
                <div class="flex-1 h-px bg-gradient-to-r from-transparent via-gray-300 to-transparent"></div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                @foreach($parentModule->children as $subModule)
                <div class="bg-white rounded-xl p-4 border-2 border-gray-200 hover:border-purple-400 hover:shadow-lg transition-all group">
                    <div class="flex items-start justify-between mb-3">
                        <div class="flex items-center space-x-3 flex-1 min-w-0">
                            <div class="w-10 h-10 bg-gradient-to-br from-purple-100 to-purple-200 rounded-lg flex items-center justify-center flex-shrink-0 shadow-md group-hover:scale-110 transition-transform">
                                <i class="{{ $subModule->icon ?? 'fas fa-cube' }} text-purple-600 text-sm"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h4 class="font-bold text-gray-900 text-sm truncate">{{ $subModule->name }}</h4>
                                <p class="text-xs text-gray-500 font-mono truncate">{{ $subModule->slug }}</p>
                            </div>
                        </div>
                    </div>
                    @if($subModule->description)
                    <p class="text-xs text-gray-600 mb-3 line-clamp-2">{{ $subModule->description }}</p>
                    @endif
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center space-x-2 flex-wrap gap-1">
                            @if($subModule->is_core)
                            <span class="px-2 py-0.5 bg-red-100 text-red-700 text-xs font-bold rounded">Core</span>
                            @endif
                            @if($subModule->is_active)
                            <span class="px-2 py-0.5 bg-green-100 text-green-700 text-xs font-semibold rounded">
                                <i class="fas fa-check-circle mr-1"></i>Active
                            </span>
                            @else
                            <span class="px-2 py-0.5 bg-gray-100 text-gray-700 text-xs font-semibold rounded">
                                <i class="fas fa-pause-circle mr-1"></i>Inactive
                            </span>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center justify-between pt-3 border-t border-gray-100">
                        <span class="text-xs text-gray-500">
                            <i class="fas fa-tags text-gray-400 mr-1"></i>
                            {{ $subModule->plans->count() }} plan(s)
                        </span>
                        @if($subModule->children->count() > 0)
                        <span class="text-xs text-indigo-600 font-semibold">
                            <i class="fas fa-sitemap mr-1"></i>
                            {{ $subModule->children->count() }} page(s)
                        </span>
                        @endif
                        <div class="flex items-center space-x-1">
                            <a href="{{ route('super-admin.modules.show', $subModule) }}" class="px-2 py-1.5 bg-blue-50 text-blue-600 rounded-lg hover:bg-blue-100 transition-colors text-xs shadow-sm" title="View">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="{{ route('super-admin.modules.edit', $subModule) }}" class="px-2 py-1.5 bg-gray-50 text-gray-600 rounded-lg hover:bg-gray-100 transition-colors text-xs shadow-sm" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            @if(!$subModule->is_core)
                            <form action="{{ route('super-admin.modules.destroy', $subModule) }}" method="POST" class="inline" onsubmit="return showDeleteConfirm(event, '{{ $subModule->name }}')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2 py-1.5 bg-red-50 text-red-600 rounded-lg hover:bg-red-100 transition-colors text-xs shadow-sm" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                            @endif
                        </div>
                    </div>

                    @if($subModule->children->count() > 0)
                    <div class="mt-3 pt-3 border-t border-dashed border-gray-200 space-y-2">
                        @foreach($subModule->children as $leafModule)
                        <div class="rounded-lg border border-indigo-100 bg-indigo-50/40 p-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-indigo-900 truncate">
                                        <i class="fas fa-file-alt mr-1 text-indigo-500"></i>{{ $leafModule->name }}
                                    </p>
                                    @if(is_array($leafModule->actions) && count($leafModule->actions) > 0)
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        @foreach($leafModule->actions as $action)
                                        <span class="px-1.5 py-0.5 rounded bg-white text-[10px] uppercase tracking-wide text-indigo-700 border border-indigo-200">{{ $action }}</span>
                                        @endforeach
                                    </div>
                                    @else
                                    <p class="text-[10px] text-indigo-600 mt-1">No actions defined</p>
                                    @endif
                                </div>
                                <div class="flex items-center space-x-1">
                                    <a href="{{ route('super-admin.modules.edit', $leafModule) }}" class="px-2 py-1 bg-white text-gray-600 rounded hover:bg-gray-100 text-xs border border-gray-200" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @endif
                </div>
                @endforeach
            </div>
        </div>
        @else
        <div class="p-6 bg-gray-50 text-center">
            <div class="text-gray-400 py-8">
                <i class="fas fa-folder-open text-4xl mb-2"></i>
                <p class="text-sm font-medium">No sub-modules yet</p>
                <p class="text-xs text-gray-500 mt-1">Create a sub-module to organize features under this main module</p>
            </div>
        </div>
        @endif
    </div>
    @empty
    <!-- Empty State -->
    <div class="bg-white rounded-2xl shadow-lg p-12 text-center border-2 border-gray-200">
        <div class="flex flex-col items-center">
            <div class="w-24 h-24 bg-gradient-to-br from-gray-100 to-gray-200 rounded-full flex items-center justify-center mb-6 shadow-lg">
                <i class="fas fa-puzzle-piece text-gray-400 text-4xl"></i>
            </div>
            <h3 class="text-2xl font-bold text-gray-900 mb-2">No Modules Found</h3>
            <p class="text-gray-600 mb-6 max-w-md">Get started by creating your first main module. You can then add sub-modules to organize features.</p>
            <a href="{{ route('super-admin.modules.create') }}" class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-orange-500 to-orange-600 text-white rounded-lg hover:from-orange-600 hover:to-orange-700 shadow-lg transition-all transform hover:scale-105">
                <i class="fas fa-plus-circle mr-2"></i>
                Create Main Module
            </a>
        </div>
    </div>
    @endforelse
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteConfirmModal" class="fixed inset-0 bg-gray-900 bg-opacity-50 z-50 items-center justify-center backdrop-blur-sm" style="display: none;">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4 transform transition-all scale-95">
        <div class="p-6">
            <div class="flex items-center mb-4">
                <div class="flex-shrink-0 w-14 h-14 bg-red-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-lg font-bold text-gray-900">Delete Module</h3>
                    <p class="text-sm text-gray-500" id="deleteModuleName"></p>
                </div>
            </div>
            <p class="text-sm text-gray-600 mb-6">
                Are you sure you want to delete this module? This action cannot be undone. If this is a main module, all sub-modules will also be deleted.
            </p>
            <form id="deleteForm" method="POST">
                @csrf
                @method('DELETE')
                <div class="flex justify-end gap-3">
                    <button type="button" onclick="closeDeleteConfirm()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors shadow-sm">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-red-600 border border-transparent rounded-lg hover:bg-red-700 transition-colors shadow-sm">
                        <i class="fas fa-trash mr-2"></i> Delete Module
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function showDeleteConfirm(event, moduleName) {
    event.preventDefault();
    const form = event.target.closest('form');
    const modal = document.getElementById('deleteConfirmModal');
    const deleteForm = document.getElementById('deleteForm');
    const moduleNameEl = document.getElementById('deleteModuleName');
    
    deleteForm.action = form.action;
    if (moduleNameEl) {
        moduleNameEl.textContent = moduleName;
    }
    modal.style.display = 'flex';
    modal.classList.remove('hidden');
    const modalContent = modal.querySelector('.scale-95, .scale-100');
    if (modalContent) {
        modalContent.classList.remove('scale-95');
        modalContent.classList.add('scale-100');
    }
    document.body.style.overflow = 'hidden';
    return false;
}

function closeDeleteConfirm() {
    const modal = document.getElementById('deleteConfirmModal');
    if (modal) {
        const modalContent = modal.querySelector('.scale-100, .scale-95');
        if (modalContent) {
            modalContent.classList.remove('scale-100');
            modalContent.classList.add('scale-95');
        }
        setTimeout(() => {
            modal.style.display = 'none';
            modal.classList.add('hidden');
            document.body.style.overflow = '';
        }, 150);
    }
}

// Close modal when clicking outside
document.getElementById('deleteConfirmModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeDeleteConfirm();
    }
});

// Close modal on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeDeleteConfirm();
    }
});
</script>

<style>
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>
@endsection
