<!-- SMS Balance & Package Section Partial -->
<div class="pb-8 border-b border-gray-200">
    <div class="flex items-center justify-between mb-6">
        <div class="flex items-center space-x-3">
            <div class="w-12 h-12 bg-gradient-to-br from-amber-100 to-amber-200 rounded-xl flex items-center justify-center shadow-md">
                <i class="fas fa-sms text-amber-600 text-xl"></i>
            </div>
            <div>
                <h2 class="text-xl font-bold text-gray-900">SMS Balance & Messaging Package</h2>
                <p class="text-sm text-gray-600">Assign initial free SMS credits or link a standard SMS package to this plan</p>
            </div>
        </div>
        <a href="{{ route('super-admin.sms-packages.index') }}" target="_blank" class="inline-flex items-center px-3.5 py-1.5 bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-800 rounded-lg text-xs font-semibold shadow-sm transition-all">
            <i class="fas fa-boxes mr-1.5 text-amber-600"></i>Manage SMS Packages
            <i class="fas fa-external-link-alt ml-1.5 text-[10px] text-amber-500"></i>
        </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 bg-gradient-to-r from-amber-50/40 via-orange-50/20 to-transparent p-5 rounded-2xl border border-amber-200/70">
        <div>
            <label for="sms_package_id" class="block text-sm font-semibold text-gray-700 mb-2">
                <i class="fas fa-box-open text-gray-400 mr-1"></i>Linked SMS Package
            </label>
            <select name="sms_package_id" id="sms_package_id" onchange="handleSmsPackageChange(this)"
                class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-amber-500 focus:ring-amber-500 transition-all">
                <option value="" data-credits="0">-- Custom / No Linked Package --</option>
                @if(isset($smsPackages) && $smsPackages->count() > 0)
                    @foreach($smsPackages as $pkg)
                        <option value="{{ $pkg->id }}" 
                            data-credits="{{ $pkg->credits }}"
                            data-price="{{ $pkg->price }}"
                            data-rate="{{ $pkg->cost_per_sms }}"
                            {{ (string) old('sms_package_id', $smsPackageId ?? ($plan->sms_package_id ?? '')) === (string) $pkg->id ? 'selected' : '' }}>
                            {{ $pkg->name }} ({{ number_format($pkg->credits) }} SMS Credits • ৳{{ number_format((float) $pkg->price, 2) }})
                        </option>
                    @endforeach
                @endif
            </select>
            <p class="mt-1.5 text-xs text-gray-500">Selecting a package automatically sets the free SMS credits below.</p>
        </div>

        <div>
            <label for="default_sms_credits" class="block text-sm font-semibold text-gray-700 mb-2">
                <i class="fas fa-coins text-gray-400 mr-1"></i>Initial Free SMS Credits
            </label>
            <div class="relative rounded-lg shadow-sm">
                <input type="number" name="default_sms_credits" id="default_sms_credits" 
                    value="{{ old('default_sms_credits', $defaultSmsCredits ?? ($plan->default_sms_credits ?? 0)) }}" 
                    min="0"
                    class="block w-full rounded-lg border-gray-300 pr-16 shadow-sm focus:border-amber-500 focus:ring-amber-500 transition-all font-mono font-semibold"
                    placeholder="0">
                <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-xs font-bold text-amber-700 uppercase tracking-wider">
                    SMS
                </div>
            </div>
            <p class="mt-1.5 text-xs text-gray-500">Free SMS balance automatically credited to the tenant's central wallet upon signup or plan upgrade.</p>
        </div>
    </div>
</div>
