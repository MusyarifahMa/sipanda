@props(['id', 'title', 'description' => null, 'size' => 'md'])

@php
    $sizes = ['sm' => 'max-w-sm', 'md' => 'max-w-auth-card', 'lg' => 'max-w-2xl'];
@endphp

<dialog id="{{ $id }}" data-sipanda-modal aria-labelledby="{{ $id }}-title"
    @if ($description) aria-describedby="{{ $id }}-description" @endif
    {{ $attributes->class([
        'fixed inset-0 m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] overflow-y-auto rounded-modal border border-border bg-surface p-0 text-text-primary shadow-modal backdrop:bg-black/40',
        $sizes[$size] ?? $sizes['md'],
    ]) }}>
    <header class="flex items-start justify-between gap-4 border-b border-border-light px-6 py-4">
        <div class="min-w-0">
            <h2 id="{{ $id }}-title" class="text-section-heading">{{ $title }}</h2>
            @if ($description)
                <p id="{{ $id }}-description" class="mt-1 text-body text-text-secondary">{{ $description }}</p>
            @endif
        </div>
        <x-ui.icon-button name="x" label="Tutup dialog" variant="ghost" data-modal-close />
    </header>
    <div class="p-6">{{ $slot }}</div>
    @isset($footer)
        <footer class="flex flex-wrap justify-end gap-2 border-t border-border-light bg-sidebar px-6 py-4">
            {{ $footer }}
        </footer>
    @endisset
</dialog>
