@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex gap-2 items-center justify-between">

        @if ($paginator->onFirstPage())
            <span class="inline-flex items-center px-4 py-2 text-sm font-medium text-muted bg-surface border border-line-strong cursor-not-allowed leading-5 rounded-lg">
                {!! __('pagination.previous') !!}
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex items-center px-4 py-2 text-sm font-medium text-ink bg-surface border border-line-strong leading-5 rounded-lg hover:text-ink focus:outline-none focus:ring ring-brand/40 focus:border-brand active:bg-tint active:text-ink transition ease-in-out duration-150 hover:bg-tint">
                {!! __('pagination.previous') !!}
            </a>
        @endif

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex items-center px-4 py-2 text-sm font-medium text-ink bg-surface border border-line-strong leading-5 rounded-lg hover:text-ink focus:outline-none focus:ring ring-brand/40 focus:border-brand active:bg-tint active:text-ink transition ease-in-out duration-150 hover:bg-tint">
                {!! __('pagination.next') !!}
            </a>
        @else
            <span class="inline-flex items-center px-4 py-2 text-sm font-medium text-muted bg-surface border border-line-strong cursor-not-allowed leading-5 rounded-lg">
                {!! __('pagination.next') !!}
            </span>
        @endif

    </nav>
@endif
