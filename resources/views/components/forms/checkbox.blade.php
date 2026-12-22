@props([
    'name',
    'id' => null,
    'value' => '1',
    'checked' => false,
    'disabled' => false,
])

<label class="inline-flex items-start gap-2 text-body text-text-secondary">
    <input type="checkbox" name="{{ $name }}" id="{{ $id ?? $name }}" value="{{ $value }}"
        @checked($checked) @disabled($disabled)
        {{ $attributes->class('mt-0.5 size-checkbox-size shrink-0 rounded-control accent-primary disabled:opacity-50') }}>
    <span>{{ $slot }}</span>
</label>
