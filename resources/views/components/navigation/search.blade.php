@props([
    'id',
    'placeholder' => 'Cari dokumen...',
    'searchUrl' => null,
])

<form role="search"
    @if ($searchUrl) method="GET" action="{{ $searchUrl }}" @else method="dialog" data-sipanda-preview-search @endif
    {{ $attributes->class('relative') }}>
    <label for="{{ $id }}" class="sr-only">Cari dalam aplikasi</label>
    <div class="relative">
        <x-forms.input
            :id="$id"
            name="q"
            type="search"
            :placeholder="$placeholder"
            autocomplete="off"
            class="pr-12"
        />
        <button type="submit" aria-label="Cari" class="absolute right-1 top-1/2 grid size-8 -translate-y-1/2 place-items-center rounded-control text-text-secondary hover:bg-sidebar">
            <x-ui.icon name="search" />
        </button>
    </div>
    @unless ($searchUrl)
        <p data-sipanda-search-status role="status" class="sr-only"></p>
    @endunless
</form>
