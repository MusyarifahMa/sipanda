@extends('layouts.management')
@section('title', 'Notifikasi')
@section('management')
    <div class="flex items-center justify-between gap-3">
        <h1>Notifikasi</h1>
        <form method="POST" action="{{ route('notifications.read-all') }}">@csrf
            <x-ui.button type="submit" variant="secondary">Tandai semua dibaca</x-ui.button>
        </form>
    </div>
    <x-ui.card class="space-y-3">
        @forelse ($notifications as $notification)
            <a href="{{ route('notifications.show', $notification->id) }}" class="block border-b border-border py-3 last:border-0">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="font-medium">{{ $notification->title }}</p>
                        <p class="text-body text-text-secondary">{{ $notification->message }}</p>
                        <p class="text-caption text-text-secondary">{{ $notification->created_at->format('d/m/Y H:i') }}</p>
                    </div>
                    @if ($notification->read_at === null)<x-ui.badge>Belum dibaca</x-ui.badge>@endif
                </div>
            </a>
        @empty
            <x-feedback.empty-state title="Tidak ada notifikasi" description="Perubahan dokumen yang relevan akan muncul di sini." />
        @endforelse
        {{ $notifications->links() }}
    </x-ui.card>
@endsection
