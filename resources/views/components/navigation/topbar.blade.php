@props([
    'name',
    'roleLabel',
    'searchPlaceholder' => 'Cari dokumen...',
    'searchUrl' => null,
    'notificationUrl' => null,
    'showSearch' => true,
    'notificationCount' => 0,
    'accountUrl' => null,
    'accountActive' => false,
    'logoutUrl' => null,
    'mobileDrawer' => false,
])

<div {{ $attributes->class('flex h-full min-w-0 items-center') }}>
    <div class="flex min-w-0 shrink items-center gap-2 px-3 lg:h-full lg:w-sidebar-width lg:shrink-0 lg:border-r lg:border-border-light lg:px-4">
        @if ($mobileDrawer)
            <x-ui.icon-button
                name="menu"
                label="Buka menu navigasi"
                variant="ghost"
                class="lg:hidden"
                data-sipanda-drawer-open
                aria-controls="application-mobile-sidebar"
                aria-expanded="false"
                aria-haspopup="dialog"
            />
        @endif
        <x-navigation.identity />
    </div>

    <div @class(['flex min-w-0 flex-1 items-center justify-end gap-2 px-3 lg:px-6', 'lg:justify-between' => $showSearch])>
        @if ($showSearch)
            <x-navigation.search
                id="application-search"
                :placeholder="$searchPlaceholder"
                :search-url="$searchUrl"
                class="hidden min-w-0 flex-1 sm:block sm:max-w-xl"
            />
        @endif

        <div class="flex shrink-0 items-center gap-2">
            @if ($notificationUrl)
                <a href="{{ $notificationUrl }}"
                    aria-label="Notifikasi{{ $notificationCount > 0 ? ', '.$notificationCount.' belum dibaca' : '' }}"
                    title="Notifikasi"
                    class="relative grid size-control-height place-items-center rounded-control border border-border bg-surface text-text-secondary hover:bg-sidebar">
                    <x-ui.icon name="bell" />
                    @if ($notificationCount > 0)
                        <span aria-hidden="true" class="absolute right-1.5 top-1.5 size-2 rounded-full bg-primary ring-2 ring-white"></span>
                    @endif
                </a>
            @endif
            <x-navigation.profile-dropdown
                :name="$name"
                :role-label="$roleLabel"
                :account-url="$accountUrl"
                :account-active="$accountActive"
                :logout-url="$logoutUrl"
            />
        </div>
    </div>
</div>
