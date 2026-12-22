@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'disabled' => false,
    'icon' => null,
])

@php
    $variants = [
        'primary' => 'border-transparent bg-primary text-white hover:bg-primary-hover',
        'secondary' => 'border-border bg-surface text-text-primary hover:bg-sidebar',
        'danger' => 'border-transparent bg-danger text-white hover:bg-red-800',
        'ghost' => 'border-transparent bg-transparent text-primary hover:bg-primary-light',
    ];
    $sizes = [
        'sm' => 'min-h-8 px-3 text-caption',
        'md' => 'min-h-control-height px-4 text-body',
        'lg' => 'min-h-12 px-5 text-body',
    ];
@endphp

<button type="{{ $type }}" @disabled($disabled)
    {{ $attributes->class([
        'inline-flex items-center justify-center gap-2 rounded-control border font-medium',
        'transition-colors disabled:cursor-not-allowed disabled:opacity-50',
        $variants[$variant] ?? $variants['primary'],
        $sizes[$size] ?? $sizes['md'],
    ]) }}>
    @if ($icon)
        <x-ui.icon :name="$icon" :size="$size === 'sm' ? 'sm' : 'md'" />
    @endif
    {{ $slot }}
</button>
