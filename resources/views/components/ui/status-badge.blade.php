@props(['label', 'tone' => 'neutral', 'icon' => null])

@php
    $semantic = match ($label) {
        'Disetujui' => ['success', 'circle-check'],
        'Ditolak' => ['danger', 'circle-x'],
        'Menunggu Persetujuan' => ['warning', 'clock'],
        'Perlu Revisi' => ['info', 'pencil'],
        default => [$tone, $icon],
    };
    [$tone, $icon] = $semantic;
@endphp

<x-ui.badge :tone="$tone" :icon="$icon" {{ $attributes }}>
    {{ $label }}
</x-ui.badge>
