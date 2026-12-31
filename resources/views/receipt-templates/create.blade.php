@extends('layouts.app')

@section('title', 'Create Receipt Template')

@section('content')
<div class="px-4 sm:px-6 lg:px-8 pb-12">
    <div class="sm:flex sm:items-center justify-between pb-6 border-b border-gray-200">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Create Receipt Template</h1>
            <p class="mt-1 text-sm text-gray-500">Design a thermal POS slip or a branded A4/A5 Cash Memo invoice pad with live preview.</p>
        </div>
        <div class="mt-4 sm:mt-0 flex flex-wrap gap-2">
            <a href="{{ route('receipt-templates.index') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 transition-colors">
                Cancel
            </a>
        </div>
    </div>

    @include('receipt-templates.partials._template_form', [
        'template' => null,
        'formAction' => route('receipt-templates.store'),
        'formMethod' => 'POST',
        'submitLabel' => 'Create Template',
        'presets' => $presets,
        'variables' => $variables,
        'previewSampleData' => $previewSampleData,
    ])
</div>
@endsection
