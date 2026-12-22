@props([
    'name',
    'label',
    'variant' => 'secondary',
    'type' => 'button',
    'disabled' => false,
])

<x-ui.button :variant="$variant" :type="$type" :disabled="$disabled"
    {{ $attributes->class('size-control-height min-w-control-height p-0!')->merge([
        'aria-label' => $label,
        'title' => $label,
    ]) }}>
    <x-ui.icon :name="$name" />
</x-ui.button>
