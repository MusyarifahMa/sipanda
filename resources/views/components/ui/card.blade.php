@props(['padding' => true])

<section {{ $attributes->class([
    'min-w-0 rounded-card border border-border-light bg-surface',
    'p-6' => $padding,
]) }}>
    {{ $slot }}
</section>
