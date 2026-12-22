@props([
    'name',
    'id' => null,
    'type' => 'text',
    'value' => null,
    'invalid' => false,
    'disabled' => false,
])

<input type="{{ $type }}" name="{{ $name }}" id="{{ $id ?? $name }}"
    @if ($value !== null && $type !== 'password' && $type !== 'file') value="{{ $value }}" @endif
    @disabled($disabled)
    {{ $attributes->class([
        'block min-h-control-height w-full rounded-control border bg-surface px-3 py-2 text-body text-text-primary',
        'disabled:cursor-not-allowed disabled:bg-sidebar disabled:opacity-70',
        'border-danger' => $invalid,
        'border-border' => ! $invalid,
    ])->merge(['aria-invalid' => $invalid ? 'true' : 'false']) }}>
