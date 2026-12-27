@extends('layouts.management')
@section('title', 'Persetujuan Dokumen')
@section('management')
    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1>Pemeriksaan & Persetujuan Dokumen</h1>
            <p class="text-text-secondary">Periksa versi resmi yang diajukan sebelum mengambil keputusan.</p>
        </div>
        <x-ui.status-badge label="Menunggu Persetujuan" />
    </header>
    <div class="grid gap-5 xl:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
        <x-ui.card class="self-start space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2>Antrean Dokumen</h2><span class="text-caption text-text-secondary">{{ $documents->total() }} menunggu</span>
            </div>
            @forelse ($documents as $item)
                @php($data = $item->latestSubmittedHistory->metadata_snapshot ?? [])
                <a href="{{ route('approvals.index', $item->id) }}"
                    @if ($document?->id === $item->id) aria-current="page" @endif
                    @class(['block rounded-control border border-border px-3 py-3 space-y-1 break-words', 'border-primary bg-primary-light' => $document?->id === $item->id])>
                    <p class="text-caption text-text-secondary">{{ $data['document_number'] ?? '—' }}</p>
                    <p class="font-medium">{{ $data['title'] ?? 'Dokumen #'.$item->id }}</p>
                    <p class="text-caption">{{ $item->latestSubmittedHistory->actor_name_snapshot }} · {{ $data['category_name'] ?? '—' }}</p>
                    <p class="text-caption text-text-secondary">{{ $item->last_submitted_at?->format('d/m/Y H:i') }}</p>
                </a>
            @empty
                <p class="text-text-secondary">Tidak ada dokumen menunggu persetujuan.</p>
            @endforelse
            <x-tables.pagination :paginator="$documents" />
        </x-ui.card>
        @if ($document)
            @php($snapshot = $history->metadata_snapshot ?? [])
            <div class="min-w-0 space-y-4">
                <x-ui.card class="space-y-3">
                    <div class="flex flex-wrap justify-between gap-2">
                        <p class="text-caption">{{ $snapshot['document_number'] ?? '—' }}</p>
                        <x-ui.status-badge :label="$document->status->label()" />
                    </div>
                    <h2 class="break-words">{{ $snapshot['title'] ?? 'Dokumen #'.$document->id }}</h2>
                    <dl class="grid gap-3 sm:grid-cols-2">
                        @foreach (['category_name' => 'Kategori', 'document_date' => 'Tanggal dokumen', 'description' => 'Keterangan'] as $key => $label)
                            <div class="min-w-0"><dt class="text-text-secondary">{{ $label }}</dt><dd class="break-words whitespace-pre-wrap">{{ $snapshot[$key] ?? '—' }}</dd></div>
                        @endforeach
                        <div><dt class="text-text-secondary">Pengirim</dt><dd>{{ $history->actor_name_snapshot }}</dd></div>
                    </dl>
                    <div class="border-t border-border pt-3 space-y-2">
                        <h3>Pratinjau dokumen — v{{ $attachment->version }}</h3>
                        <p class="break-all">{{ $attachment->original_name }}</p>
                        @if ($attachment->mime_type === 'application/pdf')
                            <a class="text-primary" href="{{ route('documents.preview', $attachment->id) }}" target="_blank" rel="noopener noreferrer">Buka pratinjau PDF</a>
                        @else
                            <p>Pratinjau Office tidak tersedia.</p>
                        @endif
                        @can('download', $attachment)
                            <a class="block text-primary" href="{{ route('documents.download', $attachment->id) }}">Unduh berkas resmi</a>
                        @endcan
                        <a class="block text-primary" href="{{ route('documents.show', $document->id) }}">Lihat detail dan versi historis</a>
                    </div>
                </x-ui.card>
                @include('documents.decision-actions')
                @include('documents.history')
            </div>
        @endif
    </div>
@endsection
