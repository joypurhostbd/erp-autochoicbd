@extends('partner::layouts.partner')

@section('title', 'White-Label Branding & Domains')

@section('content')
<div class="space-y-8">
    <!-- Header -->
    <div>
        <h1 class="text-2xl font-black text-slate-900 tracking-tight">White-Label Branding &amp; Custom Domains</h1>
        <p class="text-xs text-slate-500 mt-1">Customize the portal and client store appearance under your own corporate identity.</p>
    </div>

    <!-- Grid: Branding Settings Form (Left) & Custom Domains (Right) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <!-- Brand Identity Form -->
        <div class="lg:col-span-7 bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 shadow-2xs space-y-6">
            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider pb-2 border-b border-slate-100 flex items-center gap-2">
                <i class="fas fa-palette text-pink-500 text-xs"></i> Brand Identity &amp; Colors
            </h3>

            <form method="POST" action="{{ route('partner.branding.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="brand_name" class="block text-xs font-bold text-slate-700 mb-1">Brand Name</label>
                        <input type="text" id="brand_name" name="brand_name" value="{{ old('brand_name', $brandingModel->brand_name ?? '') }}"
                            placeholder="e.g. ABC Technologies"
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                    </div>

                    <div>
                        <label for="tagline" class="block text-xs font-bold text-slate-700 mb-1">Tagline / Motto</label>
                        <input type="text" id="tagline" name="tagline" value="{{ old('tagline', $brandingModel->tagline ?? '') }}"
                            placeholder="e.g. Smart Retail Management"
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="primary_color" class="block text-xs font-bold text-slate-700 mb-1">Primary Color (Hex)</label>
                        <div class="flex items-center gap-2">
                            <input type="color" value="{{ old('primary_color', $brandingModel->primary_color ?? '#2563eb') }}" onchange="document.getElementById('primary_color').value = this.value" class="w-9 h-9 p-0.5 rounded-lg border border-slate-200 cursor-pointer">
                            <input type="text" id="primary_color" name="primary_color" value="{{ old('primary_color', $brandingModel->primary_color ?? '#2563eb') }}"
                                class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono text-slate-900 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                        </div>
                    </div>

                    <div>
                        <label for="secondary_color" class="block text-xs font-bold text-slate-700 mb-1">Secondary Color (Hex)</label>
                        <div class="flex items-center gap-2">
                            <input type="color" value="{{ old('secondary_color', $brandingModel->secondary_color ?? '#1e40af') }}" onchange="document.getElementById('secondary_color').value = this.value" class="w-9 h-9 p-0.5 rounded-lg border border-slate-200 cursor-pointer">
                            <input type="text" id="secondary_color" name="secondary_color" value="{{ old('secondary_color', $brandingModel->secondary_color ?? '#1e40af') }}"
                                class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono text-slate-900 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="support_email" class="block text-xs font-bold text-slate-700 mb-1">Support Email</label>
                        <input type="email" id="support_email" name="support_email" value="{{ old('support_email', $brandingModel->support_email ?? '') }}"
                            placeholder="support@partnerdomain.com"
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                    </div>

                    <div>
                        <label for="support_phone" class="block text-xs font-bold text-slate-700 mb-1">Support Phone</label>
                        <input type="text" id="support_phone" name="support_phone" value="{{ old('support_phone', $brandingModel->support_phone ?? '') }}"
                            placeholder="+880 1700-000000"
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                    </div>
                </div>

                <div>
                    <label for="copyright_text" class="block text-xs font-bold text-slate-700 mb-1">Footer Copyright Notice</label>
                    <input type="text" id="copyright_text" name="copyright_text" value="{{ old('copyright_text', $brandingModel->copyright_text ?? '') }}"
                        placeholder="© 2026 ABC Tech. All rights reserved."
                        class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                </div>

                <div>
                    <label for="custom_css" class="block text-xs font-bold text-slate-700 mb-1">Custom CSS Styling (Optional)</label>
                    <textarea id="custom_css" name="custom_css" rows="3" placeholder="/* Custom CSS overrides */"
                        class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono text-slate-900 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">{{ old('custom_css', $brandingModel->custom_css ?? '') }}</textarea>
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-end">
                    <button type="submit" class="px-6 py-2.5 rounded-xl text-white font-bold text-xs shadow-xs hover:brightness-110 active:brightness-95 transition-all cursor-pointer" style="background-color: var(--partner-primary)">
                        <i class="fas fa-floppy-disk mr-1"></i> Save Brand Settings
                    </button>
                </div>
            </form>
        </div>

        <!-- Custom Domains Management -->
        <div class="lg:col-span-5 space-y-6">
            <!-- Add Domain Form -->
            <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-2xs space-y-4">
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider pb-2 border-b border-slate-100 flex items-center gap-2">
                    <i class="fas fa-plus text-blue-500 text-xs"></i> Map Custom Domain
                </h3>

                <form method="POST" action="{{ route('partner.domains.store') }}" class="space-y-3">
                    @csrf

                    <div>
                        <label for="domain" class="block text-xs font-bold text-slate-700 mb-1">Domain Name</label>
                        <input type="text" id="domain" name="domain" required placeholder="e.g. portal.yourbrand.com"
                            class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono text-slate-900 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                    </div>

                    <div>
                        <label for="type" class="block text-xs font-bold text-slate-700 mb-1">Domain Type</label>
                        <select id="type" name="type" required class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-900 focus:outline-hidden focus:border-blue-500 focus:bg-white transition-colors">
                            <option value="custom_subdomain">Custom Subdomain (portal.yourbrand.com)</option>
                            <option value="custom_apex">Apex Domain (yourbrand.com)</option>
                            <option value="subdomain">Platform Subdomain (*.maccpro.com)</option>
                        </select>
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <input type="checkbox" id="is_primary" name="is_primary" value="1" class="w-4 h-4 rounded text-blue-600 focus:ring-blue-500">
                        <label for="is_primary" class="text-xs text-slate-700 cursor-pointer font-medium">Designate as Primary Portal Host</label>
                    </div>

                    <button type="submit" class="w-full py-2 px-4 rounded-xl text-xs font-bold bg-slate-800 hover:bg-slate-700 text-white transition-colors cursor-pointer">
                        Add Domain Mapping
                    </button>
                </form>
            </div>

            <!-- Domains List -->
            <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-2xs space-y-3">
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider pb-2 border-b border-slate-100 flex items-center gap-2">
                    <i class="fas fa-globe text-cyan-500 text-xs"></i> Active &amp; Pending Domains
                </h3>

                <ul class="divide-y divide-slate-100 text-xs">
                    @forelse($domains as $d)
                        <li class="py-3 space-y-2">
                            <div class="flex items-center justify-between">
                                <div>
                                    <span class="font-bold text-slate-900 font-mono">{{ $d->domain }}</span>
                                    @if($d->is_primary)
                                        <span class="ml-1.5 px-1.5 py-0.5 rounded text-[9px] font-bold bg-blue-50 text-blue-700 border border-blue-200">PRIMARY</span>
                                    @endif
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $d->isVerified() ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                    {{ $d->status->label() }}
                                </span>
                            </div>

                            @if(!$d->isVerified() && !empty($d->dns_verification_token))
                                <div class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl text-[11px] font-mono text-slate-600">
                                    TXT Record: <code class="text-rose-600 font-bold select-all">{{ $d->dns_verification_token }}</code>
                                </div>
                            @endif

                            <div class="flex items-center justify-end gap-2 pt-1">
                                @if(!$d->isVerified())
                                    <form method="POST" action="{{ route('partner.domains.verify', $d->id) }}">
                                        @csrf
                                        <button type="submit" class="text-blue-600 hover:underline font-bold text-[11px]">Verify DNS</button>
                                    </form>
                                @elseif(!$d->is_primary)
                                    <form method="POST" action="{{ route('partner.domains.primary', $d->id) }}">
                                        @csrf
                                        <button type="submit" class="text-slate-600 hover:underline font-bold text-[11px]">Make Primary</button>
                                    </form>
                                @endif

                                <form method="POST" action="{{ route('partner.domains.destroy', $d->id) }}" onsubmit="return confirm('Remove this domain mapping?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:underline font-bold text-[11px] ml-2">Delete</button>
                                </form>
                            </div>
                        </li>
                    @empty
                        <li class="py-4 text-center text-slate-400">No custom domains mapped yet.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
