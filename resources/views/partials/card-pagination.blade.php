@if(isset($paginator) && $paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $paginator->total() > 0)
    <div class="px-4 py-3 bg-slate-50/70 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
        <!-- Record Count Info -->
        <div class="font-medium text-slate-600 order-2 sm:order-1 text-center sm:text-left">
            Showing <span class="font-bold text-slate-900 font-mono">{{ $paginator->firstItem() ?? 0 }}</span>
            to <span class="font-bold text-slate-900 font-mono">{{ $paginator->lastItem() ?? 0 }}</span>
            of <span class="font-bold text-slate-900 font-mono">{{ number_format($paginator->total()) }}</span> {{ $itemName ?? 'items' }}
        </div>

        @if($paginator->hasPages())
        <!-- Navigation Controls -->
        <nav class="inline-flex items-center gap-1 order-1 sm:order-2" aria-label="Pagination">
            {{-- Previous Page Link --}}
            @if ($paginator->onFirstPage())
                <span class="inline-flex items-center justify-center px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-100 text-slate-400 text-2xs font-semibold cursor-not-allowed select-none">
                    <i class="fas fa-chevron-left text-3xs mr-1"></i> Prev
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="inline-flex items-center justify-center px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 hover:border-slate-300 text-2xs font-semibold shadow-2xs transition-colors">
                    <i class="fas fa-chevron-left text-3xs mr-1"></i> Prev
                </a>
            @endif

            {{-- Compact Page Range on SM/MD+ --}}
            <div class="hidden sm:inline-flex items-center gap-1">
                @foreach ($paginator->getUrlRange(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span aria-current="page" class="w-7 h-7 flex items-center justify-center rounded-lg bg-orange-500 text-white font-bold text-2xs shadow-2xs">
                            {{ $page }}
                        </span>
                    @else
                        <a href="{{ $url }}" class="w-7 h-7 flex items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 hover:border-slate-300 font-semibold text-2xs transition-colors">
                            {{ $page }}
                        </a>
                    @endif
                @endforeach
            </div>

            {{-- Mobile Current/Total Indicator --}}
            <span class="sm:hidden text-2xs font-mono text-slate-600 px-1.5">
                {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}
            </span>

            {{-- Next Page Link --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="inline-flex items-center justify-center px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 hover:border-slate-300 text-2xs font-semibold shadow-2xs transition-colors">
                    Next <i class="fas fa-chevron-right text-3xs ml-1"></i>
                </a>
            @else
                <span class="inline-flex items-center justify-center px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-100 text-slate-400 text-2xs font-semibold cursor-not-allowed select-none">
                    Next <i class="fas fa-chevron-right text-3xs ml-1"></i>
                </span>
            @endif
        </nav>
        @endif
    </div>
@endif
