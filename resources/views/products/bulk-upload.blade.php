@extends('layouts.app')

@section('title', 'Bulk Product Upload')

@section('content')
<div class="max-w-5xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between mb-6">
        <div>
            <a href="{{ route('products.index') }}" class="text-sm font-medium text-gray-500 hover:text-gray-700 flex items-center gap-1 mb-1">
                <i class="fas fa-arrow-left"></i>
                Back to Products
            </a>
            <h1 class="text-3xl font-bold text-gray-900">Bulk Product Upload</h1>
            <p class="text-sm text-gray-500 mt-1">Upload a CSV or TXT file to create multiple products at once with automatic stock and category mapping.</p>
        </div>
    </div>

    {{-- Error Banner --}}
    @if(session('error'))
        <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-800 px-6 py-4 rounded-xl shadow-sm flex items-start gap-3">
            <i class="fas fa-exclamation-circle text-red-500 text-lg mt-0.5"></i>
            <div class="flex-1">
                <p class="font-semibold">{{ session('error') }}</p>
                @if(session('bulk_errors') && is_array(session('bulk_errors')))
                    <div class="mt-2 text-sm text-red-700 bg-white/70 p-3 rounded-lg border border-red-100 max-h-48 overflow-y-auto space-y-1">
                        @foreach(session('bulk_errors') as $err)
                            <div class="flex items-start gap-2">
                                <span class="text-red-500">•</span>
                                <span>{{ $err }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Partial Warning Banner --}}
    @if(session('warning'))
        <div class="mb-6 bg-amber-50 border-l-4 border-amber-500 text-amber-800 px-6 py-4 rounded-xl shadow-sm flex items-start gap-3">
            <i class="fas fa-exclamation-triangle text-amber-500 text-lg mt-0.5"></i>
            <div class="flex-1">
                <p class="font-semibold">{{ session('warning') }}</p>
                @if(session('bulk_errors') && is_array(session('bulk_errors')))
                    <div class="mt-2 text-sm text-amber-700 bg-white/70 p-3 rounded-lg border border-amber-100 max-h-48 overflow-y-auto space-y-1">
                        @foreach(session('bulk_errors') as $err)
                            <div class="flex items-start gap-2">
                                <span class="text-amber-500">•</span>
                                <span>{{ $err }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif

    <div class="bg-white rounded-2xl shadow-sm border border-gray-200/80 overflow-hidden card-hover smooth-transition">
        {{-- Card Header --}}
        <div class="px-6 py-5 border-b border-gray-200/80 bg-gradient-to-r from-orange-50/80 via-amber-50/40 to-white flex items-center justify-between">
            <div class="flex items-center space-x-3.5">
                <div class="w-12 h-12 bg-gradient-to-tr from-orange-500 to-amber-500 rounded-xl flex items-center justify-center shadow-md text-white text-xl">
                    <i class="fas fa-file-csv"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900">Upload Product CSV</h2>
                    <p class="text-xs text-gray-500">Fast, safe & atomic multi-product import</p>
                </div>
            </div>
            <a href="{{ route('products.bulk-upload.template') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg shadow-sm text-xs font-semibold text-gray-700 bg-white hover:bg-gray-50 hover:text-orange-600 smooth-transition gap-2">
                <i class="fas fa-download text-orange-500"></i>
                Download Template (.CSV)
            </a>
        </div>

        {{-- Upload Form --}}
        <form action="{{ route('products.bulk-upload') }}" method="POST" enctype="multipart/form-data" class="p-6 sm:p-8 space-y-6" x-data="{ dragging: false, fileName: '', fileSize: '' }">
            @csrf

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Select or Drop CSV File</label>
                <div 
                    @dragover.prevent="dragging = true"
                    @dragleave.prevent="dragging = false"
                    @drop.prevent="dragging = false; $refs.fileInput.files = $event.dataTransfer.files; if($refs.fileInput.files[0]) { fileName = $refs.fileInput.files[0].name; fileSize = ($refs.fileInput.files[0].size / 1024).toFixed(1) + ' KB'; }"
                    class="relative border-2 border-dashed rounded-xl p-8 text-center transition-all cursor-pointer flex flex-col items-center justify-center gap-3"
                    :class="dragging ? 'border-orange-500 bg-orange-50/50' : (fileName ? 'border-emerald-400 bg-emerald-50/30' : 'border-gray-300 hover:border-orange-400 bg-gray-50/50 hover:bg-orange-50/20')"
                    @click="$refs.fileInput.click()"
                >
                    <input 
                        x-ref="fileInput"
                        type="file" 
                        name="file" 
                        id="file" 
                        accept=".csv,.txt" 
                        required
                        class="hidden"
                        @change="if($refs.fileInput.files[0]) { fileName = $refs.fileInput.files[0].name; fileSize = ($refs.fileInput.files[0].size / 1024).toFixed(1) + ' KB'; }"
                    >

                    <template x-if="!fileName">
                        <div class="space-y-2">
                            <div class="w-14 h-14 mx-auto rounded-full bg-orange-100 text-orange-600 flex items-center justify-center text-2xl">
                                <i class="fas fa-cloud-upload-alt"></i>
                            </div>
                            <div class="text-sm text-gray-600">
                                <span class="font-semibold text-orange-600 hover:underline">Click to browse</span> or drag and drop your file here
                            </div>
                            <p class="text-xs text-gray-400">Supported formats: .CSV, .TXT (Max: 10 MB, up to 1000 items per upload)</p>
                        </div>
                    </template>

                    <template x-if="fileName">
                        <div class="space-y-2">
                            <div class="w-14 h-14 mx-auto rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center text-2xl">
                                <i class="fas fa-file-csv"></i>
                            </div>
                            <div>
                                <p class="text-sm font-bold text-gray-800" x-text="fileName"></p>
                                <p class="text-xs text-gray-500" x-text="fileSize"></p>
                            </div>
                            <button type="button" @click.stop="fileName = ''; fileSize = ''; $refs.fileInput.value = '';" class="text-xs font-semibold text-red-600 hover:underline">
                                Remove file
                            </button>
                        </div>
                    </template>
                </div>

                @error('file')
                    <p class="mt-2 text-sm text-red-600 font-medium flex items-center gap-1">
                        <i class="fas fa-exclamation-circle"></i>
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                <button type="submit" class="inline-flex items-center px-6 py-3 border border-transparent rounded-xl shadow-sm text-sm font-semibold text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 smooth-transition gap-2">
                    <i class="fas fa-upload"></i>
                    Upload and Import Products
                </button>
                <span class="text-xs text-gray-500">Atomic database transaction enabled</span>
            </div>
        </form>

        {{-- CSV Format Guidelines --}}
        <div class="px-6 sm:px-8 pb-8 pt-6 border-t border-gray-200/80 bg-gray-50/50 space-y-6">
            <div>
                <h3 class="text-sm font-bold text-gray-900 mb-2 flex items-center gap-2">
                    <i class="fas fa-info-circle text-orange-500"></i>
                    CSV Columns & Specifications
                </h3>
                <p class="text-xs text-gray-600 mb-4">
                    The template includes all recognized columns. Please maintain header names in the first row.
                </p>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 text-xs">
                    <div class="p-3 bg-white rounded-lg border border-gray-200">
                        <span class="font-bold text-gray-900">name</span> <span class="text-red-500 font-semibold">*Required</span>
                        <p class="text-gray-500 mt-1">Product title/name.</p>
                    </div>
                    <div class="p-3 bg-white rounded-lg border border-gray-200">
                        <span class="font-bold text-gray-900">sku</span> <span class="text-red-500 font-semibold">*Required</span>
                        <p class="text-gray-500 mt-1">Unique product SKU code.</p>
                    </div>
                    <div class="p-3 bg-white rounded-lg border border-gray-200">
                        <span class="font-bold text-gray-900">barcode</span> <span class="text-gray-400">Optional</span>
                        <p class="text-gray-500 mt-1">EAN/UPC/Custom barcode.</p>
                    </div>
                    <div class="p-3 bg-white rounded-lg border border-gray-200">
                        <span class="font-bold text-gray-900">category_name</span> <span class="text-gray-400">Optional</span>
                        <p class="text-gray-500 mt-1">Must match an existing active category.</p>
                    </div>
                    <div class="p-3 bg-white rounded-lg border border-gray-200">
                        <span class="font-bold text-gray-900">brand_name</span> <span class="text-gray-400">Optional</span>
                        <p class="text-gray-500 mt-1">Must match an existing brand.</p>
                    </div>
                    <div class="p-3 bg-white rounded-lg border border-gray-200">
                        <span class="font-bold text-gray-900">warehouse_name</span> <span class="text-gray-400">Optional</span>
                        <p class="text-gray-500 mt-1">Warehouse for initial stock (defaults to first active).</p>
                    </div>
                    <div class="p-3 bg-white rounded-lg border border-gray-200">
                        <span class="font-bold text-gray-900">cost_price & selling_price</span> <span class="text-gray-400">Optional</span>
                        <p class="text-gray-500 mt-1">Purchase and retail unit prices.</p>
                    </div>
                    <div class="p-3 bg-white rounded-lg border border-gray-200">
                        <span class="font-bold text-gray-900">stock_quantity</span> <span class="text-gray-400">Optional</span>
                        <p class="text-gray-500 mt-1">Initial stock level. Records stock ledger automatically.</p>
                    </div>
                    <div class="p-3 bg-white rounded-lg border border-gray-200">
                        <span class="font-bold text-gray-900">track_serial</span> <span class="text-gray-400">Optional (0 or 1)</span>
                        <p class="text-gray-500 mt-1">Set to 1 only for items requiring IMEI/Serial tracking.</p>
                    </div>
                </div>
            </div>

            {{-- Reference Badges --}}
            @if(($categories && $categories->isNotEmpty()) || ($brands && $brands->isNotEmpty()) || ($warehouses && $warehouses->isNotEmpty()))
                <div class="space-y-3 pt-4 border-t border-gray-200">
                    <h4 class="text-xs font-bold text-gray-700 uppercase tracking-wider">Active System References</h4>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        @if($categories && $categories->isNotEmpty())
                            <div class="p-3.5 bg-white rounded-xl border border-gray-200">
                                <span class="text-xs font-semibold text-gray-600 block mb-1.5"><i class="fas fa-folder text-amber-500 mr-1"></i> Active Categories</span>
                                <div class="flex flex-wrap gap-1">
                                    @foreach($categories->take(10) as $cat)
                                        <span class="px-2 py-0.5 bg-gray-100 text-gray-700 rounded text-[11px]">{{ $cat->name }}</span>
                                    @endforeach
                                    @if($categories->count() > 10)
                                        <span class="text-[11px] text-gray-400 self-center">+{{ $categories->count() - 10 }} more</span>
                                    @endif
                                </div>
                            </div>
                        @endif

                        @if(isset($brands) && $brands->isNotEmpty())
                            <div class="p-3.5 bg-white rounded-xl border border-gray-200">
                                <span class="text-xs font-semibold text-gray-600 block mb-1.5"><i class="fas fa-tag text-blue-500 mr-1"></i> Active Brands</span>
                                <div class="flex flex-wrap gap-1">
                                    @foreach($brands->take(10) as $brand)
                                        <span class="px-2 py-0.5 bg-gray-100 text-gray-700 rounded text-[11px]">{{ $brand->name }}</span>
                                    @endforeach
                                    @if($brands->count() > 10)
                                        <span class="text-[11px] text-gray-400 self-center">+{{ $brands->count() - 10 }} more</span>
                                    @endif
                                </div>
                            </div>
                        @endif

                        @if($warehouses && $warehouses->isNotEmpty())
                            <div class="p-3.5 bg-white rounded-xl border border-gray-200">
                                <span class="text-xs font-semibold text-gray-600 block mb-1.5"><i class="fas fa-warehouse text-emerald-500 mr-1"></i> Active Warehouses</span>
                                <div class="flex flex-wrap gap-1">
                                    @foreach($warehouses as $wh)
                                        <span class="px-2 py-0.5 bg-gray-100 text-gray-700 rounded text-[11px]">{{ $wh->name }}</span>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<style>
.smooth-transition { transition: all 0.2s ease; }
.card-hover:hover { box-shadow: 0 10px 25px -5px rgba(0,0,0,0.06); }
</style>
@endsection
