@extends('layouts.app')

@section('title', 'Documentation')

@section('content')
@include('docs.partials.panel-doc-styles')

<div class="p-4 sm:p-6 lg:p-8">
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-gray-900">Documentation</h2>
        <p class="mt-1 text-sm text-gray-600">Guides for features your account can access. Sections you do not have permission for are hidden.</p>
    </div>

    <nav class="panel-doc-nav-mobile" id="panel-doc-nav-mobile" aria-label="Documentation sections">
        @foreach($sections as $section)
            <a href="#{{ $section['id'] }}" data-section-id="{{ $section['id'] }}">
                <i class="fa-solid {{ $section['icon'] }} text-[10px] opacity-70"></i>
                {{ $section['title'] }}
            </a>
        @endforeach
    </nav>

    <div class="panel-doc-layout">
        <aside class="panel-doc-nav panel-doc-nav-desktop bg-white rounded-xl border border-gray-200 shadow-sm p-3" id="panel-doc-nav-desktop">
            <p class="px-3 py-2 text-xs font-bold uppercase tracking-wider text-gray-500">Contents</p>
            <nav class="space-y-0.5" id="panel-doc-toc">
                @foreach($sections as $section)
                    <a href="#{{ $section['id'] }}" data-section-id="{{ $section['id'] }}">
                        <i class="fa-solid {{ $section['icon'] }} text-xs opacity-70"></i>
                        <span>{{ $section['title'] }}</span>
                    </a>
                @endforeach
            </nav>
        </aside>

        <article class="panel-doc-content bg-white rounded-xl border border-gray-200 shadow-sm p-6 sm:p-8" id="panel-doc-article">
            @include('docs.tenant._content')
        </article>
    </div>
</div>
@endsection

@push('scripts')
@include('docs.partials.panel-doc-scripts')
@endpush
