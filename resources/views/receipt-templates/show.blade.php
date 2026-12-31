@extends('layouts.app')

@section('title', 'Receipt Template Details - ' . $template->name)

@php
    $resolved = $template->resolvedSettings();
    $paperSize = $resolved['paper_size'];
    $paperTag = $paperSize === 'thermal' ? 'Thermal' : strtoupper($paperSize);
    $safeHeader = \App\Modules\Sales\Models\ReceiptTemplate::sanitizeTemplateHtml($template->header_template) ?? '';
    $safeBody = \App\Modules\Sales\Models\ReceiptTemplate::sanitizeTemplateHtml($template->body_template) ?? '';
    $safeFooter = \App\Modules\Sales\Models\ReceiptTemplate::sanitizeTemplateHtml($template->footer_template) ?? '';
    $renderedHeader = str_replace(array_keys($previewSampleData), array_values($previewSampleData), $safeHeader);
    $renderedBody = str_replace(array_keys($previewSampleData), array_values($previewSampleData), $safeBody);
    $renderedFooter = str_replace(array_keys($previewSampleData), array_values($previewSampleData), $safeFooter);
    $isFullPage = $template->isCashMemoLayout() || $paperSize !== 'thermal';
    $nativeWidthPx = $isFullPage ? (int) round($template->width * 3.78) : min(360, max(240, (int) round($template->width * 4)));
    $nativeHeightPx = $isFullPage ? (int) round($nativeWidthPx * 1.414) : 560;
    $safeFont = \App\Modules\Sales\Models\ReceiptTemplate::sanitizeFontFamily($template->font_family);
    $safeFontSize = max(8, min(24, (int) ($template->font_size ?: 12)));
    $sheetPadding = $isFullPage ? '18px 28px 22px 28px' : '16px';
    $srcdoc = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>'
        .'* { box-sizing: border-box; }'
        ."html, body { margin: 0; padding: 0; background: #fff; font-family: '{$safeFont}', 'Noto Sans Bengali', sans-serif; font-size: {$safeFontSize}px; color: #111827; line-height: 1.4; }"
        .".sheet { width: {$nativeWidthPx}px; padding: {$sheetPadding}; position: relative; overflow: hidden; margin: 0 auto; }"
        .'table { width: 100%; border-collapse: collapse; }'
        .'</style></head><body><div class="sheet">'
        .$renderedHeader.'<div style="margin: 8px 0;">'.$renderedBody.'</div>'.$renderedFooter
        .'</div></body></html>';
@endphp

@section('content')
<div class="px-4 sm:px-6 lg:px-8 pb-12">
    <div class="sm:flex sm:items-center">
        <div class="sm:flex-auto">
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-2xl font-semibold text-gray-900">{{ $template->name }}</h1>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $template->isCashMemoLayout() ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-700' }}">
                    {{ $template->isCashMemoLayout() ? 'Cash Memo' : 'Thermal' }}
                </span>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700">
                    {{ $template->width }}mm &middot; {{ $paperTag }}
                </span>
            </div>
            <p class="mt-2 text-sm text-gray-700">Live rendered preview and template configuration.</p>
        </div>
        <div class="mt-4 sm:mt-0 sm:ml-16 sm:flex-none flex gap-2">
            <a href="{{ route('receipt-templates.edit', $template->id) }}" class="inline-flex items-center justify-center rounded-lg bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-orange-700 transition-colors">
                Edit Template
            </a>
            <a href="{{ route('receipt-templates.index') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 transition-colors">
                Back to Templates
            </a>
        </div>
    </div>

    <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-12">
        <!-- Sandboxed Visual Preview -->
        <div class="lg:col-span-8">
            <div class="bg-white shadow-sm border border-gray-200 rounded-xl p-5">
                <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100">
                    <h2 class="text-base font-semibold text-gray-900">Rendered Visual Preview</h2>
                    <span class="text-xs text-gray-500">Sandboxed &middot; Live store profile</span>
                </div>
                <div id="showPreviewViewport" class="bg-slate-100 p-4 rounded-xl flex justify-center items-start overflow-hidden" style="min-height: 460px;">
                    <div id="showPreviewScaleBox" class="relative overflow-hidden bg-white shadow-md border border-gray-200 flex-shrink-0" style="width: {{ $nativeWidthPx }}px; height: {{ $nativeHeightPx }}px;">
                        <iframe id="showPreviewFrame" sandbox="" title="Receipt template visual preview" srcdoc="{{ $srcdoc }}" style="position: absolute; top: 0; left: 0; width: {{ $nativeWidthPx }}px; height: {{ $nativeHeightPx }}px; border: 0; transform-origin: top left;"></iframe>
                    </div>
                </div>
            </div>
        </div>

        <!-- Metadata & Actions -->
        <div class="lg:col-span-4 space-y-6">
            <div class="bg-white shadow-sm border border-gray-200 rounded-xl p-6">
                <h2 class="text-base font-semibold text-gray-900 mb-4 pb-3 border-b border-gray-100">Template Information</h2>
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-gray-500">Layout Type</dt>
                        <dd class="font-medium text-gray-900">{{ $template->isCashMemoLayout() ? 'Cash Memo / Invoice Pad' : 'Thermal Receipt' }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-gray-500">Paper Width</dt>
                        <dd class="font-medium text-gray-900">{{ $template->width }}mm ({{ $paperTag }})</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-gray-500">Font</dt>
                        <dd class="font-medium text-gray-900">{{ $safeFont }}, {{ $safeFontSize }}px</dd>
                    </div>
                    @if($template->isCashMemoLayout())
                    <div class="flex justify-between items-center">
                        <dt class="text-gray-500">Accent / Bar</dt>
                        <dd class="flex items-center gap-2 font-mono text-xs text-gray-700">
                            <span class="inline-block w-4 h-4 rounded border border-gray-300" style="background: {{ $resolved['accent_color'] }};"></span>
                            {{ $resolved['accent_color'] }}
                            <span class="inline-block w-4 h-4 rounded border border-gray-300" style="background: {{ $resolved['dark_color'] }};"></span>
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-gray-500">Grid Rows (min)</dt>
                        <dd class="font-medium text-gray-900">{{ $resolved['min_rows'] }}</dd>
                    </div>
                    @endif
                    <div class="flex justify-between items-center">
                        <dt class="text-gray-500">Status</dt>
                        <dd class="flex items-center gap-1.5">
                            <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold {{ $template->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">
                                {{ $template->is_active ? 'Active' : 'Inactive' }}
                            </span>
                            @if($template->is_default)
                                <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold bg-orange-100 text-orange-800">Default</span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex justify-between items-center">
                        <dt class="text-gray-500">Features</dt>
                        <dd class="flex flex-wrap gap-1 justify-end">
                            @if($template->show_logo)
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs bg-blue-100 text-blue-800">Logo</span>
                            @endif
                            @if($template->isCashMemoLayout() && $resolved['show_watermark'])
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs bg-rose-100 text-rose-800">Watermark</span>
                            @endif
                            @if($template->show_qr_code)
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs bg-purple-100 text-purple-800">QR Code</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>

            <div class="bg-white shadow-sm border border-gray-200 rounded-xl p-6">
                <h2 class="text-base font-semibold text-gray-900 mb-4 pb-3 border-b border-gray-100">Actions</h2>
                <div class="space-y-3">
                    <a href="{{ route('receipt-templates.edit', $template->id) }}" class="w-full inline-flex justify-center items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50">
                        Edit Template
                    </a>
                    <a href="{{ route('settings.index') }}#store-profile" class="w-full inline-flex justify-center items-center rounded-lg border border-orange-200 bg-orange-50 px-4 py-2 text-sm font-medium text-orange-700 hover:bg-orange-100">
                        Edit Store Branding &amp; Contact
                    </a>
                    @if(!$template->is_default)
                    <form action="{{ route('receipt-templates.destroy', $template->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this template?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full inline-flex justify-center items-center rounded-lg border border-transparent bg-red-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-red-700">
                            Delete Template
                        </button>
                    </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function fitShowPreview() {
        const viewport = document.getElementById('showPreviewViewport');
        const scaleBox = document.getElementById('showPreviewScaleBox');
        const frame = document.getElementById('showPreviewFrame');
        if (!viewport || !scaleBox || !frame) {
            return;
        }
        const nativeWidth = {{ $nativeWidthPx }};
        const nativeHeight = {{ $nativeHeightPx }};
        const availableWidth = Math.max(240, viewport.clientWidth - 32);
        const scale = nativeWidth > availableWidth ? (availableWidth / nativeWidth) : 1;
        const scaledWidth = Math.round(nativeWidth * scale);
        const scaledHeight = Math.round(nativeHeight * scale);
        frame.style.transform = `scale(${scale.toFixed(4)})`;
        scaleBox.style.width = scaledWidth + 'px';
        scaleBox.style.height = scaledHeight + 'px';
        viewport.style.height = (scaledHeight + 32) + 'px';
    }
    document.addEventListener('DOMContentLoaded', fitShowPreview);
    window.addEventListener('resize', fitShowPreview);
</script>
@endsection
