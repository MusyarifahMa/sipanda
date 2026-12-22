
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard') — SIPANDA</title>

    @vite([
        'resources/css/app.css',
        'resources/js/app.js',
    ])

    @stack('styles')
</head>

<body class="bg-background">

    {{-- Keyboard accessibility --}}
    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed
               focus:left-4 focus:top-2 focus:z-50
               focus:rounded-control focus:bg-primary
               focus:px-4 focus:py-2 focus:text-white"
    >
        Lewati ke konten utama
    </a>

    <div class="flex min-h-dvh flex-col">

        {{-- Application topbar --}}
        <header
            class="sticky top-0 z-30 h-topbar-height shrink-0
                   border-b border-border-light bg-surface"
        >
            @yield('topbar')
        </header>

        <div class="flex flex-1 items-stretch">

            {{-- Application sidebar --}}
            <aside
                id="application-sidebar"
                aria-label="Navigasi aplikasi"
                class="hidden w-sidebar-width shrink-0
                       border-r border-border-light bg-sidebar
                       lg:sticky lg:top-topbar-height lg:flex
                       lg:h-[calc(100dvh_-_var(--spacing-topbar-height))]
                       lg:flex-col lg:overflow-y-auto"
            >
                @yield('sidebar')
            </aside>

            {{-- Application content --}}
            <main
                id="main-content"
                tabindex="-1"
                class="min-w-0 flex-1 p-4 lg:p-6"
            >
                @yield('content')
            </main>

        </div>

    </div>

    {{-- Mobile navigation uses an independent slot to avoid duplicating element IDs. --}}
    @hasSection('mobile-sidebar')
        <dialog
            id="application-mobile-sidebar"
            data-sipanda-drawer
            aria-labelledby="application-mobile-sidebar-title"
            class="fixed inset-y-0 left-0 m-0 h-dvh max-h-none w-sidebar-width
                   max-w-[calc(100%_-_2rem)] flex-col border-r border-border bg-sidebar
                   text-text-primary open:flex lg:hidden [&::backdrop]:bg-black/40"
        >
            <div class="flex h-topbar-height shrink-0 items-center justify-between gap-2 border-b border-border-light bg-surface px-3">
                <h2 id="application-mobile-sidebar-title" class="text-card-heading">Navigasi aplikasi</h2>
                <x-ui.icon-button name="x" label="Tutup menu navigasi" variant="ghost" data-sipanda-drawer-close autofocus />
            </div>
            <div class="flex min-h-0 flex-1 flex-col overflow-y-auto">
                @yield('mobile-sidebar')
            </div>
        </dialog>
    @endif

    @stack('scripts')

</body>

</html>
