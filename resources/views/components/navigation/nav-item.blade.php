@props([
    'label',
    'icon',
    'href',
    'active' => false,
    'count' => null,
])

<a href="{{ $href }}"
    @if ($active) aria-current="page" @endif
    {{ $attributes->class([
        'flex min-h-control-height items-center gap-3 rounded-control px-3 py-2 text-body font-medium transition-colors',
        'bg-primary text-white hover:bg-primary-hover' => $active,
        'text-text-secondary hover:bg-primary-light hover:text-primary' => ! $active,
    ]) }}>
    <x-ui.icon :name="$icon" />
    <span class="min-w-0 flex-1">{{ $label }}</span>
    @if ($count !== null && $count > 0)
        <span @class([
            'shrink-0 rounded-full px-2 py-0.5 text-caption font-semibold tabular-nums',
            'bg-white text-primary' => $active,
            'bg-primary-light text-primary' => ! $active,
        ])>{{ $count }}</span>
    @endif
</a>
