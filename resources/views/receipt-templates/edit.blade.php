@extends('layouts.app')

@section('title', 'Edit Receipt Template - ' . $template->name)

@section('content')
<div class="px-4 sm:px-6 lg:px-8 pb-12">
    <div class="sm:flex sm:items-center justify-between pb-6 border-b border-gray-200">
        <div>
            <div class="flex items-center gap-3 flex-wrap">
                <h1 class="text-2xl font-bold text-gray-900">Edit Receipt Template</h1>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $template->is_default ? 'bg-orange-100 text-orange-800' : 'bg-gray-100 text-gray-800' }}">
                    {{ $template->is_default ? 'Default Template' : 'Custom Template' }}
                </span>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $template->isCashMemoLayout() ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-700' }}">
                    {{ $template->isCashMemoLayout() ? 'Cash Memo' : 'Thermal' }}
                </span>
            </div>
            <p class="mt-1 text-sm text-gray-500">Configure layout, colors, watermark, item grid, and footer details with live preview.</p>
        </div>
        <div class="mt-4 sm:mt-0 flex flex-wrap gap-2">
            <a href="{{ route('receipt-templates.show', $template->id) }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 transition-colors">
                <svg class="w-4 h-4 mr-1.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                View Details
            </a>
            <a href="{{ route('receipt-templates.index') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 transition-colors">
                Cancel
            </a>
        </div>
    </div>

    @include('receipt-templates.partials._template_form', [
        'template' => $template,
        'formAction' => route('receipt-templates.update', $template->id),
        'formMethod' => 'PUT',
        'submitLabel' => 'Update Template',
        'presets' => $presets,
        'variables' => $variables,
        'previewSampleData' => $previewSampleData,
    ])
</div>
@endsection
