@props(['for' => null, 'required' => false])

<label @if ($for !== null) for="{{ $for }}" @endif
    {{ $attributes->class('block text-caption font-medium text-text-primary') }}>
    {{ $slot }}
    @if ($required)
        <span class="text-danger" aria-hidden="true">*</span>
    @endif
</label>
