@extends('layouts.management')
@section('title', 'Detail Dokumen')
@section('management')
    @php($snapshot = $history->metadata_snapshot ?? [])
    <header class="space-y-2">
        <a class="text-primary" href="{{ route('documents.index') }}">Kembali ke dokumen</a>
        <h1 class="break-words">{{ $snapshot['title'] ?? 'Dokumen #'.$document->id }}</h1>
        <x-ui.status-badge :label="$document->status->label()" />
    </header>
    <x-ui.card class="space-y-3">
        <h2>Informasi pengajuan</h2>
        <dl class="grid gap-3 sm:grid-cols-2">
            @foreach (['document_number' => 'Nomor', 'category_name' => 'Kategori', 'document_date' => 'Tanggal', 'description' => 'Keterangan'] as $key => $label)
                <div class="min-w-0"><dt class="text-text-secondary">{{ $label }}</dt><dd class="break-words whitespace-pre-wrap">{{ $snapshot[$key] ?? '—' }}</dd></div>
            @endforeach
        </dl>
        <p>Pengirim: {{ $history->actor_name_snapshot }}</p>
    </x-ui.card>
    <x-ui.card class="space-y-3">
        <h2>Berkas yang diajukan</h2>
        <p class="break-all">{{ $attachment->original_name }} — v{{ $attachment->version }}</p>
        <div class="flex flex-wrap gap-3">
            @if ($attachment->mime_type === 'application/pdf')
                <a class="text-primary" href="{{ route('documents.preview', $attachment->id) }}" target="_blank" rel="noopener noreferrer">Pratinjau PDF</a>
            @else
                <p>Pratinjau Office tidak tersedia.</p>
            @endif
            @can('download', $attachment)
                <a class="text-primary" href="{{ route('documents.download', $attachment->id) }}">Unduh berkas</a>
            @endcan
        </div>
    </x-ui.card>
    <x-ui.card class="space-y-3">
        <h2>Riwayat pengajuan</h2>
        @foreach ($histories as $event)
            <div class="border-b border-border py-2 break-words">{{ $event->action->label() }} — {{ $event->actor_name_snapshot }} — {{ $event->created_at?->format('d/m/Y H:i') }}</div>
        @endforeach
        {{ $histories->links() }}
    </x-ui.card>
@endsection
