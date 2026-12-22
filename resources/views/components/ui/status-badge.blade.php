@props(['label', 'tone' => 'neutral', 'icon' => null])

<x-ui.badge :tone="$tone" :icon="$icon" {{ $attributes }}>
    {{ $label }}
</x-ui.badge>
