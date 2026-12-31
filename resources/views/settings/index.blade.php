@extends('layouts.app')

@section('title', 'System Settings')

@section('content')
<div class="max-w-4xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <div class="mb-6">
        <div class="flex items-center space-x-4">
            <div class="w-14 h-14 bg-gradient-to-r from-orange-500 to-orange-600 rounded-xl flex items-center justify-center shadow-lg">
                <i class="fas fa-cog text-white text-2xl"></i>
            </div>
            <div>
                <h1 class="text-3xl font-bold text-gray-900">System Settings</h1>
                <p class="text-sm text-gray-600 mt-1">Store timezone, currency, tax rules, receipt format, and branding</p>
            </div>
        </div>
    </div> 

    @if(session('success'))
        <div class="mb-6 bg-green-50 border-l-4 border-green-500 text-green-800 px-4 py-3 rounded-r-lg shadow-sm flex items-center">
            <i class="fas fa-check-circle text-green-500 mr-2"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if($errors->any())
        <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-800 px-4 py-3 rounded-r-lg shadow-sm">
            <ul class="list-disc list-inside text-sm">
                @foreach($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="space-y-6">
        {{-- Store settings: timezone, currency, tax, receipt format --}}
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden" id="store-settings">
            <div class="px-6 py-4 bg-gradient-to-r from-gray-50 to-gray-100 border-b border-gray-100">
                <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-store text-orange-500"></i>
                    Store settings
                </h2>
                <p class="text-sm text-gray-500 mt-1">Set store timezone, currency, tax rules, receipt format, and header clock</p>
            </div>
            <div class="p-6">
                <form action="{{ route('settings.store-settings') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div>
                            <label for="timezone" class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-clock text-gray-400 mr-1"></i> Timezone</label>
                            <select name="timezone" id="timezone" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                                @foreach(['Asia/Dhaka' => 'Asia/Dhaka (GMT+6)', 'UTC' => 'UTC (GMT+0)', 'America/New_York' => 'America/New York (EST)', 'Europe/London' => 'Europe/London (GMT/BST)', 'Asia/Kolkata' => 'Asia/Kolkata (GMT+5:30)', 'Asia/Dubai' => 'Asia/Dubai (GMT+4)'] as $tz => $label)
                                    <option value="{{ $tz }}" {{ ($storeSettings['timezone'] ?? '') === $tz ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            <p class="text-xs text-gray-500 mt-0.5">Used for header clock and reports</p>
                        </div>
                        <div>
                            <label for="currency" class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-coins text-gray-400 mr-1"></i> Currency</label>
                            <select name="currency" id="currency" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                                @foreach(['BDT' => 'BDT (৳)', 'USD' => 'USD ($)', 'EUR' => 'EUR (€)', 'GBP' => 'GBP (£)', 'INR' => 'INR (₹)'] as $code => $label)
                                    <option value="{{ $code }}" {{ ($storeSettings['currency'] ?? '') === $code ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="default_tax_rate" class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-percent text-gray-400 mr-1"></i> Default tax rate (%)</label>
                            <input type="number" name="default_tax_rate" id="default_tax_rate" value="{{ old('default_tax_rate', $storeSettings['default_tax_rate'] ?? 0) }}" min="0" max="100" step="0.01" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm" placeholder="0">
                        </div>
                        <div>
                            <label for="default_order_type" class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-shopping-bag text-gray-400 mr-1"></i> Default order channel</label>
                            <select name="default_order_type" id="default_order_type" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                                <option value="retail" {{ old('default_order_type', $storeSettings['default_order_type'] ?? 'retail') === 'retail' ? 'selected' : '' }}>Retail</option>
                                <option value="pos" {{ old('default_order_type', $storeSettings['default_order_type'] ?? 'retail') === 'pos' ? 'selected' : '' }}>POS (Point of Sale)</option>
                                <option value="online" {{ old('default_order_type', $storeSettings['default_order_type'] ?? 'retail') === 'online' ? 'selected' : '' }}>Online Order</option>
                                <option value="wholesale" {{ old('default_order_type', $storeSettings['default_order_type'] ?? 'retail') === 'wholesale' ? 'selected' : '' }}>Wholesale</option>
                            </select>
                            <p class="text-xs text-gray-500 mt-0.5">Default channel on Create Sales Order form</p>
                        </div>
                        <div>
                            <label for="default_order_status" class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-tasks text-gray-400 mr-1"></i> Default order status</label>
                            <select name="default_order_status" id="default_order_status" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                                <option value="pending" {{ old('default_order_status', $storeSettings['default_order_status'] ?? 'pending') === 'pending' ? 'selected' : '' }}>Pending</option>
                                <option value="completed" {{ old('default_order_status', $storeSettings['default_order_status'] ?? 'pending') === 'completed' ? 'selected' : '' }}>Completed (Immediate Sale)</option>
                                <option value="draft" {{ old('default_order_status', $storeSettings['default_order_status'] ?? 'pending') === 'draft' ? 'selected' : '' }}>Draft (Hold Order)</option>
                                <option value="confirmed" {{ old('default_order_status', $storeSettings['default_order_status'] ?? 'pending') === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                                <option value="processing" {{ old('default_order_status', $storeSettings['default_order_status'] ?? 'pending') === 'processing' ? 'selected' : '' }}>Processing</option>
                            </select>
                            <p class="text-xs text-gray-500 mt-0.5">Default status on Create Sales Order form</p>
                        </div>
                    </div>
                    <div class="border-t border-gray-200 pt-4 mt-4">
                        <p class="text-sm font-medium text-gray-700 mb-3"><i class="fas fa-clock text-orange-500 mr-1"></i> Header clock &amp; date</p>
                        <div class="flex flex-wrap items-center gap-4 sm:gap-6 mb-4">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="header_clock_visible" value="1" {{ old('header_clock_visible', ($storeSettings['header_clock_visible'] ?? true) ? '1' : '0') == '1' ? 'checked' : '' }} class="rounded border-gray-300 text-orange-600 shadow-sm focus:ring-orange-500">
                                <span class="text-sm font-medium text-gray-700">Show clock in header</span>
                            </label>
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="header_date_visible" value="1" {{ old('header_date_visible', ($storeSettings['header_date_visible'] ?? true) ? '1' : '0') == '1' ? 'checked' : '' }} class="rounded border-gray-300 text-orange-600 shadow-sm focus:ring-orange-500">
                                <span class="text-sm font-medium text-gray-700">Show date in header</span>
                            </label>
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="sales_order_hide_serial_batch" value="1" {{ old('sales_order_hide_serial_batch', ($storeSettings['sales_order_hide_serial_batch'] ?? false) ? '1' : '0') == '1' ? 'checked' : '' }} class="rounded border-gray-300 text-orange-600 shadow-sm focus:ring-orange-500">
                                <span class="text-sm font-medium text-gray-700">
                                    Hide Serial/IMEI/Batch field everywhere (Sales Orders, POS, Purchase Orders, Opening Stock, receipts, invoices)
                                </span>
                            </label>
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="allow_sale_below_cost" value="1" {{ old('allow_sale_below_cost', ($storeSettings['allow_sale_below_cost'] ?? false) ? '1' : '0') == '1' ? 'checked' : '' }} class="rounded border-gray-300 text-orange-600 shadow-sm focus:ring-orange-500">
                                <span class="text-sm font-medium text-gray-700">
                                    Allow selling products below cost price (in Sales Orders)
                                </span>
                            </label>
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="allow_backorders" value="1" {{ old('allow_backorders', ($storeSettings['allow_backorders'] ?? false) ? '1' : '0') == '1' ? 'checked' : '' }} class="rounded border-gray-300 text-orange-600 shadow-sm focus:ring-orange-500">
                                <span class="text-sm font-medium text-gray-700">
                                    Allow backordered sales / partial delivery (when stock is insufficient)
                                </span>
                            </label>
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="enable_wholesale_pricing" value="1" {{ old('enable_wholesale_pricing', ($storeSettings['enable_wholesale_pricing'] ?? false) ? '1' : '0') == '1' ? 'checked' : '' }} class="rounded border-gray-300 text-orange-600 shadow-sm focus:ring-orange-500">
                                <span class="text-sm font-medium text-gray-700">
                                    Enable Wholesale Pricing (adds Wholesale Price to products &amp; auto-applies in Wholesale sales orders)
                                </span>
                            </label>
                            @php
                                $showProfitMarginKey = \App\Modules\Settings\Models\Setting::KEY_SALES_ORDER_SHOW_PROFIT_MARGIN;
                            @endphp
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="{{ $showProfitMarginKey }}" value="1" {{ old($showProfitMarginKey, ($storeSettings[$showProfitMarginKey] ?? false) ? '1' : '0') == '1' ? 'checked' : '' }} class="rounded border-gray-300 text-orange-600 shadow-sm focus:ring-orange-500">
                                <span class="text-sm font-medium text-gray-700">
                                    Show Profit (%) in Sales Orders (Admin &amp; Manager roles only &mdash; displays live per-item profit margin on Create/Edit Sales Order)
                                </span>
                            </label>
                        </div>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div>
                                <label for="clock_24_hour" class="block text-sm font-medium text-gray-700 mb-1">Time format</label>
                                <select name="clock_24_hour" id="clock_24_hour" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                                    <option value="1" {{ old('clock_24_hour', ($storeSettings['clock_24_hour'] ?? true) ? '1' : '0') === '1' ? 'selected' : '' }}>24-hour (e.g. 14:30:00)</option>
                                    <option value="0" {{ old('clock_24_hour', ($storeSettings['clock_24_hour'] ?? true) ? '1' : '0') === '0' ? 'selected' : '' }}>12-hour (e.g. 2:30:00 PM)</option>
                                </select>
                            </div>
                            <div>
                                <label for="date_format" class="block text-sm font-medium text-gray-700 mb-1">Date format</label>
                                <select name="date_format" id="date_format" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                                    <option value="d M Y" {{ old('date_format', $storeSettings['date_format'] ?? 'd M Y') === 'd M Y' ? 'selected' : '' }}>16 Feb 2025</option>
                                    <option value="M d Y" {{ old('date_format', $storeSettings['date_format'] ?? 'd M Y') === 'M d Y' ? 'selected' : '' }}>Feb 16, 2025</option>
                                    <option value="Y-m-d" {{ old('date_format', $storeSettings['date_format'] ?? 'd M Y') === 'Y-m-d' ? 'selected' : '' }}>2025-02-16</option>
                                </select>
                            </div>
                            <div>
                                <label for="cash_session_default_closing_time" class="block text-sm font-medium text-gray-700 mb-1">
                                    Default cash session closing time
                                </label>
                                <input type="time" name="cash_session_default_closing_time" id="cash_session_default_closing_time"
                                       value="{{ old('cash_session_default_closing_time', $storeSettings['cash_session_default_closing_time'] ?? '') }}"
                                       class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('cash_session_default_closing_time') border-red-500 @enderror">
                                <p class="mt-1 text-xs text-gray-500">
                                    Optional daily target time (e.g. 22:00) for closing cash sessions. Used to pre-fill the cash session form.
                                </p>
                                @error('cash_session_default_closing_time')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                        <div class="flex flex-wrap items-center gap-4">
                            <a href="{{ route('receipt-templates.index') }}" class="text-sm text-orange-600 hover:text-orange-800 font-medium"><i class="fas fa-receipt mr-1"></i> Receipt format &amp; templates</a>
                            @if(config('tenancy.standalone_mode', false) && config('git_deploy.enabled', false))
                                <a href="{{ route('settings.git-deploy.index') }}" class="text-sm text-indigo-600 hover:text-indigo-800 font-medium"><i class="fas fa-code-branch mr-1"></i> Live Git Deployment &amp; Updates</a>
                            @endif
                        </div>
                        <button type="submit" class="inline-flex items-center px-4 py-2 rounded-lg text-sm font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700">Save store settings</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Store logo, address, contact --}}
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden" id="store-profile">
            <div class="px-6 py-4 bg-gradient-to-r from-gray-50 to-gray-100 border-b border-gray-100">
                <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-image text-orange-500"></i>
                    Store branding &amp; contact
                </h2>
                <p class="text-sm text-gray-500 mt-1">Store logo, address, and contact info</p>
            </div>
            <div class="p-6">
                @if($errors->hasAny(['store_name', 'store_brand', 'store_address', 'store_phone', 'store_whatsapp', 'store_email', 'store_website', 'store_facebook', 'store_footer_tagline', 'store_logo', 'store_favicon', 'store_watermark']))
                    <div class="mb-4 p-3 bg-red-50 border border-red-200 rounded-lg text-red-700 text-sm">
                        <ul class="list-disc list-inside">
                            @foreach(['store_name', 'store_brand', 'store_address', 'store_phone', 'store_whatsapp', 'store_email', 'store_website', 'store_facebook', 'store_footer_tagline', 'store_logo', 'store_favicon', 'store_watermark'] as $key)
                                @if($errors->has($key))
                                    <li>{{ $errors->first($key) }}</li>
                                @endif
                            @endforeach
                        </ul>
                    </div>
                @endif
                <form action="{{ route('settings.store-profile') }}" method="POST" enctype="multipart/form-data" class="space-y-4" id="store-profile-form">
                    @csrf
                    <div class="flex flex-col sm:flex-row gap-6">
                        <div class="sm:w-48 flex-shrink-0">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Store logo</label>
                            @php
                                $tenantStorage = app(\App\Ship\Storage\Contracts\TenantStorageInterface::class);
                                $hasLogo = !empty($storeProfile['store_logo_path']) && ($tenantStorage->exists($storeProfile['store_logo_path']) || \Illuminate\Support\Facades\Storage::disk('public')->exists($storeProfile['store_logo_path']));
                                $hasFavicon = !empty($storeProfile['store_favicon_path']) && ($tenantStorage->exists($storeProfile['store_favicon_path']) || \Illuminate\Support\Facades\Storage::disk('public')->exists($storeProfile['store_favicon_path']));
                                $hasWatermark = !empty($storeProfile['store_watermark_path']) && ($tenantStorage->exists($storeProfile['store_watermark_path']) || \Illuminate\Support\Facades\Storage::disk('public')->exists($storeProfile['store_watermark_path']));
                            @endphp
                            @if($hasLogo)
                                <div class="mb-2 p-2 bg-gray-100 rounded-lg inline-block">
                                    <img src="{{ tenant_storage_url($storeProfile['store_logo_path']) }}" alt="Store logo" class="max-h-20 max-w-full object-contain" id="store-logo-preview">
                                </div>
                                <label class="inline-flex items-center gap-2 mt-1 cursor-pointer">
                                    <input type="checkbox" name="store_logo_remove" value="1" class="rounded border-gray-300 text-orange-600 shadow-sm focus:ring-orange-500">
                                    <span class="text-xs text-gray-600">Remove logo</span>
                                </label>
                            @else
                                <div class="mb-2 p-2 bg-gray-50 rounded-lg border border-dashed border-gray-300 text-center text-xs text-gray-500 min-h-[5rem] flex items-center justify-center">No logo</div>
                            @endif
                            <input type="file" name="store_logo" accept="image/jpeg,image/png,image/gif,image/webp" class="block w-full text-sm text-gray-500 file:mr-2 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100 mt-2">
                            <p class="text-xs text-gray-500 mt-1">JPEG, PNG, GIF, WebP. Max 2MB.</p>

                            <div class="mt-5 pt-4 border-t border-gray-200">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Favicon</label>
                                @if($hasFavicon)
                                    <div class="mb-2 p-2 bg-gray-100 rounded-lg inline-block">
                                        <img src="{{ tenant_storage_url($storeProfile['store_favicon_path']) }}" alt="Store favicon" class="h-8 w-8 object-contain">
                                    </div>
                                    <label class="inline-flex items-center gap-2 mt-1 cursor-pointer">
                                        <input type="checkbox" name="store_favicon_remove" value="1" class="rounded border-gray-300 text-orange-600 shadow-sm focus:ring-orange-500">
                                        <span class="text-xs text-gray-600">Remove favicon</span>
                                    </label>
                                @else
                                    <div class="mb-2 p-2 bg-gray-50 rounded-lg border border-dashed border-gray-300 text-center text-xs text-gray-500 min-h-[3rem] flex items-center justify-center">No favicon</div>
                                @endif
                                <input type="file" name="store_favicon" accept="image/png,image/x-icon,.ico" class="block w-full text-sm text-gray-500 file:mr-2 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100 mt-2">
                                <p class="text-xs text-gray-500 mt-1">PNG or ICO. Max 1MB. Recommended 32x32.</p>
                            </div>

                            <div class="mt-5 pt-4 border-t border-gray-200">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Invoice watermark logo</label>
                                @if($hasWatermark)
                                    <div class="mb-2 p-2 bg-gray-100 rounded-lg inline-block">
                                        <img src="{{ tenant_storage_url($storeProfile['store_watermark_path']) }}" alt="Invoice watermark" class="max-h-20 max-w-full object-contain" id="store-watermark-preview">
                                    </div>
                                    <label class="inline-flex items-center gap-2 mt-1 cursor-pointer">
                                        <input type="checkbox" name="store_watermark_remove" value="1" class="rounded border-gray-300 text-orange-600 shadow-sm focus:ring-orange-500">
                                        <span class="text-xs text-gray-600">Remove watermark</span>
                                    </label>
                                @else
                                    <div class="mb-2 p-2 bg-gray-50 rounded-lg border border-dashed border-gray-300 text-center text-xs text-gray-500 min-h-[3rem] flex items-center justify-center">No watermark</div>
                                @endif
                                <input type="file" name="store_watermark" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-gray-500 file:mr-2 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100 mt-2">
                                <p class="text-xs text-gray-500 mt-1">PNG, WebP, JPEG. Max 2MB. Faint watermark on A4 invoices.</p>
                            </div>
                        </div>
                        <div class="flex-1 space-y-4">
                            <div>
                                <label for="store_name" class="block text-sm font-medium text-gray-700 mb-1">Store name</label>
                                <input type="text" name="store_name" id="store_name" value="{{ old('store_name', $storeProfile['store_name'] ?? '') }}" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('store_name') border-red-500 @enderror" placeholder="Your store name">
                                @error('store_name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="store_brand" class="block text-sm font-medium text-gray-700 mb-1">Brand name <span class="text-gray-400 font-normal">(optional, A4 invoice)</span></label>
                                <input type="text" name="store_brand" id="store_brand" value="{{ old('store_brand', $storeProfile['store_brand'] ?? '') }}" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('store_brand') border-red-500 @enderror" placeholder="Shown below store name on invoice header">
                                @error('store_brand')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="store_address" class="block text-sm font-medium text-gray-700 mb-1">Address</label>
                                <textarea name="store_address" id="store_address" rows="2" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('store_address') border-red-500 @enderror" placeholder="Street, city, country">{{ old('store_address', $storeProfile['store_address'] ?? '') }}</textarea>
                                @error('store_address')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label for="store_phone" class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                                    <input type="text" name="store_phone" id="store_phone" value="{{ old('store_phone', $storeProfile['store_phone'] ?? '') }}" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('store_phone') border-red-500 @enderror" placeholder="+880 ...">
                                    @error('store_phone')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="store_email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                                    <input type="email" name="store_email" id="store_email" value="{{ old('store_email', $storeProfile['store_email'] ?? '') }}" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('store_email') border-red-500 @enderror" placeholder="store@example.com">
                                    @error('store_email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="store_website" class="block text-sm font-medium text-gray-700 mb-1">Website</label>
                                    <input type="text" name="store_website" id="store_website" value="{{ old('store_website', $storeProfile['store_website'] ?? '') }}" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('store_website') border-red-500 @enderror" placeholder="https://...">
                                    @error('store_website')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="store_whatsapp" class="block text-sm font-medium text-gray-700 mb-1">WhatsApp</label>
                                    <input type="text" name="store_whatsapp" id="store_whatsapp" value="{{ old('store_whatsapp', $storeProfile['store_whatsapp'] ?? '') }}" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('store_whatsapp') border-red-500 @enderror" placeholder="+880 ...">
                                    @error('store_whatsapp')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="store_facebook" class="block text-sm font-medium text-gray-700 mb-1">Facebook Page</label>
                                    <input type="text" name="store_facebook" id="store_facebook" value="{{ old('store_facebook', $storeProfile['store_facebook'] ?? '') }}" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('store_facebook') border-red-500 @enderror" placeholder="Page name or handle">
                                    @error('store_facebook')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                                </div>
                            </div>
                            <div>
                                <label for="store_footer_tagline" class="block text-sm font-medium text-gray-700 mb-1">Invoice / Receipt Footer Tagline</label>
                                <input type="text" name="store_footer_tagline" id="store_footer_tagline" value="{{ old('store_footer_tagline', $storeProfile['store_footer_tagline'] ?? '') }}" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('store_footer_tagline') border-red-500 @enderror" placeholder="e.g. Wholesaler and retailer of...">
                                @error('store_footer_tagline')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="flex justify-end pt-2">
                        <button type="submit" class="inline-flex items-center px-4 py-2 rounded-lg text-sm font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700">Save store profile</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Invoice color management --}}
        <div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden" id="invoice-colors">
            <div class="px-6 py-4 bg-gradient-to-r from-gray-50 to-gray-100 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                        <i class="fas fa-palette text-orange-500"></i>
                        Invoice & Receipt Color Management
                    </h2>
                    <p class="text-sm text-gray-500 mt-0.5">Customize invoice/receipt colors, header banners, table styling, and branch text colors.</p>
                </div>
            </div>
            <div class="p-6">
                <!-- Color Theme Presets -->
                <div class="mb-6 bg-slate-50 p-4 rounded-xl border border-slate-200">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">1-Click Color Presets / Themes</label>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" onclick="applyInvoiceColorPreset('#ea580c', '#ffffff', '#ea580c', '#ea580c', '#ffffff', '#fff7ed', '#ffedd5')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-gray-200 shadow-sm hover:bg-orange-50 hover:border-orange-300 transition-colors">
                            <span class="w-3.5 h-3.5 rounded-full bg-orange-600 inline-block"></span>
                            Warm Orange (Default)
                        </button>
                        <button type="button" onclick="applyInvoiceColorPreset('#4338ca', '#ffffff', '#4338ca', '#4338ca', '#ffffff', '#e0e7ff', '#c7d2fe')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-gray-200 shadow-sm hover:bg-indigo-50 hover:border-indigo-300 transition-colors">
                            <span class="w-3.5 h-3.5 rounded-full bg-indigo-700 inline-block"></span>
                            Corporate Indigo
                        </button>
                        <button type="button" onclick="applyInvoiceColorPreset('#059669', '#ffffff', '#059669', '#059669', '#ffffff', '#ecfdf5', '#d1fae5')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-gray-200 shadow-sm hover:bg-emerald-50 hover:border-emerald-300 transition-colors">
                            <span class="w-3.5 h-3.5 rounded-full bg-emerald-600 inline-block"></span>
                            Emerald Green
                        </button>
                        <button type="button" onclick="applyInvoiceColorPreset('#0f172a', '#ffffff', '#1e293b', '#0f172a', '#ffffff', '#f1f5f9', '#e2e8f0')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-gray-200 shadow-sm hover:bg-slate-50 hover:border-slate-300 transition-colors">
                            <span class="w-3.5 h-3.5 rounded-full bg-slate-900 inline-block"></span>
                            Modern Dark Slate
                        </button>
                        <button type="button" onclick="applyInvoiceColorPreset('#dc2626', '#ffffff', '#dc2626', '#dc2626', '#ffffff', '#fef2f2', '#fee2e2')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-gray-200 shadow-sm hover:bg-red-50 hover:border-red-300 transition-colors">
                            <span class="w-3.5 h-3.5 rounded-full bg-red-600 inline-block"></span>
                            Crimson Red
                        </button>
                    </div>
                </div>

                <form action="{{ route('settings.invoice-colors') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="flex items-end gap-3">
                            <div class="flex-1">
                                <label for="invoice_header_bg" class="block text-sm font-medium text-gray-700 mb-1">Header background</label>
                                <input type="text" name="invoice_header_bg" id="invoice_header_bg"
                                       value="{{ old('invoice_header_bg', $invoiceColors['invoice_header_bg'] ?? '#ea580c') }}"
                                       oninput="syncInvoiceColorFromText('invoice_header_bg', 'picker_invoice_header_bg')"
                                       class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('invoice_header_bg') border-red-500 @enderror"
                                       placeholder="#ea580c">
                                @error('invoice_header_bg')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <input type="color" id="picker_invoice_header_bg" value="{{ old('invoice_header_bg', $invoiceColors['invoice_header_bg'] ?? '#ea580c') }}"
                                   oninput="syncInvoiceColorFromPicker('invoice_header_bg', this.value)"
                                   class="h-10 w-12 rounded border border-gray-300 cursor-pointer">
                        </div>

                        <div class="flex items-end gap-3">
                            <div class="flex-1">
                                <label for="invoice_header_text_color" class="block text-sm font-medium text-gray-700 mb-1">Header text color</label>
                                <input type="text" name="invoice_header_text_color" id="invoice_header_text_color"
                                       value="{{ old('invoice_header_text_color', $invoiceColors['invoice_header_text_color'] ?? '#ffffff') }}"
                                       oninput="syncInvoiceColorFromText('invoice_header_text_color', 'picker_invoice_header_text_color')"
                                       class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('invoice_header_text_color') border-red-500 @enderror"
                                       placeholder="#ffffff">
                                @error('invoice_header_text_color')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <input type="color" id="picker_invoice_header_text_color" value="{{ old('invoice_header_text_color', $invoiceColors['invoice_header_text_color'] ?? '#ffffff') }}"
                                   oninput="syncInvoiceColorFromPicker('invoice_header_text_color', this.value)"
                                   class="h-10 w-12 rounded border border-gray-300 cursor-pointer">
                        </div>

                        <div class="flex items-end gap-3">
                            <div class="flex-1">
                                <label for="invoice_table_header_bg" class="block text-sm font-medium text-gray-700 mb-1">Table header background</label>
                                <input type="text" name="invoice_table_header_bg" id="invoice_table_header_bg"
                                       value="{{ old('invoice_table_header_bg', $invoiceColors['invoice_table_header_bg'] ?? '#ea580c') }}"
                                       oninput="syncInvoiceColorFromText('invoice_table_header_bg', 'picker_invoice_table_header_bg')"
                                       class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('invoice_table_header_bg') border-red-500 @enderror"
                                       placeholder="#ea580c">
                                @error('invoice_table_header_bg')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <input type="color" id="picker_invoice_table_header_bg" value="{{ old('invoice_table_header_bg', $invoiceColors['invoice_table_header_bg'] ?? '#ea580c') }}"
                                   oninput="syncInvoiceColorFromPicker('invoice_table_header_bg', this.value)"
                                   class="h-10 w-12 rounded border border-gray-300 cursor-pointer">
                        </div>

                        <div class="flex items-end gap-3">
                            <div class="flex-1">
                                <label for="invoice_accent_color" class="block text-sm font-medium text-gray-700 mb-1">Accent color</label>
                                <input type="text" name="invoice_accent_color" id="invoice_accent_color"
                                       value="{{ old('invoice_accent_color', $invoiceColors['invoice_accent_color'] ?? '#ea580c') }}"
                                       oninput="syncInvoiceColorFromText('invoice_accent_color', 'picker_invoice_accent_color')"
                                       class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('invoice_accent_color') border-red-500 @enderror"
                                       placeholder="#ea580c">
                                @error('invoice_accent_color')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <input type="color" id="picker_invoice_accent_color" value="{{ old('invoice_accent_color', $invoiceColors['invoice_accent_color'] ?? '#ea580c') }}"
                                   oninput="syncInvoiceColorFromPicker('invoice_accent_color', this.value)"
                                   class="h-10 w-12 rounded border border-gray-300 cursor-pointer">
                        </div>

                        <div class="sm:col-span-2 border-t border-gray-100 pt-4 mt-1">
                            <p class="text-sm font-medium text-gray-800 mb-1">Invoice Typography & Branding Texts</p>
                            <p class="text-xs text-gray-500 mb-3">Colors for store/brand name, head office &amp; contact lines, and branch office block on A4 invoices and sales receipt PDFs.</p>
                        </div>

                        <div class="flex items-end gap-3">
                            <div class="flex-1">
                                <label for="invoice_copy_brand_name_color" class="block text-sm font-medium text-gray-700 mb-1">Brand / store name</label>
                                <input type="text" name="invoice_copy_brand_name_color" id="invoice_copy_brand_name_color"
                                       value="{{ old('invoice_copy_brand_name_color', $invoiceColors['invoice_copy_brand_name_color'] ?? '#ffffff') }}"
                                       oninput="syncInvoiceColorFromText('invoice_copy_brand_name_color', 'picker_invoice_copy_brand_name_color')"
                                       class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('invoice_copy_brand_name_color') border-red-500 @enderror"
                                       placeholder="#ffffff">
                                @error('invoice_copy_brand_name_color')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <input type="color" id="picker_invoice_copy_brand_name_color" value="{{ old('invoice_copy_brand_name_color', $invoiceColors['invoice_copy_brand_name_color'] ?? '#ffffff') }}"
                                   oninput="syncInvoiceColorFromPicker('invoice_copy_brand_name_color', this.value)"
                                   class="h-10 w-12 rounded border border-gray-300 cursor-pointer">
                        </div>

                        <div class="flex items-end gap-3">
                            <div class="flex-1">
                                <label for="invoice_copy_address_color" class="block text-sm font-medium text-gray-700 mb-1">Head office &amp; address</label>
                                <input type="text" name="invoice_copy_address_color" id="invoice_copy_address_color"
                                       value="{{ old('invoice_copy_address_color', $invoiceColors['invoice_copy_address_color'] ?? '#fff7ed') }}"
                                       oninput="syncInvoiceColorFromText('invoice_copy_address_color', 'picker_invoice_copy_address_color')"
                                       class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('invoice_copy_address_color') border-red-500 @enderror"
                                       placeholder="#fff7ed">
                                @error('invoice_copy_address_color')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <input type="color" id="picker_invoice_copy_address_color" value="{{ old('invoice_copy_address_color', $invoiceColors['invoice_copy_address_color'] ?? '#fff7ed') }}"
                                   oninput="syncInvoiceColorFromPicker('invoice_copy_address_color', this.value)"
                                   class="h-10 w-12 rounded border border-gray-300 cursor-pointer">
                        </div>

                        <div class="flex items-end gap-3">
                            <div class="flex-1">
                                <label for="invoice_copy_branch_color" class="block text-sm font-medium text-gray-700 mb-1">Branch office</label>
                                <input type="text" name="invoice_copy_branch_color" id="invoice_copy_branch_color"
                                       value="{{ old('invoice_copy_branch_color', $invoiceColors['invoice_copy_branch_color'] ?? '#ffedd5') }}"
                                       oninput="syncInvoiceColorFromText('invoice_copy_branch_color', 'picker_invoice_copy_branch_color')"
                                       class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm @error('invoice_copy_branch_color') border-red-500 @enderror"
                                       placeholder="#ffedd5">
                                @error('invoice_copy_branch_color')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <input type="color" id="picker_invoice_copy_branch_color" value="{{ old('invoice_copy_branch_color', $invoiceColors['invoice_copy_branch_color'] ?? '#ffedd5') }}"
                                   oninput="syncInvoiceColorFromPicker('invoice_copy_branch_color', this.value)"
                                   class="h-10 w-12 rounded border border-gray-300 cursor-pointer">
                        </div>
                        <div class="sm:col-span-2 border-t border-gray-100 pt-4 mt-2">
                            <div class="flex items-center justify-between p-4 bg-orange-50/60 rounded-xl border border-orange-200/80">
                                <div>
                                    <label for="invoice_show_branch_office" class="text-sm font-bold text-gray-900 cursor-pointer flex items-center gap-2">
                                        <i class="fas fa-warehouse text-orange-600"></i>
                                        Show Branch Office in Invoices & Receipts
                                    </label>
                                    <p class="text-xs text-gray-500 mt-0.5">When enabled, the branch/warehouse name and address are displayed on A4 invoices and sales receipts.</p>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="invoice_show_branch_office" id="invoice_show_branch_office" value="1"
                                           {{ old('invoice_show_branch_office', $invoiceColors['invoice_show_branch_office'] ?? true) ? 'checked' : '' }}
                                           onchange="updateLiveInvoiceColorPreview()"
                                           class="sr-only peer">
                                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-orange-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-orange-600"></div>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Live Color Preview Card -->
                    <div id="invoice_live_preview_box" class="mt-5 p-5 rounded-xl border border-gray-200 shadow-inner transition-colors duration-200" style="background: {{ $invoiceColors['invoice_header_bg'] ?? '#ea580c' }};">
                        <div class="flex justify-between items-center border-b border-white/20 pb-2 mb-3">
                            <div id="preview_header_title" class="text-xs font-bold uppercase tracking-wider" style="color: {{ $invoiceColors['invoice_header_text_color'] ?? '#ffffff' }};">
                                Live Invoice Header Preview
                            </div>
                            <div id="preview_invoice_tag" class="text-xs font-mono font-bold" style="color: {{ $invoiceColors['invoice_header_text_color'] ?? '#ffffff' }};">
                                INVOICE #RTL-SAMPLE-001
                            </div>
                        </div>
                        <div class="space-y-1.5 text-left">
                            <div id="preview_store_name" class="text-lg font-extrabold" style="color: {{ $invoiceColors['invoice_copy_brand_name_color'] ?? '#ffffff' }};">
                                {{ !empty($storeProfile['store_name']) ? $storeProfile['store_name'] : 'Your Store Name' }}
                            </div>
                            <div id="preview_head_office" class="text-xs leading-relaxed" style="color: {{ $invoiceColors['invoice_copy_address_color'] ?? '#fff7ed' }};">
                                <span class="font-bold">Head Office:</span> {{ !empty($storeProfile['store_address']) ? $storeProfile['store_address'] : 'House 12, Road 4, Sector 3, Uttara, Dhaka' }} · Tel: {{ !empty($storeProfile['store_phone']) ? $storeProfile['store_phone'] : '+880 1972-101994' }}
                            </div>
                            <div id="preview_branch_office" class="text-xs leading-relaxed" style="color: {{ $invoiceColors['invoice_copy_branch_color'] ?? '#ffedd5' }};">
                                <span class="font-bold">Branch Office:</span> Main Warehouse (Uttara Branch)
                            </div>
                        </div>
                        <div id="preview_accent_bar" class="mt-3 h-1 rounded w-full" style="background: {{ $invoiceColors['invoice_accent_color'] ?? '#ea580c' }}; filter: brightness(1.2);"></div>
                    </div>

                    <div class="flex justify-end pt-2">
                        <div class="flex items-center gap-3">
                            <button type="submit" name="reset_invoice_colors" value="1"
                                    class="inline-flex items-center px-4 py-2 rounded-lg text-sm font-medium text-gray-800 bg-gray-100 hover:bg-gray-200 border border-gray-200 transition-colors">
                                Reset to default
                            </button>
                            <button type="submit" class="inline-flex items-center px-5 py-2 rounded-lg text-sm font-medium text-white bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 shadow transition-all">
                                <i class="fas fa-save mr-2"></i> Save invoice colors
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <script>
            function syncInvoiceColorFromPicker(inputId, colorHex) {
                const textInput = document.getElementById(inputId);
                if (textInput) {
                    textInput.value = colorHex;
                }
                updateLiveInvoiceColorPreview();
            }

            function syncInvoiceColorFromText(inputId, pickerId) {
                const textInput = document.getElementById(inputId);
                const picker = document.getElementById(pickerId);
                if (textInput && picker && /^#([0-9a-fA-F]{6})$/.test(textInput.value)) {
                    picker.value = textInput.value;
                }
                updateLiveInvoiceColorPreview();
            }

            function applyInvoiceColorPreset(headerBg, headerText, tableHeaderBg, accent, brandColor, headOfficeColor, branchColor) {
                const setVal = (id, pickerId, val) => {
                    const el = document.getElementById(id);
                    const pel = document.getElementById(pickerId);
                    if (el) el.value = val;
                    if (pel) pel.value = val;
                };

                setVal('invoice_header_bg', 'picker_invoice_header_bg', headerBg);
                setVal('invoice_header_text_color', 'picker_invoice_header_text_color', headerText);
                setVal('invoice_table_header_bg', 'picker_invoice_table_header_bg', tableHeaderBg);
                setVal('invoice_accent_color', 'picker_invoice_accent_color', accent);
                setVal('invoice_copy_brand_name_color', 'picker_invoice_copy_brand_name_color', brandColor);
                setVal('invoice_copy_address_color', 'picker_invoice_copy_address_color', headOfficeColor);
                setVal('invoice_copy_branch_color', 'picker_invoice_copy_branch_color', branchColor);

                updateLiveInvoiceColorPreview();
            }

            function updateLiveInvoiceColorPreview() {
                const headerBg = document.getElementById('invoice_header_bg')?.value || '#ea580c';
                const headerText = document.getElementById('invoice_header_text_color')?.value || '#ffffff';
                const accent = document.getElementById('invoice_accent_color')?.value || '#ea580c';
                const brandColor = document.getElementById('invoice_copy_brand_name_color')?.value || '#ffffff';
                const headOfficeColor = document.getElementById('invoice_copy_address_color')?.value || '#fff7ed';
                const branchColor = document.getElementById('invoice_copy_branch_color')?.value || '#ffedd5';
                const showBranch = document.getElementById('invoice_show_branch_office')?.checked ?? true;

                const box = document.getElementById('invoice_live_preview_box');
                const title = document.getElementById('preview_header_title');
                const tag = document.getElementById('preview_invoice_tag');
                const brand = document.getElementById('preview_store_name');
                const headOffice = document.getElementById('preview_head_office');
                const branch = document.getElementById('preview_branch_office');
                const bar = document.getElementById('preview_accent_bar');

                if (box) box.style.background = headerBg;
                if (title) title.style.color = headerText;
                if (tag) tag.style.color = headerText;
                if (brand) brand.style.color = brandColor;
                if (headOffice) headOffice.style.color = headOfficeColor;
                if (branch) {
                    branch.style.color = branchColor;
                    branch.style.display = showBranch ? 'block' : 'none';
                }
                if (bar) bar.style.background = accent;
            }
        </script>
            </div>
        </div>

        {{-- SaaS Subscription & Plan Management --}}
        <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-orange-100 text-orange-600 rounded-xl flex items-center justify-center mr-4">
                        <i class="fas fa-crown text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">Subscription &amp; Plan Management</h2>
                        <p class="text-sm text-gray-500">View active package, live resource meters, renewals, and upgrade plans</p>
                    </div>
                </div>
                <a href="{{ route('settings.subscription.index') }}" class="inline-flex items-center px-4 py-2 rounded-lg text-sm font-medium text-orange-600 border border-orange-300 hover:bg-orange-50 transition-colors">
                    <i class="fas fa-arrow-up-right-from-square mr-2"></i> Manage Plan
                </a>
            </div>
            <p class="text-sm text-gray-500">Monitor store limits (Users, Products, Warehouses, Orders) and renew or upgrade subscription packages.</p>
        </div>

        {{-- SMS Wallet & Platform Managed SMS --}}
        <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-emerald-100 text-emerald-600 rounded-xl flex items-center justify-center mr-4">
                        <i class="fas fa-wallet text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">SMS Wallet &amp; Recharge</h2>
                        <p class="text-sm text-gray-500">Top-up SMS credits, monitor balance, and view dispatch history</p>
                    </div>
                </div>
                <a href="{{ route('settings.sms-wallet.index') }}" class="inline-flex items-center px-4 py-2 rounded-lg text-sm font-medium text-emerald-700 border border-emerald-300 hover:bg-emerald-50 transition-colors">
                    <i class="fas fa-bolt mr-2"></i> SMS Wallet
                </a>
            </div>
            <p class="text-sm text-gray-500">Recharge SMS bundles instantly via bKash, PipraPay, or UddoktaPay for sending OTP, receipts, and due balance alerts.</p>
        </div>

        {{-- Image & AI Studio Wallet --}}
        <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-violet-100 text-violet-700 rounded-xl flex items-center justify-center mr-4">
                        <i class="fas fa-wand-magic-sparkles text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">Image &amp; AI Studio Wallet</h2>
                        <p class="text-sm text-gray-500">Manage image optimization credits, AI background removal quota, and recharge packages</p>
                    </div>
                </div>
                <a href="{{ route('settings.image-wallet.index') }}" class="inline-flex items-center px-4 py-2 rounded-lg text-sm font-medium text-violet-700 border border-violet-300 hover:bg-violet-50 transition-colors">
                    <i class="fas fa-wand-magic-sparkles mr-2"></i> Image Wallet
                </a>
            </div>
            <p class="text-sm text-gray-500">Automate WebP conversion, preserve product aspect ratios, and remove photo backgrounds with JoypurHost Cloud AI (U2-Net).</p>
        </div>

        {{-- Email & SMS Configuration --}}
        <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-gradient-to-r from-blue-500 to-indigo-600 rounded-xl flex items-center justify-center mr-4">
                        <i class="fas fa-envelope-open-text text-white"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">Email & SMS configuration</h2>
                        <p class="text-sm text-gray-500">Configure SMTP and Twilio for notifications</p>
                    </div>
                </div>
                <a href="{{ route('settings.notifications') }}" class="inline-flex items-center px-4 py-2 rounded-lg text-sm font-medium text-orange-600 border border-orange-300 hover:bg-orange-50 transition-colors">
                    <i class="fas fa-cog mr-2"></i> Configure
                </a>
            </div>
            <p class="text-sm text-gray-500">Set up SMTP for transactional emails and Twilio for SMS alerts. Used for login notifications, receipts, and reminders.</p>
        </div>

        {{-- Local Payment Gateways (bKash, Nagad, Rocket, SSLCommerz) --}}
        <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-gradient-to-r from-indigo-500 to-indigo-600 rounded-xl flex items-center justify-center mr-4 text-white shadow-sm">
                        <i class="fas fa-credit-card text-lg"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">Local Payment Gateways</h2>
                        <p class="text-sm text-gray-500">Configure bKash, Nagad, Rocket, and SSLCommerz merchant credentials</p>
                    </div>
                </div>
                <a href="{{ route('payment-gateways.index') }}" class="inline-flex items-center px-4 py-2 rounded-lg text-sm font-medium text-indigo-700 bg-indigo-50 border border-indigo-200 hover:bg-indigo-100 transition-colors">
                    <i class="fas fa-cog mr-2"></i> Configure Gateways
                </a>
            </div>
            <p class="text-sm text-gray-500">Configure credentials, transaction commission rates, fixed fees, and toggle active status for local Bangladesh payment gateways (bKash, Nagad, Rocket, SSLCommerz) in Sandbox or Production mode.</p>
        </div>

        {{-- Quick links --}}
        <div class="bg-white rounded-xl shadow-lg p-6 border border-gray-100">
            <div class="flex items-center mb-6">
                <div class="w-10 h-10 bg-gradient-to-r from-green-500 to-green-600 rounded-xl flex items-center justify-center mr-4">
                    <i class="fas fa-link text-white"></i>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Quick links</h2>
                    <p class="text-sm text-gray-500">Other settings pages</p>
                </div>
            </div>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <a href="{{ route('settings.subscription.index') }}" class="flex items-center p-4 bg-gray-50 rounded-xl hover:bg-orange-50 transition-colors">
                    <i class="fas fa-crown text-amber-500 mr-3 text-lg"></i>
                    <div>
                        <h3 class="text-sm font-medium text-gray-900">Subscription &amp; Plans</h3>
                        <p class="text-xs text-gray-500">Manage plan, limits, and billing receipts</p>
                    </div>
                    <i class="fas fa-chevron-right text-gray-400 ml-auto"></i>
                </a>
                <a href="{{ route('settings.sms-wallet.index') }}" class="flex items-center p-4 bg-gray-50 rounded-xl hover:bg-orange-50 transition-colors">
                    <i class="fas fa-wallet text-emerald-500 mr-3 text-lg"></i>
                    <div>
                        <h3 class="text-sm font-medium text-gray-900">SMS Wallet &amp; Recharge</h3>
                        <p class="text-xs text-gray-500">Top-up SMS credits and view balance</p>
                    </div>
                    <i class="fas fa-chevron-right text-gray-400 ml-auto"></i>
                </a>
                <a href="{{ route('settings.image-wallet.index') }}" class="flex items-center p-4 bg-gray-50 rounded-xl hover:bg-violet-50 transition-colors">
                    <i class="fas fa-wand-magic-sparkles text-violet-600 mr-3 text-lg"></i>
                    <div>
                        <h3 class="text-sm font-medium text-gray-900">Image &amp; AI Studio Wallet</h3>
                        <p class="text-xs text-gray-500">Image optimization credits &amp; AI removal</p>
                    </div>
                    <i class="fas fa-chevron-right text-gray-400 ml-auto"></i>
                </a>
                <a href="{{ route('settings.manager-pin') }}" class="flex items-center p-4 bg-gray-50 rounded-xl hover:bg-orange-50 transition-colors">
                    <i class="fas fa-key text-orange-500 mr-3 text-lg"></i>
                    <div>
                        <h3 class="text-sm font-medium text-gray-900">Manager PIN</h3>
                        <p class="text-xs text-gray-500">Configure manager PIN settings</p>
                    </div>
                    <i class="fas fa-chevron-right text-gray-400 ml-auto"></i>
                </a>
                <a href="{{ route('audit-logs.index') }}" class="flex items-center p-4 bg-gray-50 rounded-xl hover:bg-orange-50 transition-colors">
                    <i class="fas fa-history text-orange-500 mr-3 text-lg"></i>
                    <div>
                        <h3 class="text-sm font-medium text-gray-900">Audit logs</h3>
                        <p class="text-xs text-gray-500">View system activity logs</p>
                    </div>
                    <i class="fas fa-chevron-right text-gray-400 ml-auto"></i>
                </a>
                <a href="{{ route('settings.system-status') }}" class="flex items-center p-4 bg-gray-50 rounded-xl hover:bg-orange-50 transition-colors">
                    <i class="fas fa-server text-orange-500 mr-3 text-lg"></i>
                    <div>
                        <h3 class="text-sm font-medium text-gray-900">System status</h3>
                        <p class="text-xs text-gray-500">Uptime, maintenance, and service health</p>
                    </div>
                    <i class="fas fa-chevron-right text-gray-400 ml-auto"></i>
                </a>
                <a href="{{ route('settings.read-only-compliance') }}" class="flex items-center p-4 bg-gray-50 rounded-xl hover:bg-orange-50 transition-colors">
                    <i class="fas fa-lock text-orange-500 mr-3 text-lg"></i>
                    <div>
                        <h3 class="text-sm font-medium text-gray-900">Read-only compliance mode</h3>
                        <p class="text-xs text-gray-500">Block modifications during audits</p>
                    </div>
                    <i class="fas fa-chevron-right text-gray-400 ml-auto"></i>
                </a>
                <a href="{{ route('settings.two-factor') }}" class="flex items-center p-4 bg-gray-50 rounded-xl hover:bg-orange-50 transition-colors">
                    <i class="fas fa-shield-alt text-orange-500 mr-3 text-lg"></i>
                    <div>
                        <h3 class="text-sm font-medium text-gray-900">Two-factor authentication (2FA)</h3>
                        <p class="text-xs text-gray-500">Add an extra layer of security</p>
                    </div>
                    <i class="fas fa-chevron-right text-gray-400 ml-auto"></i>
                </a>
                <a href="{{ route('settings.login-security') }}" class="flex items-center p-4 bg-gray-50 rounded-xl hover:bg-orange-50 transition-colors">
                    <i class="fas fa-sign-in-alt text-orange-500 mr-3 text-lg"></i>
                    <div>
                        <h3 class="text-sm font-medium text-gray-900">Login notifications & failed attempt logs</h3>
                        <p class="text-xs text-gray-500">Monitor logins and receive email alerts</p>
                    </div>
                    <i class="fas fa-chevron-right text-gray-400 ml-auto"></i>
                </a>
                <a href="{{ route('settings.notifications') }}" class="flex items-center p-4 bg-gray-50 rounded-xl hover:bg-orange-50 transition-colors">
                    <i class="fas fa-envelope-open-text text-orange-500 mr-3 text-lg"></i>
                    <div>
                        <h3 class="text-sm font-medium text-gray-900">Email & SMS configuration</h3>
                        <p class="text-xs text-gray-500">Configure SMTP and Twilio for notifications</p>
                    </div>
                    <i class="fas fa-chevron-right text-gray-400 ml-auto"></i>
                </a>
                <a href="{{ route('settings.webhooks-api-keys') }}" class="flex items-center p-4 bg-gray-50 rounded-xl hover:bg-orange-50 transition-colors">
                    <i class="fas fa-plug text-orange-500 mr-3 text-lg"></i>
                    <div>
                        <h3 class="text-sm font-medium text-gray-900">Webhooks & API keys</h3>
                        <p class="text-xs text-gray-500">Manage API keys and webhook endpoints</p>
                    </div>
                    <i class="fas fa-chevron-right text-gray-400 ml-auto"></i>
                </a>
                <a href="{{ route('settings.woocommerce') }}" class="flex items-center p-4 bg-gray-50 rounded-xl hover:bg-orange-50 transition-colors">
                    <i class="fab fa-wordpress-simple text-indigo-500 mr-3 text-lg"></i>
                    <div>
                        <h3 class="text-sm font-medium text-gray-900">E-commerce integration (WooCommerce)</h3>
                        <p class="text-xs text-gray-500">Connect WooCommerce and run sync checks</p>
                    </div>
                    <i class="fas fa-chevron-right text-gray-400 ml-auto"></i>
                </a>
                <a href="{{ route('payment-gateways.index') }}" class="flex items-center p-4 bg-gray-50 rounded-xl hover:bg-orange-50 transition-colors">
                    <i class="fas fa-credit-card text-indigo-600 mr-3 text-lg"></i>
                    <div>
                        <h3 class="text-sm font-medium text-gray-900">Local Payment Gateways</h3>
                        <p class="text-xs text-gray-500">bKash, Nagad, Rocket &amp; SSLCommerz</p>
                    </div>
                    <i class="fas fa-chevron-right text-gray-400 ml-auto"></i>
                </a>
                <a href="{{ route('settings.backup-restore') }}" class="flex items-center p-4 bg-gray-50 rounded-xl hover:bg-orange-50 transition-colors">
                    <i class="fas fa-database text-indigo-500 mr-3 text-lg"></i>
                    <div>
                        <h3 class="text-sm font-medium text-gray-900">Data backup & restore</h3>
                        <p class="text-xs text-gray-500">Export or restore store data</p>
                    </div>
                    <i class="fas fa-chevron-right text-gray-400 ml-auto"></i>
                </a>
                @if(tenant() && tenant()->hasModule('accounting'))
                <a href="{{ route('settings.accounting-sync') }}" class="flex items-center p-4 bg-gray-50 rounded-xl hover:bg-orange-50 transition-colors">
                    <i class="fas fa-sync-alt text-green-500 mr-3 text-lg"></i>
                    <div>
                        <h3 class="text-sm font-medium text-gray-900">Accounting sync (QuickBooks, Xero)</h3>
                        <p class="text-xs text-gray-500">Connect QuickBooks or Xero to sync transactions</p>
                    </div>
                    <i class="fas fa-chevron-right text-gray-400 ml-auto"></i>
                </a>
                @endif
            </div>
        </div>

        <div class="flex justify-end">
            <a href="{{ route('dashboard') }}" class="inline-flex items-center px-6 py-3 bg-white border border-gray-300 rounded-xl text-sm font-medium text-gray-700 hover:bg-gray-50 shadow-sm transition-colors">
                <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
            </a>
        </div>
    </div>
</div>
@endsection
