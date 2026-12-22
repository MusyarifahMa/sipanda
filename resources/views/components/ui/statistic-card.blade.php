@props([
    'label',
    'value',
    'description' => null,
    'icon' => 'file-text',
    'tone' => 'success',
])

@php
    $tones = [
        'success' => 'bg-success-light text-success',
        'warning' => 'bg-warning-light text-warning',
        'danger' => 'bg-danger-light text-danger',
        'info' => 'bg-info-light text-info',
        'neutral' => 'bg-neutral-status-light text-neutral-status',
    ];
@endphp

<x-ui.card {{ $attributes }}>
    <div class="flex items-center justify-between gap-4">
        <div class="min-w-0 space-y-1">
            <p class="text-caption font-medium text-text-secondary">{{ $label }}</p>
            <p class="text-statistic font-semibold tabular-nums">{{ $value }}</p>
            @if ($description !== null)
                <p class="text-caption text-text-muted">{{ $description }}</p>
            @endif
        </div>
        <span class="grid size-11 shrink-0 place-items-center rounded-control {{ $tones[$tone] ?? $tones['neutral'] }}">
            <x-ui.icon :name="$icon" size="lg" />
        </span>
    </div>
</x-ui.card>
