@extends('layouts.management')
@php($navigation = \App\Support\AuthenticatedNavigation::make(request()->user(), request()))
@section('title', 'Dashboard')
@section('management')
    <header class="space-y-1">
        <h1>Dashboard {{ $navigation['roleLabel'] }}</h1>
        <p class="text-body text-text-secondary">Selamat datang, {{ $navigation['name'] }}.</p>
    </header>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach (\App\Enums\DocumentStatus::cases() as $status)
            <x-ui.statistic-card :label="$status->label()" :value="(int) ($counts[$status->value] ?? 0)" />
        @endforeach
    </div>
    @if ($reviewQueue > 0)
        <x-feedback.alert tone="info">Ada {{ $reviewQueue }} dokumen menunggu persetujuan.</x-feedback.alert>
    @endif
    @if ($draftCount > 0)
        <x-feedback.alert tone="info">Ada {{ $draftCount }} draft milik Anda.</x-feedback.alert>
    @endif
    <x-ui.card class="space-y-3">
        <h2>Dokumen terbaru</h2>
        @forelse ($recent as $document)
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border py-3 last:border-0">
                <div>
                    <a class="font-medium text-primary" href="{{ route('documents.show', $document->id) }}">{{ $document->title ?? 'Dokumen #'.$document->id }}</a>
                    <p class="text-caption text-text-secondary">{{ $document->owner?->name }} · {{ $document->last_submitted_at?->format('d/m/Y H:i') }}</p>
                </div>
                <x-ui.status-badge :label="$document->status->label()" />
            </div>
        @empty
            <x-feedback.empty-state title="Belum ada dokumen" description="Dokumen yang dapat Anda akses akan muncul di sini." />
        @endforelse
    </x-ui.card>
    @if ($activity->isNotEmpty())
        <x-ui.card class="space-y-3">
            <h2>Aktivitas terbaru</h2>
            @foreach ($activity as $log)
                <div class="border-b border-border py-2 last:border-0">
                    <p class="font-medium">{{ $log->activity->label() }}</p>
                    <p class="text-caption text-text-secondary">{{ $log->created_at->format('d/m/Y H:i') }} · {{ $log->actor_name_snapshot ?? 'Sistem' }}</p>
                </div>
            @endforeach
        </x-ui.card>
    @endif
@endsection
