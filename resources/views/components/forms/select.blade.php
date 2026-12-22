@props([
    'name',
    'id' => null,
    'options' => [],
    'selected' => null,
    'placeholder' => null,
    'invalid' => false,
    'disabled' => false,
])

<select name="{{ $name }}" id="{{ $id ?? $name }}" @disabled($disabled)
    {{ $attributes->class([
        'block min-h-control-height w-full rounded-control border bg-surface px-3 py-2 text-body text-text-primary',
        'disabled:cursor-not-allowed disabled:bg-sidebar disabled:opacity-70',
        'border-danger' => $invalid,
        'border-border' => ! $invalid,
    ])->merge(['aria-invalid' => $invalid ? 'true' : 'false']) }}>
    @if ($placeholder !== null)
        <option value="" @selected($selected === null || $selected === '')>{{ $placeholder }}</option>
    @endif
    @foreach ($options as $value => $label)
        <option value="{{ $value }}" @selected($selected !== null && (string) $selected === (string) $value)>{{ $label }}</option>
    @endforeach
    {{ $slot }}
</select>
