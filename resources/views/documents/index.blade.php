@extends('layouts.management')
@section('title', 'Dokumen')
@section('management')
    <h1>Dokumen</h1>
    <x-ui.card class="space-y-4">
        @forelse ($documents as $document)
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border py-3">
                <div class="min-w-0 break-words">
                    <a class="font-medium text-primary" href="{{ route('documents.show', $document->id) }}">{{ $document->latestSubmittedHistory->metadata_snapshot['title'] ?? 'Dokumen #'.$document->id }}</a>
                    <p class="text-caption text-text-secondary">{{ $document->last_submitted_at?->format('d/m/Y H:i') }}</p>
                </div>
                <x-ui.status-badge :label="$document->status->label()" />
            </div>
        @empty
            <p>Belum ada pengajuan dokumen.</p>
        @endforelse
        {{ $documents->links() }}
    </x-ui.card>
@endsection
