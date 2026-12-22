@props(['tone' => 'neutral', 'icon' => null])

@php
    $tones = [
        'success' => 'bg-success-light text-success',
        'warning' => 'bg-warning-light text-warning',
        'danger' => 'bg-danger-light text-danger',
        'info' => 'bg-info-light text-info',
        'neutral' => 'bg-neutral-status-light text-neutral-status',
    ];
@endphp

<span {{ $attributes->class([
    'inline-flex max-w-full items-center gap-1 rounded-badge px-2 py-1 text-caption font-medium',
    $tones[$tone] ?? $tones['neutral'],
]) }}>
    @if ($icon)
        <x-ui.icon :name="$icon" size="sm" />
    @endif
    {{ $slot }}
</span>
