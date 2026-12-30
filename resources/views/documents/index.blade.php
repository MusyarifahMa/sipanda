@extends('layouts.management')
@section('title', 'Dokumen')
@section('management')
    <h1>Dokumen</h1>
    <x-ui.card>
        <form method="GET" class="grid gap-3 md:grid-cols-3 lg:grid-cols-6">
            <x-forms.input name="q" label="Judul/nomor" :value="request('q')" />
            <x-forms.select name="status" label="Status">
                <option value="">Semua</option>
                @foreach (\App\Enums\DocumentStatus::cases() as $status)
                    @if ($status !== \App\Enums\DocumentStatus::Draft)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endif
                @endforeach
            </x-forms.select>
            <x-forms.select name="category_id" label="Kategori">
                <option value="">Semua</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </x-forms.select>
            <x-forms.input name="sender" label="Pengirim" :value="request('sender')" />
            <x-forms.select name="sort" label="Urutan">
                @foreach (['latest' => 'Terbaru', 'oldest' => 'Terlama', 'title' => 'Judul'] as $value => $label)
                    <option value="{{ $value }}" @selected(request('sort', 'latest') === $value)>{{ $label }}</option>
                @endforeach
            </x-forms.select>
            <div class="flex items-end gap-2">
                <x-ui.button type="submit">Cari</x-ui.button>
                <a class="inline-flex items-center rounded-control border border-border px-4 py-2" href="{{ route('documents.index') }}">Reset</a>
            </div>
        </form>
    </x-ui.card>
    <x-ui.card class="space-y-4">
        @forelse ($documents as $document)
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border py-3">
                <div class="min-w-0 break-words">
                    <a class="font-medium text-primary" href="{{ route('documents.show', $document->id) }}">{{ $document->latestSubmittedHistory->metadata_snapshot['title'] ?? 'Dokumen #'.$document->id }}</a>
                    <p class="text-caption text-text-secondary">{{ $document->last_submitted_at?->format('d/m/Y H:i') }}</p>
                </div>
                <x-ui.status-badge :label="$document->status->label()" />
            </div>
        @empty
            <p>Belum ada pengajuan dokumen.</p>
        @endforelse
        {{ $documents->links() }}
    </x-ui.card>
@endsection
