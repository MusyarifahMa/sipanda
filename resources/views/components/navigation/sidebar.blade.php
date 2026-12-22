@props([
    'roleLabel',
    'name',
    'items' => [],
    'notification' => null,
])

<div {{ $attributes->class('flex flex-1 flex-col') }}>
    <nav aria-label="Menu {{ $roleLabel }}" class="flex flex-1 flex-col gap-1 p-2">
        <p class="px-2 pb-1 pt-3 text-caption font-semibold uppercase tracking-wide text-text-secondary">
            Menu {{ $roleLabel }}
        </p>
        @foreach ($items as $item)
            <x-navigation.nav-item
                :label="$item['label']"
                :icon="$item['icon']"
                :href="$item['href']"
                :active="$item['active'] ?? false"
                :count="$item['count'] ?? null"
            />
        @endforeach
    </nav>

    <div class="space-y-2 border-t border-border-light p-2">
        @if ($notification)
            <nav aria-label="Notifikasi">
                <x-navigation.nav-item
                    :label="$notification['label']"
                    :icon="$notification['icon']"
                    :href="$notification['href']"
                    :active="$notification['active'] ?? false"
                    :count="$notification['count'] ?? null"
                />
            </nav>
        @endif

        <div class="min-w-0 rounded-control border border-border bg-surface px-3 py-2">
            <p class="break-words text-caption font-semibold">{{ $name }}</p>
            <p class="text-caption text-text-secondary">{{ $roleLabel }}</p>
        </div>
    </div>
</div>
