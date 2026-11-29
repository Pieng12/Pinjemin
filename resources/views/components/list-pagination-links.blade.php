@if($paginator->hasPages())
    @php
        $controlClass = 'min-h-11 min-w-11 shrink-0 items-center justify-center rounded-md border border-zinc-200 bg-white px-2 text-sm font-medium text-zinc-700 hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700 aria-disabled:pointer-events-none aria-disabled:bg-zinc-50 aria-disabled:text-zinc-400';
    @endphp
    <nav aria-label="{{ __('Pagination Navigation') }}" class="flex max-w-full flex-wrap items-center gap-1.5 @min-[32rem]/list:ms-auto @min-[32rem]/list:justify-end">
        <a @if($paginator->previousPageUrl()) href="{{ $paginator->previousPageUrl() }}" rel="prev" @else role="link" aria-disabled="true" @endif
            class="inline-flex {{ $controlClass }}" aria-label="Sebelumnya">
            <span aria-hidden="true" class="text-xl leading-none">‹</span>
        </a>

        <span class="px-2 text-sm tabular-nums text-zinc-600 @min-[32rem]/list:hidden" aria-current="page">
            Halaman {{ $paginator->currentPage() }}/{{ $paginator->lastPage() }}
        </span>

        @foreach($elements as $element)
            @if(is_string($element))
                <span class="hidden px-1 text-sm text-zinc-500 @min-[32rem]/list:inline" aria-hidden="true">{{ $element }}</span>
            @else
                @foreach($element as $page => $url)
                    @if($page === $paginator->currentPage())
                        <span aria-current="page" class="hidden min-h-11 min-w-11 items-center justify-center rounded-md border border-brand-100 bg-brand-50 px-2 text-sm font-semibold text-brand-700 @min-[32rem]/list:inline-flex">
                            {{ $page }}
                        </span>
                    @else
                        <a href="{{ $url }}" class="{{ $controlClass }} hidden @min-[32rem]/list:inline-flex" aria-label="{{ __('Go to page :page', ['page' => $page]) }}">
                            {{ $page }}
                        </a>
                    @endif
                @endforeach
            @endif
        @endforeach

        <a @if($paginator->nextPageUrl()) href="{{ $paginator->nextPageUrl() }}" rel="next" @else role="link" aria-disabled="true" @endif
            class="inline-flex {{ $controlClass }}" aria-label="Berikutnya">
            <span aria-hidden="true" class="text-xl leading-none">›</span>
        </a>
    </nav>
@endif
