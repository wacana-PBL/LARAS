@props(['paginator', 'label' => 'data'])

@if ($paginator->hasPages())
    @php
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $start = max(1, $current - 2);
        $end = min($last, $current + 2);
        $base = 'inline-flex h-9 min-w-9 items-center justify-center gap-1.5 rounded-lg px-3 text-sm font-medium leading-5 transition-colors';
        $idle = $base.' border border-line bg-white text-ink hover:border-brand hover:bg-brand-soft hover:text-brand';
        $active = $base.' border border-brand bg-brand text-white';
        $disabled = $base.' border border-line bg-white text-muted opacity-50';
        $ellipsis = 'inline-flex h-9 min-w-9 items-center justify-center px-1 text-sm text-muted';
    @endphp

    <nav class="mt-6 flex flex-col items-center justify-between gap-4 rounded-lg border border-line bg-white px-5 py-4 sm:flex-row"
         aria-label="Navigasi halaman">
        <p class="m-0 text-sm text-slate">
            Menampilkan
            <strong class="font-medium text-ink">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</strong>
            dari <strong class="font-medium text-ink">{{ $paginator->total() }}</strong> {{ $label }}
        </p>

        <div class="flex flex-wrap items-center justify-center gap-2">
            @if ($paginator->onFirstPage())
                <span class="{{ $disabled }}" aria-disabled="true">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M15 6l-6 6 6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <span class="hidden sm:inline">Sebelumnya</span>
                </span>
            @else
                <a class="{{ $idle }}" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M15 6l-6 6 6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <span class="hidden sm:inline">Sebelumnya</span>
                </a>
            @endif

            @if ($start > 1)
                <a class="{{ $idle }}" href="{{ $paginator->url(1) }}" aria-label="Halaman 1">1</a>
                @if ($start > 2)
                    <span class="{{ $ellipsis }}" aria-hidden="true">…</span>
                @endif
            @endif

            @for ($page = $start; $page <= $end; $page++)
                @if ($page === $current)
                    <span class="{{ $active }}" aria-current="page">{{ $page }}</span>
                @else
                    <a class="{{ $idle }}" href="{{ $paginator->url($page) }}" aria-label="Halaman {{ $page }}">{{ $page }}</a>
                @endif
            @endfor

            @if ($end < $last)
                @if ($end < $last - 1)
                    <span class="{{ $ellipsis }}" aria-hidden="true">…</span>
                @endif
                <a class="{{ $idle }}" href="{{ $paginator->url($last) }}" aria-label="Halaman {{ $last }}">{{ $last }}</a>
            @endif

            @if ($paginator->hasMorePages())
                <a class="{{ $idle }}" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya">
                    <span class="hidden sm:inline">Berikutnya</span>
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M9 6l6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </a>
            @else
                <span class="{{ $disabled }}" aria-disabled="true">
                    <span class="hidden sm:inline">Berikutnya</span>
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M9 6l6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </span>
            @endif
        </div>
    </nav>
@endif
