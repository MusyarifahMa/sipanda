@extends('layouts.management')
@section('title', 'Manajemen Kategori')
@section('management')
    <header class="flex flex-wrap items-center justify-between gap-3"><h1>Manajemen Kategori</h1><a class="rounded-control bg-primary px-4 py-2 text-white hover:bg-primary-hover" href="{{ route('management.categories.create') }}">Tambah Kategori</a></header>
    <x-tables.table caption="Daftar kategori">
        <x-slot:head><tr><th>Nama</th><th>Keterangan</th><th>Status</th><th>Aksi</th></tr></x-slot:head>
        @forelse ($categories as $category)
            <tr><td>{{ $category->name }}</td><td class="max-w-md break-words">{{ $category->description ?? '—' }}</td><td><x-ui.badge :tone="$category->is_active ? 'success' : 'neutral'">{{ $category->is_active ? 'Aktif' : 'Tidak aktif' }}</x-ui.badge></td><td><a class="text-primary font-medium" href="{{ route('management.categories.edit', $category->id) }}">Kelola</a></td></tr>
        @empty
            <tr><td colspan="4"><x-feedback.empty-state title="Belum ada kategori" /></td></tr>
        @endforelse
    </x-tables.table>
    <x-tables.pagination :paginator="$categories" />
@endsection
