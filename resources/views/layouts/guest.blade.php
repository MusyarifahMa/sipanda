<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'e-Approval') — SIPANDA</title>

    @vite([
        'resources/css/app.css',
        'resources/js/app.js',
    ])
</head>

<body class="bg-background">

    <main class="flex min-h-dvh items-center justify-center px-4 py-8 sm:py-12">

        <div class="w-full max-w-auth-card space-y-6">

            {{-- Application identity --}}
            <header class="flex items-center justify-center gap-3">

                <div class="flex size-9 shrink-0 items-center justify-center rounded-control bg-primary">
                    <x-ui.icon
                        name="shield-check"
                        size="md"
                        class="text-white"
                    />
                </div>

                <div>
                    <p class="text-card-heading font-semibold text-text-primary">
                        e-Approval
                    </p>

                    <p class="text-caption text-text-secondary">
                        Datel Cilacap
                    </p>
                </div>

            </header>

            {{-- Authentication content --}}
            <x-ui.card
                :padding="false"
                class="border-border p-6 sm:p-8"
            >
                @yield('content')
            </x-ui.card>

            {{-- Application footer --}}
            <footer class="text-center text-caption text-text-secondary">

                Sistem Manajemen & Persetujuan Dokumen Digital
                - Datel Cilacap

            </footer>

        </div>

    </main>

</body>
</html>
