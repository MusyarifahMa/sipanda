@extends('layouts.management')
@section('title', 'Draft Saya')
@section('management')
    <header class="flex flex-wrap items-center justify-between gap-3"><h1>Draft Saya</h1><a class="rounded-control bg-primary px-4 py-2 text-white hover:bg-primary-hover" href="{{ route('management.drafts.create') }}">Buat Draft</a></header>
    <x-tables.table caption="Draft milik saya">
        <x-slot:head><tr><th>Judul</th><th>Nomor dokumen</th><th>Kategori</th><th>Status</th><th>Terakhir diubah</th><th>Aksi</th></tr></x-slot:head>
        @forelse ($drafts as $draft)
            <tr><td>{{ $draft->title ?? 'Tanpa judul' }}</td><td>{{ $draft->document_number ?? '—' }}</td><td>{{ $draft->category?->name ?? '—' }}</td><td><x-ui.badge>Draft</x-ui.badge></td><td>{{ $draft->updated_at?->format('d/m/Y') ?? '—' }}</td><td><a class="text-primary font-medium" href="{{ route('management.drafts.edit', $draft->id) }}">Edit</a></td></tr>
        @empty
            <tr><td colspan="6"><x-feedback.empty-state title="Belum ada draft" /></td></tr>
        @endforelse
    </x-tables.table>
    <x-tables.pagination :paginator="$drafts" />
@endsection
