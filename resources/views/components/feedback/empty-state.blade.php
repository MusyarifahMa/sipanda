@props([
    'title' => 'Belum ada data',
    'description' => null,
    'icon' => 'folder-open',
])

<div {{ $attributes->class('flex flex-col items-center justify-center gap-2 px-6 py-12 text-center') }}>
    <span class="mb-2 grid size-12 place-items-center rounded-card bg-primary-light text-primary">
        <x-ui.icon :name="$icon" size="lg" />
    </span>
    <h3 class="text-card-heading">{{ $title }}</h3>
    @if ($description)
        <p class="max-w-md text-body text-text-secondary">{{ $description }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-3">{{ $slot }}</div>
    @endif
</div>
