@props([
    'name',
    'id' => null,
    'value' => null,
    'rows' => 4,
    'invalid' => false,
    'disabled' => false,
])

<textarea name="{{ $name }}" id="{{ $id ?? $name }}" rows="{{ $rows }}" @disabled($disabled)
    {{ $attributes->class([
        'block w-full rounded-control border bg-surface px-3 py-2 text-body text-text-primary',
        'disabled:cursor-not-allowed disabled:bg-sidebar disabled:opacity-70',
        'border-danger' => $invalid,
        'border-border' => ! $invalid,
    ])->merge(['aria-invalid' => $invalid ? 'true' : 'false']) }}>{{ $value ?? $slot }}</textarea>
