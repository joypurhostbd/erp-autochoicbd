@php
    $embeddedPanel = $embeddedPanel ?? false;
    $docLinks = $docLinks ?? [];
    $isDocLinkActive = $isDocLinkActive ?? static function (array $link): bool {
        return request()->routeIs($link['route'] ?? '_none_')
            || (! empty($link['route_alt']) && request()->routeIs($link['route_alt']));
    };
    $docIndexUrl = $docIndexUrl ?? null;
    $docsPanelFooterNote = $docsPanelFooterNote ?? 'Direct URL documentation — accessible without signing in and not linked from application menus.';
@endphp

<div class="doc-surface {{ $embeddedPanel ? 'doc-panel-embedded' : '' }}">
    <div id="reading-progress" class="{{ $embeddedPanel ? '' : 'fixed top-0 left-0 z-50 h-1 w-full' }}"></div>

    @unless($embeddedPanel)
    <header class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/90 backdrop-blur-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between gap-3 py-3">
                <a href="{{ url('/') }}" class="flex items-center gap-3 min-w-0 shrink-0">
                    @if(!empty($logoUrl))
                        <img src="{{ $logoUrl }}" alt="{{ $brandName ?? config('app.name') }}" class="h-9 w-auto max-w-[140px] object-contain">
                    @else
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl text-white shadow-soft" style="background: var(--brand);">
                            <i class="fa-solid fa-book-open text-sm"></i>
                        </span>
                    @endif
                    <div class="min-w-0 hidden sm:block">
                        <p class="text-sm font-bold text-slate-900 truncate">{{ $brandName ?? config('app.name') }}</p>
                        <p class="text-xs text-slate-500">Documentation Center</p>
                    </div>
                </a>
                <div class="flex items-center gap-2 shrink-0">
                    @if(!empty($docsUserEmail))
                        <span class="hidden lg:inline text-xs text-slate-500 max-w-[160px] truncate" title="{{ $docsUserEmail }}">
                            {{ $docsUserEmail }}
                        </span>
                    @endif
                    @hasSection('sidebar')
                    <button type="button" id="toc-toggle" class="lg:hidden inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                        <i class="fa-solid fa-list-ul text-brand"></i>
                        <span class="hidden xs:inline">Contents</span>
                    </button>
                    @endif
                    @if(!empty($docsLogoutRoute) && \Illuminate\Support\Facades\Route::has($docsLogoutRoute))
                    <form method="POST" action="{{ route($docsLogoutRoute) }}">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                            <i class="fa-solid fa-right-from-bracket text-xs text-slate-400"></i>
                            <span class="hidden sm:inline">Sign out</span>
                        </button>
                    </form>
                    @endif
                </div>
            </div>
            @if(count($docLinks) > 0)
            <nav class="doc-header-nav flex items-center gap-2 overflow-x-auto pb-3 border-t border-slate-100 pt-3" aria-label="Documentation sections">
                @foreach($docLinks as $link)
                    <a href="{{ $link['url'] ?? (isset($link['route']) ? route($link['route']) : '#') }}"
                       class="doc-nav-pill shrink-0 inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border text-sm font-medium {{ $isDocLinkActive($link) ? 'is-active border-brand/30' : 'border-slate-200 text-slate-600 bg-white hover:bg-slate-50 hover:border-slate-300' }}">
                        <i class="fa-solid {{ $link['icon'] }} text-xs opacity-70"></i>
                        {{ $link['label'] }}
                    </a>
                @endforeach
            </nav>
            @endif
        </div>
    </header>
    @else
    @if(count($docLinks) > 0 || $docIndexUrl)
    <div class="doc-panel-nav">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-3">
                <nav class="doc-panel-breadcrumb" aria-label="Breadcrumb">
                    @if($docIndexUrl)
                        <a href="{{ $docIndexUrl }}"><i class="fa-solid fa-book-open text-xs opacity-60"></i> Documentation</a>
                    @else
                        <span><i class="fa-solid fa-book-open text-xs opacity-60"></i> Documentation</span>
                    @endif
                    @if(!empty($currentGuideLabel))
                        <span class="sep"><i class="fa-solid fa-chevron-right"></i></span>
                        <span class="current">{{ $currentGuideLabel }}</span>
                    @endif
                </nav>
                @hasSection('sidebar')
                <button type="button" id="toc-toggle" class="lg:hidden shrink-0 inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                    <i class="fa-solid fa-list-ul text-brand"></i>
                    On this page
                </button>
                @endif
            </div>
            <nav class="doc-header-nav flex items-center gap-2 overflow-x-auto pb-0.5" aria-label="Documentation sections">
                @if($docIndexUrl)
                    <a href="{{ $docIndexUrl }}"
                       class="doc-nav-pill shrink-0 inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border text-sm font-medium {{ request()->routeIs('super-admin.documentation.index') ? 'is-active border-brand/30' : 'border-slate-200 text-slate-600 bg-white hover:bg-slate-50 hover:border-slate-300' }}">
                        <i class="fa-solid fa-book-open text-xs opacity-70"></i>
                        All guides
                    </a>
                @endif
                @foreach($docLinks as $link)
                    <a href="{{ $link['url'] ?? route($link['route']) }}"
                       class="doc-nav-pill shrink-0 inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border text-sm font-medium {{ $isDocLinkActive($link) ? 'is-active border-brand/30' : 'border-slate-200 text-slate-600 bg-white hover:bg-slate-50 hover:border-slate-300' }}">
                        <i class="fa-solid {{ $link['icon'] }} text-xs opacity-70"></i>
                        {{ $link['label'] }}
                    </a>
                @endforeach
            </nav>
        </div>
    </div>
    @endif
    @endunless

    <section class="doc-hero border-b border-slate-200/70 {{ $embeddedPanel ? 'doc-panel-hero' : '' }}">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10 {{ $embeddedPanel ? 'doc-panel-hero-inner' : '' }}">
            <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-6">
                <div class="max-w-3xl">
                    @hasSection('doc_badge')
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold uppercase tracking-wide mb-4" style="background: var(--brand-soft); color: color-mix(in srgb, var(--brand) 75%, black);">
                        @hasSection('doc_icon')<i class="fa-solid @yield('doc_icon')"></i>@endif
                        @yield('doc_badge')
                    </span>
                    @endif
                    <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight leading-tight">
                        @yield('doc_heading')
                    </h1>
                    <p class="mt-3 text-base sm:text-lg text-slate-600 leading-relaxed max-w-2xl">
                        @yield('doc_subheading')
                    </p>
                </div>
                @hasSection('doc_meta')
                <div class="flex flex-wrap gap-3 lg:justify-end">
                    @yield('doc_meta')
                </div>
                @endif
            </div>
        </div>
    </section>

    <div class="max-w-7xl mx-auto {{ $embeddedPanel ? 'px-4 sm:px-6 lg:px-8 py-6 lg:py-8' : 'px-4 sm:px-6 lg:px-8 py-8 lg:py-10' }}">
        @if(session('error'))
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 text-red-800 text-sm px-4 py-3">
                {{ session('error') }}
            </div>
        @endif
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10">
            @hasSection('sidebar')
            <div id="toc-backdrop" class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-sm lg:hidden hidden"></div>
            <aside class="lg:col-span-3">
                <div id="doc-sidebar" class="doc-sidebar-panel lg:transform-none fixed lg:static inset-y-0 left-0 z-50 w-[min(100%,20rem)] lg:w-auto h-full lg:h-auto bg-white lg:bg-transparent shadow-2xl lg:shadow-none p-4 lg:p-0 overflow-y-auto">
                    <div class="doc-sidebar-sticky lg:sticky lg:top-28 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 shadow-soft">
                        <div class="flex items-center justify-between mb-4 lg:mb-3">
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">On this page</p>
                            <button type="button" id="toc-close" class="lg:hidden h-8 w-8 rounded-lg border border-slate-200 text-slate-500">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                        <nav id="doc-toc" class="space-y-0.5">
                            @yield('sidebar')
                        </nav>
                    </div>
                </div>
            </aside>
            @endif

            <main class="@hasSection('sidebar') lg:col-span-9 @else lg:col-span-12 @endif min-w-0">
                <article class="doc-content rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 lg:p-10 shadow-soft">
                    @yield('doc_body')
                </article>

                <footer class="doc-panel-footer mt-8 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-soft">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">Need another guide?</p>
                            <p class="text-sm text-slate-500 mt-0.5">Switch between documentation sections using the links below.</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @if($docIndexUrl)
                                <a href="{{ $docIndexUrl }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-white text-sm font-medium text-slate-700 transition-colors">
                                    <i class="fa-solid fa-book-open text-brand text-xs"></i>
                                    All guides
                                </a>
                            @endif
                            @foreach($docLinks as $link)
                                @unless($isDocLinkActive($link))
                                <a href="{{ $link['url'] ?? route($link['route']) }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-white text-sm font-medium text-slate-700 transition-colors">
                                    <i class="fa-solid {{ $link['icon'] }} text-brand text-xs"></i>
                                    {{ $link['label'] }}
                                </a>
                                @endunless
                            @endforeach
                        </div>
                    </div>
                    <p class="mt-4 pt-4 border-t border-slate-100 text-xs text-slate-400">
                        {{ $docsPanelFooterNote }}
                    </p>
                </footer>
            </main>
        </div>
    </div>
</div>

@include('docs.partials.page-scripts')
