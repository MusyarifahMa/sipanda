@extends('layouts.management')
@section('title', $draft ? 'Edit Draft' : 'Buat Draft')
@section('management')
    <header class="space-y-2"><a class="text-primary" href="{{ route('management.drafts.index') }}">Kembali ke draft</a><h1>{{ $draft ? 'Edit Draft' : 'Buat Draft' }}</h1></header>
    <x-ui.card class="max-w-3xl">
        <form method="POST" action="{{ $draft ? route('management.drafts.update', $draft->id) : route('management.drafts.store') }}" class="space-y-4">
            @csrf
            @if ($draft) @method('PATCH') @endif
            <div><x-forms.label for="title">Judul dokumen</x-forms.label><x-forms.input name="title" :value="old('title', $draft?->title)" maxlength="255" :invalid="$errors->has('title')" /></div>
            <div><x-forms.label for="document_number">Nomor dokumen</x-forms.label><x-forms.input name="document_number" :value="old('document_number', $draft?->document_number)" maxlength="100" :invalid="$errors->has('document_number')" /></div>
            <div><x-forms.label for="category_id">Kategori</x-forms.label><x-forms.select name="category_id" :options="$categories" :selected="old('category_id', $draft?->category_id)" placeholder="Belum dipilih" :invalid="$errors->has('category_id')" /></div>
            <div><x-forms.label for="document_date">Tanggal dokumen</x-forms.label><x-forms.input name="document_date" type="date" :value="old('document_date', $draft?->document_date?->format('Y-m-d'))" :invalid="$errors->has('document_date')" /></div>
            <div><x-forms.label for="description">Keterangan</x-forms.label><x-forms.textarea name="description" :value="old('description', $draft?->description)" maxlength="10000" :invalid="$errors->has('description')" /></div>
            <p class="text-caption text-text-secondary">Draft dapat disimpan tanpa data lengkap. Upload dan pengiriman belum tersedia.</p>
            <x-ui.button type="submit">Simpan Draft</x-ui.button>
        </form>
    </x-ui.card>
@endsection
