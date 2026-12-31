@php
    $creditsBalance = $imageCreditsBalance ?? null;
    $costPerCredit = $imageCostPerCredit ?? null;
    $currencySym = $imageCurrencySymbol ?? null;

    if ($creditsBalance === null || $costPerCredit === null || $currencySym === null) {
        try {
            if (interface_exists(\App\Ship\Services\CentralPlatform\Contracts\CentralPlatformClientInterface::class)) {
                $imageWalletDetails = $imageWalletDetails ?? app(\App\Ship\Services\CentralPlatform\Contracts\CentralPlatformClientInterface::class)->getImageWalletDetails();
                $creditsBalance ??= (int) ($imageWalletDetails['balance_credits'] ?? ($imageWalletDetails['wallet']?->balance_credits ?? 10));
                $costPerCredit ??= (float) ($imageWalletDetails['cost_per_image'] ?? ($imageWalletDetails['wallet']?->cost_per_image ?? 5.00));
                $currencySym ??= (string) ($imageWalletDetails['currency_symbol'] ?? (env('CURRENCY_SYMBOL') ?: '৳'));
            }
        } catch (\Throwable $e) {
            $creditsBalance ??= 10;
            $costPerCredit ??= 5.00;
            $currencySym ??= '৳';
        }
    }

    $creditsBalance = (int) ($creditsBalance ?? 10);
    $costPerCredit = (float) ($costPerCredit ?? 5.00);
    $currencySym = (string) ($currencySym ?: (class_exists(\App\Modules\Settings\Models\Setting::class) ? \App\Modules\Settings\Models\Setting::getValue('currency_symbol', '৳') : '৳'));
@endphp

<div class="space-y-3" id="product_image_manager" 
     data-wallet-balance="{{ $creditsBalance }}"
     data-cost-per-credit="{{ number_format($costPerCredit, 2) }}"
     data-currency-symbol="{{ $currencySym }}"
     data-preview-url="{{ route('products.preview-ai-image') }}"
     data-csrf="{{ csrf_token() }}">
    <div class="flex items-center justify-between flex-wrap gap-2">
        <label for="image" class="block text-sm font-semibold text-slate-800">
            <i class="fas fa-image mr-1 text-slate-400"></i>Product Main Image
        </label>
        <div class="flex items-center gap-2 text-3xs">
            <span id="header_wallet_credits_badge" class="inline-flex items-center px-2 py-0.5 rounded-full font-bold {{ $creditsBalance > 0 ? 'bg-violet-100 text-violet-800' : 'bg-rose-100 text-rose-700' }}">
                <i class="fas fa-coins mr-1 text-amber-500"></i><span id="header_wallet_credits_count">{{ $creditsBalance }}</span> credits
            </span>
            <a href="{{ route('settings.image-wallet.index') }}" target="_blank" class="text-violet-600 hover:text-violet-800 font-bold underline transition-colors" title="Recharge Image Credits">
                Recharge
            </a>
        </div>
    </div>

    @if(isset($product) && $product->image)
        <div class="flex items-center space-x-4 p-3.5 bg-slate-50 rounded-xl border border-slate-200/90 shadow-2xs" id="current_image_container">
            <img src="{{ function_exists('tenant_storage_url') ? tenant_storage_url($product->image) : asset('storage/'.$product->image) }}" 
                 alt="{{ $product->name }}" 
                 class="w-16 h-16 object-contain rounded-lg border border-slate-300 bg-white p-0.5 shadow-2xs"
                 onerror="this.onerror=null; this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDgiIGhlaWdodD0iNDgiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHBhdGggZD0iTTQgMTZMMTAgMTBMMTQgMTRMMjAgOEwyMCAxNkgyMFYyMEg0VjE2WiIgZmlsbD0iI0U1RTdFQiIvPgo8Y2lyY2xlIGN4PSI2IiBjeT0iNiIgcj0iMiIgZmlsbD0iI0U1RTdFQiIvPgo8L3N2Zz4K';">
            <div class="flex-1 min-w-0">
                <p class="text-xs font-bold text-slate-800 uppercase tracking-wider">Current Active Image</p>
                <p class="text-xs text-slate-500 font-mono truncate mt-0.5">{{ basename($product->image) }}</p>
            </div>
            <label class="ml-auto inline-flex items-center text-xs text-rose-600 hover:text-rose-800 font-bold cursor-pointer transition-colors">
                <input type="checkbox" name="remove_image" value="1" id="remove_image" class="rounded border-slate-300 text-rose-600 shadow-sm focus:border-rose-500 focus:ring-rose-500 mr-1.5">
                <i class="fas fa-trash-alt mr-1"></i> Remove current
            </label>
        </div>
    @endif

    {{-- Hidden optimization flags passed to backend --}}
    <input type="hidden" name="optimize_with_credit" id="optimize_with_credit" value="{{ old('optimize_with_credit', '0') }}">
    <input type="hidden" name="use_ai_studio" id="use_ai_studio" value="{{ old('use_ai_studio', '0') }}">
    <input type="hidden" name="studio_background" id="studio_background" value="{{ old('studio_background', 'white') }}">
    <input type="hidden" name="ai_preview_token" id="ai_preview_token" value="{{ old('ai_preview_token', '') }}">

    <style>
        .transparency-checkerboard {
            background-image: 
                linear-gradient(45deg, #cbd5e1 25%, transparent 25%), 
                linear-gradient(-45deg, #cbd5e1 25%, transparent 25%), 
                linear-gradient(45deg, transparent 75%, #cbd5e1 75%), 
                linear-gradient(-45deg, transparent 75%, #cbd5e1 75%) !important;
            background-size: 14px 14px !important;
            background-position: 0 0, 0 7px, 7px -7px, -7px 0px !important;
            background-color: #ffffff !important;
        }
    </style>

    {{-- Clean New Image Preview Container (Hidden initially, displayed without broken icon) --}}
    <div id="image_preview_container" style="display: none;" class="p-2.5 bg-slate-50/90 rounded-xl border border-slate-200 shadow-2xs">
        <div class="flex items-center gap-3">
            <div class="relative shrink-0">
                <img id="image_preview" src="" alt="" class="w-20 h-20 object-contain rounded-lg border border-slate-300 bg-white shadow-2xs p-1 transition-colors">
                <button type="button" id="clear_image_btn" class="absolute -top-1.5 -right-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-full w-5 h-5 flex items-center justify-center text-2xs shadow-md transition-colors cursor-pointer" title="Cancel this image">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="flex-1 min-w-0 space-y-1">
                <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="text-xs font-bold text-slate-900 truncate max-w-[200px] sm:max-w-xs" id="preview_filename">Selected Image</span>
                    <span id="preview_filesize_badge" class="px-2 py-0.5 rounded-full text-3xs font-bold font-mono bg-slate-200 text-slate-800"></span>
                    <span id="preview_dimensions_badge" class="px-2 py-0.5 rounded-full text-3xs font-bold font-mono bg-indigo-100 text-indigo-800"></span>
                    <span id="preview_target_bg_badge" class="px-2 py-0.5 rounded-full text-3xs font-bold font-mono bg-slate-200 text-slate-800" style="display: none;"></span>
                    <span id="preview_ai_status_badge" class="px-2 py-0.5 rounded-full text-3xs font-bold font-mono bg-emerald-100 text-emerald-800" style="display: none;">
                        <i class="fas fa-wand-magic-sparkles mr-1 text-emerald-600"></i>Cutout Active
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- Dynamic Size & Tier Feedback Container (Styled via JS) --}}
    <div id="image_tier_status" style="display: none;" class="rounded-xl transition-all duration-200">
        {{-- Populated dynamically via JavaScript --}}
    </div>

    {{-- Custom Styled File Dropzone --}}
    <div id="image_dropzone" class="flex items-center gap-3 p-2.5 bg-slate-50/80 border-2 border-dashed border-indigo-200 hover:border-indigo-500 rounded-xl transition-all shadow-2xs">
        <label for="image" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 text-white text-xs font-bold rounded-lg shadow-xs cursor-pointer transition-colors shrink-0 select-none">
            <i class="fas fa-cloud-arrow-up text-xs"></i>
            <span>Choose Image</span>
        </label>
        <span id="file_chosen_label" class="text-xs text-slate-500 font-medium truncate">No file chosen (or drop image here)</span>
        <input type="file" name="image" id="image" accept="image/jpeg,image/png,image/jpg,image/webp,image/gif" class="hidden">
    </div>
    
    <div class="flex items-center justify-between text-2xs text-slate-500 pt-0.5">
        <span><i class="fas fa-circle-check text-emerald-500 mr-1"></i>Free uploads: &le; 150 KB. Max size: 10MB.</span>
        <span><i class="fas fa-sparkles text-violet-500 mr-1"></i>Auto-Optimize / AI Studio: 1 credit ({{ $currencySym }} {{ number_format($costPerCredit, 2) }})</span>
    </div>

    @error('image')
        <p class="mt-1 text-xs text-rose-600 font-bold flex items-center gap-1">
            <i class="fas fa-circle-exclamation"></i> {{ $message }}
        </p>
    @enderror
</div>
