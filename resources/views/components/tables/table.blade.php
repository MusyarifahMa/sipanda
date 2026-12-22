@props(['caption' => null])

<div {{ $attributes->class('min-w-0 overflow-x-auto rounded-card border border-border-light bg-surface') }}>
    <table class="w-full border-collapse text-left text-body">
        @if ($caption)
            <caption class="sr-only">{{ $caption }}</caption>
        @endif
        <thead class="border-b border-border bg-sidebar text-caption font-medium text-text-secondary [&_th]:px-4 [&_th]:py-3 [&_th]:text-left [&_th]:font-medium">
            {{ $head }}
        </thead>
        <tbody class="divide-y divide-border-light [&_td]:px-4 [&_td]:py-3 [&_td]:align-middle">
            {{ $slot }}
        </tbody>
    </table>
</div>
