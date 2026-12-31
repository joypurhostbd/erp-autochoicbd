@if(isset($products) && $products instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $products->total() > 0)
    <div class="flex flex-col sm:flex-row items-center justify-between gap-4 py-1">
        <!-- Info text -->
        <div class="text-sm text-gray-700">
            Showing <span class="font-semibold text-gray-900">{{ $products->firstItem() ?? 0 }}</span>
            to <span class="font-semibold text-gray-900">{{ $products->lastItem() ?? 0 }}</span>
            of <span class="font-semibold text-gray-900">{{ $products->total() }}</span> products
        </div>

        @if($products->hasPages())
        <!-- Navigation Buttons -->
        <nav class="inline-flex rounded-lg shadow-sm -space-x-px" aria-label="Pagination">
            {{-- Previous Page Link --}}
            @if ($products->onFirstPage())
                <span class="relative inline-flex items-center px-3 py-2 rounded-l-lg border border-gray-300 bg-gray-100 text-sm font-medium text-gray-400 cursor-not-allowed">
                    <i class="fas fa-chevron-left text-xs mr-1"></i> Prev
                </span>
            @else
                <a href="{{ $products->previousPageUrl() }}" class="relative inline-flex items-center px-3 py-2 rounded-l-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 focus:z-10 focus:outline-none focus:ring-1 focus:ring-orange-500 focus:border-orange-500 transition-colors">
                    <i class="fas fa-chevron-left text-xs mr-1"></i> Prev
                </a>
            @endif

            {{-- Pagination Elements --}}
            @foreach ($products->getUrlRange(1, $products->lastPage()) as $page => $url)
                @if ($page == $products->currentPage())
                    <span aria-current="page" class="z-10 bg-orange-500 border-orange-500 text-white relative inline-flex items-center px-4 py-2 border text-sm font-bold">
                        {{ $page }}
                    </span>
                @elseif($page == 1 || $page == $products->lastPage() || abs($page - $products->currentPage()) <= 2)
                    <a href="{{ $url }}" class="bg-white border-gray-300 text-gray-700 hover:bg-gray-50 relative inline-flex items-center px-4 py-2 border text-sm font-medium transition-colors">
                        {{ $page }}
                    </a>
                @elseif(abs($page - $products->currentPage()) == 3)
                    <span class="relative inline-flex items-center px-3 py-2 border border-gray-300 bg-gray-50 text-sm font-medium text-gray-500">
                        ...
                    </span>
                @endif
            @endforeach

            {{-- Next Page Link --}}
            @if ($products->hasMorePages())
                <a href="{{ $products->nextPageUrl() }}" class="relative inline-flex items-center px-3 py-2 rounded-r-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 focus:z-10 focus:outline-none focus:ring-1 focus:ring-orange-500 focus:border-orange-500 transition-colors">
                    Next <i class="fas fa-chevron-right text-xs ml-1"></i>
                </a>
            @else
                <span class="relative inline-flex items-center px-3 py-2 rounded-r-lg border border-gray-300 bg-gray-100 text-sm font-medium text-gray-400 cursor-not-allowed">
                    Next <i class="fas fa-chevron-right text-xs ml-1"></i>
                </span>
            @endif
        </nav>
        @endif
    </div>
@endif
