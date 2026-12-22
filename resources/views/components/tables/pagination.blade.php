@props(['paginator'])

@if ($paginator->hasPages())
    <div {{ $attributes->class('flex flex-col gap-3 text-caption text-text-secondary sm:flex-row sm:items-center sm:justify-between') }}>
        @if ($paginator instanceof \Illuminate\Pagination\LengthAwarePaginator)
            <p>Menampilkan {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} dari {{ $paginator->total() }} data</p>
            {{ $paginator->links('components.tables.pagination-links') }}
        @else
            <div class="w-full">{{ $paginator->links() }}</div>
        @endif
    </div>
@endif
