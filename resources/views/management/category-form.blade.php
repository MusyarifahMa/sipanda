@extends('layouts.management')
@section('title', $category ? 'Kelola Kategori' : 'Tambah Kategori')
@section('management')
    <header class="space-y-2"><a class="text-primary" href="{{ route('management.categories.index') }}">Kembali ke kategori</a><h1>{{ $category ? 'Kelola Kategori' : 'Tambah Kategori' }}</h1></header>
    <x-ui.card class="max-w-3xl">
        <form method="POST" action="{{ $category ? route('management.categories.update', $category->id) : route('management.categories.store') }}" class="space-y-4">
            @csrf
            @if ($category) @method('PATCH') @endif
            <div><x-forms.label for="name" required>Nama kategori</x-forms.label><x-forms.input name="name" :value="old('name', $category?->name)" required maxlength="255" :invalid="$errors->has('name')" /><x-forms.input-error :messages="$errors->get('name')" /></div>
            <div><x-forms.label for="description">Keterangan</x-forms.label><x-forms.textarea name="description" :value="old('description', $category?->description)" maxlength="5000" :invalid="$errors->has('description')" /></div>
            <x-ui.button type="submit">Simpan</x-ui.button>
        </form>
    </x-ui.card>
    @if ($category?->is_active)
        <x-ui.card class="max-w-3xl">
            <form method="POST" id="deactivate-category" action="{{ route('management.categories.deactivate', $category->id) }}">@csrf</form>
            <x-ui.button variant="danger" data-modal-open="confirm-deactivate-category">Nonaktifkan Kategori</x-ui.button>
            <x-feedback.confirmation-dialog id="confirm-deactivate-category" title="Nonaktifkan kategori?" message="Kategori tetap tersimpan pada riwayat; tidak dapat dipilih untuk pengajuan baru." confirm-label="Nonaktifkan" form-id="deactivate-category" />
        </x-ui.card>
    @endif
@endsection
