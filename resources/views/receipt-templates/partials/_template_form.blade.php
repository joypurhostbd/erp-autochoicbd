@php
    $isEdit = isset($template) && $template !== null;
    $resolvedSettings = $isEdit
        ? $template->resolvedSettings()
        : [
            'layout_type' => \App\Modules\Sales\Models\ReceiptTemplate::LAYOUT_THERMAL,
            'paper_size' => 'thermal',
            'accent_color' => \App\Modules\Sales\Models\ReceiptTemplate::DEFAULT_ACCENT_COLOR,
            'dark_color' => \App\Modules\Sales\Models\ReceiptTemplate::DEFAULT_DARK_COLOR,
            'min_rows' => \App\Modules\Sales\Models\ReceiptTemplate::DEFAULT_CASH_MEMO_MIN_ROWS,
            'show_watermark' => true,
            'show_corner_accent' => true,
            'signature_left_label' => \App\Modules\Sales\Models\ReceiptTemplate::DEFAULT_SIGNATURE_LEFT_LABEL,
            'signature_right_label' => \App\Modules\Sales\Models\ReceiptTemplate::DEFAULT_SIGNATURE_RIGHT_LABEL,
        ];

    $currentLayout = old('settings.layout_type', $resolvedSettings['layout_type']);
    $currentWidth = (int) old('width', $isEdit ? $template->width : 80);
    $currentPaperSize = old('settings.paper_size', $resolvedSettings['paper_size']);
    $currentFontFamily = old('font_family', $isEdit ? $template->font_family : 'Arial');
    $currentFontSize = (int) old('font_size', $isEdit ? $template->font_size : 12);
    $currentAccentColor = old('settings.accent_color', $resolvedSettings['accent_color']);
    $currentDarkColor = old('settings.dark_color', $resolvedSettings['dark_color']);
    $currentMinRows = (int) old('settings.min_rows', $resolvedSettings['min_rows']);
    $currentShowWatermark = (bool) old('settings.show_watermark', $resolvedSettings['show_watermark']);
    $currentShowCornerAccent = (bool) old('settings.show_corner_accent', $resolvedSettings['show_corner_accent']);
    $currentSigLeft = old('settings.signature_left_label', $resolvedSettings['signature_left_label']);
    $currentSigRight = old('settings.signature_right_label', $resolvedSettings['signature_right_label']);
    $currentShowLogo = (bool) old('show_logo', $isEdit ? $template->show_logo : true);
    $currentShowQr = (bool) old('show_qr_code', $isEdit ? $template->show_qr_code : true);
    $currentIsDefault = (bool) old('is_default', $isEdit ? $template->is_default : false);
    $currentIsActive = (bool) old('is_active', $isEdit ? $template->is_active : true);

    $paletteStyles = [
        'orange' => ['dot' => 'bg-orange-500', 'heading' => 'text-orange-800', 'badge' => 'bg-orange-50 text-orange-800 hover:bg-orange-100 hover:text-orange-900 border-orange-200'],
        'blue' => ['dot' => 'bg-blue-500', 'heading' => 'text-blue-800', 'badge' => 'bg-blue-50 text-blue-800 hover:bg-blue-100 hover:text-blue-900 border-blue-200'],
        'emerald' => ['dot' => 'bg-emerald-500', 'heading' => 'text-emerald-800', 'badge' => 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100 hover:text-emerald-900 border-emerald-200'],
        'purple' => ['dot' => 'bg-purple-500', 'heading' => 'text-purple-800', 'badge' => 'bg-purple-50 text-purple-800 hover:bg-purple-100 hover:text-purple-900 border-purple-200'],
    ];

    $cornerAccentSeed = \App\Modules\Sales\Services\ReceiptTemplatePresetRegistry::cornerAccentSvg(
        \App\Modules\Sales\Models\ReceiptTemplate::DEFAULT_ACCENT_COLOR,
        \App\Modules\Sales\Models\ReceiptTemplate::DEFAULT_DARK_COLOR,
        true
    );
@endphp

@if(isset($errors) && $errors->any())
    <div class="mt-4 bg-red-50 border-l-4 border-red-400 p-4 rounded-r-md">
        <div class="flex">
            <div class="flex-shrink-0">
                <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
            </div>
            <div class="ml-3">
                <h3 class="text-sm font-medium text-red-800">There were problems with your submission:</h3>
                <ul class="mt-1 list-disc list-inside text-sm text-red-700">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
@endif

<div class="mt-6 grid grid-cols-1 xl:grid-cols-12 gap-8">
    <!-- Main Form Column (7 cols) -->
    <div class="xl:col-span-7 space-y-6">
        <form id="templateForm" action="{{ $formAction }}" method="POST">
            @csrf
            @if(strtoupper($formMethod) !== 'POST')
                @method($formMethod)
            @endif

            <div class="bg-white shadow-sm border border-gray-200 rounded-xl p-6 space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-gray-100 pb-4">
                    <h2 class="text-base font-semibold text-gray-900 flex items-center gap-2">
                        <svg class="w-5 h-5 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        General Configuration
                    </h2>
                    <div class="flex flex-wrap gap-2">
                        @foreach($presets as $presetKey => $preset)
                            <button type="button"
                                    onclick="applyTemplatePreset('{{ $presetKey }}')"
                                    title="{{ $preset['description'] }}"
                                    class="inline-flex items-center text-xs font-semibold px-3 py-1.5 rounded-lg border transition-colors {{ $presetKey === \App\Modules\Sales\Models\ReceiptTemplate::LAYOUT_CASH_MEMO ? 'text-rose-700 bg-rose-50 hover:bg-rose-100 border-rose-200' : 'text-orange-700 bg-orange-50 hover:bg-orange-100 border-orange-200' }}">
                                {{ $preset['label'] }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Row 1: Name & Layout Type -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="name" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Template Name *</label>
                        <input type="text" name="name" id="name" value="{{ old('name', $isEdit ? $template->name : '') }}" placeholder="e.g. Classic Cash Memo (A4)" required class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm">
                    </div>
                    <div>
                        <label for="layout_type" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Layout Type</label>
                        <select name="settings[layout_type]" id="layout_type" onchange="handleLayoutTypeChange()" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm">
                            <option value="{{ \App\Modules\Sales\Models\ReceiptTemplate::LAYOUT_THERMAL }}" {{ $currentLayout === \App\Modules\Sales\Models\ReceiptTemplate::LAYOUT_THERMAL ? 'selected' : '' }}>Thermal Receipt (POS Roll)</option>
                            <option value="{{ \App\Modules\Sales\Models\ReceiptTemplate::LAYOUT_CASH_MEMO }}" {{ $currentLayout === \App\Modules\Sales\Models\ReceiptTemplate::LAYOUT_CASH_MEMO ? 'selected' : '' }}>Cash Memo / Invoice Pad (A4 / A5)</option>
                        </select>
                        <input type="hidden" name="settings[paper_size]" id="paper_size" value="{{ $currentPaperSize }}">
                    </div>
                </div>

                <!-- Row 2: Paper Width & Quick Presets -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="width" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Paper Width (mm)</label>
                        <div class="relative rounded-lg shadow-sm">
                            <input type="number" name="width" id="width" value="{{ $currentWidth }}" min="{{ \App\Modules\Sales\Models\ReceiptTemplate::MIN_WIDTH_MM }}" max="{{ \App\Modules\Sales\Models\ReceiptTemplate::MAX_WIDTH_MM }}" oninput="syncPaperSizeFromWidth(); updatePreview();" class="block w-full rounded-lg border-gray-300 pr-12 focus:border-orange-500 focus:ring-orange-500 text-sm">
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                <span class="text-gray-500 text-xs font-medium">mm</span>
                            </div>
                        </div>
                        <div class="mt-1.5 flex flex-wrap gap-1">
                            @foreach([58 => '58mm', 80 => '80mm', 148 => 'A5', 210 => 'A4'] as $mm => $label)
                                <button type="button" onclick="setQuickWidth({{ $mm }})" class="px-2 py-0.5 text-[11px] font-medium rounded border border-gray-200 bg-gray-50 text-gray-600 hover:bg-orange-50 hover:text-orange-700 hover:border-orange-200 transition-colors">
                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <label for="font_family" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Font Family</label>
                        <select name="font_family" id="font_family" onchange="updatePreview()" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-sm">
                            @foreach(\App\Modules\Sales\Models\ReceiptTemplate::ALLOWED_FONT_FAMILIES as $fontOption)
                                <option value="{{ $fontOption }}" {{ $currentFontFamily === $fontOption ? 'selected' : '' }}>{{ $fontOption }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="font_size" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Base Font Size (px)</label>
                        <div class="relative rounded-lg shadow-sm">
                            <input type="number" name="font_size" id="font_size" value="{{ $currentFontSize }}" min="8" max="24" oninput="updatePreview()" class="block w-full rounded-lg border-gray-300 pr-12 focus:border-orange-500 focus:ring-orange-500 text-sm">
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                <span class="text-gray-500 text-xs font-medium">px</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Cash Memo Styling Panel -->
                <div id="cashMemoOptionsPanel" class="rounded-xl border border-rose-200 bg-rose-50/40 p-4 space-y-4 {{ $currentLayout === \App\Modules\Sales\Models\ReceiptTemplate::LAYOUT_CASH_MEMO ? '' : 'hidden' }}">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xs font-bold text-rose-800 uppercase tracking-wider">Cash Memo Styling Options</h3>
                        <a href="{{ route('settings.index') }}#store-profile" class="text-xs font-medium text-rose-700 hover:text-rose-900 underline">Edit Store Profile</a>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="accent_color" class="block text-xs font-semibold text-gray-700 mb-1">Accent Color</label>
                            <div class="flex items-center gap-2">
                                <input type="color" id="accent_color_picker" value="{{ $currentAccentColor }}" oninput="syncColorText('accent_color', this.value)" class="h-9 w-10 rounded border border-gray-300 cursor-pointer p-0.5 bg-white">
                                <input type="text" name="settings[accent_color]" id="accent_color" value="{{ $currentAccentColor }}" oninput="syncColorPicker('accent_color_picker', this.value); updatePreview();" class="block w-full rounded-lg border-gray-300 shadow-sm text-xs font-mono focus:border-rose-500 focus:ring-rose-500">
                            </div>
                        </div>
                        <div>
                            <label for="dark_color" class="block text-xs font-semibold text-gray-700 mb-1">Bottom Bar Color</label>
                            <div class="flex items-center gap-2">
                                <input type="color" id="dark_color_picker" value="{{ $currentDarkColor }}" oninput="syncColorText('dark_color', this.value)" class="h-9 w-10 rounded border border-gray-300 cursor-pointer p-0.5 bg-white">
                                <input type="text" name="settings[dark_color]" id="dark_color" value="{{ $currentDarkColor }}" oninput="syncColorPicker('dark_color_picker', this.value); updatePreview();" class="block w-full rounded-lg border-gray-300 shadow-sm text-xs font-mono focus:border-rose-500 focus:ring-rose-500">
                            </div>
                        </div>
                        <div>
                            <label for="min_rows" class="block text-xs font-semibold text-gray-700 mb-1">Min Item Grid Rows</label>
                            <input type="number" name="settings[min_rows]" id="min_rows" value="{{ $currentMinRows }}" min="0" max="30" oninput="updatePreview()" class="block w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-rose-500 focus:ring-rose-500">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="signature_left_label" class="block text-xs font-semibold text-gray-700 mb-1">Left Signature Label</label>
                            <input type="text" name="settings[signature_left_label]" id="signature_left_label" value="{{ $currentSigLeft }}" oninput="updatePreview()" class="block w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-rose-500 focus:ring-rose-500">
                        </div>
                        <div>
                            <label for="signature_right_label" class="block text-xs font-semibold text-gray-700 mb-1">Right Signature Label</label>
                            <input type="text" name="settings[signature_right_label]" id="signature_right_label" value="{{ $currentSigRight }}" oninput="updatePreview()" class="block w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-rose-500 focus:ring-rose-500">
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-6 pt-1">
                        <label class="inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="settings[show_watermark]" id="show_watermark" value="1" {{ $currentShowWatermark ? 'checked' : '' }} onchange="updatePreview()" class="h-4 w-4 rounded border-gray-300 text-rose-600 focus:ring-rose-500">
                            <span class="ml-2 text-xs font-medium text-gray-700">Show Center Watermark</span>
                        </label>
                        <label class="inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="settings[show_corner_accent]" id="show_corner_accent" value="1" {{ $currentShowCornerAccent ? 'checked' : '' }} onchange="updatePreview()" class="h-4 w-4 rounded border-gray-300 text-rose-600 focus:ring-rose-500">
                            <span class="ml-2 text-xs font-medium text-gray-700">Show Top-Right Geometric Accent</span>
                        </label>
                    </div>
                </div>

                <!-- Row 3: General Toggles -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 pt-2 border-t border-gray-100">
                    <label class="relative flex items-start cursor-pointer">
                        <input type="checkbox" name="show_logo" id="show_logo" value="1" {{ $currentShowLogo ? 'checked' : '' }} onchange="updatePreview()" class="h-4 w-4 rounded border-gray-300 text-orange-600 focus:ring-orange-500 mt-0.5">
                        <span class="ml-2 text-xs font-medium text-gray-700">Show Logo</span>
                    </label>
                    <label class="relative flex items-start cursor-pointer">
                        <input type="checkbox" name="show_qr_code" id="show_qr_code" value="1" {{ $currentShowQr ? 'checked' : '' }} onchange="updatePreview()" class="h-4 w-4 rounded border-gray-300 text-orange-600 focus:ring-orange-500 mt-0.5">
                        <span class="ml-2 text-xs font-medium text-gray-700">Show QR Code</span>
                    </label>
                    <label class="relative flex items-start cursor-pointer">
                        <input type="checkbox" name="is_default" id="is_default" value="1" {{ $currentIsDefault ? 'checked' : '' }} class="h-4 w-4 rounded border-gray-300 text-orange-600 focus:ring-orange-500 mt-0.5">
                        <span class="ml-2 text-xs font-medium text-gray-700">Set as Default</span>
                    </label>
                    <label class="relative flex items-start cursor-pointer">
                        <input type="checkbox" name="is_active" id="is_active" value="1" {{ $currentIsActive ? 'checked' : '' }} class="h-4 w-4 rounded border-gray-300 text-orange-600 focus:ring-orange-500 mt-0.5">
                        <span class="ml-2 text-xs font-medium text-gray-700">Active</span>
                    </label>
                </div>
            </div>

            <!-- Template HTML Editors -->
            <div class="bg-white shadow-sm border border-gray-200 rounded-xl p-6 mt-6 space-y-6">
                <div class="border-b border-gray-100 pb-4">
                    <h2 class="text-base font-semibold text-gray-900 flex items-center gap-2">
                        <svg class="w-5 h-5 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/></svg>
                        Template HTML Layout
                    </h2>
                    <p class="text-xs text-gray-500 mt-0.5">Click any variable in the library below to insert it at your cursor position.</p>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="header_template" class="block text-xs font-bold text-gray-800 uppercase tracking-wider">1. Header Template</label>
                        <span class="text-xs text-gray-400">Logo, brand title, corner accent</span>
                    </div>
                    <textarea name="header_template" id="header_template" rows="5" onfocus="setActiveField('header_template')" oninput="updatePreview()" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-xs font-mono bg-slate-900 text-emerald-400 p-3 leading-relaxed" placeholder="Enter header HTML...">{{ old('header_template', $isEdit ? $template->header_template : '') }}</textarea>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="body_template" class="block text-xs font-bold text-gray-800 uppercase tracking-wider">2. Body Template</label>
                        <span class="text-xs text-orange-600 font-medium">Order metadata, items table &amp; totals</span>
                    </div>
                    <textarea name="body_template" id="body_template" rows="12" onfocus="setActiveField('body_template')" oninput="updatePreview()" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-xs font-mono bg-slate-900 text-emerald-400 p-3 leading-relaxed" placeholder="Enter body HTML...">{{ old('body_template', $isEdit ? $template->body_template : '') }}</textarea>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="footer_template" class="block text-xs font-bold text-gray-800 uppercase tracking-wider">3. Footer Template</label>
                        <span class="text-xs text-gray-400">Signatures, contacts, QR code, tagline</span>
                    </div>
                    <textarea name="footer_template" id="footer_template" rows="6" onfocus="setActiveField('footer_template')" oninput="updatePreview()" class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 text-xs font-mono bg-slate-900 text-emerald-400 p-3 leading-relaxed" placeholder="Enter footer HTML...">{{ old('footer_template', $isEdit ? $template->footer_template : '') }}</textarea>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-gray-100">
                    <a href="{{ route('receipt-templates.index') }}" class="px-5 py-2.5 text-sm font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 shadow-sm transition-colors">
                        Cancel
                    </a>
                    <button type="submit" class="px-6 py-2.5 text-sm font-semibold text-white bg-orange-600 border border-transparent rounded-lg hover:bg-orange-700 shadow-sm transition-colors flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        {{ $submitLabel }}
                    </button>
                </div>
            </div>
        </form>

        <!-- Dynamic Categorized Variables Library -->
        <div class="bg-white shadow-sm border border-gray-200 rounded-xl p-6">
            <div class="border-b border-gray-100 pb-3 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                        <svg class="w-4 h-4 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                        Available Variables / Placeholders Library
                    </h3>
                    <p class="text-xs text-gray-500 mt-0.5">Click any badge to insert into the focused textarea.</p>
                </div>
                <span class="text-xs bg-gray-100 text-gray-600 px-2 py-1 rounded">Target: <strong id="activeTargetLabel" class="text-orange-600">body_template</strong></span>
            </div>

            <div class="mt-4 space-y-4">
                @foreach($variables as $category)
                    @php $style = $paletteStyles[$category['color']] ?? $paletteStyles['orange']; @endphp
                    <div>
                        <div class="text-xs font-semibold {{ $style['heading'] }} uppercase tracking-wider mb-2 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full {{ $style['dot'] }} inline-block"></span>
                            {{ $category['title'] }}
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($category['variables'] as $tag => $desc)
                                <button type="button" data-var="{{ $tag }}" onclick="insertVariable(this.dataset.var)" title="{{ $desc }}" class="inline-flex items-center px-2 py-1 rounded text-xs font-mono font-medium {{ $style['badge'] }} border transition-all cursor-pointer">
                                    {{ $tag }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Sandboxed Live Preview Column (5 cols) -->
    <div class="xl:col-span-5">
        <div class="sticky top-6 space-y-4">
            <div class="bg-white shadow-sm border border-gray-200 rounded-xl p-5">
                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-green-500 animate-pulse"></span>
                        <h3 class="text-sm font-bold text-gray-900">Live Print Preview</h3>
                    </div>
                    <span id="previewWidthBadge" class="bg-gray-100 px-2 py-0.5 rounded font-mono text-xs font-semibold text-gray-700">{{ $currentWidth }}mm</span>
                </div>

                <div id="previewViewport" class="mt-4 bg-slate-100 p-3 rounded-xl flex justify-center items-start overflow-hidden" style="min-height: 460px;">
                    <div id="previewScaleBox" class="relative overflow-hidden bg-white shadow-md border border-gray-200 flex-shrink-0" style="width: 320px; height: 520px;">
                        <iframe id="previewSandboxFrame" sandbox="" title="Receipt template live preview" style="position: absolute; top: 0; left: 0; width: 320px; height: 520px; border: 0; transform-origin: top left;"></iframe>
                    </div>
                </div>
                <div class="mt-3 text-center">
                    <p class="text-xs text-gray-400">Sandboxed preview using your live store profile from <a href="{{ route('settings.index') }}#store-profile" class="text-orange-600 hover:underline">Settings</a>.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    const templatePresets = @json($presets);
    const previewSampleData = @json($previewSampleData);
    const isEditMode = @json($isEdit);
    const allowedFonts = @json(\App\Modules\Sales\Models\ReceiptTemplate::ALLOWED_FONT_FAMILIES);
    const defaultAccentColor = @json(\App\Modules\Sales\Models\ReceiptTemplate::DEFAULT_ACCENT_COLOR);
    const defaultDarkColor = @json(\App\Modules\Sales\Models\ReceiptTemplate::DEFAULT_DARK_COLOR);
    const defaultSigLeft = @json(\App\Modules\Sales\Models\ReceiptTemplate::DEFAULT_SIGNATURE_LEFT_LABEL);
    const defaultSigRight = @json(\App\Modules\Sales\Models\ReceiptTemplate::DEFAULT_SIGNATURE_RIGHT_LABEL);
    const a4MinWidth = {{ \App\Modules\Sales\Models\ReceiptTemplate::A4_MIN_WIDTH_MM }};
    const a5MinWidth = {{ \App\Modules\Sales\Models\ReceiptTemplate::A5_MIN_WIDTH_MM }};
    const cornerAccentSeed = @json($cornerAccentSeed);
    const defaultThermalLayout = @json(\App\Modules\Sales\Models\ReceiptTemplate::LAYOUT_THERMAL);
    let activeFieldId = 'body_template';
@verbatim
    function setActiveField(fieldId) {
        activeFieldId = fieldId;
        const label = document.getElementById('activeTargetLabel');
        if (label) {
            label.textContent = fieldId;
        }
    }

    function insertVariable(tag) {
        const textarea = document.getElementById(activeFieldId) || document.getElementById('body_template');
        if (!textarea) {
            return;
        }
        const start = textarea.selectionStart;
        const end = textarea.selectionEnd;
        const text = textarea.value;
        textarea.value = text.substring(0, start) + tag + text.substring(end);
        textarea.selectionStart = textarea.selectionEnd = start + tag.length;
        textarea.focus();
        updatePreview();
    }

    function syncColorText(inputId, value) {
        const el = document.getElementById(inputId);
        if (el) {
            el.value = value;
            updatePreview();
        }
    }

    function syncColorPicker(pickerId, value) {
        const el = document.getElementById(pickerId);
        if (el && /^#[0-9a-fA-F]{6}$/.test(value)) {
            el.value = value;
        }
    }

    function paperSizeForWidth(width) {
        if (width >= a4MinWidth) {
            return 'a4';
        }
        if (width >= a5MinWidth) {
            return 'a5';
        }
        return 'thermal';
    }

    function setQuickWidth(mm) {
        const widthInput = document.getElementById('width');
        if (widthInput) {
            widthInput.value = mm;
            syncPaperSizeFromWidth();
            updatePreview();
        }
    }

    function syncPaperSizeFromWidth() {
        const width = parseInt(document.getElementById('width')?.value || '80', 10);
        const paperInput = document.getElementById('paper_size');
        if (paperInput) {
            paperInput.value = paperSizeForWidth(width);
        }
    }

    function handleLayoutTypeChange() {
        const layoutType = document.getElementById('layout_type')?.value || 'thermal';
        const panel = document.getElementById('cashMemoOptionsPanel');
        if (panel) {
            panel.classList.toggle('hidden', layoutType !== 'cash_memo');
        }
        updatePreview();
    }

    function applyTemplatePreset(presetKey) {
        const preset = templatePresets[presetKey];
        if (!preset) {
            return;
        }

        const hasExisting = (document.getElementById('header_template').value.trim() !== '' || document.getElementById('body_template').value.trim() !== '');
        if (isEditMode && hasExisting) {
            if (!confirm(`Load the "${preset.label}" preset? This will replace the current layout HTML and dimensions.`)) {
                return;
            }
        }

        const nameEl = document.getElementById('name');
        if (nameEl && (!isEditMode || nameEl.value.trim() === '')) {
            nameEl.value = preset.name;
        }
        document.getElementById('width').value = preset.width;
        document.getElementById('font_family').value = preset.font_family;
        document.getElementById('font_size').value = preset.font_size;
        document.getElementById('show_logo').checked = !!preset.show_logo;
        document.getElementById('show_qr_code').checked = !!preset.show_qr_code;
        document.getElementById('layout_type').value = preset.settings.layout_type;
        document.getElementById('paper_size').value = preset.settings.paper_size;
        document.getElementById('accent_color').value = preset.settings.accent_color;
        document.getElementById('accent_color_picker').value = preset.settings.accent_color;
        document.getElementById('dark_color').value = preset.settings.dark_color;
        document.getElementById('dark_color_picker').value = preset.settings.dark_color;
        document.getElementById('min_rows').value = preset.settings.min_rows;
        document.getElementById('show_watermark').checked = !!preset.settings.show_watermark;
        document.getElementById('show_corner_accent').checked = !!preset.settings.show_corner_accent;
        document.getElementById('signature_left_label').value = preset.settings.signature_left_label;
        document.getElementById('signature_right_label').value = preset.settings.signature_right_label;

        document.getElementById('header_template').value = preset.header_template;
        document.getElementById('body_template').value = preset.body_template;
        document.getElementById('footer_template').value = preset.footer_template;

        handleLayoutTypeChange();
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text ?? '';
        return div.innerHTML;
    }

    function recolorCornerAccent(accent, dark, enabled) {
        if (!enabled) {
            return '';
        }
        const match = cornerAccentSeed.match(/data:image\/svg\+xml;base64,([^"']+)/);
        if (!match) {
            return cornerAccentSeed;
        }
        try {
            let decoded = atob(match[1]);
            decoded = decoded.split(defaultAccentColor).join(accent).split(defaultDarkColor).join(dark);
            return `<img src="data:image/svg+xml;base64,${btoa(decoded)}" width="196" height="140" alt="" style="display:block;">`;
        } catch (e) {
            return cornerAccentSeed;
        }
    }

    function rebuildItemsTableRows(html, accent, showWatermark, minRows) {
        const wrap = document.createElement('div');
        wrap.innerHTML = html || '';
        const headerRow = wrap.querySelector('thead tr');
        if (headerRow) {
            headerRow.style.background = accent;
        }
        const watermarkEl = wrap.querySelector('.cm-watermark-layer');
        if (watermarkEl) {
            watermarkEl.style.display = showWatermark ? 'block' : 'none';
        }
        const tbody = wrap.querySelector('tbody');
        if (tbody) {
            const dataRows = Array.from(tbody.querySelectorAll('tr')).filter(tr => !tr.hasAttribute('data-pad-row'));
            const existingPadRows = dataRows.filter(tr => tr.textContent.trim() === '');
            const realRows = dataRows.filter(tr => tr.textContent.trim() !== '');
            tbody.innerHTML = '';
            realRows.forEach(tr => tbody.appendChild(tr));
            const targetPad = Math.max(0, minRows - realRows.length);
            const cellBorder = 'border-bottom: 1px dotted #4b5563; border-right: 1px dotted #4b5563;';
            const lastCellBorder = 'border-bottom: 1px dotted #4b5563; border-right: none;';
            for (let i = 0; i < targetPad; i++) {
                const tr = document.createElement('tr');
                tr.setAttribute('data-pad-row', '1');
                tr.innerHTML = `<td style="padding:4px 5px;height:30px;${cellBorder}">&nbsp;</td>`
                    + `<td style="padding:4px 8px;height:30px;${cellBorder}">&nbsp;</td>`
                    + `<td style="padding:4px 5px;height:30px;${cellBorder}">&nbsp;</td>`
                    + `<td style="padding:4px 6px;height:30px;${cellBorder}">&nbsp;</td>`
                    + `<td style="padding:4px 8px;height:30px;${lastCellBorder}">&nbsp;</td>`;
                tbody.appendChild(tr);
            }
            if (existingPadRows.length === 0 && targetPad === 0) {
                // intentionally left empty
            }
        }
        return wrap.innerHTML;
    }

    function buildLiveSampleData() {
        const accentRaw = document.getElementById('accent_color')?.value || '';
        const darkRaw = document.getElementById('dark_color')?.value || '';
        const accent = /^#[0-9a-fA-F]{6}$/.test(accentRaw) ? accentRaw : defaultAccentColor;
        const dark = /^#[0-9a-fA-F]{6}$/.test(darkRaw) ? darkRaw : defaultDarkColor;
        const minRows = Math.max(0, Math.min(30, parseInt(document.getElementById('min_rows')?.value || '14', 10) || 0));
        const showLogo = !!document.getElementById('show_logo')?.checked;
        const showQr = !!document.getElementById('show_qr_code')?.checked;
        const showWatermark = !!document.getElementById('show_watermark')?.checked;
        const showCornerAccent = !!document.getElementById('show_corner_accent')?.checked;
        const sigLeft = document.getElementById('signature_left_label')?.value || defaultSigLeft;
        const sigRight = document.getElementById('signature_right_label')?.value || defaultSigRight;

        const data = Object.assign({}, previewSampleData);
        data['{{accent_color}}'] = accent;
        data['{{dark_color}}'] = dark;
        data['{{corner_accent}}'] = recolorCornerAccent(accent, dark, showCornerAccent);
        data['{{signature_left_label}}'] = escapeHtml(sigLeft);
        data['{{signature_right_label}}'] = escapeHtml(sigRight);
        if (!showLogo) {
            data['{{store_logo}}'] = '';
        }
        if (!showQr) {
            data['{{qr_code}}'] = '';
        }
        if (!showWatermark) {
            data['{{store_watermark}}'] = '';
        }
        data['{{cash_memo_items}}'] = rebuildItemsTableRows(data['{{cash_memo_items}}'], accent, showWatermark, minRows);

        return data;
    }

    function renderTemplateString(str, data) {
        if (!str) {
            return '';
        }
        let result = str;
        for (const [key, val] of Object.entries(data)) {
            result = result.split(key).join(val);
        }
        return result;
    }

    function updatePreview() {
        const width = parseInt(document.getElementById('width')?.value || '80', 10) || 80;
        const rawFont = document.getElementById('font_family')?.value || 'Arial';
        const fontFamily = allowedFonts.includes(rawFont) ? rawFont : 'Arial';
        const fontSize = Math.max(8, Math.min(24, parseInt(document.getElementById('font_size')?.value || '12', 10) || 12));
        const layoutType = document.getElementById('layout_type')?.value || 'thermal';

        const frame = document.getElementById('previewSandboxFrame');
        const viewport = document.getElementById('previewViewport');
        const badge = document.getElementById('previewWidthBadge');

        const isFullPage = layoutType === 'cash_memo' || width >= a5MinWidth;
        const nativeWidth = isFullPage ? Math.round(width * 3.78) : Math.min(360, Math.max(220, Math.round(width * 4)));
        const nativeHeight = isFullPage ? Math.round(nativeWidth * 1.414) : 560;

        if (badge) {
            const pSize = paperSizeForWidth(width).toUpperCase();
            badge.textContent = `${width}mm · ${pSize === 'THERMAL' ? 'Thermal' : pSize}`;
        }

        if (!frame || !viewport) {
            return;
        }

        const data = buildLiveSampleData();
        const headerHtml = renderTemplateString(document.getElementById('header_template')?.value || '', data);
        const bodyHtml = renderTemplateString(document.getElementById('body_template')?.value || '', data);
        const footerHtml = renderTemplateString(document.getElementById('footer_template')?.value || '', data);
        const sheetPadding = isFullPage ? '18px 28px 22px 28px' : '16px';

        // Sandboxed iframe srcdoc prevents any stored/DOM XSS execution inside the admin origin.
        frame.srcdoc = `<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
            * { box-sizing: border-box; }
            html, body { margin: 0; padding: 0; background: #fff; font-family: '${fontFamily}', 'Noto Sans Bengali', sans-serif; font-size: ${fontSize}px; color: #111827; line-height: 1.4; }
            .sheet { width: ${nativeWidth}px; padding: ${sheetPadding}; position: relative; overflow: hidden; margin: 0 auto; }
            table { width: 100%; border-collapse: collapse; }
        </style></head><body><div class="sheet">${headerHtml}<div style="margin: 6px 0;">${bodyHtml}</div>${footerHtml}</div></body></html>`;

        const scaleBox = document.getElementById('previewScaleBox');
        const availableWidth = Math.max(240, viewport.clientWidth - 24);
        const scale = nativeWidth > availableWidth ? (availableWidth / nativeWidth) : 1;
        const scaledWidth = Math.round(nativeWidth * scale);
        const scaledHeight = Math.round(nativeHeight * scale);
        frame.style.width = nativeWidth + 'px';
        frame.style.height = nativeHeight + 'px';
        frame.style.transform = `scale(${scale.toFixed(4)})`;
        if (scaleBox) {
            scaleBox.style.width = scaledWidth + 'px';
            scaleBox.style.height = scaledHeight + 'px';
        }
        viewport.style.height = (scaledHeight + 24) + 'px';
    }

    document.addEventListener('DOMContentLoaded', function() {
        const hasContent = (document.getElementById('header_template')?.value.trim() !== '' || document.getElementById('body_template')?.value.trim() !== '');
        if (!isEditMode && !hasContent) {
            applyTemplatePreset(defaultThermalLayout);
        } else {
            updatePreview();
        }
        window.addEventListener('resize', updatePreview);
    });
@endverbatim
</script>
