@extends('layouts.app')

@section('title', 'Brands')

@php
    $hideLayoutAlerts = true;
@endphp

@section('content')
<div class="max-w-8xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <div class="w-14 h-14 bg-gradient-to-r from-indigo-500 to-indigo-600 rounded-xl flex items-center justify-center shadow-lg">
                    <i class="fas fa-certificate text-white text-2xl"></i>
                </div>
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Brands</h1>
                    <p class="text-sm text-gray-600 mt-1">Manage product brands</p>
                </div>
            </div>
            <div class="flex items-center space-x-3">
                <a href="{{ route('brands.export', request()->query()) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-lg text-gray-700 bg-white hover:bg-gray-50 shadow-sm transition-all" title="Export Brands as CSV">
                    <i class="fas fa-file-csv mr-2 text-emerald-600"></i> Export CSV
                </a>
                @hasPermission('products.create')
                <button type="button" onclick="openBrandImportModal()" class="inline-flex items-center px-4 py-2 border border-orange-200 text-sm font-medium rounded-lg text-orange-700 bg-orange-50 hover:bg-orange-100 hover:border-orange-300 shadow-sm transition-all" title="Bulk Import Brands from CSV">
                    <i class="fas fa-cloud-upload-alt mr-2 text-orange-600"></i> Import CSV
                </button>
                @endhasPermission
                <a href="{{ route('categories.index') }}" class="inline-flex items-center px-4 py-2 border border-indigo-200 text-sm font-medium rounded-lg text-indigo-700 bg-indigo-50 hover:bg-indigo-100 hover:border-indigo-300 shadow-sm transition-all">
                    <i class="fas fa-folder mr-2"></i> Manage Categories
                </a>
                <a href="{{ route('brands.create') }}" class="inline-flex items-center px-4 py-2 bg-gradient-to-r from-indigo-500 to-indigo-600 text-white rounded-lg hover:from-indigo-600 hover:to-indigo-700 shadow-sm transition-all">
                    <i class="fas fa-plus mr-2"></i> Add Brand
                </a>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div id="alert-success" class="mb-6 bg-gradient-to-r from-green-50 to-green-100 border-l-4 border-green-500 text-green-800 px-6 py-4 rounded-lg shadow-lg flex items-center justify-between animate-slide-in">
            <div class="flex items-center">
                <i class="fas fa-check-circle mr-3 text-green-500"></i>
                <p class="font-medium">{{ session('success') }}</p>
            </div>
            <button onclick="document.getElementById('alert-success').remove()" class="text-green-600 hover:text-green-800">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    @if(session('warning'))
        <div id="alert-warning" class="mb-6 bg-gradient-to-r from-amber-50 to-amber-100 border-l-4 border-amber-500 text-amber-800 px-6 py-4 rounded-lg shadow-lg flex items-start justify-between animate-slide-in">
            <div class="flex items-start">
                <i class="fas fa-exclamation-triangle mr-3 text-amber-500 mt-0.5"></i>
                <div>
                    <p class="font-medium">{{ session('warning') }}</p>
                    @if(session('bulk_errors') && is_array(session('bulk_errors')))
                        <div class="mt-2 text-xs text-amber-800 bg-white/70 p-3 rounded-lg border border-amber-200 max-h-40 overflow-y-auto space-y-1">
                            @foreach(session('bulk_errors') as $err)
                                <div>• {{ $err }}</div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
            <button onclick="document.getElementById('alert-warning').remove()" class="text-amber-600 hover:text-amber-800">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    @if(session('error') || $errors->has('error'))
        <div id="alert-error" class="mb-6 bg-gradient-to-r from-red-50 to-red-100 border-l-4 border-red-500 text-red-800 px-6 py-4 rounded-lg shadow-lg flex items-start justify-between animate-slide-in">
            <div class="flex items-start">
                <i class="fas fa-exclamation-circle mr-3 text-red-500 mt-0.5"></i>
                <div>
                    <p class="font-medium">{{ session('error') ?? $errors->first('error') }}</p>
                    @if(session('bulk_errors') && is_array(session('bulk_errors')))
                        <div class="mt-2 text-xs text-red-800 bg-white/70 p-3 rounded-lg border border-red-200 max-h-40 overflow-y-auto space-y-1">
                            @foreach(session('bulk_errors') as $err)
                                <div>• {{ $err }}</div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
            <button onclick="document.getElementById('alert-error').remove()" class="text-red-600 hover:text-red-800">
                <i class="fas fa-times"></i>
            </button>
        </div>
    @endif

    <!-- Summary Statistics -->
    <div class="grid grid-cols-1 gap-6 sm:grid-cols-3 mb-6">
        <div class="bg-gradient-to-br from-indigo-500 to-indigo-600 rounded-xl p-6 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-indigo-100 mb-1">Total Brands</p>
                    <p class="text-2xl font-bold">{{ number_format($totalBrands) }}</p>
                </div>
                <div class="w-12 h-12 bg-white bg-opacity-20 rounded-lg flex items-center justify-center backdrop-blur-sm">
                    <i class="fas fa-tags text-2xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl p-6 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-green-100 mb-1">Active Brands</p>
                    <p class="text-2xl font-bold">{{ number_format($activeBrands) }}</p>
                </div>
                <div class="w-12 h-12 bg-white bg-opacity-20 rounded-lg flex items-center justify-center backdrop-blur-sm">
                    <i class="fas fa-check-circle text-2xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-gradient-to-br from-red-500 to-red-600 rounded-xl p-6 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-red-100 mb-1">Inactive Brands</p>
                    <p class="text-2xl font-bold">{{ number_format($inactiveBrands) }}</p>
                </div>
                <div class="w-12 h-12 bg-white bg-opacity-20 rounded-lg flex items-center justify-center backdrop-blur-sm">
                    <i class="fas fa-times-circle text-2xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-6 mb-6">
        <form method="GET" action="{{ route('brands.index') }}" class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <label for="search" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-search mr-1 text-gray-400"></i>Search
                    </label>
                    <input type="text" name="search" id="search" value="{{ request('search') }}"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                        placeholder="Search by brand name...">
                </div>
                <div>
                    <label for="is_active" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-toggle-on mr-1 text-gray-400"></i>Status
                    </label>
                    <select name="is_active" id="is_active" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                        <option value="">All</option>
                        <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>Active</option>
                        <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
            </div>

            <div class="flex justify-end space-x-3">
                <a href="{{ route('brands.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition-colors">
                    <i class="fas fa-redo mr-2"></i> Clear
                </a>
                <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-indigo-500 to-indigo-600 hover:from-indigo-600 hover:to-indigo-700 transition-colors">
                    <i class="fas fa-filter mr-2"></i> Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Brands Table -->
    <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gradient-to-r from-gray-50 to-gray-100">
                    <tr>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-certificate mr-2 text-gray-500"></i>Brand
                        </th>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-link mr-2 text-gray-500"></i>Slug
                        </th>
                        <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-align-left mr-2 text-gray-500"></i>Description
                        </th>
                        <th scope="col" class="px-6 py-4 text-center text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-sort-amount-up-alt mr-2 text-gray-500"></i>Sort Order
                        </th>
                        <th scope="col" class="px-6 py-4 text-center text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-toggle-on mr-2 text-gray-500"></i>Status
                        </th>
                        <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-700 uppercase tracking-wider">
                            <i class="fas fa-cog mr-2 text-gray-500"></i>Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($brands as $brand)
                        <tr class="hover:bg-gray-50 smooth-transition">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-semibold text-gray-900">{{ $brand->name }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="text-sm text-gray-500 font-mono">{{ $brand->slug }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-500">
                                    {{ \Illuminate\Support\Str::limit($brand->description, 80) ?: '-' }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                    {{ $brand->sort_order ?? 0 }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold
                                    {{ $brand->is_active ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                    <i class="fas {{ $brand->is_active ? 'fa-check-circle' : 'fa-times-circle' }} mr-1"></i>
                                    {{ $brand->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex items-center justify-end space-x-2">
                                    <a href="{{ route('brands.edit', $brand->id) }}" class="text-indigo-600 hover:text-indigo-900" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <button type="button"
                                        onclick="showBrandDeleteConfirm({{ $brand->id }}, '{{ addslashes($brand->name) }}')"
                                        class="text-red-600 hover:text-red-900"
                                        title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center">
                                    <i class="fas fa-certificate text-gray-400 text-5xl mb-4"></i>
                                    <h3 class="text-lg font-semibold text-gray-900 mb-2">No Brands Found</h3>
                                    <p class="text-gray-600 mb-6">Get started by creating your first brand.</p>
                                    <a href="{{ route('brands.create') }}" class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-indigo-500 to-indigo-600 text-white rounded-lg hover:from-indigo-600 hover:to-indigo-700 transition-colors">
                                        <i class="fas fa-plus mr-2"></i>Add Brand
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination -->
    <div class="mt-6">
        {{ $brands->appends(request()->query())->links() }}
    </div>
</div>

<!-- Delete Confirmation Modal (same design as Categories) -->
<div id="brandDeleteConfirmModal" class="hidden fixed inset-0 bg-gray-900 bg-opacity-50 z-50 items-center justify-center" style="display: none;">
    <div class="bg-white rounded-xl shadow-2xl max-w-md w-full mx-4 transform transition-all">
        <div class="p-6">
            <div class="flex items-center mb-4">
                <div class="flex-shrink-0 w-12 h-12 bg-red-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <h3 class="text-lg font-semibold text-gray-900">Delete Brand</h3>
                </div>
            </div>
            <p class="text-sm text-gray-600 mb-2">
                Are you sure you want to delete the brand <strong id="deleteBrandName"></strong>?
            </p>
            <p class="text-sm text-gray-500 mb-6">
                This action cannot be undone. The brand will be removed from the system.
            </p>
            <form id="deleteBrandForm" method="POST">
                @csrf
                @method('DELETE')
                <div class="flex justify-end gap-3">
                    <button type="button" onclick="closeBrandDeleteConfirm()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-red-600 border border-transparent rounded-lg hover:bg-red-700 transition-colors">
                        <i class="fas fa-trash mr-2"></i> Delete Brand
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Brand Import Modal -->
<div id="brandImportModal" class="fixed inset-0 bg-gray-600/75 backdrop-blur-xs overflow-y-auto h-full w-full hidden z-50 items-center justify-center">
    <div class="relative p-6 border w-full max-w-xl shadow-2xl rounded-2xl bg-white m-4 transition-all">
        <div class="flex items-center justify-between pb-4 border-b border-gray-100">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-orange-100 text-orange-600 flex items-center justify-center text-lg shadow-sm">
                    <i class="fas fa-file-csv"></i>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-gray-900">Bulk Import Brands</h3>
                    <p class="text-xs text-gray-500">Upload a CSV or TXT file to import brands</p>
                </div>
            </div>
            <button type="button" onclick="closeBrandImportModal()" class="text-gray-400 hover:text-gray-600 transition-colors">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>

        <form action="{{ route('brands.bulk-upload') }}" method="POST" enctype="multipart/form-data" class="mt-5 space-y-5">
            @csrf

            {{-- Template Download Link --}}
            <div class="flex items-center justify-between p-3.5 bg-orange-50/70 border border-orange-200/80 rounded-xl text-xs">
                <div class="flex items-center text-orange-900 font-medium gap-2">
                    <i class="fas fa-info-circle text-orange-500"></i>
                    <span>Need the official formatting structure?</span>
                </div>
                <a href="{{ route('brands.bulk-upload.template') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-orange-300 text-orange-700 hover:text-orange-900 hover:bg-orange-50 rounded-lg font-semibold shadow-xs transition-colors">
                    <i class="fas fa-download text-orange-500"></i>
                    Sample Template
                </a>
            </div>

            {{-- File Input / Dropzone --}}
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-2">Select CSV File</label>
                <div id="brandDropzone" class="border-2 border-dashed border-gray-300 hover:border-orange-500 rounded-xl p-6 text-center cursor-pointer bg-gray-50/60 hover:bg-orange-50/20 transition-all flex flex-col items-center justify-center gap-2">
                    <input type="file" name="file" id="brandCsvFile" accept=".csv,.txt" required class="hidden" onchange="handleBrandFileSelect(this)">
                    <div class="w-12 h-12 rounded-full bg-orange-100 text-orange-600 flex items-center justify-center text-xl mb-1">
                        <i class="fas fa-cloud-arrow-up"></i>
                    </div>
                    <p class="text-sm font-semibold text-gray-700" id="brandFilePrompt">Click or drag & drop CSV file here</p>
                    <p class="text-xs text-gray-400" id="brandFileMeta">Max file size: 10MB (.csv or .txt)</p>
                </div>
            </div>

            {{-- Column Guide --}}
            <div class="text-xs text-gray-500 bg-gray-50 p-3.5 rounded-xl border border-gray-200 space-y-1">
                <p class="font-semibold text-gray-700 mb-1">Supported Columns:</p>
                <div class="grid grid-cols-2 gap-1.5">
                    <div><span class="font-mono text-orange-600 font-bold">name</span> <span class="text-red-500">*</span> (Required)</div>
                    <div><span class="font-mono text-gray-700">slug</span> (Optional)</div>
                    <div><span class="font-mono text-gray-700">description</span> (Optional)</div>
                    <div><span class="font-mono text-gray-700">sort_order</span> (Optional, int)</div>
                    <div><span class="font-mono text-gray-700">is_active</span> (1 = Active, 0 = Inactive)</div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100">
                <button type="button" onclick="closeBrandImportModal()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition-colors">
                    Cancel
                </button>
                <button type="submit" id="brandSubmitBtn" class="inline-flex items-center gap-2 px-5 py-2 text-sm font-bold text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 rounded-xl shadow-xs transition-all">
                    <i class="fas fa-upload"></i>
                    Upload & Import
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openBrandImportModal() {
    const modal = document.getElementById('brandImportModal');
    if (modal) {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';
    }
}

function closeBrandImportModal() {
    const modal = document.getElementById('brandImportModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.style.overflow = '';
    }
}

function handleBrandFileSelect(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        document.getElementById('brandFilePrompt').textContent = file.name;
        document.getElementById('brandFileMeta').textContent = (file.size / 1024).toFixed(1) + ' KB - Ready for import';
        document.getElementById('brandDropzone').classList.add('border-emerald-500', 'bg-emerald-50/30');
    }
}

// Drag & drop triggers for Brand dropzone
const brandDropzone = document.getElementById('brandDropzone');
const brandFileInput = document.getElementById('brandCsvFile');

if (brandDropzone && brandFileInput) {
    brandDropzone.addEventListener('click', () => brandFileInput.click());
    brandDropzone.addEventListener('dragover', (e) => {
        e.preventDefault();
        brandDropzone.classList.add('border-orange-500', 'bg-orange-50/40');
    });
    brandDropzone.addEventListener('dragleave', (e) => {
        e.preventDefault();
        brandDropzone.classList.remove('border-orange-500', 'bg-orange-50/40');
    });
    brandDropzone.addEventListener('drop', (e) => {
        e.preventDefault();
        brandDropzone.classList.remove('border-orange-500', 'bg-orange-50/40');
        if (e.dataTransfer.files && e.dataTransfer.files.length) {
            brandFileInput.files = e.dataTransfer.files;
            handleBrandFileSelect(brandFileInput);
        }
    });
}

// Close brand import modal when clicking backdrop
document.getElementById('brandImportModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeBrandImportModal();
    }
});

function showBrandDeleteConfirm(brandId, brandName) {
    const modal = document.getElementById('brandDeleteConfirmModal');
    const form = document.getElementById('deleteBrandForm');
    const nameElement = document.getElementById('deleteBrandName');

    nameElement.textContent = brandName;
    form.action = '{{ url("brands") }}/' + brandId;

    modal.classList.remove('hidden');
    modal.classList.add('flex');
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeBrandDeleteConfirm() {
    const modal = document.getElementById('brandDeleteConfirmModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}

// Close modal when clicking outside
document.getElementById('brandDeleteConfirmModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeBrandDeleteConfirm();
    }
});

// Close modal on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeBrandDeleteConfirm();
    }
});
</script>

<style>
.smooth-transition {
    transition: all 0.3s ease-in-out;
}
</style>

@endsection

