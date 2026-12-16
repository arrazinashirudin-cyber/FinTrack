@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('pagination.navigation') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-muted dark:text-haze">
            {{ __('pagination.showing') }}
            @if ($paginator->firstItem())
                <span class="font-medium text-ink dark:text-mist">{{ $paginator->firstItem() }}</span>
                {{ __('pagination.to') }}
                <span class="font-medium text-ink dark:text-mist">{{ $paginator->lastItem() }}</span>
            @else
                {{ $paginator->count() }}
            @endif
            {{ __('pagination.of') }}
            <span class="font-medium text-ink dark:text-mist">{{ $paginator->total() }}</span>
            {{ __('pagination.results') }}
        </p>

        <div class="flex flex-wrap items-center gap-2">
            @if ($paginator->onFirstPage())
                <span class="inline-flex min-h-11 items-center rounded-md border border-line px-3 text-sm text-silver dark:rounded-[6px] dark:border-line-dark dark:text-[#555C68]">
                    {!! __('pagination.previous') !!}
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex min-h-11 items-center rounded-md border border-line bg-surface px-3 text-sm font-medium text-ink hover:bg-canvas dark:rounded-[6px] dark:border-line-dark dark:bg-elevated dark:text-mist dark:hover:bg-panel">
                    {!! __('pagination.previous') !!}
                </a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 text-sm text-muted dark:text-haze">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-md bg-ink px-3 text-sm font-medium text-white dark:rounded-[6px] dark:bg-mist dark:text-night">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-md border border-line bg-surface px-3 text-sm text-ink hover:bg-canvas dark:rounded-[6px] dark:border-line-dark dark:bg-elevated dark:text-mist dark:hover:bg-panel" aria-label="{{ __('pagination.go_to_page', ['page' => $page]) }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex min-h-11 items-center rounded-md border border-line bg-surface px-3 text-sm font-medium text-ink hover:bg-canvas dark:rounded-[6px] dark:border-line-dark dark:bg-elevated dark:text-mist dark:hover:bg-panel">
                    {!! __('pagination.next') !!}
                </a>
            @else
                <span class="inline-flex min-h-11 items-center rounded-md border border-line px-3 text-sm text-silver dark:rounded-[6px] dark:border-line-dark dark:text-[#555C68]">
                    {!! __('pagination.next') !!}
                </span>
            @endif
        </div>
    </nav>
@endif
