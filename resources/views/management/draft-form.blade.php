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
            <p class="text-caption text-text-secondary">Draft dapat disimpan tanpa data lengkap. Simpan perubahan metadata sebelum mengunggah atau mengirim.</p>
            <x-ui.button type="submit">Simpan Draft</x-ui.button>
        </form>
    </x-ui.card>
    @if ($draft)
        <x-ui.card class="max-w-3xl space-y-4">
            <h2>Berkas utama</h2>
            <form method="POST" enctype="multipart/form-data" action="{{ route('management.drafts.upload', $draft->id) }}" class="space-y-3">
                @csrf
                <x-forms.label for="file" required>Unggah versi</x-forms.label>
                <x-forms.input type="file" name="file" accept=".pdf,.docx,.xlsx" required />
                <p class="text-caption text-text-secondary">PDF, DOCX, XLSX; maksimal 20 MB per berkas.</p>
                <x-forms.input-error :messages="$errors->get('file')" />
                <x-ui.button type="submit" variant="secondary">Unggah Berkas</x-ui.button>
            </form>
            @forelse ($attachments as $attachment)
                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-border py-3">
                    <div class="min-w-0 break-all">{{ $attachment->original_name }} — v{{ $attachment->version }}</div>
                    @if ($attachment->mime_type === 'application/pdf')
                        <a class="text-primary" href="{{ route('documents.preview', $attachment->id) }}" target="_blank" rel="noopener noreferrer">Pratinjau PDF</a>
                    @endif
                </div>
            @empty
                <p>Belum ada berkas.</p>
            @endforelse
        </x-ui.card>
        @if ($attachments->isNotEmpty())
            <x-ui.card class="max-w-3xl space-y-3">
                <h2>Kirim pengajuan</h2>
                <p>Versi {{ $attachments->first()->version }} akan dikirim bersama metadata tersimpan.</p>
                <form id="submit-draft" method="POST" action="{{ route('management.drafts.submit', $draft->id) }}">
                    @csrf
                    <input type="hidden" name="expected_version" value="{{ $attachments->first()->version }}">
                </form>
                <x-ui.button data-modal-open="confirm-submit-draft">Kirim Dokumen</x-ui.button>
                <x-feedback.confirmation-dialog id="confirm-submit-draft" title="Kirim dokumen?" message="Dokumen akan menunggu keputusan reviewer dan tidak dapat diedit sebagai draft." confirm-label="Kirim" form-id="submit-draft" />
            </x-ui.card>
        @endif
    @endif
@endsection
