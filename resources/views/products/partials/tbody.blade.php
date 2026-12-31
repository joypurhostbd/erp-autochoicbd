@forelse($products as $product)
@php
    $stock = (float) ($product->stock_quantity ?? 0);
    $cost = (float) ($product->cost_price ?? 0);
    $sell = (float) ($product->selling_price ?? 0);
    $profit = $sell - $cost;
    $margin = $cost > 0 ? (($profit / $cost) * 100) : 0;
    $isLow = $product->track_inventory && $stock > 0 && ($stock <= (float)($product->min_stock_level ?? 0));
    $isOut = $product->track_inventory && $stock <= 0;
@endphp
<tr class="hover:bg-gray-50/80 transition-colors duration-150" data-stock="{{ $stock }}">
    @hasPermission('products.delete')
    <td class="px-3 py-4 whitespace-nowrap w-10">
        <input type="checkbox" name="product_ids[]" value="{{ $product->id }}" form="bulk-system-form"
            class="product-bulk-checkbox h-4 w-4 rounded border-gray-300 text-orange-600 focus:ring-orange-500 cursor-pointer"
            aria-label="Select {{ $product->name }} for bulk action">
    </td>
    @endhasPermission
    <td class="px-4 py-4 whitespace-nowrap">
        <a href="{{ route('products.show', $product) }}" class="block">
            @if($product->image)
                <img src="{{ tenant_storage_url($product->image) }}"
                     alt="{{ $product->name }}"
                     class="w-12 h-12 object-cover rounded-xl border border-gray-200 shadow-2xs hover:scale-105 transition"
                     onerror="this.onerror=null; this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDgiIGhlaWdodD0iNDgiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHBhdGggZD0iTTQgMTZMMTAgMTBMMTQgMTRMMjAgOEwyMCAxNkgyMFYyMEg0VjE2WiIgZmlsbD0iI0U1RTdFQiIvPgo8Y2lyY2xlIGN4PSI2IiBjeT0iNiIgcj0iMiIgZmlsbD0iI0U1RTdFQiIvPgo8L3N2Zz4K';">
            @else
                <div class="w-12 h-12 bg-gray-50 rounded-xl border border-gray-200 flex items-center justify-center text-gray-400">
                    <i class="fas fa-box text-gray-300 text-xl"></i>
                </div>
            @endif
        </a>
    </td>
    <td class="px-4 py-4">
        <div class="flex flex-col">
            <a href="{{ route('products.show', $product) }}" class="text-sm font-bold text-gray-900 hover:text-orange-600 transition flex items-center gap-1.5 flex-wrap">
                <span>{{ $product->name }}</span>
                @if($product->is_variable)
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">Variable</span>
                @elseif($product->is_composite)
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-bold bg-teal-50 text-teal-700 border border-teal-200">Bundle</span>
                @elseif($product->is_service)
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-bold bg-purple-50 text-purple-700 border border-purple-200">Service</span>
                @endif
            </a>
            @if(!empty($product->custom_field))
                <div class="text-2xs text-gray-400 font-medium mt-0.5">{{ $product->custom_field }}</div>
            @endif
        </div>
    </td>
    <td class="px-4 py-4 whitespace-nowrap">
        <div class="flex flex-col gap-1">
            <span class="text-xs font-mono font-bold text-gray-800 bg-gray-100 px-2 py-0.5 rounded-md inline-block w-max">{{ $product->sku }}</span>
            @if($product->barcode)
                <span class="text-2xs font-mono text-gray-400"><i class="fas fa-barcode mr-1"></i>{{ $product->barcode }}</span>
            @endif
        </div>
    </td>
    <td class="px-4 py-4 whitespace-nowrap">
        <div class="flex flex-col gap-1">
            <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 w-max">
                {{ $product->category->name ?? 'Uncategorized' }}
            </span>
            @if(!empty($product->brand?->name))
                <span class="inline-flex items-center text-3xs font-semibold text-slate-500">
                    <i class="fas fa-tag text-[9px] mr-1 text-slate-400"></i>{{ $product->brand->name }}
                </span>
            @endif
        </div>
    </td>
    <td class="px-4 py-4 whitespace-nowrap">
        @if(!$product->track_inventory)
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600">
                Unlimited
            </span>
        @elseif($isOut)
            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                <span class="w-1.5 h-1.5 rounded-full bg-rose-500 mr-1.5"></span> Out of Stock
            </span>
        @else
            <div class="text-sm font-black {{ $isLow ? 'text-amber-600' : 'text-gray-900' }}">
                {{ number_format($stock, 0) }} <span class="text-xs font-bold text-gray-400">{{ $product->unit ?? 'pcs' }}</span>
            </div>
            @if($isLow)
                <span class="inline-flex items-center text-2xs text-amber-600 font-bold mt-0.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 mr-1"></span> Low (Min: {{ number_format((float)($product->min_stock_level ?? 0), 0) }})
                </span>
            @endif
        @endif
    </td>
    <td class="px-4 py-4 whitespace-nowrap text-right">
        @if($pinVerified ?? false)
            <div class="text-xs text-gray-600 font-medium">{{ number_format($cost, 2) }} <span class="text-3xs text-gray-400">{{ $storeCurrency ?? 'BDT' }}</span></div>
        @else
            <div class="inline-flex items-center gap-1 justify-end">
                <span class="text-xs text-gray-400 font-mono tracking-widest blur-2xs select-none">******</span>
                <button type="button" onclick="showPinModal()" class="text-gray-400 hover:text-orange-500 transition-colors text-2xs p-0.5" title="Enter Manager PIN to view cost">
                    <i class="fas fa-lock text-3xs"></i>
                </button>
            </div>
        @endif
    </td>
    <td class="px-4 py-4 whitespace-nowrap text-right">
        <div class="text-sm font-black text-gray-900">{{ number_format($sell, 2) }} <span class="text-2xs font-normal text-gray-400">{{ $storeCurrency ?? 'BDT' }}</span></div>
        @if($cost > 0 && !$product->is_variable)
            @if($pinVerified ?? false)
                <div class="inline-flex items-center text-3xs font-bold px-1.5 py-0.2 rounded {{ $profit >= 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                    {{ $profit >= 0 ? '+' : '' }}{{ number_format($margin, 1) }}% Margin
                </div>
            @else
                <div class="inline-flex items-center gap-1 text-3xs font-medium text-gray-400">
                    <span class="blur-2xs select-none">***%</span>
                </div>
            @endif
        @endif
    </td>
    <td class="px-4 py-4 whitespace-nowrap">
        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold
            {{ $product->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-gray-100 text-gray-600 border border-gray-200' }}">
            <span class="w-1.5 h-1.5 rounded-full {{ $product->is_active ? 'bg-emerald-500' : 'bg-gray-400' }} mr-1.5"></span>
            {{ $product->is_active ? 'Active' : 'Inactive' }}
        </span>
    </td>
    <td class="px-4 py-4 whitespace-nowrap text-right text-sm font-medium">
        <div class="flex items-center justify-end gap-1.5">
            {{-- Quick Sell on POS Shortcut --}}
            @if(Route::has('pos.index'))
            <a href="{{ route('pos.index') }}"
               class="p-2 text-emerald-600 bg-emerald-50 hover:bg-emerald-600 hover:text-white rounded-xl border border-emerald-200 transition shadow-2xs"
               title="Sell on POS">
                <i class="fas fa-cash-register text-xs"></i>
            </a>
            @endif

            {{-- View Details --}}
            <a href="{{ route('products.show', $product) }}"
               class="p-2 text-blue-600 bg-blue-50 hover:bg-blue-600 hover:text-white rounded-xl border border-blue-200 transition shadow-2xs"
               title="View Product Details">
                <i class="fas fa-eye text-xs"></i>
            </a>

            {{-- Manage Variants (Variable Products) --}}
            @if($product->is_variable)
                @hasPermission('products.edit')
                <a href="{{ route('products.variants.index', $product) }}"
                   class="p-2 text-indigo-600 bg-indigo-50 hover:bg-indigo-600 hover:text-white rounded-xl border border-indigo-200 transition shadow-2xs"
                   title="Manage Variants">
                    <i class="fas fa-tags text-xs"></i>
                </a>
                @endhasPermission
            @endif

            {{-- Edit Product --}}
            @hasPermission('products.edit')
            <a href="{{ route('products.edit', $product->id) }}"
               class="p-2 text-orange-600 bg-orange-50 hover:bg-orange-600 hover:text-white rounded-xl border border-orange-200 transition shadow-2xs"
               title="Edit Product">
                <i class="fas fa-edit text-xs"></i>
            </a>
            @endhasPermission

            {{-- Delete Product --}}
            @hasPermission('products.delete')
            <button type="button"
                    onclick="showDeleteConfirm({{ $product->id }}, '{{ addslashes($product->name) }}')"
                    class="p-2 text-rose-600 bg-rose-50 hover:bg-rose-600 hover:text-white rounded-xl border border-rose-200 transition shadow-2xs cursor-pointer"
                    title="Delete Product">
                <i class="fas fa-trash-alt text-xs"></i>
            </button>
            @endhasPermission
        </div>
    </td>
</tr>
@empty
@php($emptyColspan = auth()->check() && auth()->user()->hasPermission('products.delete') ? 10 : 9)
<tr>
    <td colspan="{{ $emptyColspan }}" class="px-6 py-12 text-center text-gray-500">
        <div class="flex flex-col items-center">
            <i class="fas fa-box-open text-gray-300 text-5xl mb-3"></i>
            <p class="text-base font-bold text-gray-900">No products found matching criteria</p>
            <p class="text-xs text-gray-500 mt-1">Try changing filters or search keywords</p>
            @hasPermission('products.create')
            <a href="{{ route('products.create') }}" class="mt-4 inline-flex items-center px-4 py-2 rounded-xl text-xs font-bold text-white bg-orange-600 hover:bg-orange-700 shadow-xs">
                <i class="fas fa-plus mr-1.5"></i> Add New Product
            </a>
            @endhasPermission
        </div>
    </td>
</tr>
@endforelse
