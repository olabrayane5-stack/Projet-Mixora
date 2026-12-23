@props(['paginator'])

@if ($paginator->hasPages())
    @php
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $start = max(1, $current - 2);
        $end = min($last, $current + 2);
        $linkClass = 'inline-flex h-9 min-w-[36px] items-center justify-center rounded-[9px] border px-2.5 text-xs font-semibold transition-colors';
    @endphp

    <nav {{ $attributes->merge(['class' => 'mt-4 flex flex-wrap items-center justify-between gap-3']) }} aria-label="Pagination">
        <p class="text-xs text-muted">
            Affichage de {{ $paginator->firstItem() }} à {{ $paginator->lastItem() }} sur {{ $paginator->total() }} résultat{{ $paginator->total() > 1 ? 's' : '' }}
        </p>

        <div class="flex flex-wrap items-center gap-1.5">
            @if ($paginator->onFirstPage())
                <span class="{{ $linkClass }} cursor-not-allowed border-line bg-white/60 text-muted/60" aria-disabled="true">
                    <x-icon name="arrow-left" class="h-3.5 w-3.5" />
                    <span class="sr-only">Page précédente</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $linkClass }} border-line bg-white text-ink hover:border-emerald-brand hover:text-emerald-brand" aria-label="Page précédente">
                    <x-icon name="arrow-left" class="h-3.5 w-3.5" />
                </a>
            @endif

            @if ($start > 1)
                <a href="{{ $paginator->url(1) }}" class="{{ $linkClass }} border-line bg-white text-ink hover:border-emerald-brand hover:text-emerald-brand" aria-label="Page 1">1</a>
                @if ($start > 2)
                    <span class="px-1 text-xs text-muted" aria-hidden="true">…</span>
                @endif
            @endif

            @for ($page = $start; $page <= $end; $page++)
                @if ($page === $current)
                    <span class="{{ $linkClass }} border-emerald-brand bg-emerald-brand text-white" aria-current="page">{{ $page }}</span>
                @else
                    <a href="{{ $paginator->url($page) }}" class="{{ $linkClass }} border-line bg-white text-ink hover:border-emerald-brand hover:text-emerald-brand" aria-label="Page {{ $page }}">{{ $page }}</a>
                @endif
            @endfor

            @if ($end < $last)
                @if ($end < $last - 1)
                    <span class="px-1 text-xs text-muted" aria-hidden="true">…</span>
                @endif
                <a href="{{ $paginator->url($last) }}" class="{{ $linkClass }} border-line bg-white text-ink hover:border-emerald-brand hover:text-emerald-brand" aria-label="Page {{ $last }}">{{ $last }}</a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $linkClass }} border-line bg-white text-ink hover:border-emerald-brand hover:text-emerald-brand" aria-label="Page suivante">
                    <x-icon name="chevron-right" class="h-3.5 w-3.5" />
                </a>
            @else
                <span class="{{ $linkClass }} cursor-not-allowed border-line bg-white/60 text-muted/60" aria-disabled="true">
                    <x-icon name="chevron-right" class="h-3.5 w-3.5" />
                    <span class="sr-only">Page suivante</span>
                </span>
            @endif
        </div>
    </nav>
@endif
