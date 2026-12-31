@extends('layouts.super-admin')

@section('title', 'System Branding')
@section('subtitle', 'Brand identity, maintenance mode settings, support details, and Super Admin account management')

@section('content')
<div class="space-y-6" x-data="brandingPage()">

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="flex items-center gap-3 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium shadow-sm" x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)" x-transition>
            <i class="fas fa-circle-check text-emerald-600"></i>
            <span>{{ session('success') }}</span>
            <button @click="show = false" class="ml-auto text-emerald-400 hover:text-emerald-600"><i class="fas fa-times"></i></button>
        </div>
    @endif
    @if(session('error'))
        <div class="flex items-center gap-3 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium shadow-sm" x-data="{ show: true }" x-show="show" x-transition>
            <i class="fas fa-circle-exclamation text-red-600"></i>
            <span>{{ session('error') }}</span>
            <button @click="show = false" class="ml-auto text-red-400 hover:text-red-600"><i class="fas fa-times"></i></button>
        </div>
    @endif
    @if($errors->any())
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm shadow-sm">
            <div class="flex items-center gap-2 font-semibold mb-2"><i class="fas fa-triangle-exclamation text-red-600"></i> Validation Errors</div>
            <ul class="list-disc list-inside space-y-1 text-xs">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Header --}}
    <div class="bg-gradient-to-r from-fuchsia-600 via-pink-600 to-rose-500 rounded-2xl shadow-lg p-6 text-white">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold flex items-center gap-2.5">
                    <i class="fas fa-palette"></i> System Branding & Account
                </h1>
                <p class="text-pink-100 text-sm mt-1">Manage brand identity, maintenance page settings, support contacts, and Super Admin credentials.</p>
            </div>
            <a href="{{ route('super-admin.settings') }}" class="inline-flex items-center px-4 py-2 rounded-xl bg-white/15 backdrop-blur-sm text-white font-semibold hover:bg-white/25 border border-white/20 transition">
                <i class="fas fa-arrow-left mr-2"></i>Back to Settings
            </a>
        </div>
    </div>

    {{-- Tab Navigation --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm">
        <div class="border-b border-slate-200 px-5">
            <nav class="flex flex-wrap gap-1 -mb-px">
                <button @click="activeTab = 'brand'" :class="activeTab === 'brand' ? 'border-pink-500 text-pink-700 bg-pink-50/50' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'"
                        class="px-4 py-3 text-xs font-bold border-b-2 transition whitespace-nowrap rounded-t-lg">
                    <i class="fas fa-brush mr-1.5"></i>Brand Identity
                </button>
                <button @click="activeTab = 'maintenance'" :class="activeTab === 'maintenance' ? 'border-amber-500 text-amber-700 bg-amber-50/50' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'"
                        class="px-4 py-3 text-xs font-bold border-b-2 transition whitespace-nowrap rounded-t-lg">
                    <i class="fas fa-shield-halved mr-1.5"></i>Maintenance & Security
                </button>
                <button @click="activeTab = 'account'" :class="activeTab === 'account' ? 'border-cyan-500 text-cyan-700 bg-cyan-50/50' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300'"
                        class="px-4 py-3 text-xs font-bold border-b-2 transition whitespace-nowrap rounded-t-lg">
                    <i class="fas fa-user-shield mr-1.5"></i>Super Admin Account
                </button>
            </nav>
        </div>

        <div class="p-5">

            {{-- TAB 1: Brand Identity --}}
            <div x-show="activeTab === 'brand'" x-cloak>
                <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                    <div class="xl:col-span-2">
                        <form method="POST" action="{{ route('super-admin.settings.system-branding.update') }}" enctype="multipart/form-data" class="space-y-5">
                            @csrf

                            <div class="flex items-center space-x-3 mb-4">
                                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-pink-500 to-fuchsia-500 flex items-center justify-center text-white shadow-sm">
                                    <i class="fas fa-brush text-base"></i>
                                </div>
                                <div>
                                    <h3 class="text-base font-bold text-slate-900">Brand Identity & Assets</h3>
                                    <p class="text-xs text-slate-500">Brand name, tagline, colors, logo, and favicon.</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Brand / Application Name <span class="text-red-500">*</span></label>
                                    <input type="text" name="app_name" value="{{ old('app_name', $branding['app_name']) }}" required maxlength="100"
                                           class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-pink-500 focus:ring-pink-500"
                                           placeholder="Your brand/app name" x-model="brandName">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Brand Tagline</label>
                                    <input type="text" name="brand_tagline" value="{{ old('brand_tagline', $branding['brand_tagline']) }}" maxlength="160"
                                           class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-pink-500 focus:ring-pink-500"
                                           placeholder="Short tagline describing your platform" x-model="tagline">
                                </div>
                            </div>

                            {{-- Brand Colors --}}
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Primary Brand Color</label>
                                    <div class="flex items-center gap-2">
                                        <input type="color" name="primary_color" value="{{ old('primary_color', $branding['primary_color'] ?? '#ec4899') }}"
                                               class="w-10 h-10 rounded-lg border-slate-300 cursor-pointer p-0.5" x-model="primaryColor">
                                        <input type="text" :value="primaryColor" @input="primaryColor = $event.target.value"
                                               class="flex-1 rounded-xl border-slate-300 text-sm font-mono shadow-sm focus:border-pink-500 focus:ring-pink-500"
                                               placeholder="#ec4899" maxlength="7" readonly>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Secondary Brand Color</label>
                                    <div class="flex items-center gap-2">
                                        <input type="color" name="secondary_color" value="{{ old('secondary_color', $branding['secondary_color'] ?? '#8b5cf6') }}"
                                               class="w-10 h-10 rounded-lg border-slate-300 cursor-pointer p-0.5" x-model="secondaryColor">
                                        <input type="text" :value="secondaryColor" @input="secondaryColor = $event.target.value"
                                               class="flex-1 rounded-xl border-slate-300 text-sm font-mono shadow-sm focus:border-pink-500 focus:ring-pink-500"
                                               placeholder="#8b5cf6" maxlength="7" readonly>
                                    </div>
                                </div>
                            </div>

                            {{-- Logo Upload --}}
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Platform Logo</label>
                                    <div class="border-2 border-dashed border-slate-300 rounded-xl p-4 text-center hover:border-pink-400 transition cursor-pointer relative"
                                         @click="$refs.logoInput.click()"
                                         @dragover.prevent="dragOverLogo = true"
                                         @dragleave.prevent="dragOverLogo = false"
                                         @drop.prevent="handleLogoDrop($event)"
                                         :class="dragOverLogo ? 'border-pink-500 bg-pink-50' : ''">
                                        <input type="file" name="logo" accept=".png,.jpg,.jpeg,.webp,.svg" class="hidden" x-ref="logoInput"
                                               @change="previewLogo($event)">
                                        <template x-if="logoPreview">
                                            <img :src="logoPreview" alt="Logo Preview" class="max-h-16 mx-auto mb-2 object-contain">
                                        </template>
                                        <template x-if="!logoPreview">
                                            <div class="py-2">
                                                <i class="fas fa-cloud-arrow-up text-2xl text-slate-400 mb-2"></i>
                                                <p class="text-xs text-slate-500">Click or drag & drop logo file</p>
                                            </div>
                                        </template>
                                        <p class="text-[11px] text-slate-400 mt-1">JPG, PNG, WEBP, SVG — Max 2MB</p>
                                    </div>
                                    @if($logoExists)
                                        <div class="mt-2 flex items-center gap-2 text-xs text-emerald-700 bg-emerald-50 rounded-lg px-3 py-1.5">
                                            <i class="fas fa-circle-check"></i>
                                            <span>Current: <code class="text-emerald-800">{{ basename($branding['logo_path']) }}</code></span>
                                        </div>
                                    @endif
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Favicon</label>
                                    <div class="border-2 border-dashed border-slate-300 rounded-xl p-4 text-center hover:border-pink-400 transition cursor-pointer relative"
                                         @click="$refs.faviconInput.click()"
                                         @dragover.prevent="dragOverFavicon = true"
                                         @dragleave.prevent="dragOverFavicon = false"
                                         @drop.prevent="handleFaviconDrop($event)"
                                         :class="dragOverFavicon ? 'border-pink-500 bg-pink-50' : ''">
                                        <input type="file" name="favicon" accept=".ico,.png,.svg" class="hidden" x-ref="faviconInput"
                                               @change="previewFavicon($event)">
                                        <template x-if="faviconPreview">
                                            <img :src="faviconPreview" alt="Favicon Preview" class="max-h-12 mx-auto mb-2 object-contain">
                                        </template>
                                        <template x-if="!faviconPreview">
                                            <div class="py-2">
                                                <i class="fas fa-icons text-2xl text-slate-400 mb-2"></i>
                                                <p class="text-xs text-slate-500">Click or drag & drop favicon file</p>
                                            </div>
                                        </template>
                                        <p class="text-[11px] text-slate-400 mt-1">ICO, PNG, SVG — Max 1MB</p>
                                    </div>
                                    @if($faviconExists)
                                        <div class="mt-2 flex items-center gap-2 text-xs text-emerald-700 bg-emerald-50 rounded-lg px-3 py-1.5">
                                            <i class="fas fa-circle-check"></i>
                                            <span>Current: <code class="text-emerald-800">{{ basename($branding['favicon_path']) }}</code></span>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            {{-- Hidden fields for maintenance (preserving existing values when saving brand tab) --}}
                            <input type="hidden" name="maintenance_title" value="{{ $branding['maintenance_title'] }}">
                            <input type="hidden" name="maintenance_message" value="{{ $branding['maintenance_message'] }}">
                            <input type="hidden" name="support_email" value="{{ $branding['support_email'] }}">
                            <input type="hidden" name="support_phone" value="{{ $branding['support_phone'] }}">

                            <div class="flex justify-end pt-2">
                                <button type="submit" class="inline-flex items-center px-5 py-2.5 rounded-xl bg-gradient-to-r from-pink-600 to-fuchsia-600 text-white text-xs font-bold shadow-sm hover:from-pink-700 hover:to-fuchsia-700 transition">
                                    <i class="fas fa-save mr-2"></i>Save Brand Identity
                                </button>
                            </div>
                        </form>
                    </div>

                    {{-- Live Preview Panel --}}
                    <div class="space-y-4">
                        <div class="bg-slate-50 rounded-xl border border-slate-200 p-4">
                            <h4 class="text-xs font-bold text-slate-700 mb-3 flex items-center gap-1.5">
                                <i class="fas fa-eye text-slate-400"></i> Live Preview
                            </h4>

                            {{-- Header Mockup --}}
                            <div class="rounded-xl border border-slate-200 overflow-hidden shadow-sm">
                                <div class="px-4 py-3 text-white text-sm font-semibold flex items-center gap-2.5"
                                     :style="'background: linear-gradient(135deg, ' + primaryColor + ', ' + secondaryColor + ')'">
                                    @if($logoExists)
                                        <img src="{{ route('branding.asset', ['path' => $branding['logo_path']]) }}" alt="Logo" class="h-6 w-auto object-contain">
                                    @else
                                        <i class="fas fa-cube"></i>
                                    @endif
                                    <span x-text="brandName || 'Brand Name'"></span>
                                </div>
                                <div class="bg-white px-4 py-3">
                                    <p class="text-xs text-slate-500 italic" x-text="tagline || 'Your tagline here...'"></p>
                                </div>
                            </div>

                            {{-- Color Swatches --}}
                            <div class="mt-4 flex items-center gap-3">
                                <div class="flex items-center gap-2">
                                    <div class="w-8 h-8 rounded-lg border border-slate-200 shadow-inner" :style="'background-color: ' + primaryColor"></div>
                                    <span class="text-[11px] text-slate-500 font-mono" x-text="primaryColor"></span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <div class="w-8 h-8 rounded-lg border border-slate-200 shadow-inner" :style="'background-color: ' + secondaryColor"></div>
                                    <span class="text-[11px] text-slate-500 font-mono" x-text="secondaryColor"></span>
                                </div>
                            </div>

                            {{-- Current Assets --}}
                            <div class="mt-4 space-y-3">
                                <h5 class="text-[11px] font-semibold text-slate-600 uppercase tracking-wider">Current Assets</h5>
                                <div class="grid grid-cols-2 gap-3">
                                    <div class="bg-white rounded-lg border border-slate-200 p-3 text-center">
                                        <p class="text-[10px] text-slate-400 mb-2">Logo</p>
                                        @if($logoExists)
                                            <img src="{{ route('branding.asset', ['path' => $branding['logo_path']]) }}" alt="Current Logo" class="max-h-10 mx-auto object-contain">
                                        @else
                                            <div class="text-slate-300"><i class="fas fa-image text-xl"></i></div>
                                            <p class="text-[10px] text-slate-400 mt-1">Not uploaded</p>
                                        @endif
                                    </div>
                                    <div class="bg-white rounded-lg border border-slate-200 p-3 text-center">
                                        <p class="text-[10px] text-slate-400 mb-2">Favicon</p>
                                        @if($faviconExists)
                                            <img src="{{ route('branding.asset', ['path' => $branding['favicon_path']]) }}" alt="Current Favicon" class="h-8 w-8 mx-auto border border-slate-200 rounded">
                                        @else
                                            <div class="text-slate-300"><i class="fas fa-icons text-xl"></i></div>
                                            <p class="text-[10px] text-slate-400 mt-1">Not uploaded</p>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB 2: Maintenance & Security --}}
            <div x-show="activeTab === 'maintenance'" x-cloak>
                <form method="POST" action="{{ route('super-admin.settings.system-branding.update') }}" class="space-y-6">
                    @csrf

                    {{-- Maintenance Mode Settings --}}
                    <div class="border rounded-2xl p-5 border-amber-200 bg-amber-50/30">
                        <div class="flex items-center space-x-3 mb-5">
                            <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-amber-500 to-orange-500 flex items-center justify-center text-white shadow-sm">
                                <i class="fas fa-triangle-exclamation text-base"></i>
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900">Maintenance Page Content</h3>
                                <p class="text-xs text-slate-500">Customize the page tenants see during scheduled downtime.</p>
                            </div>
                        </div>

                        <div class="bg-white rounded-xl p-5 border border-slate-200 space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Maintenance Title <span class="text-red-500">*</span></label>
                                    <input type="text" name="maintenance_title" value="{{ old('maintenance_title', $branding['maintenance_title']) }}" required maxlength="120"
                                           class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-amber-500 focus:ring-amber-500"
                                           placeholder="We'll Be Back Shortly">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Maintenance Message</label>
                                    <input type="text" name="maintenance_message" value="{{ old('maintenance_message', $branding['maintenance_message']) }}" maxlength="255"
                                           class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-amber-500 focus:ring-amber-500"
                                           placeholder="Our team is performing scheduled maintenance...">
                                </div>
                            </div>

                            {{-- Maintenance Preview --}}
                            <div class="bg-slate-50 rounded-xl border border-slate-200 p-4 mt-3">
                                <p class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold mb-2">Preview</p>
                                <div class="bg-white rounded-lg border border-slate-200 p-5 text-center">
                                    <i class="fas fa-tools text-3xl text-amber-500 mb-3"></i>
                                    <h4 class="text-lg font-bold text-slate-800">{{ $branding['maintenance_title'] ?: "We'll Be Back Shortly" }}</h4>
                                    <p class="text-sm text-slate-500 mt-1">{{ $branding['maintenance_message'] ?: 'Our team is performing scheduled maintenance.' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Support Contact --}}
                    <div class="border rounded-2xl p-5 border-blue-200 bg-blue-50/30">
                        <div class="flex items-center space-x-3 mb-5">
                            <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-blue-500 to-cyan-500 flex items-center justify-center text-white shadow-sm">
                                <i class="fas fa-headset text-base"></i>
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900">Support Contact Details</h3>
                                <p class="text-xs text-slate-500">Displayed in tenant-facing pages and system emails.</p>
                            </div>
                        </div>

                        <div class="bg-white rounded-xl p-5 border border-slate-200">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Support Email</label>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400"><i class="fas fa-envelope text-xs"></i></span>
                                        <input type="email" name="support_email" value="{{ old('support_email', $branding['support_email']) }}"
                                               class="w-full pl-9 rounded-xl border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                               placeholder="support@example.com">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Support Phone</label>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400"><i class="fas fa-phone text-xs"></i></span>
                                        <input type="text" name="support_phone" value="{{ old('support_phone', $branding['support_phone']) }}" maxlength="40"
                                               class="w-full pl-9 rounded-xl border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                               placeholder="+8801XXXXXXXXX">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Master Password --}}
                    <div class="border rounded-2xl p-5 border-red-200 bg-red-50/30" x-data="{ showMaster: false }">
                        <div class="flex items-center space-x-3 mb-5">
                            <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-red-600 to-rose-500 flex items-center justify-center text-white shadow-sm">
                                <i class="fas fa-key text-base"></i>
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900">Master Password</h3>
                                <p class="text-xs text-slate-500">Used for tenant impersonation access and maintenance mode bypass.</p>
                            </div>
                        </div>

                        <div class="bg-white rounded-xl p-5 border border-slate-200">
                            <div class="max-w-md">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5 flex justify-between">
                                    <span>New Master Password</span>
                                    <button type="button" @click="showMaster = !showMaster" class="text-slate-400 hover:text-slate-600 text-[11px]">
                                        <i class="fas" :class="showMaster ? 'fa-eye-slash' : 'fa-eye'"></i>
                                    </button>
                                </label>
                                <input :type="showMaster ? 'text' : 'password'" name="master_password" autocomplete="new-password"
                                       class="w-full rounded-xl border-slate-300 text-sm font-mono shadow-sm focus:border-red-500 focus:ring-red-500"
                                       placeholder="Leave blank to keep current">
                                <p class="mt-1.5 text-[11px] text-slate-500">
                                    <i class="fas fa-info-circle mr-1 text-slate-400"></i>
                                    Minimum 6 characters. Leave blank to keep the current master password unchanged.
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Hidden fields for brand (preserving existing values when saving maintenance tab) --}}
                    <input type="hidden" name="app_name" value="{{ $branding['app_name'] }}">
                    <input type="hidden" name="brand_tagline" value="{{ $branding['brand_tagline'] }}">

                    <div class="flex justify-end pt-2">
                        <button type="submit" class="inline-flex items-center px-5 py-2.5 rounded-xl bg-gradient-to-r from-amber-500 to-orange-500 text-white text-xs font-bold shadow-sm hover:from-amber-600 hover:to-orange-600 transition">
                            <i class="fas fa-save mr-2"></i>Save Maintenance & Security Settings
                        </button>
                    </div>
                </form>
            </div>

            {{-- TAB 3: Super Admin Account --}}
            <div x-show="activeTab === 'account'" x-cloak>
                <form method="POST" action="{{ route('super-admin.settings.system-branding.account.update') }}" class="space-y-6" x-data="{ showCurrentPass: false, showNewPass: false }">
                    @csrf

                    <div class="border rounded-2xl p-5 border-cyan-200 bg-cyan-50/30">
                        <div class="flex items-center space-x-3 mb-5">
                            <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-cyan-600 to-blue-500 flex items-center justify-center text-white shadow-sm">
                                <i class="fas fa-user-shield text-base"></i>
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900">Super Admin Login Credentials</h3>
                                <p class="text-xs text-slate-500">Update the currently logged-in Super Admin email address and password.</p>
                            </div>
                        </div>

                        <div class="bg-white rounded-xl p-5 border border-slate-200 space-y-5">
                            {{-- Current Info --}}
                            @if($currentUser)
                                <div class="flex items-center gap-3 bg-slate-50 rounded-xl p-3 border border-slate-200">
                                    <div class="w-10 h-10 rounded-full bg-gradient-to-tr from-cyan-500 to-blue-500 flex items-center justify-center text-white text-sm font-bold shadow-sm">
                                        {{ strtoupper(substr($currentUser->name ?? $currentUser->email, 0, 1)) }}
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-slate-900">{{ $currentUser->name ?? 'Super Admin' }}</p>
                                        <p class="text-xs text-slate-500">{{ $currentUser->email }}</p>
                                    </div>
                                    <span class="ml-auto inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-cyan-100 text-cyan-800 border border-cyan-200">
                                        <i class="fas fa-crown mr-1 text-cyan-500"></i>Super Admin
                                    </span>
                                </div>
                            @endif

                            {{-- Email --}}
                            <div class="max-w-md">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Email Address <span class="text-red-500">*</span></label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400"><i class="fas fa-at text-xs"></i></span>
                                    <input type="email" name="email" value="{{ old('email', $currentUser ? $currentUser->email : '') }}" required
                                           class="w-full pl-9 rounded-xl border-slate-300 text-sm shadow-sm focus:border-cyan-500 focus:ring-cyan-500"
                                           placeholder="admin@example.com">
                                </div>
                            </div>

                            <hr class="border-slate-200">

                            {{-- Password Change --}}
                            <div class="space-y-4">
                                <div class="flex items-center gap-2">
                                    <i class="fas fa-lock text-slate-400 text-xs"></i>
                                    <h4 class="text-xs font-bold text-slate-700">Change Password</h4>
                                    <span class="text-[10px] text-slate-400">(Optional)</span>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 max-w-2xl">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1.5 flex justify-between">
                                            <span>Current Password</span>
                                            <button type="button" @click="showCurrentPass = !showCurrentPass" class="text-slate-400 hover:text-slate-600 text-[11px]">
                                                <i class="fas" :class="showCurrentPass ? 'fa-eye-slash' : 'fa-eye'"></i>
                                            </button>
                                        </label>
                                        <input :type="showCurrentPass ? 'text' : 'password'" name="current_password" autocomplete="current-password"
                                               class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-cyan-500 focus:ring-cyan-500"
                                               placeholder="Required when changing password">
                                    </div>
                                    <div></div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1.5 flex justify-between">
                                            <span>New Password</span>
                                            <button type="button" @click="showNewPass = !showNewPass" class="text-slate-400 hover:text-slate-600 text-[11px]">
                                                <i class="fas" :class="showNewPass ? 'fa-eye-slash' : 'fa-eye'"></i>
                                            </button>
                                        </label>
                                        <input :type="showNewPass ? 'text' : 'password'" name="password" autocomplete="new-password"
                                               class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-cyan-500 focus:ring-cyan-500"
                                               placeholder="Min 8 characters">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Confirm New Password</label>
                                        <input :type="showNewPass ? 'text' : 'password'" name="password_confirmation" autocomplete="new-password"
                                               class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-cyan-500 focus:ring-cyan-500"
                                               placeholder="Same as new password">
                                    </div>
                                </div>

                                <p class="text-[11px] text-slate-500 max-w-lg">
                                    <i class="fas fa-info-circle mr-1 text-slate-400"></i>
                                    Leave password fields blank to keep the current password. Current password is required only when setting a new password.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit" class="inline-flex items-center px-5 py-2.5 rounded-xl bg-gradient-to-r from-cyan-600 to-blue-600 text-white text-xs font-bold shadow-sm hover:from-cyan-700 hover:to-blue-700 transition">
                            <i class="fas fa-save mr-2"></i>Save Account Settings
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>

<script>
function brandingPage() {
    return {
        activeTab: 'brand',
        brandName: @json($branding['app_name'] ?? ''),
        tagline: @json($branding['brand_tagline'] ?? ''),
        primaryColor: @json($branding['primary_color'] ?? '#ec4899'),
        secondaryColor: @json($branding['secondary_color'] ?? '#8b5cf6'),
        logoPreview: null,
        faviconPreview: null,
        dragOverLogo: false,
        dragOverFavicon: false,

        previewLogo(event) {
            const file = event.target.files[0];
            if (file) {
                this.logoPreview = URL.createObjectURL(file);
            }
        },
        previewFavicon(event) {
            const file = event.target.files[0];
            if (file) {
                this.faviconPreview = URL.createObjectURL(file);
            }
        },
        handleLogoDrop(event) {
            this.dragOverLogo = false;
            const file = event.dataTransfer.files[0];
            if (file) {
                const dt = new DataTransfer();
                dt.items.add(file);
                this.$refs.logoInput.files = dt.files;
                this.logoPreview = URL.createObjectURL(file);
            }
        },
        handleFaviconDrop(event) {
            this.dragOverFavicon = false;
            const file = event.dataTransfer.files[0];
            if (file) {
                const dt = new DataTransfer();
                dt.items.add(file);
                this.$refs.faviconInput.files = dt.files;
                this.faviconPreview = URL.createObjectURL(file);
            }
        }
    };
}
</script>
@endsection
