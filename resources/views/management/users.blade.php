@extends('layouts.management')
@section('title', 'Manajemen Pengguna')
@section('management')
    <header class="flex flex-wrap items-center justify-between gap-3">
        <h1>Manajemen Pengguna</h1>
        <a class="rounded-control bg-primary px-4 py-2 text-white hover:bg-primary-hover" href="{{ route('management.users.create') }}">Tambah Pengguna</a>
    </header>
    <x-tables.table caption="Daftar pengguna">
        <x-slot:head><tr><th>Nama</th><th>Email perusahaan</th><th>Role</th><th>Status</th><th>Dibuat</th><th>Aksi</th></tr></x-slot:head>
        @forelse ($users as $target)
            <tr>
                <td>{{ $target->name }}</td><td>{{ $target->email }}</td>
                <td>{{ \App\Services\Auth\AccountAccess::role($target)?->label() ?? 'Belum ditetapkan' }}</td>
                <td><x-ui.badge :tone="$target->is_active ? 'success' : 'neutral'">{{ $target->is_active ? 'Aktif' : 'Tidak aktif' }}</x-ui.badge></td>
                <td>{{ $target->created_at?->format('d/m/Y') ?? '—' }}</td>
                <td><a class="font-medium text-primary" href="{{ route('management.users.edit', $target->id) }}">Kelola</a></td>
            </tr>
        @empty
            <tr><td colspan="6"><x-feedback.empty-state title="Belum ada pengguna" /></td></tr>
        @endforelse
    </x-tables.table>
    <x-tables.pagination :paginator="$users" />
@endsection
