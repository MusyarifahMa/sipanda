@props(['tone' => 'info', 'title' => null])

@php
    $tones = [
        'success' => ['border-success/20 bg-success-light text-success', 'circle-check'],
        'warning' => ['border-warning/20 bg-warning-light text-warning', 'triangle-alert'],
        'danger' => ['border-danger/20 bg-danger-light text-danger', 'circle-alert'],
        'info' => ['border-info/20 bg-info-light text-info', 'info'],
        'neutral' => ['border-border bg-neutral-status-light text-neutral-status', 'info'],
    ];
    [$classes, $icon] = $tones[$tone] ?? $tones['info'];
@endphp

<div {{ $attributes->class(['flex items-start gap-3 rounded-control border p-3 text-body', $classes])
    ->merge(['role' => $tone === 'danger' ? 'alert' : 'status']) }}>
    <x-ui.icon :name="$icon" class="mt-0.5" />
    <div class="min-w-0 flex-1">
        @if ($title)
            <p class="mb-1 font-semibold">{{ $title }}</p>
        @endif
        <div>{{ $slot }}</div>
    </div>
</div>
