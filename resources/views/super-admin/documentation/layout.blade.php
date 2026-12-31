@extends('layouts.super-admin')

@section('doc_embedded')
@endsection

@section('content')
@php
    $docLinks = array_map(static function (array $link): array {
        return array_merge($link, [
            'url' => route($link['route']),
        ]);
    }, $docLinks ?? []);
    $isDocLinkActive = static function (array $link): bool {
        return request()->routeIs($link['route']);
    };
    $docIndexUrl = route('super-admin.documentation.index');
@endphp

@include('docs.partials.panel-doc-styles')

<div class="panel-doc-page">
    <header class="mb-6">
        <h2 class="text-2xl font-bold text-gray-900">@yield('doc_heading')</h2>
        <p class="mt-1 text-sm text-gray-600 max-w-3xl">@yield('doc_subheading')</p>
        @hasSection('doc_meta')
        <div class="mt-4 flex flex-wrap gap-2">
            @yield('doc_meta')
        </div>
        @endif
    </header>

    <nav class="panel-doc-guide-nav" aria-label="Documentation guides">
        <a href="{{ $docIndexUrl }}" class="{{ request()->routeIs('super-admin.documentation.index') ? 'is-active' : '' }}">
            <i class="fas fa-book-open text-[10px] opacity-70"></i>
            All guides
        </a>
        @foreach($docLinks as $link)
            <a href="{{ $link['url'] }}" class="{{ $isDocLinkActive($link) ? 'is-active' : '' }}">
                <i class="fas {{ $link['icon'] }} text-[10px] opacity-70"></i>
                {{ $link['label'] }}
            </a>
        @endforeach
    </nav>

    @hasSection('sidebar')
    <nav class="panel-doc-nav-mobile" id="panel-doc-nav-mobile" aria-label="On this page">
        @yield('sidebar')
    </nav>
    @endif

    <div class="panel-doc-layout">
        @hasSection('sidebar')
        <aside class="panel-doc-nav panel-doc-nav-desktop bg-white rounded-xl border border-gray-200 shadow-sm p-3" id="panel-doc-nav-desktop">
            <p class="px-3 py-2 text-xs font-bold uppercase tracking-wider text-gray-500">Contents</p>
            <nav class="space-y-0.5" id="panel-doc-toc">
                @yield('sidebar')
            </nav>
        </aside>
        @endif

        <article class="panel-doc-content bg-white rounded-xl border border-gray-200 shadow-sm p-6 sm:p-8" id="panel-doc-article">
            @yield('doc_body')
        </article>
    </div>
</div>

@include('docs.partials.panel-doc-scripts')
@endsection
