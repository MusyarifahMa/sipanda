@props([
    'name',
    'roleLabel',
    'accountUrl' => null,
    'accountActive' => false,
    'logoutUrl' => null,
])

<details data-sipanda-profile {{ $attributes->class('relative shrink-0') }}>
    <summary class="flex min-h-control-height cursor-pointer list-none items-center gap-2 rounded-control border border-border bg-surface px-2 text-text-secondary hover:bg-sidebar [&::-webkit-details-marker]:hidden">
        <span class="sr-only">Menu profil {{ $name }}</span>
        <x-ui.icon name="user-round" />
        <span aria-hidden="true" class="hidden max-w-36 truncate text-caption font-medium sm:block">{{ $name }}</span>
        <x-ui.icon name="chevron-down" size="sm" />
    </summary>

    <div class="absolute right-0 top-full z-40 mt-2 w-60 max-w-[calc(100vw_-_2rem)] rounded-dropdown border border-border bg-surface p-1 shadow-dropdown">
        <div class="border-b border-border-light px-3 py-2">
            <p class="break-words font-semibold">{{ $name }}</p>
            <p class="text-caption text-text-secondary">{{ $roleLabel }}</p>
        </div>
        @if ($accountUrl)
            <a href="{{ $accountUrl }}" @if ($accountActive) aria-current="page" @endif
                @class(['flex min-h-control-height items-center gap-2 rounded-control px-3 hover:bg-sidebar', 'bg-primary-light font-medium text-primary' => $accountActive])>
                <x-ui.icon name="settings" size="sm" />
                Pengaturan Akun
            </a>
        @endif
        @if ($logoutUrl)
            <form method="POST" action="{{ $logoutUrl }}">
                @csrf
                <button type="submit" class="flex min-h-control-height w-full items-center gap-2 rounded-control px-3 text-left text-danger hover:bg-danger-light">
                    <x-ui.icon name="log-out" size="sm" />
                    Keluar
                </button>
            </form>
        @else
            <button type="button" disabled class="flex min-h-control-height w-full items-center gap-2 rounded-control px-3 text-left text-text-muted opacity-70">
                <x-ui.icon name="log-out" size="sm" />
                Keluar (belum tersedia)
            </button>
        @endif
    </div>
</details>
