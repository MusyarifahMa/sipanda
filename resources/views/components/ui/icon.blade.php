
@props([
    'name',
    'size' => 'md',
])

@php
    $sizes = [
        'sm' => 'size-icon-small',
        'md' => 'size-icon-standard',
        'lg' => 'size-icon-large',
    ];

    $sizeClass = $sizes[$size] ?? $sizes['md'];
@endphp

<i
    {{ $attributes->class([
        'inline-block shrink-0',
        $sizeClass,
    ])->merge([
        'data-lucide' => $name,
        'aria-hidden' => 'true',
        'focusable' => 'false',
    ]) }}
></i>
