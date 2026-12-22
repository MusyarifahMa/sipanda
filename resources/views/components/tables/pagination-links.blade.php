@if ($paginator->hasPages())
    <nav aria-label="Navigasi halaman" class="flex flex-wrap items-center gap-1">
        @if ($paginator->onFirstPage())
            <span aria-disabled="true" class="rounded-control border border-border-light px-2 py-1 text-text-muted">Sebelumnya</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="rounded-control border border-border px-2 py-1 hover:bg-sidebar">Sebelumnya</a>
        @endif
        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="px-2 py-1">{{ $element }}</span>
            @elseif (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span aria-current="page" class="rounded-control border border-primary bg-primary px-2 py-1 font-medium text-white">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" aria-label="Halaman {{ $page }}" class="rounded-control border border-border px-2 py-1 hover:bg-sidebar">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="rounded-control border border-border px-2 py-1 hover:bg-sidebar">Berikutnya</a>
        @else
            <span aria-disabled="true" class="rounded-control border border-border-light px-2 py-1 text-text-muted">Berikutnya</span>
        @endif
    </nav>
@endif
