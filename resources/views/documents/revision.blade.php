@extends('layouts.management')
@section('title', 'Revisi Dokumen')
@section('management')
    <header class="space-y-2"><a class="text-primary" href="{{ route('documents.show', $document->id) }}">Kembali ke detail dokumen</a><h1>Revisi Dokumen</h1></header>
    <x-feedback.alert tone="warning" title="Catatan revisi"><span class="whitespace-pre-wrap break-words">{{ $decision->notes }}</span></x-feedback.alert>
    <x-ui.card class="max-w-3xl">
        <form method="POST" action="{{ route('revisions.update', $document->id) }}" class="space-y-4">
            @csrf
            @method('PATCH')
            <input type="hidden" name="expected_history_id" value="{{ $history->id }}">
            <div><x-forms.label for="title">Judul dokumen</x-forms.label><x-forms.input name="title" :value="old('title', $document->title)" maxlength="255" :invalid="$errors->has('title')" /></div>
            <div><x-forms.label for="document_number">Nomor dokumen</x-forms.label><x-forms.input name="document_number" :value="old('document_number', $document->document_number)" maxlength="100" :invalid="$errors->has('document_number')" /></div>
            <div><x-forms.label for="category_id">Kategori</x-forms.label><x-forms.select name="category_id" :options="$categories" :selected="old('category_id', $document->category_id)" placeholder="Belum dipilih" :invalid="$errors->has('category_id')" /></div>
            <div><x-forms.label for="document_date">Tanggal dokumen</x-forms.label><x-forms.input name="document_date" type="date" :value="old('document_date', $document->document_date?->format('Y-m-d'))" :invalid="$errors->has('document_date')" /></div>
            <div><x-forms.label for="description">Keterangan</x-forms.label><x-forms.textarea name="description" :value="old('description', $document->description)" maxlength="10000" :invalid="$errors->has('description')" /></div>
            <p class="text-caption text-text-secondary">Simpan perubahan metadata, lalu unggah versi berkas revisi baru sebelum kirim ulang.</p>
            <x-ui.button type="submit">Simpan Revisi</x-ui.button>
        </form>
    </x-ui.card>
        <x-ui.card class="max-w-3xl space-y-4">
            <h2>Berkas utama</h2>
            <form method="POST" enctype="multipart/form-data" action="{{ route('revisions.upload', $document->id) }}" class="space-y-3">
                @csrf
                <input type="hidden" name="expected_history_id" value="{{ $history->id }}">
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
        @if ($attachments->isNotEmpty() && $attachments->first()->version > $submittedAttachment->version)
            <x-ui.card class="max-w-3xl space-y-3">
                <h2>Kirim ulang pengajuan</h2>
                <p>Versi {{ $attachments->first()->version }} akan dikirim bersama metadata tersimpan.</p>
                <form id="submit-revision" method="POST" action="{{ route('revisions.resubmit', $document->id) }}">
                    @csrf
                    <input type="hidden" name="expected_history_id" value="{{ $history->id }}">
                    <input type="hidden" name="expected_version" value="{{ $attachments->first()->version }}">
                </form>
                <x-ui.button data-modal-open="confirm-submit-revision">Kirim Ulang</x-ui.button>
                <x-feedback.confirmation-dialog id="confirm-submit-revision" title="Kirim ulang dokumen?" message="Versi baru menjadi pengajuan resmi dan kembali menunggu keputusan reviewer." confirm-label="Kirim" form-id="submit-revision" />
            </x-ui.card>
        @else
            <p class="text-caption text-text-secondary">Unggah versi berkas baru untuk mengaktifkan Kirim Ulang.</p>
        @endif
@endsection
