@extends('layouts.management')
@php
    $isHead = auth()->user()?->role?->value === \App\Enums\UserRole::KepalaCabang->value;
    $pageTitle = $isHead ? 'Dokumen Masuk' : 'Dokumen';
    $filtersActive = collect(['q', 'status', 'category_id', 'sender', 'from', 'to', 'sort'])
        ->contains(fn ($key) => request()->filled($key) && request($key) !== 'latest');
@endphp
@section('title', $pageTitle)
@section('management')
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1>{{ $pageTitle }}</h1>
            @if ($isHead)
                <p class="mt-1 text-body text-text-secondary">Kelola dan tinjau dokumen yang diajukan untuk persetujuan.</p>
            @endif
        </div>
        <p class="text-caption text-text-secondary">{{ $documents->total() }} dokumen ditemukan</p>
    </header>
    <x-ui.card class="space-y-4">
        <form method="GET" class="space-y-3" role="search" aria-label="Cari dan filter dokumen">
            <div class="grid gap-3 md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)]">
                <label class="space-y-1">
                    <span class="text-caption font-medium text-text-secondary">Cari dokumen</span>
                    <span class="relative block">
                        <x-ui.icon name="search" class="absolute left-3 top-1/2 -translate-y-1/2 text-text-secondary" />
                        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari dokumen..."
                            class="block min-h-control-height w-full rounded-control border border-border bg-surface py-2 pl-10 pr-3 text-body text-text-primary">
                    </span>
                </label>
                <label class="space-y-1">
                    <span class="text-caption font-medium text-text-secondary">Status</span>
                    <select name="status" class="block min-h-control-height w-full rounded-control border border-border bg-surface px-3 py-2 text-body">
                        <option value="">Semua Status</option>
                        @foreach (\App\Enums\DocumentStatus::cases() as $status)
                            @if ($status !== \App\Enums\DocumentStatus::Draft)
                                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                            @endif
                        @endforeach
                    </select>
                </label>
                <label class="space-y-1">
                    <span class="text-caption font-medium text-text-secondary">Kategori</span>
                    <select name="category_id" class="block min-h-control-height w-full rounded-control border border-border bg-surface px-3 py-2 text-body">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <details class="group" @if(request()->filled('sender') || request()->filled('from') || request()->filled('to') || request()->filled('sort')) open @endif>
                <summary class="inline-flex cursor-pointer items-center gap-2 text-caption font-medium text-primary">
                    <x-ui.icon name="filter" size="sm" /> Filter lanjutan
                </summary>
                <div class="mt-3 grid gap-3 rounded-control bg-sidebar p-3 md:grid-cols-4">
                    <x-forms.input name="sender" label="Pengirim" :value="request('sender')" />
                    <x-forms.input name="from" label="Dari tanggal" type="date" :value="request('from')" />
                    <x-forms.input name="to" label="Sampai tanggal" type="date" :value="request('to')" />
                    <x-forms.select name="sort" label="Urutan" :selected="request('sort', 'latest')">
                        <option value="latest">Terbaru</option>
                        <option value="oldest">Terlama</option>
                        <option value="title">Judul A-Z</option>
                    </x-forms.select>
                </div>
            </details>
            <div class="flex flex-wrap justify-end gap-2">
                @if ($filtersActive)
                    <a href="{{ route('documents.index') }}" class="inline-flex min-h-control-height items-center rounded-control border border-border px-4 py-2 text-body">Reset</a>
                @endif
                <x-ui.button type="submit"><x-ui.icon name="search" size="sm" /> Terapkan</x-ui.button>
            </div>
        </form>
    </x-ui.card>
    @if ($documents->isEmpty())
        <x-ui.card>
            <x-feedback.empty-state
                title="{{ $filtersActive ? 'Dokumen tidak ditemukan' : 'Belum ada dokumen masuk' }}"
                description="{{ $filtersActive ? 'Coba ubah kata kunci atau filter pencarian.' : 'Dokumen yang diajukan untuk persetujuan akan muncul di sini.' }}"
            />
        </x-ui.card>
    @else
        <div class="hidden overflow-hidden rounded-card border border-border-light bg-surface md:block">
            <x-tables.table caption="Daftar dokumen masuk">
                <x-slot:head>
                    <tr>
                        <th scope="col">Dokumen</th>
                        <th scope="col">Pengirim</th>
                        <th scope="col">Kategori</th>
                        <th scope="col">Tanggal Pengajuan</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </x-slot:head>
                @foreach ($documents as $document)
                    @php($submission = $document->latestSubmittedHistory)
                    <tr class="transition-colors hover:bg-sidebar">
                        <td class="min-w-64">
                            <a class="font-medium text-primary hover:underline" href="{{ route('documents.show', $document->id) }}">
                                {{ $submission->metadata_snapshot['title'] ?? 'Dokumen #'.$document->id }}
                            </a>
                            @if (! empty($submission->metadata_snapshot['document_number']))
                                <p class="text-caption text-text-secondary">{{ $submission->metadata_snapshot['document_number'] }}</p>
                            @endif
                        </td>
                        <td class="whitespace-nowrap">{{ $document->owner?->name ?? '—' }}</td>
                        <td>{{ $document->category?->name ?? '—' }}</td>
                        <td class="whitespace-nowrap">{{ $document->last_submitted_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '—' }}</td>
                        <td><x-ui.status-badge :label="$document->status->label()" /></td>
                        <td class="text-right">
                            <div class="inline-flex gap-2">
                                <a href="{{ route('documents.show', $document->id) }}" class="inline-flex min-h-control-height items-center gap-2 rounded-control border border-border px-3 py-2 text-caption font-medium hover:bg-sidebar">
                                    <x-ui.icon name="eye" size="sm" /> Lihat Detail
                                </a>
                                @can('review', $document)
                                    <a href="{{ route('approvals.index', $document->id) }}" class="inline-flex min-h-control-height items-center gap-2 rounded-control bg-primary px-3 py-2 text-caption font-medium text-white hover:bg-primary-hover">
                                        <x-ui.icon name="file-check" size="sm" /> Tinjau
                                    </a>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-tables.table>
        </div>
        <div class="space-y-3 md:hidden">
            @foreach ($documents as $document)
                @php($submission = $document->latestSubmittedHistory)
                <x-ui.card class="space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a class="font-medium text-primary" href="{{ route('documents.show', $document->id) }}">{{ $submission->metadata_snapshot['title'] ?? 'Dokumen #'.$document->id }}</a>
                            @if (! empty($submission->metadata_snapshot['document_number']))
                                <p class="text-caption text-text-secondary">{{ $submission->metadata_snapshot['document_number'] }}</p>
                            @endif
                        </div>
                        <x-ui.status-badge :label="$document->status->label()" />
                    </div>
                    <dl class="grid grid-cols-2 gap-2 text-caption">
                        <div><dt class="text-text-secondary">Pengirim</dt><dd>{{ $document->owner?->name ?? '—' }}</dd></div>
                        <div><dt class="text-text-secondary">Kategori</dt><dd>{{ $document->category?->name ?? '—' }}</dd></div>
                        <div class="col-span-2"><dt class="text-text-secondary">Tanggal pengajuan</dt><dd>{{ $document->last_submitted_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '—' }}</dd></div>
                    </dl>
                    <div class="flex gap-2">
                        <a href="{{ route('documents.show', $document->id) }}" class="inline-flex flex-1 items-center justify-center gap-2 rounded-control border border-border px-3 py-2 text-caption">Lihat Detail</a>
                        @can('review', $document)
                            <a href="{{ route('approvals.index', $document->id) }}" class="inline-flex flex-1 items-center justify-center gap-2 rounded-control bg-primary px-3 py-2 text-caption text-white">Tinjau</a>
                        @endcan
                    </div>
                </x-ui.card>
            @endforeach
        </div>
        <div class="px-1"><x-tables.pagination :paginator="$documents" /></div>
    @endif
@endsection
