<!-- Dynamic Plan Features & Additional Limits Partial -->
<div class="pb-8 border-b border-gray-200" x-data="planFeaturesManager(@json(old('features', $features ?? [])))">
    <div class="flex items-center space-x-3 mb-6">
        <div class="w-12 h-12 bg-gradient-to-br from-indigo-100 to-indigo-200 rounded-xl flex items-center justify-center shadow-md">
            <i class="fas fa-cogs text-indigo-600 text-xl"></i>
        </div>
        <div>
            <h2 class="text-xl font-bold text-gray-900">Plan Features & Additional Limits</h2>
            <p class="text-sm text-gray-600">Configure feature flags and custom limits stored dynamically in plan features</p>
        </div>
    </div>

    <!-- Standard Feature Flags -->
    <div class="mb-6">
        <h3 class="text-sm font-semibold text-gray-700 uppercase tracking-wide mb-3">
            <i class="fas fa-toggle-on mr-1.5 text-indigo-500"></i>Standard Feature Flags
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @php
                $standardFeatures = [
                    'custom_domain'     => ['label' => 'Custom Domain', 'desc' => 'Allow tenant to use custom domain'],
                    'api_access'        => ['label' => 'REST API Access', 'desc' => 'API keys & webhook integrations'],
                    'priority_support'  => ['label' => '24/7 Priority Support', 'desc' => 'Dedicated priority support queue'],
                    'white_label'       => ['label' => 'White-labeling', 'desc' => 'Custom branding without platform watermark'],
                    'automated_backup'  => ['label' => 'Automated Daily Backups', 'desc' => 'Automatic daily database & file backups'],
                    'advanced_reports'   => ['label' => 'Advanced Analytics', 'desc' => 'In-depth financial & executive dashboards'],
                ];
                $activeFeatures = old('features', $features ?? []);
            @endphp
            @foreach($standardFeatures as $fKey => $fMeta)
            <label class="flex items-start p-3.5 bg-gray-50 rounded-xl border border-gray-200 hover:border-indigo-300 transition-all cursor-pointer">
                <input type="checkbox" name="features[{{ $fKey }}]" value="1"
                    class="mt-1 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 w-4 h-4"
                    {{ !empty($activeFeatures[$fKey]) ? 'checked' : '' }}>
                <div class="ml-3">
                    <span class="text-sm font-semibold text-gray-800">{{ $fMeta['label'] }}</span>
                    <p class="text-xs text-gray-500 mt-0.5">{{ $fMeta['desc'] }}</p>
                </div>
            </label>
            @endforeach
        </div>
    </div>

    <!-- Custom Dynamic Limits & Key-Value Repeater -->
    <div>
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-semibold text-gray-700 uppercase tracking-wide">
                <i class="fas fa-list-ol mr-1.5 text-indigo-500"></i>Custom Dynamic Limits & Attributes
            </h3>
            <button type="button" @click="addItem()" class="inline-flex items-center px-3 py-1.5 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-200 rounded-lg text-xs font-semibold transition-all">
                <i class="fas fa-plus mr-1.5"></i>Add Custom Limit / Feature
            </button>
        </div>

        <div class="space-y-3">
            <template x-for="(item, index) in customItems" :key="index">
                <div class="flex items-center space-x-3 p-3 bg-gray-50 rounded-xl border border-gray-200">
                    <div class="flex-1">
                        <label class="block text-[11px] font-semibold text-gray-500 mb-1">Key / Identifier</label>
                        <input type="text" x-model="item.key" placeholder="e.g., max_outlets, max_pos_registers"
                            class="block w-full text-xs font-mono rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div class="flex-1">
                        <label class="block text-[11px] font-semibold text-gray-500 mb-1">Limit / Value</label>
                        <input type="text" :name="item.key ? 'features[' + item.key + ']' : ''" x-model="item.value" placeholder="e.g., 5, Unlimited, Enabled"
                            class="block w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div class="pt-5">
                        <button type="button" @click="removeItem(index)" class="p-2 text-red-500 hover:text-red-700 hover:bg-red-50 rounded-lg transition-colors" title="Remove">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </div>
                </div>
            </template>

            <div x-show="customItems.length === 0" class="text-xs text-gray-500 italic p-3 bg-gray-50 rounded-lg border border-dashed border-gray-300 text-center">
                No custom limits added yet. Click "+ Add Custom Limit / Feature" to define custom quotas or settings dynamically.
            </div>
        </div>
    </div>
</div>
